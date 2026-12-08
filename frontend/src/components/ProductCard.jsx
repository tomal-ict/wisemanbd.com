import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import { Heart, ShoppingBag, Zap } from 'lucide-react';
import { useStore } from '../context/StoreContext';

export default function ProductCard({ product }) {
  const { formatPrice, wishlistIds, toggleWishlist, addToCart, setQuickModalProduct, notify } = useStore();
  const [busy, setBusy] = useState(false);

  const isSaved = wishlistIds.includes(product.id);
  const outOfStock = (product.stock ?? 0) <= 0;

  const handleAction = async (buyNow) => {
    if (outOfStock) {
      notify('This product is currently out of stock', 'warning');
      return;
    }
    if (product.has_variants) {
      setQuickModalProduct({ slug: product.slug, buyNow });
      return;
    }
    setBusy(true);
    try {
      await addToCart(
        { id: product.id, quantity: 1, buy_now: buyNow ? 1 : 0 },
        { openCheckout: buyNow }
      );
    } catch (err) {
      notify(err.message || 'Unable to add item', 'error');
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="wm-card">
      <Link to={`/product/${product.slug}`} className="wm-card-media">
        <img src={product.thumbnail} alt={product.name} loading="lazy" />
        {product.discount_percent > 0 && (
          <span className="wm-discount-tag">{product.discount_percent}% OFF</span>
        )}
      </Link>

      <button
        type="button"
        className={`wm-wish-btn ${isSaved ? 'saved' : ''}`}
        onClick={() => toggleWishlist(product.id)}
        aria-label="Toggle wishlist"
      >
        <Heart size={16} fill={isSaved ? 'currentColor' : 'none'} />
      </button>

      <div className="wm-card-body">
        <Link to={`/product/${product.slug}`} className="wm-card-title">
          {product.name}
        </Link>

        <div className="wm-price-row">
          <span className="wm-price-now">{formatPrice(product.discounted_price)}</span>
          {product.base_price > product.discounted_price && (
            <span className="wm-price-old">{formatPrice(product.base_price)}</span>
          )}
        </div>

        <div className="wm-card-actions">
          <button
            type="button"
            disabled={busy || outOfStock}
            className="wm-btn wm-btn-outline"
            style={{ padding: '7px 8px', fontSize: 12.5 }}
            onClick={() => handleAction(false)}
          >
            <ShoppingBag size={14} />
            <span>Add</span>
          </button>
          <button
            type="button"
            disabled={busy || outOfStock}
            className="wm-btn wm-btn-primary"
            style={{ padding: '7px 8px', fontSize: 12.5 }}
            onClick={() => handleAction(true)}
          >
            <Zap size={14} />
            <span>{outOfStock ? 'Sold Out' : 'Buy Now'}</span>
          </button>
        </div>
      </div>
    </div>
  );
}
