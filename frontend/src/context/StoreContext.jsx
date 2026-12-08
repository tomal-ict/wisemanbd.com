import React, { createContext, useCallback, useContext, useEffect, useState } from 'react';
import { secureApi } from '../lib/secureApi';

const StoreContext = createContext(null);

export function StoreProvider({ children }) {
  const [bootstrap, setBootstrap] = useState(null);
  const [bootLoading, setBootLoading] = useState(true);
  const [cart, setCart] = useState({ items: [], count: 0, subtotal: 0, discount: 0, coupon_code: null, total: 0 });
  const [user, setUser] = useState(null);
  const [wishlistIds, setWishlistIds] = useState([]);
  const [checkoutOpen, setCheckoutOpen] = useState(false);
  const [buyNowCartId, setBuyNowCartId] = useState(null);
  const [quickModalProduct, setQuickModalProduct] = useState(null);
  const [toast, setToast] = useState(null);

  const notify = useCallback((message, type = 'success') => {
    setToast({ id: Date.now(), message, type });
    setTimeout(() => {
      setToast((prev) => (prev && Date.now() - prev.id >= 3300 ? null : prev));
    }, 3500);
  }, []);

  const refreshBootstrap = useCallback(async () => {
    try {
      const data = await secureApi.get('/bootstrap');
      if (data?.success) {
        setBootstrap(data);
        if (data.cart) setCart(data.cart);
        setUser(data.user || null);
        setWishlistIds(Array.isArray(data.wishlist_ids) ? data.wishlist_ids : []);
      }
    } catch (e) {
      console.error('Bootstrap error:', e);
    } finally {
      setBootLoading(false);
    }
  }, []);

  useEffect(() => {
    refreshBootstrap();
  }, [refreshBootstrap]);

  const formatPrice = useCallback((amount) => {
    const num = Number(amount || 0);
    const cur = bootstrap?.currency || { symbol: '৳', symbol_format: 1, no_of_decimals: 0 };
    const formatted = num.toLocaleString('en-US', {
      minimumFractionDigits: cur.no_of_decimals || 0,
      maximumFractionDigits: cur.no_of_decimals || 0,
    });
    const sym = cur.symbol || '৳';
    if (String(cur.symbol_format) === '2') return `${formatted}${sym}`;
    if (String(cur.symbol_format) === '3') return `${sym} ${formatted}`;
    if (String(cur.symbol_format) === '4') return `${formatted} ${sym}`;
    return `${sym}${formatted}`;
  }, [bootstrap]);

  const addToCart = useCallback(async (payload, { openCheckout = false } = {}) => {
    const res = await secureApi.post('/cart/add', payload);
    if (res?.cart) setCart(res.cart);
    if (res?.buy_now_cart_id) {
      setBuyNowCartId(res.buy_now_cart_id);
    } else if (!payload?.buy_now) {
      setBuyNowCartId(null);
    }
    if (openCheckout) {
      setCheckoutOpen(true);
    } else {
      notify('Added to cart successfully');
    }
    return res;
  }, [notify]);

  const updateCartQty = useCallback(async (cartId, qty) => {
    const res = await secureApi.post('/cart/update', { cardid: cartId, qty });
    if (res?.cart) setCart(res.cart);
    return res;
  }, []);

  const removeCartItem = useCallback(async (cartId) => {
    const res = await secureApi.post('/cart/remove', { id: cartId });
    if (res?.cart) setCart(res.cart);
    if (buyNowCartId === cartId) setBuyNowCartId(null);
    return res;
  }, [buyNowCartId]);

  const applyCoupon = useCallback(async (code) => {
    const res = await secureApi.post('/coupon/apply', { code });
    if (res?.cart) setCart(res.cart);
    notify(res?.message || 'Coupon applied');
    return res;
  }, [notify]);

  const removeCoupon = useCallback(async () => {
    const res = await secureApi.post('/coupon/remove', {});
    if (res?.cart) setCart(res.cart);
    notify('Coupon removed', 'info');
    return res;
  }, [notify]);

  const toggleWishlist = useCallback(async (productId) => {
    try {
      const res = await secureApi.post('/wishlist/toggle', { product_id: productId });
      if (Array.isArray(res?.wishlist_ids)) setWishlistIds(res.wishlist_ids);
      notify(res?.saved ? 'Saved to wishlist' : 'Removed from wishlist', 'info');
    } catch (err) {
      if (err?.status === 401) {
        notify('Please sign in to save items to wishlist', 'warning');
      } else {
        notify(err.message || 'Unable to update wishlist', 'error');
      }
    }
  }, [notify]);

  const logout = useCallback(async () => {
    await secureApi.post('/auth/logout', {});
    setUser(null);
    setWishlistIds([]);
    await refreshBootstrap();
    notify('Logged out successfully', 'info');
  }, [refreshBootstrap, notify]);

  return (
    <StoreContext.Provider
      value={{
        bootstrap,
        bootLoading,
        cart,
        setCart,
        user,
        setUser,
        wishlistIds,
        checkoutOpen,
        setCheckoutOpen,
        buyNowCartId,
        setBuyNowCartId,
        quickModalProduct,
        setQuickModalProduct,
        toast,
        notify,
        formatPrice,
        refreshBootstrap,
        addToCart,
        updateCartQty,
        removeCartItem,
        applyCoupon,
        removeCoupon,
        toggleWishlist,
        logout,
      }}
    >
      {children}
    </StoreContext.Provider>
  );
}

export function useStore() {
  const ctx = useContext(StoreContext);
  if (!ctx) throw new Error('useStore must be used inside StoreProvider');
  return ctx;
}
