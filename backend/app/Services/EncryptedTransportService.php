<?php

namespace App\Services;

class EncryptedTransportService
{
    public const TOKEN_TTL_SECONDS = 21600; // 6 hours
    public const ENVELOPE_TTL_SECONDS = 900; // 15 minutes
    public const ENVELOPE_VERSION = 'v1';

    /**
     * Resolve raw APP_KEY bytes matching root index.php boot issuer.
     */
    public function rawKey(): string
    {
        $key = (string) config('app.key', '');
        if ($key === '') {
            return 'wiseman-fallback-dev-key-32bytes!!';
        }
        if (stripos($key, 'base64:') === 0) {
            $decoded = base64_decode(substr($key, 7), true);
            if ($decoded !== false && $decoded !== '') {
                return $decoded;
            }
        }
        return $key;
    }

    /**
     * Mint a fresh signed transport token + key-derivation seed.
     */
    public function issueToken(?int $now = null): array
    {
        $rawKey = $this->rawKey();
        $ts     = (string) ($now ?? time());
        $nonce  = bin2hex(random_bytes(16));
        $seed   = hash_hmac('sha256', 'wm-transport-v1', $rawKey);
        $sig    = hash_hmac('sha256', $ts . '.' . $nonce, $rawKey);

        return [
            'token'      => $ts . '.' . $nonce . '.' . $sig,
            'seed'       => $seed,
            'ts'         => (int) $ts,
            'nonce'      => $nonce,
            'expires_in' => self::TOKEN_TTL_SECONDS,
        ];
    }

    /**
     * Verify signed transport token & return derived seed + nonce.
     */
    public function verifyToken(?string $token): ?array
    {
        if (!is_string($token) || $token === '') {
            return null;
        }
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }
        [$tsStr, $nonce, $sig] = $parts;
        if (!ctype_digit($tsStr) || !preg_match('/^[a-f0-9]{16,64}$/', $nonce) || !preg_match('/^[a-f0-9]{64}$/', $sig)) {
            return null;
        }

        $ts = (int) $tsStr;
        if (abs(time() - $ts) > self::TOKEN_TTL_SECONDS) {
            return null;
        }

        $rawKey   = $this->rawKey();
        $expected = hash_hmac('sha256', $tsStr . '.' . $nonce, $rawKey);
        if (!hash_equals($expected, $sig)) {
            return null;
        }

        return [
            'ts'    => $ts,
            'nonce' => $nonce,
            'seed'  => hash_hmac('sha256', 'wm-transport-v1', $rawKey),
        ];
    }

    /**
     * Derive per-token 32-byte AES-256-GCM key & 32-byte HMAC-SHA256 key.
     */
    public function deriveKeys(string $seed, string $nonce): array
    {
        return [
            'aes' => hash('sha256', $seed . ':' . $nonce, true),
            'mac' => hash('sha256', 'mac:' . $seed . ':' . $nonce, true),
        ];
    }

    public function base64UrlEncode(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    public function base64UrlDecode(string $str): ?string
    {
        if ($str === '' || preg_match('/[^A-Za-z0-9\-_]/', $str)) {
            return null;
        }
        $pad = strlen($str) % 4;
        if ($pad > 0) {
            $str .= str_repeat('=', 4 - $pad);
        }
        $decoded = base64_decode(strtr($str, '-_', '+/'), true);
        return $decoded === false ? null : $decoded;
    }

    /**
     * Encrypt arbitrary JSON-serializable payload with AES-256-GCM + HMAC-SHA256.
     */
    public function encryptPayload($data, string $seed, string $nonce): array
    {
        $keys  = $this->deriveKeys($seed, $nonce);
        $ts    = time();
        $iv    = random_bytes(12);
        $json  = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            $json = '{}';
        }
        $tag = '';
        $aad = 'wm-v1:' . $ts;

        $ct = openssl_encrypt(
            $json,
            'aes-256-gcm',
            $keys['aes'],
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            $aad,
            16
        );

        $ivB64  = $this->base64UrlEncode($iv);
        $ctB64  = $this->base64UrlEncode((string) $ct);
        $tagB64 = $this->base64UrlEncode($tag);
        $sig    = hash_hmac('sha256', self::ENVELOPE_VERSION . ".{$ts}.{$ivB64}.{$ctB64}.{$tagB64}", $keys['mac']);

        return [
            '_wm_enc' => self::ENVELOPE_VERSION,
            'ts'      => $ts,
            'iv'      => $ivB64,
            'ct'      => $ctB64,
            'tag'     => $tagB64,
            'sig'     => $sig,
        ];
    }

    /**
     * Verify HMAC signature & timestamp, then decrypt AES-256-GCM envelope.
     */
    public function decryptEnvelope(array $envelope, string $seed, string $nonce): ?array
    {
        if (($envelope['_wm_enc'] ?? null) !== self::ENVELOPE_VERSION) {
            return null;
        }
        $ts = $envelope['ts'] ?? null;
        if (!is_int($ts) && !(is_string($ts) && ctype_digit($ts))) {
            return null;
        }
        $tsInt = (int) $ts;
        if (abs(time() - $tsInt) > self::ENVELOPE_TTL_SECONDS) {
            return null;
        }

        $ivB64  = $envelope['iv'] ?? null;
        $ctB64  = $envelope['ct'] ?? null;
        $tagB64 = $envelope['tag'] ?? null;
        $sig    = $envelope['sig'] ?? null;

        if (!is_string($ivB64) || !is_string($ctB64) || !is_string($tagB64) || !is_string($sig)) {
            return null;
        }

        $keys        = $this->deriveKeys($seed, $nonce);
        $expectedSig = hash_hmac('sha256', self::ENVELOPE_VERSION . ".{$tsInt}.{$ivB64}.{$ctB64}.{$tagB64}", $keys['mac']);
        if (!hash_equals($expectedSig, $sig)) {
            return null;
        }

        $iv  = $this->base64UrlDecode($ivB64);
        $ct  = $this->base64UrlDecode($ctB64);
        $tag = $this->base64UrlDecode($tagB64);
        if ($iv === null || strlen($iv) !== 12 || $tag === null || strlen($tag) !== 16 || $ct === null) {
            return null;
        }

        $plain = openssl_decrypt(
            $ct,
            'aes-256-gcm',
            $keys['aes'],
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            'wm-v1:' . $tsInt
        );

        if ($plain === false) {
            return null;
        }

        $decoded = json_decode($plain, true);
        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Sign short-lived payment gateway redirect ticket (used when React hands off to Laravel payment controllers).
     */
    public function signPaymentRedirect(int $combinedOrderId, string $paymentOption, int $ttlSeconds = 900): string
    {
        $exp     = time() + $ttlSeconds;
        $payload = $combinedOrderId . '|' . $paymentOption . '|' . $exp;
        $b64     = $this->base64UrlEncode($payload);
        $sig     = hash_hmac('sha256', 'wm-pay:' . $b64, $this->rawKey());
        return $b64 . '.' . $sig;
    }

    public function verifyPaymentRedirect(string $ticket): ?array
    {
        $parts = explode('.', $ticket);
        if (count($parts) !== 2) {
            return null;
        }
        [$b64, $sig] = $parts;
        $expected = hash_hmac('sha256', 'wm-pay:' . $b64, $this->rawKey());
        if (!hash_equals($expected, $sig)) {
            return null;
        }
        $raw = $this->base64UrlDecode($b64);
        if ($raw === null) {
            return null;
        }
        $segments = explode('|', $raw);
        if (count($segments) !== 3) {
            return null;
        }
        [$combinedOrderId, $paymentOption, $exp] = $segments;
        if (!ctype_digit($combinedOrderId) || !ctype_digit($exp) || time() > (int) $exp) {
            return null;
        }
        return [
            'combined_order_id' => (int) $combinedOrderId,
            'payment_option'    => $paymentOption,
        ];
    }
}
