import React, { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { CheckCircle2, Facebook, Heart, MessageCircle, Send, ShoppingBag, ShoppingCart } from 'lucide-react';
import { useStore } from '../context/StoreContext';
import { secureApi } from '../lib/secureApi';
import ProductCard from '../components/ProductCard';

export default function ProductDetailPage() {
  const { slug } = useParams();
  const { formatPrice, addToCart, wishlistIds, toggleWishlist, notify } = useStore();

  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [activePhoto, setActivePhoto] = useState(0);
  const [selectedColor, setSelectedColor] = useState('');
  const [selectedSize, setSelectedSize] = useState('');
  const [selectedAttrs, setSelectedAttrs] = useState({});
  const [qty, setQty] = useState(1);
  const [variantInfo, setVariantInfo] = useState(null);
  const [submitting, setSubmitting] = useState(false);

  useEffect(() => {
    let active = true;
    setLoading(true);
    setActivePhoto(0);
    setQty(1);
    secureApi
      .get(`/product/${slug}`, 20000)
      .then((res) => {
        if (!active || !res?.product) return;
        const p = res.product;
        setData(res);
        setSelectedColor(p.colors?.[0]?.name || '');
        setSelectedSize(p.sizes?.[0] || '');
        const attrs = {};
        (p.attributes || []).forEach((a) => {
          if (a.values?.[0]) attrs[a.attribute_id] = a.values[0];
        });
        setSelectedAttrs(attrs);
      })
      .catch(() => active && setData(null))
      .finally(() => active && setLoading(false));
    return () => {
      active = false;
    };
  }, [slug]);

  useEffect(() => {
    const p = data?.product;
    if (!p) return;
    const payload = { id: p.id, quantity: qty };
    if (selectedColor) payload.color = selectedColor;
    if (selectedSize) payload.size = selectedSize;
    Object.entries(selectedAttrs).forEach(([k, v]) => {
      payload[`attribute_id_${k}`] = v;
    });
    secureApi
      .post('/variant-price', payload)
      .then((res) => setVariantInfo(res))
      .catch(() => {});
  }, [data?.product, selectedColor, selectedSize, selectedAttrs, qty]);

  if (loading) {
    return (
      <div className="wm-container" style={{ paddingTop: 22 }}>
        <div className="wm-skeleton" style={{ height: 440 }} />
      </div>
    );
  }

  if (!data?.product) {
    return (
      <div className="wm-container" style={{ padding: '60px 16px', textAlign: 'center' }}>
        <h2>Product not found</h2>
        <Link to="/search" className="wm-btn wm-btn-primary">
          Continue Shopping
        </Link>
      </div>
    );
  }

  const product = data.product;
  const photos = product.photos?.length ? product.photos : [product.thumbnail];
  const isSaved = wishlistIds.includes(product.id);
  const stockCount = variantInfo?.in_stock !== undefined ? Number(variantInfo.in_stock) : Number(product.total_qty || 0);
  const outOfStock = stockCount <= 0;
  const shareUrl = typeof window !== 'undefined' ? window.location.href : '';

  const submitCart = async (buyNow) => {
    if (outOfStock) {
      notify('This variant is currently out of stock', 'warning');
      return;
    }
    setSubmitting(true);
    try {
      const payload = { id: product.id, quantity: qty, buy_now: buyNow ? 1 : 0 };
      if (selectedColor) payload.color = selectedColor;
      if (selectedSize) payload.size = selectedSize;
      Object.entries(selectedAttrs).forEach(([k, v]) => {
        payload[`attribute_id_${k}`] = v;
      });
      await addToCart(payload, { openCheckout: buyNow });
    } catch (err) {
      notify(err.message || 'Unable to add item', 'error');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="wm-container">
      <div style={{ fontSize: 13, color: 'var(--wm-muted)', paddingTop: 14 }}>
        <Link to="/">Home</Link>
        {product.category && (
          <>
            {' / '}
            <Link to={`/category/${product.category.slug}`}>{product.category.name}</Link>
          </>
        )}
        {' / '}
        <span>{product.name}</span>
      </div>

      <div className="wm-pd-wrap">
        {/* Gallery */}
        <div>
          <div className="wm-pd-main-img">
            <img src={photos[activePhoto] || product.thumbnail} alt={product.name} />
          </div>
          {photos.length > 1 && (
            <div className="wm-pd-thumbs">
              {photos.map((src, idx) => (
                <button
                  key={idx}
                  type="button"
                  className={`wm-pd-thumb ${idx === activePhoto ? 'active' : ''}`}
                  onClick={() => setActivePhoto(idx)}
                >
                  <img src={src} alt="" />
                </button>
              ))}
            </div>
          )}
        </div>

        {/* Product Info */}
        <div>
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', gap: 12 }}>
            <h1 className="wm-pd-title">{product.name}</h1>
            <button
              type="button"
              className={`wm-wish-btn ${isSaved ? 'saved' : ''}`}
              style={{ position: 'static', flexShrink: 0 }}
              onClick={() => toggleWishlist(product.id)}
              aria-label="Save to wishlist"
            >
              <Heart size={18} fill={isSaved ? 'currentColor' : 'none'} />
            </button>
          </div>

          <div className="wm-pd-price-box">
            <span className="wm-pd-price-now">{variantInfo?.price || formatPrice(product.discounted_price)}</span>
            {product.base_price > product.discounted_price && (
              <span className="wm-pd-price-old">{formatPrice(product.base_price)}</span>
            )}
            {product.discount_percent > 0 && (
              <span className="wm-pd-badge-off">{product.discount_percent}% OFF</span>
            )}
            <span style={{ fontSize: 12.5, fontWeight: 700, color: outOfStock ? '#dc2626' : '#15803d', marginLeft: 'auto' }}>
              {outOfStock ? 'Out of Stock' : `In Stock (${stockCount})`}
            </span>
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
              <span className="wm-opt-label">Size:</span>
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
              <span className="wm-opt-label">{attr.name}:</span>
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
            <div className="wm-qty-stepper">
              <button type="button" onClick={() => setQty((q) => Math.max(product.min_qty || 1, q - 1))}>-</button>
              <span>{qty}</span>
              <button type="button" onClick={() => setQty((q) => Math.min(99, q + 1))}>+</button>
            </div>
          </div>

          {/* Tight balanced Add to cart + Buy Now CTA */}
          <div className="wm-pd-cta-row">
            <button
              type="button"
              disabled={submitting || outOfStock}
              className="wm-btn wm-btn-outline"
              onClick={() => submitCart(false)}
            >
              <ShoppingBag size={17} />
              <span>Add to cart</span>
            </button>
            <button
              type="button"
              disabled={submitting || outOfStock}
              className="wm-btn wm-btn-primary"
              onClick={() => submitCart(true)}
            >
              <ShoppingCart size={17} />
              <span>Buy Now</span>
            </button>
          </div>

          <div className="wm-guarantee-box">
            <div style={{ fontWeight: 700, marginBottom: 6 }}>Easy Returns & Exchange</div>
            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 6, color: '#4b5563' }}>
              <span style={{ display: 'inline-flex', alignItems: 'center', gap: 5 }}>
                <CheckCircle2 size={14} color="#15803d" /> Support within 7 days
              </span>
              <span style={{ display: 'inline-flex', alignItems: 'center', gap: 5 }}>
                <CheckCircle2 size={14} color="#15803d" /> Easy return policy
              </span>
              <span style={{ display: 'inline-flex', alignItems: 'center', gap: 5 }}>
                <CheckCircle2 size={14} color="#15803d" /> Cash on delivery available
              </span>
            </div>
          </div>

          {/* Strictly ONLY Facebook, Messenger, WhatsApp share buttons */}
          <div className="wm-share-row">
            <span style={{ fontSize: 13.5, color: 'var(--wm-muted)', fontWeight: 600 }}>Share:</span>
            <a
              href={`https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(shareUrl)}`}
              target="_blank"
              rel="noreferrer"
              className="wm-share-btn wm-share-fb"
              aria-label="Share on Facebook"
              title="Facebook"
            >
              <Facebook size={17} />
            </a>
            <a
              href={`https://www.facebook.com/dialog/send?link=${encodeURIComponent(shareUrl)}&app_id=966242223397117&redirect_uri=${encodeURIComponent(shareUrl)}`}
              target="_blank"
              rel="noreferrer"
              className="wm-share-btn wm-share-msg"
              aria-label="Share on Messenger"
              title="Messenger"
            >
              <Send size={16} />
            </a>
            <a
              href={`https://wa.me/?text=${encodeURIComponent(`${product.name} - ${shareUrl}`)}`}
              target="_blank"
              rel="noreferrer"
              className="wm-share-btn wm-share-wa"
              aria-label="Share on WhatsApp"
              title="WhatsApp"
            >
              <MessageCircle size={17} />
            </a>
          </div>
        </div>
      </div>

      {/* Product Description ONLY (Reviews tab intentionally hidden) */}
      <section
        style={{
          background: '#fff',
          border: '1px solid var(--wm-border)',
          borderRadius: 16,
          padding: 20,
          marginBottom: 28,
        }}
      >
        <div
          style={{
            borderBottom: '1px solid var(--wm-border)',
            paddingBottom: 10,
            marginBottom: 14,
            fontWeight: 800,
            color: 'var(--wm-purple)',
            fontSize: 16,
          }}
        >
          Description
        </div>
        <div
          style={{ fontSize: 14.5, lineHeight: 1.75, color: '#374151', overflowX: 'auto' }}
          dangerouslySetInnerHTML={{ __html: product.description || '<p>No description available.</p>' }}
        />
      </section>

      {data.related_products?.length > 0 && (
        <section className="wm-section">
          <div className="wm-section-head">
            <h2 className="wm-section-title">Related Products</h2>
          </div>
          <div className="wm-prod-grid">
            {data.related_products.map((p) => (
              <ProductCard key={p.id} product={p} />
            ))}
          </div>
        </section>
      )}
    </div>
  );
}
