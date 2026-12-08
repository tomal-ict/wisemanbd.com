import React, { useState } from 'react';
import { PackageSearch } from 'lucide-react';
import { secureApi } from '../lib/secureApi';
import { useStore } from '../context/StoreContext';

export default function TrackOrderPage() {
  const { formatPrice } = useStore();
  const [code, setCode] = useState('');
  const [order, setOrder] = useState(null);
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);

  const onTrack = async (e) => {
    e.preventDefault();
    if (!code.trim()) return;
    setBusy(true);
    setError('');
    setOrder(null);
    try {
      const res = await secureApi.get(`/order/track?order_code=${encodeURIComponent(code.trim())}`);
      setOrder(res.order);
    } catch (err) {
      setError(err.message || 'No order found with that code');
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="wm-container" style={{ paddingTop: 28 }}>
      <div style={{ maxWidth: 680, margin: '0 auto', background: '#fff', borderRadius: 18, padding: 26, border: '1px solid var(--wm-border)' }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: 10, marginBottom: 14 }}>
          <PackageSearch size={26} color="#6c3baa" />
          <h1 style={{ margin: 0, fontSize: 22, color: 'var(--wm-purple)' }}>Track Your Order</h1>
        </div>

        <form onSubmit={onTrack} style={{ display: 'flex', gap: 10, marginBottom: 18 }}>
          <input
            type="text"
            required
            placeholder="Enter Order Code (e.g. 20261208-12345678)"
            value={code}
            onChange={(e) => setCode(e.target.value)}
            style={{ flex: 1, padding: '10px 14px', borderRadius: 10, border: '1px solid var(--wm-border)', fontSize: 14 }}
          />
          <button type="submit" disabled={busy} className="wm-btn wm-btn-primary">
            {busy ? 'Checking...' : 'Track'}
          </button>
        </form>

        {error && (
          <div style={{ background: '#fef2f2', color: '#991b1b', padding: 12, borderRadius: 10, fontWeight: 600 }}>
            {error}
          </div>
        )}

        {order && (
          <div style={{ borderTop: '1px solid var(--wm-border)', paddingTop: 16 }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', flexWrap: 'wrap', gap: 8, marginBottom: 10 }}>
              <strong>Order #{order.code}</strong>
              <span style={{ background: 'var(--wm-lavender)', color: 'var(--wm-purple)', padding: '4px 12px', borderRadius: 999, fontWeight: 700, fontSize: 13 }}>
                {order.delivery_status}
              </span>
            </div>
            <div style={{ fontSize: 13.5, color: 'var(--wm-muted)', marginBottom: 12 }}>
              Placed on {order.date} | Total: <strong>{formatPrice(order.grand_total)}</strong> ({order.payment_status})
            </div>
            <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
              {order.items?.map((it) => (
                <div key={it.id} style={{ display: 'flex', gap: 10, alignItems: 'center', background: '#faf8fc', padding: 10, borderRadius: 10 }}>
                  {it.thumbnail && <img src={it.thumbnail} alt="" style={{ width: 48, height: 48, borderRadius: 8, objectFit: 'cover' }} />}
                  <div style={{ flex: 1 }}>
                    <div style={{ fontWeight: 600, fontSize: 14 }}>{it.name}</div>
                    {it.variation && <div style={{ fontSize: 12, color: 'var(--wm-muted)' }}>{it.variation}</div>}
                  </div>
                  <div style={{ fontWeight: 700 }}>
                    {formatPrice(it.price)} × {it.quantity}
                  </div>
                </div>
              ))}
            </div>
          </div>
        )}
      </div>
    </div>
  );
}
