import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { useStore } from '../context/StoreContext';
import { secureApi } from '../lib/secureApi';
import ProductCard from '../components/ProductCard';

export default function CustomerAccountPage({ defaultTab = 'orders' }) {
  const { user, logout, formatPrice, notify, refreshBootstrap } = useStore();
  const [tab, setTab] = useState(defaultTab);
  const [orders, setOrders] = useState([]);
  const [wishlist, setWishlist] = useState([]);
  const [name, setName] = useState(user?.name || '');
  const [address, setAddress] = useState(user?.address || '');
  const [city, setCity] = useState(user?.city || '');
  const [newPassword, setNewPassword] = useState('');

  useEffect(() => {
    setTab(defaultTab);
  }, [defaultTab]);

  useEffect(() => {
    if (!user) return;
    setName(user.name || '');
    setAddress(user.address || '');
    setCity(user.city || '');
    secureApi.get('/customer/orders').then((r) => setOrders(r.orders || [])).catch(() => {});
    secureApi.get('/wishlist').then((r) => setWishlist(r.products || [])).catch(() => {});
  }, [user]);

  if (!user && defaultTab !== 'wishlist') {
    return (
      <div className="wm-container" style={{ paddingTop: 48, textAlign: 'center' }}>
        <h2>Please sign in to view your account</h2>
        <Link to="/login" className="wm-btn wm-btn-primary">Sign In</Link>
      </div>
    );
  }

  const saveProfile = async (e) => {
    e.preventDefault();
    try {
      const res = await secureApi.post('/customer/profile', { name, address, city, new_password: newPassword || undefined });
      notify(res.message || 'Profile updated');
      setNewPassword('');
      await refreshBootstrap();
    } catch (err) {
      notify(err.message || 'Unable to update profile', 'error');
    }
  };

  return (
    <div className="wm-container" style={{ paddingTop: 22 }}>
      <div style={{ display: 'flex', flexWrap: 'wrap', justifyContent: 'space-between', alignItems: 'center', gap: 12, marginBottom: 18 }}>
        <div>
          <h1 className="wm-section-title" style={{ margin: 0 }}>
            {user ? `Hello, ${user.name}` : 'Saved Wishlist'}
          </h1>
          {user && <div style={{ fontSize: 13, color: 'var(--wm-muted)' }}>{user.phone || user.email}</div>}
        </div>
        <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
          {user && (
            <>
              <button type="button" className={`wm-btn ${tab === 'orders' ? 'wm-btn-primary' : 'wm-btn-outline'}`} onClick={() => setTab('orders')}>
                Orders ({orders.length})
              </button>
              <button type="button" className={`wm-btn ${tab === 'profile' ? 'wm-btn-primary' : 'wm-btn-outline'}`} onClick={() => setTab('profile')}>
                Profile
              </button>
            </>
          )}
          <button type="button" className={`wm-btn ${tab === 'wishlist' ? 'wm-btn-primary' : 'wm-btn-outline'}`} onClick={() => setTab('wishlist')}>
            Wishlist ({wishlist.length})
          </button>
          {user && (
            <button type="button" className="wm-btn wm-btn-outline" onClick={logout}>
              Logout
            </button>
          )}
        </div>
      </div>

      {tab === 'orders' && user && (
        <div style={{ display: 'flex', flexDirection: 'column', gap: 12 }}>
          {orders.length === 0 ? (
            <div style={{ background: '#fff', padding: 40, borderRadius: 14, textAlign: 'center' }}>No orders placed yet.</div>
          ) : (
            orders.map((o) => (
              <div key={o.id} style={{ background: '#fff', border: '1px solid var(--wm-border)', borderRadius: 14, padding: 16 }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', flexWrap: 'wrap', gap: 8 }}>
                  <strong>Order #{o.code}</strong>
                  <span style={{ fontWeight: 800, color: 'var(--wm-purple)' }}>{formatPrice(o.grand_total)}</span>
                </div>
                <div style={{ fontSize: 13, color: 'var(--wm-muted)', marginTop: 4 }}>
                  {o.date} · Delivery: <strong>{o.delivery_status}</strong> · Payment: {o.payment_status}
                </div>
              </div>
            ))
          )}
        </div>
      )}

      {tab === 'wishlist' && (
        <div className="wm-prod-grid">
          {wishlist.length === 0 ? (
            <div style={{ background: '#fff', padding: 40, borderRadius: 14 }}>No saved products yet.</div>
          ) : (
            wishlist.map((p) => <ProductCard key={p.id} product={p} />)
          )}
        </div>
      )}

      {tab === 'profile' && user && (
        <form onSubmit={saveProfile} style={{ maxWidth: 520, background: '#fff', padding: 22, borderRadius: 16, border: '1px solid var(--wm-border)', display: 'flex', flexDirection: 'column', gap: 12 }}>
          <input type="text" required placeholder="Full Name" value={name} onChange={(e) => setName(e.target.value)} style={{ padding: 10, borderRadius: 10, border: '1px solid var(--wm-border)' }} />
          <input type="text" placeholder="City / Area" value={city} onChange={(e) => setCity(e.target.value)} style={{ padding: 10, borderRadius: 10, border: '1px solid var(--wm-border)' }} />
          <textarea rows={2} placeholder="Address" value={address} onChange={(e) => setAddress(e.target.value)} style={{ padding: 10, borderRadius: 10, border: '1px solid var(--wm-border)' }} />
          <input type="password" placeholder="New Password (optional)" value={newPassword} onChange={(e) => setNewPassword(e.target.value)} style={{ padding: 10, borderRadius: 10, border: '1px solid var(--wm-border)' }} />
          <button type="submit" className="wm-btn wm-btn-primary">Save Changes</button>
        </form>
      )}
    </div>
  );
}
