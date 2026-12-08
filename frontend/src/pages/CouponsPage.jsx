import React, { useEffect, useState } from 'react';
import { secureApi } from '../lib/secureApi';
import { useStore } from '../context/StoreContext';

export default function CouponsPage() {
  const { notify, formatPrice } = useStore();
  const [coupons, setCoupons] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    secureApi.get('/coupons', 30000).then((r) => setCoupons(r.coupons || [])).finally(() => setLoading(false));
  }, []);

  return (
    <div className="wm-container" style={{ paddingTop: 22 }}>
      <h1 className="wm-section-title" style={{ marginBottom: 18 }}>Available Coupons</h1>
      {loading ? (
        <div className="wm-skeleton" style={{ height: 180 }} />
      ) : coupons.length === 0 ? (
        <div style={{ background: '#fff', padding: 48, textAlign: 'center', borderRadius: 16 }}>No active coupons available.</div>
      ) : (
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(260px, 1fr))', gap: 16 }}>
          {coupons.map((c) => (
            <div key={c.id} style={{ background: '#fff', border: '1.5px dashed var(--wm-accent)', borderRadius: 16, padding: 18 }}>
              <div style={{ fontSize: 22, fontWeight: 800, color: 'var(--wm-purple)' }}>{c.code}</div>
              <div style={{ fontSize: 14, margin: '6px 0 12px', color: 'var(--wm-muted)' }}>
                Save {c.discount_type === 'percent' ? `${c.discount}%` : formatPrice(c.discount)}
              </div>
              <button
                type="button"
                className="wm-btn wm-btn-outline"
                onClick={() => {
                  navigator.clipboard?.writeText(c.code);
                  notify(`Copied coupon code ${c.code}`);
                }}
              >
                Copy Code
              </button>
            </div>
          ))}
        </div>
      )}
    </div>
  );
}
