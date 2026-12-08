import { gcm } from '@noble/ciphers/aes';
import { sha256 } from '@noble/hashes/sha256';
import { hmac } from '@noble/hashes/hmac';
import { bytesToHex, randomBytes, utf8ToBytes } from '@noble/hashes/utils';

const encoder = new TextEncoder();
const decoder = new TextDecoder();

function readBoot() {
  if (typeof window !== 'undefined' && window.__WM_BOOT__) {
    return { ...window.__WM_BOOT__ };
  }
  return {
    base: '',
    apiBase: '/api/v3',
    pubBase: '/public',
    token: null,
    seed: null,
    nonce: null,
  };
}

let bootState = readBoot();
let handshakePromise = null;

// Ultra-fast in-memory stale-while-revalidate response cache for GET endpoints
const memCache = new Map();

function toBase64Url(bytes) {
  let bin = '';
  const chunk = 0x8000;
  for (let i = 0; i < bytes.length; i += chunk) {
    bin += String.fromCharCode(...bytes.subarray(i, i + chunk));
  }
  return btoa(bin).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
}

function fromBase64Url(str) {
  const padLen = (4 - (str.length % 4)) % 4;
  const b64 = str.replace(/-/g, '+').replace(/_/g, '/') + '='.repeat(padLen);
  const bin = atob(b64);
  const out = new Uint8Array(bin.length);
  for (let i = 0; i < bin.length; i++) {
    out[i] = bin.charCodeAt(i);
  }
  return out;
}

function deriveKeys(seed, nonce) {
  return {
    aes: sha256(encoder.encode(`${seed}:${nonce}`)),
    mac: sha256(encoder.encode(`mac:${seed}:${nonce}`)),
  };
}

export function encryptEnvelope(payload, seed, nonce) {
  const keys = deriveKeys(seed, nonce);
  const ts = Math.floor(Date.now() / 1000);
  const iv = randomBytes(12);
  const aad = encoder.encode(`wm-v1:${ts}`);
  const plainBytes = encoder.encode(JSON.stringify(payload ?? {}));

  const sealed = gcm(keys.aes, iv, aad).encrypt(plainBytes);
  const ct = sealed.slice(0, sealed.length - 16);
  const tag = sealed.slice(sealed.length - 16);

  const ivB64 = toBase64Url(iv);
  const ctB64 = toBase64Url(ct);
  const tagB64 = toBase64Url(tag);

  const sig = bytesToHex(hmac(sha256, keys.mac, utf8ToBytes(`v1.${ts}.${ivB64}.${ctB64}.${tagB64}`)));

  return {
    _wm_enc: 'v1',
    ts,
    iv: ivB64,
    ct: ctB64,
    tag: tagB64,
    sig,
  };
}

export function decryptEnvelope(envelope, seed, nonce) {
  if (!envelope || envelope._wm_enc !== 'v1') {
    return envelope;
  }
  const ts = Number(envelope.ts);
  const ivB64 = String(envelope.iv || '');
  const ctB64 = String(envelope.ct || '');
  const tagB64 = String(envelope.tag || '');
  const sig = String(envelope.sig || '');

  const keys = deriveKeys(seed, nonce);
  const expectedSig = bytesToHex(
    hmac(sha256, keys.mac, utf8ToBytes(`v1.${ts}.${ivB64}.${ctB64}.${tagB64}`))
  );

  if (expectedSig !== sig) {
    throw new Error('Encrypted payload signature mismatch');
  }

  const iv = fromBase64Url(ivB64);
  const ct = fromBase64Url(ctB64);
  const tag = fromBase64Url(tagB64);

  const combined = new Uint8Array(ct.length + tag.length);
  combined.set(ct, 0);
  combined.set(tag, ct.length);

  const aad = encoder.encode(`wm-v1:${ts}`);
  const plainBytes = gcm(keys.aes, iv, aad).decrypt(combined);
  return JSON.parse(decoder.decode(plainBytes));
}

export function getBasePath() {
  return bootState.base || '';
}

export function getPublicUrl(path = '') {
  const clean = String(path || '').replace(/^\/+/, '');
  return `${bootState.pubBase || '/public'}/${clean}`;
}

export async function ensureToken(forceRefresh = false) {
  if (!forceRefresh && bootState.token && bootState.seed && bootState.nonce) {
    return bootState;
  }
  if (handshakePromise) {
    return handshakePromise;
  }

  handshakePromise = (async () => {
    const res = await fetch(`${bootState.apiBase || '/api/v3'}/handshake`, {
      credentials: 'same-origin',
      headers: { Accept: 'application/json' },
    });
    if (!res.ok) {
      throw new Error('Security handshake failed');
    }
    const json = await res.json();
    if (!json?.data?.token) {
      throw new Error('Invalid security handshake payload');
    }
    bootState = {
      ...bootState,
      token: json.data.token,
      seed: json.data.seed,
      nonce: json.data.nonce,
      ts: json.data.ts,
    };
    return bootState;
  })().finally(() => {
    handshakePromise = null;
  });

  return handshakePromise;
}

export async function apiRequest(endpoint, { method = 'GET', body = null, cacheTtlMs = 0, retry = true } = {}) {
  const upperMethod = method.toUpperCase();
  const path = endpoint.startsWith('/') ? endpoint : `/${endpoint}`;
  const url = `${bootState.apiBase || '/api/v3'}${path}`;

  if (upperMethod === 'GET' && cacheTtlMs > 0) {
    const cached = memCache.get(url);
    if (cached && Date.now() - cached.at < cacheTtlMs) {
      return cached.data;
    }
  }

  const creds = await ensureToken(false);
  const headers = {
    Accept: 'application/json',
    'X-Wm-Token': creds.token,
  };

  const fetchOpts = {
    method: upperMethod,
    credentials: 'same-origin',
    headers,
  };

  if (upperMethod !== 'GET' && upperMethod !== 'HEAD') {
    headers['Content-Type'] = 'application/json';
    const encryptedBody = encryptEnvelope(body || {}, creds.seed, creds.nonce);
    fetchOpts.body = JSON.stringify(encryptedBody);
  }

  const res = await fetch(url, fetchOpts);
  let json;
  try {
    json = await res.json();
  } catch {
    throw new Error(`Unexpected response from server (${res.status})`);
  }

  // Handle expired token cleanly by refreshing handshake once
  if (res.status === 403 && json?.code === 'WM_TOKEN_INVALID' && retry) {
    await ensureToken(true);
    return apiRequest(endpoint, { method: upperMethod, body, cacheTtlMs, retry: false });
  }

  let data = json;
  if (json && json._wm_enc === 'v1') {
    data = decryptEnvelope(json, creds.seed, creds.nonce);
  }

  if (!res.ok) {
    const err = new Error(data?.message || `Request failed (${res.status})`);
    err.status = res.status;
    err.data = data;
    throw err;
  }

  if (upperMethod === 'GET' && cacheTtlMs > 0) {
    memCache.set(url, { at: Date.now(), data });
  }

  return data;
}

export const secureApi = {
  get: (endpoint, cacheTtlMs = 0) => apiRequest(endpoint, { method: 'GET', cacheTtlMs }),
  post: (endpoint, body = {}) => apiRequest(endpoint, { method: 'POST', body }),
  invalidate: (prefix = '') => {
    for (const key of memCache.keys()) {
      if (!prefix || key.includes(prefix)) {
        memCache.delete(key);
      }
    }
  },
};
