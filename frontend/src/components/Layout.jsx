import React, { useEffect, useRef, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import {
  ChevronDown,
  Facebook,
  Grid,
  Heart,
  Home,
  Instagram,
  Menu,
  MessageCircle,
  PackageCheck,
  Search,
  ShoppingBag,
  ShoppingCart,
  User,
  X,
} from 'lucide-react';
import { useStore } from '../context/StoreContext';
import { secureApi } from '../lib/secureApi';
import QuickOptionModal from './QuickOptionModal';
import CheckoutDrawer from './CheckoutDrawer';

function formatWhatsAppHref(raw) {
  if (!raw) return 'https://wa.me/';
  if (/^https?:\/\//i.test(raw)) return raw;
  const digits = String(raw).replace(/[^0-9]/g, '');
  if (!digits) return 'https://wa.me/';
  return `https://wa.me/${digits.startsWith('0') ? '88' + digits : digits}`;
}

export default function Layout({ children, hideChrome = false }) {
  const {
    bootstrap,
    cart,
    user,
    wishlistIds,
    setCheckoutOpen,
    toast,
    notify,
    formatPrice,
  } = useStore();

  const navigate = useNavigate();
  const [annDismissed, setAnnDismissed] = useState(() => {
    try {
      return sessionStorage.getItem('wm_ann_dismissed') === '1';
    } catch {
      return false;
    }
  });
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
  const [catDropdownOpen, setCatDropdownOpen] = useState(false);
  const [keyword, setKeyword] = useState('');
  const [suggestions, setSuggestions] = useState(null);
  const [newsEmail, setNewsEmail] = useState('');
  const [newsBusy, setNewsBusy] = useState(false);
  const searchBoxRef = useRef(null);

  useEffect(() => {
    const onDocClick = (e) => {
      if (searchBoxRef.current && !searchBoxRef.current.contains(e.target)) {
        setSuggestions(null);
      }
    };
    document.addEventListener('mousedown', onDocClick);
    return () => document.removeEventListener('mousedown', onDocClick);
  }, []);

  useEffect(() => {
    const q = keyword.trim();
    if (q.length < 2) {
      setSuggestions(null);
      return;
    }
    const timer = setTimeout(async () => {
      try {
        const res = await secureApi.get(`/search-suggest?q=${encodeURIComponent(q)}`, 15000);
        setSuggestions(res);
      } catch {
        setSuggestions(null);
      }
    }, 220);
    return () => clearTimeout(timer);
  }, [keyword]);

  const dismissAnnouncement = () => {
    setAnnDismissed(true);
    try {
      sessionStorage.setItem('wm_ann_dismissed', '1');
    } catch {
      // ignore storage errors
    }
  };

  const onSearchSubmit = (e) => {
    e.preventDefault();
    const q = keyword.trim();
    setSuggestions(null);
    navigate(q ? `/search?keyword=${encodeURIComponent(q)}` : '/search');
  };

  const handleNewsletter = async (e) => {
    e.preventDefault();
    if (!newsEmail.trim()) return;
    setNewsBusy(true);
    try {
      const res = await secureApi.post('/newsletter', { email: newsEmail.trim() });
      notify(res.message || 'Subscribed successfully');
      setNewsEmail('');
    } catch (err) {
      notify(err.message || 'Unable to subscribe', 'error');
    } finally {
      setNewsBusy(false);
    }
  };

  if (hideChrome) {
    return (
      <>
        {children}
        {toast && <div className="wm-toast">{toast.message}</div>}
      </>
    );
  }

  const site = bootstrap?.site || {};
  const social = bootstrap?.social || {};
  const announcement = bootstrap?.announcement;
  const navLinks = bootstrap?.nav_links || [];
  const categories = bootstrap?.categories || [];
  const pages = bootstrap?.footer?.pages || [];
  const widgetLinks = bootstrap?.footer?.widget_one_links || [];
  const paymentImages = bootstrap?.footer?.payment_images || [];

  return (
    <div className="wm-shell">
      {/* Dismissible Announcement Bar */}
      {!annDismissed && announcement?.enabled && announcement?.text && (
        <div className="wm-announcement">
          <div className="wm-announcement-inner">
            <span>{announcement.text}</span>
            <button
              type="button"
              className="wm-announcement-close"
              onClick={dismissAnnouncement}
              aria-label="Close announcement"
            >
              <X size={15} />
            </button>
          </div>
        </div>
      )}

      {/* Main Sticky Header */}
      <header className="wm-header">
        <div className="wm-header-main">
          <button
            type="button"
            className="wm-hamburger"
            onClick={() => setMobileMenuOpen(true)}
            aria-label="Open menu"
          >
            <Menu size={20} />
          </button>

          <Link to="/" className="wm-logo">
            {site.header_logo ? (
              <img src={site.header_logo} alt={site.name || 'WISEMAN'} />
            ) : (
              <span className="wm-logo-text">{site.name || 'WISEMAN'}</span>
            )}
          </Link>

          <div className="wm-search-wrap" ref={searchBoxRef}>
            <form className="wm-search-box" onSubmit={onSearchSubmit}>
              <input
                type="text"
                className="wm-search-input"
                placeholder="Search menswear, panjabi, shirts, polos..."
                value={keyword}
                onChange={(e) => setKeyword(e.target.value)}
              />
              <button type="submit" className="wm-search-btn" aria-label="Search">
                <Search size={16} />
              </button>
            </form>

            {suggestions && ((suggestions.products?.length || 0) > 0 || (suggestions.categories?.length || 0) > 0) && (
              <div className="wm-suggest-dropdown">
                {suggestions.categories?.map((cat) => (
                  <Link
                    key={`cat-${cat.id}`}
                    to={`/category/${cat.slug}`}
                    className="wm-suggest-item"
                    onClick={() => setSuggestions(null)}
                  >
                    <Grid size={15} color="#6c3baa" />
                    <span style={{ fontSize: 13, fontWeight: 600 }}>Category: {cat.name}</span>
                  </Link>
                ))}
                {suggestions.products?.map((p) => (
                  <Link
                    key={`prod-${p.id}`}
                    to={`/product/${p.slug}`}
                    className="wm-suggest-item"
                    onClick={() => setSuggestions(null)}
                  >
                    <img src={p.thumbnail} alt={p.name} className="wm-suggest-thumb" />
                    <div style={{ flex: 1, minWidth: 0 }}>
                      <div style={{ fontSize: 13.5, fontWeight: 600, whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' }}>
                        {p.name}
                      </div>
                      <div style={{ fontSize: 12.5, fontWeight: 700, color: '#2b124c' }}>
                        {formatPrice(p.discounted_price)}
                      </div>
                    </div>
                  </Link>
                ))}
              </div>
            )}
          </div>

          <div className="wm-header-actions">
            <Link to="/track-your-order" className="wm-icon-btn wm-desktop-only" title="Track Order">
              <PackageCheck size={17} />
              <span>Track Order</span>
            </Link>

            <Link to="/wishlists" className="wm-icon-btn wm-desktop-only" title="Wishlist">
              <Heart size={17} />
              <span className="wm-badge-pill">{wishlistIds.length}</span>
            </Link>

            <button
              type="button"
              className="wm-icon-btn wm-desktop-only"
              onClick={() => setCheckoutOpen(true)}
              title="Shopping Cart"
            >
              <ShoppingBag size={17} />
              <span>Cart</span>
              <span className="wm-badge-pill">{cart.count || 0}</span>
            </button>

            <Link
              to={user ? '/dashboard' : '/login'}
              className="wm-icon-btn wm-desktop-only"
            >
              <User size={17} />
              <span>{user ? user.name.split(' ')[0] : 'Account'}</span>
            </Link>
          </div>
        </div>

        {/* Desktop Nav Bar */}
        <div className="wm-nav-bar">
          <div className="wm-nav-inner" style={{ position: 'relative' }}>
            <button
              type="button"
              className="wm-cat-trigger"
              onClick={() => setCatDropdownOpen((v) => !v)}
            >
              <Grid size={15} />
              <span>Categories</span>
              <ChevronDown size={15} />
            </button>

            {navLinks.map((lnk, i) => (
              <Link key={i} to={lnk.url} className="wm-nav-link">
                {lnk.label}
              </Link>
            ))}
          </div>

          {catDropdownOpen && (
            <div
              className="wm-container"
              style={{ position: 'relative', zIndex: 70 }}
              onMouseLeave={() => setCatDropdownOpen(false)}
            >
              <div
                style={{
                  position: 'absolute',
                  left: 16,
                  top: 0,
                  width: 320,
                  background: '#fff',
                  border: '1px solid var(--wm-border)',
                  borderRadius: '0 0 14px 14px',
                  boxShadow: '0 16px 36px rgba(0,0,0,0.12)',
                  maxHeight: 420,
                  overflowY: 'auto',
                  padding: '8px 0',
                }}
              >
                {categories.map((cat) => (
                  <Link
                    key={cat.id}
                    to={`/category/${cat.slug}`}
                    onClick={() => setCatDropdownOpen(false)}
                    style={{
                      display: 'flex',
                      alignItems: 'center',
                      gap: 10,
                      padding: '9px 16px',
                      fontSize: 13.5,
                      fontWeight: 600,
                      borderBottom: '1px solid #f7f4fb',
                    }}
                  >
                    {cat.icon && (
                      <img src={cat.icon} alt="" style={{ width: 22, height: 22, objectFit: 'contain' }} />
                    )}
                    <span>{cat.name}</span>
                  </Link>
                ))}
              </div>
            </div>
          )}
        </div>
      </header>

      {/* Main Storefront Content */}
      <main>{children}</main>

      {/* Luxury Footer */}
      <footer className="wm-footer">
        <div className="wm-footer-grid">
          <div>
            {site.footer_logo ? (
              <img src={site.footer_logo} alt={site.name || 'WISEMAN'} style={{ height: 42, objectFit: 'contain' }} />
            ) : (
              <div className="wm-logo-text">{site.name || 'WISEMAN'}</div>
            )}
            <div className="wm-footer-motto">{site.motto || 'Crafted for the Wise.'}</div>
            <p style={{ fontSize: 13.5, lineHeight: 1.65, color: '#453959', margin: '6px 0 14px' }}>
              {site.about}
            </p>
            <div style={{ display: 'flex', alignItems: 'center', gap: 12, flexWrap: 'wrap' }}>
              <span style={{ fontWeight: 700, fontSize: 14 }}>Get in touch:</span>
              {/* Strictly ONLY Facebook, Instagram, and WhatsApp */}
              <div className="wm-footer-social" style={{ marginTop: 0 }}>
                <a
                  href={social.facebook || 'https://facebook.com'}
                  target="_blank"
                  rel="noreferrer"
                  aria-label="Facebook"
                >
                  <Facebook size={17} />
                </a>
                <a
                  href={social.instagram || 'https://instagram.com'}
                  target="_blank"
                  rel="noreferrer"
                  aria-label="Instagram"
                >
                  <Instagram size={17} />
                </a>
                <a
                  href={formatWhatsAppHref(social.whatsapp)}
                  target="_blank"
                  rel="noreferrer"
                  aria-label="WhatsApp"
                >
                  <MessageCircle size={17} />
                </a>
              </div>
            </div>
          </div>

          <div>
            <h4 style={{ margin: '0 0 12px', fontSize: 15, fontWeight: 800 }}>
              {bootstrap?.footer?.widget_one_title || 'Quick Links'}
            </h4>
            <div style={{ display: 'flex', flexDirection: 'column', gap: 8, fontSize: 13.5 }}>
              <Link to="/search">All Products</Link>
              <Link to="/categories">All Categories</Link>
              <Link to="/flash-deals">Flash Deals</Link>
              <Link to="/track-your-order">Track Order</Link>
              {widgetLinks.map((item, idx) => (
                <Link key={idx} to={item.url}>
                  {item.label}
                </Link>
              ))}
            </div>
          </div>

          <div>
            <h4 style={{ margin: '0 0 12px', fontSize: 15, fontWeight: 800 }}>Policies</h4>
            <div style={{ display: 'flex', flexDirection: 'column', gap: 8, fontSize: 13.5 }}>
              {pages.map((p) => (
                <Link key={p.slug} to={`/${p.slug}`}>
                  {p.title}
                </Link>
              ))}
            </div>
          </div>

          <div>
            <h4 style={{ margin: '0 0 12px', fontSize: 15, fontWeight: 800 }}>Contact & Updates</h4>
            {site.phone && <div style={{ fontSize: 13.5, marginBottom: 4 }}>Phone: {site.phone}</div>}
            {site.email && <div style={{ fontSize: 13.5, marginBottom: 4 }}>Email: {site.email}</div>}
            {site.address && <div style={{ fontSize: 13, color: '#453959', marginBottom: 10 }}>{site.address}</div>}

            <form onSubmit={handleNewsletter} style={{ display: 'flex', gap: 6, marginBottom: 14 }}>
              <input
                type="email"
                required
                placeholder="Your email address"
                value={newsEmail}
                onChange={(e) => setNewsEmail(e.target.value)}
                style={{
                  flex: 1,
                  padding: '8px 10px',
                  borderRadius: 8,
                  border: '1px solid #d5cce5',
                  fontSize: 13,
                  minWidth: 0,
                }}
              />
              <button type="submit" disabled={newsBusy} className="wm-btn wm-btn-dark" style={{ padding: '8px 12px' }}>
                Join
              </button>
            </form>

            <div style={{ fontSize: 12, fontWeight: 800, letterSpacing: '0.08em' }}>WE ACCEPT</div>
            <div className="wm-pay-badges">
              {paymentImages.length > 0 ? (
                paymentImages.map((imgUrl, idx) => (
                  <img
                    key={idx}
                    src={imgUrl}
                    alt="Accepted Payment Method"
                    style={{ height: 28, width: 'auto', borderRadius: 4, background: '#fff', padding: 2 }}
                  />
                ))
              ) : (
                <>
                  <span className="wm-pay-badge" style={{ color: '#e2136e' }}>bKash</span>
                  <span className="wm-pay-badge" style={{ color: '#f26522' }}>Nagad</span>
                  <span className="wm-pay-badge" style={{ color: '#8c3494' }}>Rocket</span>
                  <span className="wm-pay-badge" style={{ color: '#006a4e' }}>DBBL Nexus</span>
                  <span className="wm-pay-badge" style={{ color: '#1a1f71' }}>VISA</span>
                  <span className="wm-pay-badge" style={{ color: '#eb001b' }}>MasterCard</span>
                </>
              )}
            </div>
          </div>
        </div>

        <div className="wm-footer-bottom">
          <div className="wm-footer-bottom-inner">
            <span>All Rights Reserved By WISEMAN</span>
            <span>
              Website Designed By:{' '}
              <a
                href="https://tomalkrishna.com"
                target="_blank"
                rel="noreferrer"
                className="wm-dev-link"
              >
                {site.developer || 'Tomal Krishna Howlader'}
              </a>
            </span>
          </div>
        </div>
      </footer>

      {/* Mobile Slide-Out Drawer */}
      {mobileMenuOpen && (
        <div className="wm-modal-backdrop" onClick={() => setMobileMenuOpen(false)}>
          <div
            className="wm-drawer-card"
            style={{ right: 'auto', left: 0, maxWidth: 320 }}
            onClick={(e) => e.stopPropagation()}
          >
            <div style={{ padding: 16, borderBottom: '1px solid var(--wm-border)', display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
              <strong style={{ fontSize: 16, color: 'var(--wm-purple)' }}>{site.name || 'WISEMAN'}</strong>
              <button
                type="button"
                onClick={() => setMobileMenuOpen(false)}
                style={{ border: 0, background: 'none', cursor: 'pointer' }}
              >
                <X size={20} />
              </button>
            </div>
            <div style={{ flex: 1, overflowY: 'auto', padding: 12, display: 'flex', flexDirection: 'column', gap: 6 }}>
              {navLinks.map((lnk, idx) => (
                <Link
                  key={idx}
                  to={lnk.url}
                  onClick={() => setMobileMenuOpen(false)}
                  style={{ padding: '10px 12px', borderRadius: 10, fontWeight: 600, background: '#faf8fc' }}
                >
                  {lnk.label}
                </Link>
              ))}
              <div style={{ marginTop: 10, fontSize: 12, fontWeight: 800, color: 'var(--wm-muted)', paddingLeft: 8 }}>
                CATEGORIES
              </div>
              {categories.map((cat) => (
                <Link
                  key={cat.id}
                  to={`/category/${cat.slug}`}
                  onClick={() => setMobileMenuOpen(false)}
                  style={{ padding: '9px 12px', borderBottom: '1px solid #f4f1f8', fontSize: 14, fontWeight: 600 }}
                >
                  {cat.name}
                </Link>
              ))}
            </div>
          </div>
        </div>
      )}

      {/* Floating WhatsApp Widget */}
      <a
        href={formatWhatsAppHref(social.whatsapp)}
        target="_blank"
        rel="noreferrer"
        className="wm-float-wa"
        aria-label="Chat on WhatsApp"
      >
        <MessageCircle size={24} />
      </a>

      {/* Mobile Bottom Nav (overflow: visible preserves round Cart icon) */}
      <nav className="wm-mobile-nav">
        <div className="wm-mobile-nav-grid">
          <Link to="/" className="wm-mobile-nav-item">
            <Home size={19} />
            <span>Home</span>
          </Link>
          <Link to="/categories" className="wm-mobile-nav-item">
            <Grid size={19} />
            <span>Categories</span>
          </Link>
          <button type="button" onClick={() => setCheckoutOpen(true)} className="wm-mobile-nav-item">
            <div className="wm-mobile-cart-circle">
              <ShoppingCart size={20} />
            </div>
            <span style={{ color: 'var(--wm-teal)', fontWeight: 700 }}>Cart ({cart.count || 0})</span>
          </button>
          <Link to="/wishlists" className="wm-mobile-nav-item">
            <Heart size={19} />
            <span>Saved ({wishlistIds.length})</span>
          </Link>
          <Link to={user ? '/dashboard' : '/login'} className="wm-mobile-nav-item">
            <User size={19} />
            <span>Account</span>
          </Link>
        </div>
      </nav>

      <QuickOptionModal />
      <CheckoutDrawer />
      {toast && <div className="wm-toast">{toast.message}</div>}
    </div>
  );
}
