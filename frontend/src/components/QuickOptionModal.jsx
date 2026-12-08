import React, { useEffect, useState } from 'react';
import { X } from 'lucide-react';
import { useStore } from '../context/StoreContext';
import { secureApi } from '../lib/secureApi';

export default function QuickOptionModal() {
  const { quickModalProduct, setQuickModalProduct, addToCart, formatPrice, notify } = useStore();
  const [product, setProduct] = useState(null);
  const [loading, setLoading] = useState(false);
  const [selectedColor, setSelectedColor] = useState('');
  const [selectedSize, setSelectedSize] = useState('');
  const [selectedAttrs, setSelectedAttrs] = useState({});
  const [qty, setQty] = useState(1);
  const [variantInfo, setVariantInfo] = useState(null);
  const [submitting, setSubmitting] = useState(false);

  useEffect(() => {
    if (!quickModalProduct?.slug) {
      setProduct(null);
      return;
    }
    let active = true;
    setLoading(true);
    setQty(1);
    secureApi
      .get(`/product/${quickModalProduct.slug}`, 30000)
      .then((res) => {
        if (!active || !res?.product) return;
        const p = res.product;
        setProduct(p);
        setSelectedColor(p.colors?.[0]?.name || '');
        setSelectedSize(p.sizes?.[0] || '');
        const attrs = {};
        (p.attributes || []).forEach((a) => {
          if (a.values?.[0]) attrs[a.attribute_id] = a.values[0];
        });
        setSelectedAttrs(attrs);
      })
      .catch((err) => notify(err.message || 'Failed to load product options', 'error'))
      .finally(() => active && setLoading(false));
    return () => {
      active = false;
    };
  }, [quickModalProduct, notify]);

  useEffect(() => {
    if (!product) return;
    const payload = { id: product.id, quantity: qty };
    if (selectedColor) payload.color = selectedColor;
    if (selectedSize) payload.size = selectedSize;
    Object.entries(selectedAttrs).forEach(([k, v]) => {
      payload[`attribute_id_${k}`] = v;
    });
    secureApi
      .post('/variant-price', payload)
      .then((res) => setVariantInfo(res))
      .catch(() => {});
  }, [product, selectedColor, selectedSize, selectedAttrs, qty]);

  if (!quickModalProduct) return null;

  const submitCart = async (buyNow) => {
    if (!product) return;
    setSubmitting(true);
    try {
      const payload = {
        id: product.id,
        quantity: qty,
        buy_now: buyNow ? 1 : 0,
      };
      if (selectedColor) payload.color = selectedColor;
      if (selectedSize) payload.size = selectedSize;
      Object.entries(selectedAttrs).forEach(([k, v]) => {
        payload[`attribute_id_${k}`] = v;
      });
      await addToCart(payload, { openCheckout: buyNow });
      setQuickModalProduct(null);
    } catch (err) {
      notify(err.message || 'Unable to add item', 'error');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="wm-modal-backdrop" onClick={() => setQuickModalProduct(null)}>
      <div className="wm-modal-card" style={{ padding: 20 }} onClick={(e) => e.stopPropagation()}>
        <button
          type="button"
          onClick={() => setQuickModalProduct(null)}
          style={{ position: 'absolute', top: 14, right: 14, border: 0, background: '#f5f2fa', borderRadius: '50%', width: 32, height: 32, cursor: 'pointer' }}
        >
          <X size={18} />
        </button>

        {loading || !product ? (
          <div style={{ padding: 24 }}>
            <div className="wm-skeleton" style={{ height: 180, marginBottom: 12 }} />
            <div className="wm-skeleton" style={{ height: 24, width: '70%' }} />
          </div>
        ) : (
          <div>
            <div style={{ display: 'flex', gap: 14, marginBottom: 16 }}>
              <img
                src={product.thumbnail}
                alt={product.name}
                style={{ width: 90, height: 90, borderRadius: 12, objectFit: 'cover', border: '1px solid var(--wm-border)' }}
              />
              <div>
                <h3 style={{ margin: '0 0 6px', fontSize: 17 }}>{product.name}</h3>
                <div style={{ fontSize: 20, fontWeight: 800, color: 'var(--wm-purple)' }}>
                  {variantInfo?.price || formatPrice(product.discounted_price)}
                </div>
                {variantInfo?.in_stock !== undefined && (
                  <div style={{ fontSize: 12.5, color: Number(variantInfo.in_stock) > 0 ? '#15803d' : '#dc2626', fontWeight: 600 }}>
                    {Number(variantInfo.in_stock) > 0 ? `${variantInfo.in_stock} in stock` : 'Out of stock'}
                  </div>
                )}
              </div>
            </div>

            {product.colors?.length > 0 && (
              <div>
                <span className="wm-opt-label">Color: {selectedColor}</span>
                <div className="wm-pill-group">
                  {product.colors.map((c) => (
                    <button
                      key={c.code}
                      type="button"
                      className={`wm-color-swatch ${selectedColor === c.name ? 'active' : ''}`}
                      style={{ background: c.code }}
                      title={c.name}
                      onClick={() => setSelectedColor(c.name)}
                    />
                  ))}
                </div>
              </div>
            )}

            {product.sizes?.length > 0 && (
              <div>
                <span className="wm-opt-label">Size: {selectedSize}</span>
                <div className="wm-pill-group">
                  {product.sizes.map((s) => (
                    <button
                      key={s}
                      type="button"
                      className={`wm-opt-pill ${selectedSize === s ? 'active' : ''}`}
                      onClick={() => setSelectedSize(s)}
                    >
                      {s}
                    </button>
                  ))}
                </div>
              </div>
            )}

            {product.attributes?.map((attr) => (
              <div key={attr.attribute_id}>
                <span className="wm-opt-label">{attr.name}</span>
                <div className="wm-pill-group">
                  {attr.values.map((val) => (
                    <button
                      key={val}
                      type="button"
                      className={`wm-opt-pill ${selectedAttrs[attr.attribute_id] === val ? 'active' : ''}`}
                      onClick={() => setSelectedAttrs((prev) => ({ ...prev, [attr.attribute_id]: val }))}
                    >
                      {val}
                    </button>
                  ))}
                </div>
              </div>
            ))}

            <div>
              <span className="wm-opt-label">Quantity</span>
              <div className="wm-qty-stepper">
                <button type="button" onClick={() => setQty((q) => Math.max(1, q - 1))}>-</button>
                <span>{qty}</span>
                <button type="button" onClick={() => setQty((q) => Math.min(99, q + 1))}>+</button>
              </div>
            </div>

            <div className="wm-pd-cta-row">
              <button
                type="button"
                disabled={submitting}
                className="wm-btn wm-btn-outline"
                onClick={() => submitCart(false)}
              >
                Add to Cart
              </button>
              <button
                type="button"
                disabled={submitting}
                className="wm-btn wm-btn-primary"
                onClick={() => submitCart(true)}
              >
                Order Now
              </button>
            </div>
          </div>
        )}
      </div>
    </div>
  );
}
