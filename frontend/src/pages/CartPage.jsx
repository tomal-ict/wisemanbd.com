import React from 'react';
import { Link } from 'react-router-dom';
import { Minus, Plus, Trash2 } from 'lucide-react';
import { useStore } from '../context/StoreContext';

export default function CartPage() {
  const { cart, formatPrice, updateCartQty, removeCartItem, setCheckoutOpen } = useStore();
  const items = cart.items || [];

  return (
    <div className="wm-container" style={{ paddingTop: 22 }}>
      <h1 className="wm-section-title" style={{ marginBottom: 18 }}>Shopping Cart ({cart.count || 0})</h1>

      {items.length === 0 ? (
        <div style={{ background: '#fff', borderRadius: 16, padding: 48, textAlign: 'center', border: '1px solid var(--wm-border)' }}>
          <p style={{ fontSize: 16, color: 'var(--wm-muted)' }}>Your shopping cart is empty.</p>
          <Link to="/search" className="wm-btn wm-btn-primary">
            Explore Products
          </Link>
        </div>
      ) : (
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(300px, 1fr))', gap: 20, alignItems: 'start' }}>
          <div style={{ display: 'flex', flexDirection: 'column', gap: 12 }}>
            {items.map((item) => (
              <div
                key={item.cart_id}
                style={{
                  background: '#fff',
                  border: '1px solid var(--wm-border)',
                  borderRadius: 14,
                  padding: 14,
                  display: 'flex',
                  alignItems: 'center',
                  gap: 14,
                }}
              >
                <img src={item.thumbnail} alt={item.name} style={{ width: 76, height: 76, borderRadius: 10, objectFit: 'cover' }} />
                <div style={{ flex: 1, minWidth: 0 }}>
                  <Link to={`/product/${item.slug}`} style={{ fontWeight: 700, fontSize: 15 }}>
                    {item.name}
                  </Link>
                  {item.variation && <div style={{ fontSize: 12.5, color: 'var(--wm-muted)' }}>{item.variation}</div>}
                  <div style={{ fontWeight: 800, color: 'var(--wm-purple)', marginTop: 4 }}>
                    {formatPrice(item.price)}
                  </div>
                </div>
                <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
                  <button
                    type="button"
                    onClick={() => updateCartQty(item.cart_id, Math.max(1, item.qty - 1))}
                    style={{ width: 30, height: 30, borderRadius: 8, border: '1px solid var(--wm-border)', background: '#fff', cursor: 'pointer' }}
                  >
                    <Minus size={14} />
                  </button>
                  <span style={{ fontWeight: 700 }}>{item.qty}</span>
                  <button
                    type="button"
                    onClick={() => updateCartQty(item.cart_id, item.qty + 1)}
                    style={{ width: 30, height: 30, borderRadius: 8, border: '1px solid var(--wm-border)', background: '#fff', cursor: 'pointer' }}
                  >
                    <Plus size={14} />
                  </button>
                  <button
                    type="button"
                    onClick={() => removeCartItem(item.cart_id)}
                    style={{ border: 0, background: 'none', color: '#dc2626', cursor: 'pointer', marginLeft: 6 }}
                  >
                    <Trash2 size={17} />
                  </button>
                </div>
              </div>
            ))}
          </div>

          <div style={{ background: '#fff', border: '1px solid var(--wm-border)', borderRadius: 16, padding: 20 }}>
            <h3 style={{ marginTop: 0 }}>Order Summary</h3>
            <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: 8 }}>
              <span>Subtotal</span>
              <strong>{formatPrice(cart.subtotal)}</strong>
            </div>
            {Number(cart.discount) > 0 && (
              <div style={{ display: 'flex', justifyContent: 'space-between', color: '#15803d', marginBottom: 8 }}>
                <span>Discount</span>
                <strong>-{formatPrice(cart.discount)}</strong>
              </div>
            )}
            <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: 18, fontWeight: 800, color: 'var(--wm-purple)', paddingTop: 10, borderTop: '1px solid var(--wm-border)', marginBottom: 16 }}>
              <span>Total</span>
              <span>{formatPrice(cart.total)}</span>
            </div>
            <button
              type="button"
              className="wm-btn wm-btn-primary"
              style={{ width: '100%', padding: 13 }}
              onClick={() => setCheckoutOpen(true)}
            >
              Proceed to Checkout
            </button>
          </div>
        </div>
      )}
    </div>
  );
}
