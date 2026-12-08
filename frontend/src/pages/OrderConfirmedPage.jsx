import React, { useEffect, useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { CheckCircle2 } from 'lucide-react';
import { secureApi } from '../lib/secureApi';
import { useStore } from '../context/StoreContext';

export default function OrderConfirmedPage() {
  const [searchParams] = useSearchParams();
  const { formatPrice } = useStore();
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const id = searchParams.get('combined_order_id') || '';
    const qs = id ? `?combined_order_id=${encodeURIComponent(id)}` : '';
    secureApi
      .get(`/order/confirmed${qs}`)
      .then((res) => setData(res))
      .catch(() => setData(null))
      .finally(() => setLoading(false));
  }, [searchParams]);

  return (
    <div className="wm-container" style={{ paddingTop: 28 }}>
      <div style={{ maxWidth: 720, margin: '0 auto', background: '#fff', border: '1px solid var(--wm-border)', borderRadius: 18, padding: 28, textAlign: 'center' }}>
        <CheckCircle2 size={54} color="#15803d" style={{ margin: '0 auto 12px' }} />
        <h1 style={{ margin: '0 0 8px', color: 'var(--wm-purple)' }}>Thank You For Your Order!</h1>
        <p style={{ color: 'var(--wm-muted)', marginBottom: 22 }}>
          Your order has been received and our team is preparing it for dispatch.
        </p>

        {loading ? (
          <div className="wm-skeleton" style={{ height: 140 }} />
        ) : data?.orders?.length > 0 ? (
          <div style={{ textAlign: 'left', borderTop: '1px solid var(--wm-border)', paddingTop: 18 }}>
            {data.orders.map((order) => (
              <div key={order.id} style={{ background: '#faf8fc', padding: 14, borderRadius: 12, marginBottom: 12 }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', flexWrap: 'wrap', gap: 8, marginBottom: 8 }}>
                  <strong>Order Code: {order.code}</strong>
                  <span style={{ fontWeight: 800, color: 'var(--wm-purple)' }}>{formatPrice(order.grand_total)}</span>
                </div>
                <div style={{ fontSize: 13, color: 'var(--wm-muted)' }}>
                  Status: {order.delivery_status} | Payment: {order.payment_status} ({order.payment_type})
                </div>
              </div>
            ))}
          </div>
        ) : null}

        <div style={{ display: 'flex', gap: 12, justifyContent: 'center', marginTop: 18 }}>
          <Link to="/track-your-order" className="wm-btn wm-btn-outline">
            Track Order
          </Link>
          <Link to="/" className="wm-btn wm-btn-primary">
            Continue Shopping
          </Link>
        </div>
      </div>
    </div>
  );
}
