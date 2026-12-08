import React, { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { Minus, Plus, Tag, Trash2, X } from 'lucide-react';
import { useStore } from '../context/StoreContext';
import { secureApi } from '../lib/secureApi';

export default function CheckoutDrawer() {
  const {
    bootstrap,
    cart,
    user,
    checkoutOpen,
    setCheckoutOpen,
    buyNowCartId,
    setBuyNowCartId,
    updateCartQty,
    removeCartItem,
    applyCoupon,
    removeCoupon,
    formatPrice,
    refreshBootstrap,
    notify,
  } = useStore();

  const navigate = useNavigate();
  const deliveryAreas = bootstrap?.delivery_areas || [];
  const gateways = bootstrap?.payment_gateways || [{ id: 'cash_on_delivery', label: 'Cash on Delivery' }];
  const freeDelivery = bootstrap?.free_delivery || { enabled: 0, min_amount: 0 };

  const [name, setName] = useState('');
  const [phone, setPhone] = useState('');
  const [address, setAddress] = useState('');
  const [city, setCity] = useState('');
  const [paymentOption, setPaymentOption] = useState('cash_on_delivery');
  const [couponInput, setCouponInput] = useState('');
  const [submitting, setSubmitting] = useState(false);

  useEffect(() => {
    if (user) {
      if (!name && user.name) setName(user.name);
      if (!phone && user.phone) setPhone(user.phone);
      if (!address && user.address) setAddress(user.address);
    }
  }, [user, name, phone, address]);

  useEffect(() => {
    if (!city && deliveryAreas[0]?.label) {
      setCity(deliveryAreas[0].label);
    }
  }, [deliveryAreas, city]);

  // Auto-save incomplete order lead when customer types phone >= 7 digits
  useEffect(() => {
    if (!checkoutOpen) return;
    const digits = phone.replace(/[^0-9]/g, '');
    if (digits.length < 7 || (cart.items?.length || 0) === 0) return;

    const t = setTimeout(() => {
      secureApi
        .post('/checkout/incomplete', { name, phone, address, city })
        .catch(() => {});
    }, 650);
    return () => clearTimeout(t);
  }, [checkoutOpen, name, phone, address, city, cart.items?.length]);

  if (!checkoutOpen) return null;

  const activeItems = buyNowCartId
    ? (cart.items || []).filter((i) => Number(i.cart_id) === Number(buyNowCartId))
    : (cart.items || []);

  const itemsSubtotal = activeItems.reduce((sum, i) => sum + Number(i.total || 0), 0);
  const itemsDiscount = activeItems.reduce((sum, i) => sum + Number(i.discount || 0), 0);
  const afterDiscount = Math.max(0, itemsSubtotal - itemsDiscount);

  const selectedArea = deliveryAreas.find((a) => a.label === city);
  let shippingCharge = selectedArea ? Number(selectedArea.charge || 0) : 0;
  if (Number(freeDelivery?.enabled) === 1 && afterDiscount >= Number(freeDelivery?.min_amount || 0)) {
    shippingCharge = 0;
  }
  const grandTotal = afterDiscount + shippingCharge;

  const submitOrder = async (e) => {
    e.preventDefault();
    if (activeItems.length === 0) {
      notify('Your cart is empty', 'warning');
      return;
    }
    setSubmitting(true);
    try {
      const res = await secureApi.post('/checkout/place', {
        name,
        phone,
        address,
        city,
        payment_option: paymentOption,
        buy_now_cart_id: buyNowCartId || undefined,
      });

      setBuyNowCartId(null);
      setCheckoutOpen(false);
      await refreshBootstrap();

      if (res.payment_redirect) {
        window.location.href = res.payment_redirect;
        return;
      }

      notify(res.message || 'Order placed successfully!');
      navigate(`/order-confirmed?combined_order_id=${res.combined_order_id || ''}`);
    } catch (err) {
      notify(err.message || 'Could not place order', 'error');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="wm-modal-backdrop" onClick={() => setCheckoutOpen(false)}>
      <div className="wm-drawer-card" onClick={(e) => e.stopPropagation()}>
        <div
          style={{
            padding: '14px 18px',
            borderBottom: '1px solid var(--wm-border)',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'space-between',
            background: 'var(--wm-lavender-soft)',
          }}
        >
          <strong style={{ fontSize: 16, color: 'var(--wm-purple)' }}>
            {buyNowCartId ? 'Express Checkout' : `Your Cart & Checkout (${activeItems.length})`}
          </strong>
          <button
            type="button"
            onClick={() => setCheckoutOpen(false)}
            style={{ border: 0, background: 'none', cursor: 'pointer', color: 'var(--wm-purple)' }}
          >
            <X size={20} />
          </button>
        </div>

        <div style={{ flex: 1, overflowY: 'auto', padding: 16 }}>
          {activeItems.length === 0 ? (
            <div style={{ textAlign: 'center', padding: '48px 16px', color: 'var(--wm-muted)' }}>
              <p style={{ fontSize: 15, fontWeight: 600 }}>Your shopping cart is empty.</p>
              <button
                type="button"
                className="wm-btn wm-btn-primary"
                onClick={() => {
                  setCheckoutOpen(false);
                  navigate('/search');
                }}
              >
                Browse Products
              </button>
            </div>
          ) : (
            <>
              {/* Cart Items */}
              <div style={{ display: 'flex', flexDirection: 'column', gap: 10, marginBottom: 16 }}>
                {activeItems.map((item) => (
                  <div
                    key={item.cart_id}
                    style={{
                      display: 'flex',
                      gap: 10,
                      padding: 10,
                      border: '1px solid var(--wm-border)',
                      borderRadius: 12,
                      alignItems: 'center',
                    }}
                  >
                    <img
                      src={item.thumbnail}
                      alt={item.name}
                      style={{ width: 58, height: 58, borderRadius: 8, objectFit: 'cover' }}
                    />
                    <div style={{ flex: 1, minWidth: 0 }}>
                      <div style={{ fontSize: 13.5, fontWeight: 600, whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' }}>
                        {item.name}
                      </div>
                      {item.variation && (
                        <div style={{ fontSize: 11.5, color: 'var(--wm-muted)' }}>{item.variation}</div>
                      )}
                      <div style={{ fontSize: 13.5, fontWeight: 700, color: 'var(--wm-purple)', marginTop: 2 }}>
                        {formatPrice(item.price)} x {item.qty}
                      </div>
                    </div>
                    <div style={{ display: 'flex', alignItems: 'center', gap: 6 }}>
                      <button
                        type="button"
                        onClick={() => updateCartQty(item.cart_id, Math.max(1, item.qty - 1))}
                        style={{ width: 26, height: 26, borderRadius: 6, border: '1px solid var(--wm-border)', background: '#fff', cursor: 'pointer' }}
                      >
                        <Minus size={12} />
                      </button>
                      <span style={{ fontSize: 13, fontWeight: 700, minWidth: 16, textAlign: 'center' }}>{item.qty}</span>
                      <button
                        type="button"
                        onClick={() => updateCartQty(item.cart_id, item.qty + 1)}
                        style={{ width: 26, height: 26, borderRadius: 6, border: '1px solid var(--wm-border)', background: '#fff', cursor: 'pointer' }}
                      >
                        <Plus size={12} />
                      </button>
                      <button
                        type="button"
                        onClick={() => removeCartItem(item.cart_id)}
                        style={{ border: 0, background: 'none', color: '#dc2626', cursor: 'pointer', marginLeft: 4 }}
                      >
                        <Trash2 size={15} />
                      </button>
                    </div>
                  </div>
                ))}
              </div>

              {/* Coupon Box */}
              {!buyNowCartId && (
                <div style={{ display: 'flex', gap: 8, marginBottom: 16 }}>
                  <div style={{ position: 'relative', flex: 1 }}>
                    <Tag size={14} style={{ position: 'absolute', left: 10, top: 11, color: 'var(--wm-muted)' }} />
                    <input
                      type="text"
                      placeholder={cart.coupon_code ? `Applied: ${cart.coupon_code}` : 'Enter coupon code'}
                      value={couponInput}
                      disabled={Boolean(cart.coupon_code)}
                      onChange={(e) => setCouponInput(e.target.value)}
                      style={{
                        width: '100%',
                        padding: '8px 10px 8px 30px',
                        borderRadius: 10,
                        border: '1px solid var(--wm-border)',
                        fontSize: 13,
                      }}
                    />
                  </div>
                  {cart.coupon_code ? (
                    <button type="button" className="wm-btn wm-btn-outline" onClick={removeCoupon}>
                      Remove
                    </button>
                  ) : (
                    <button
                      type="button"
                      className="wm-btn wm-btn-dark"
                      onClick={() => couponInput.trim() && applyCoupon(couponInput.trim()).catch((e) => notify(e.message, 'error'))}
                    >
                      Apply
                    </button>
                  )}
                </div>
              )}

              {/* 1-Step Shipping & Order Form */}
              <form id="wm-drawer-order-form" onSubmit={submitOrder} style={{ display: 'flex', flexDirection: 'column', gap: 11 }}>
                <div>
                  <label className="wm-opt-label">Full Name *</label>
                  <input
                    type="text"
                    required
                    placeholder="আপনার নাম লিখুন"
                    value={name}
                    onChange={(e) => setName(e.target.value)}
                    style={{ width: '100%', padding: '10px 12px', borderRadius: 10, border: '1px solid var(--wm-border)', fontSize: 14 }}
                  />
                </div>
                <div>
                  <label className="wm-opt-label">Phone Number *</label>
                  <input
                    type="tel"
                    required
                    placeholder="01XXXXXXXXX"
                    value={phone}
                    onChange={(e) => setPhone(e.target.value)}
                    style={{ width: '100%', padding: '10px 12px', borderRadius: 10, border: '1px solid var(--wm-border)', fontSize: 14 }}
                  />
                </div>
                <div>
                  <label className="wm-opt-label">Delivery Area *</label>
                  <select
                    required
                    value={city}
                    onChange={(e) => setCity(e.target.value)}
                    style={{ width: '100%', padding: '10px 12px', borderRadius: 10, border: '1px solid var(--wm-border)', fontSize: 14, background: '#fff' }}
                  >
                    {deliveryAreas.map((area) => (
                      <option key={area.label} value={area.label}>
                        {area.label} ({formatPrice(area.charge)})
                      </option>
                    ))}
                  </select>
                </div>
                <div>
                  <label className="wm-opt-label">Full Address *</label>
                  <textarea
                    required
                    rows={2}
                    placeholder="বাসা/হোল্ডিং, রোড, এলাকা, থানা, জেলা"
                    value={address}
                    onChange={(e) => setAddress(e.target.value)}
                    style={{ width: '100%', padding: '10px 12px', borderRadius: 10, border: '1px solid var(--wm-border)', fontSize: 14 }}
                  />
                </div>

                <div>
                  <label className="wm-opt-label">Payment Method</label>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 6 }}>
                    {gateways.map((g) => (
                      <label
                        key={g.id}
                        style={{
                          display: 'flex',
                          alignItems: 'center',
                          gap: 8,
                          padding: '9px 12px',
                          borderRadius: 10,
                          border: `1.5px solid ${paymentOption === g.id ? 'var(--wm-accent)' : 'var(--wm-border)'}`,
                          background: paymentOption === g.id ? 'var(--wm-lavender-soft)' : '#fff',
                          cursor: 'pointer',
                          fontSize: 13.5,
                          fontWeight: 600,
                        }}
                      >
                        <input
                          type="radio"
                          name="payment_option"
                          value={g.id}
                          checked={paymentOption === g.id}
                          onChange={(e) => setPaymentOption(e.target.value)}
                        />
                        <span>{g.label}</span>
                      </label>
                    ))}
                  </div>
                </div>
              </form>
            </>
          )}
        </div>

        {activeItems.length > 0 && (
          <div style={{ padding: 16, borderTop: '1px solid var(--wm-border)', background: 'var(--wm-lavender-soft)' }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: 13, marginBottom: 4 }}>
              <span>Subtotal</span>
              <strong>{formatPrice(itemsSubtotal)}</strong>
            </div>
            {itemsDiscount > 0 && (
              <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: 13, color: '#15803d', marginBottom: 4 }}>
                <span>Discount</span>
                <strong>-{formatPrice(itemsDiscount)}</strong>
              </div>
            )}
            <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: 13, marginBottom: 8 }}>
              <span>Delivery Charge</span>
              <strong>{shippingCharge === 0 ? 'FREE' : formatPrice(shippingCharge)}</strong>
            </div>
            <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: 17, fontWeight: 800, color: 'var(--wm-purple)', marginBottom: 12 }}>
              <span>Total</span>
              <span>{formatPrice(grandTotal)}</span>
            </div>
            <button
              type="submit"
              form="wm-drawer-order-form"
              disabled={submitting}
              className="wm-btn wm-btn-primary"
              style={{ width: '100%', padding: 12, fontSize: 15 }}
            >
              {submitting ? 'Confirming Order...' : `Confirm Order (${formatPrice(grandTotal)})`}
            </button>
          </div>
        )}
      </div>
    </div>
  );
}
