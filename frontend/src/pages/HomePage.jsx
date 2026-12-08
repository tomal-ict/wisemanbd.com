import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { ChevronLeft, ChevronRight, Flame } from 'lucide-react';
import { secureApi } from '../lib/secureApi';
import ProductCard from '../components/ProductCard';

function ProductSection({ title, products, viewAllLink }) {
  if (!products || products.length === 0) return null;
  return (
    <section className="wm-section">
      <div className="wm-section-head">
        <h2 className="wm-section-title">{title}</h2>
        {viewAllLink && (
          <Link to={viewAllLink} className="wm-view-all">
            View All
          </Link>
        )}
      </div>
      <div className="wm-prod-grid">
        {products.map((p) => (
          <ProductCard key={p.id} product={p} />
        ))}
      </div>
    </section>
  );
}

function CountdownTimer({ endUnix }) {
  const [left, setLeft] = useState(() => Math.max(0, endUnix - Math.floor(Date.now() / 1000)));
  useEffect(() => {
    const id = setInterval(() => {
      setLeft(Math.max(0, endUnix - Math.floor(Date.now() / 1000)));
    }, 1000);
    return () => clearInterval(id);
  }, [endUnix]);

  const d = Math.floor(left / 86400);
  const h = Math.floor((left % 86400) / 3600);
  const m = Math.floor((left % 3600) / 60);
  const s = left % 60;
  const pad = (n) => String(n).padStart(2, '0');

  return (
    <div style={{ display: 'flex', gap: 6, alignItems: 'center' }}>
      {[
        { label: 'D', v: pad(d) },
        { label: 'H', v: pad(h) },
        { label: 'M', v: pad(m) },
        { label: 'S', v: pad(s) },
      ].map((x) => (
        <span
          key={x.label}
          style={{
            background: '#dc2626',
            color: '#fff',
            fontWeight: 800,
            fontSize: 13,
            padding: '5px 9px',
            borderRadius: 8,
          }}
        >
          {x.v}
          {x.label}
        </span>
      ))}
    </div>
  );
}

export default function HomePage() {
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [slide, setSlide] = useState(0);

  useEffect(() => {
    let active = true;
    secureApi
      .get('/home', 30000)
      .then((res) => active && setData(res))
      .finally(() => active && setLoading(false));
    return () => {
      active = false;
    };
  }, []);

  const sliders = data?.sliders || [];
  useEffect(() => {
    if (sliders.length <= 1) return;
    const t = setInterval(() => setSlide((s) => (s + 1) % sliders.length), 5000);
    return () => clearInterval(t);
  }, [sliders.length]);

  if (loading) {
    return (
      <div className="wm-container" style={{ paddingTop: 18 }}>
        <div className="wm-skeleton" style={{ height: 340, marginBottom: 24 }} />
        <div className="wm-prod-grid">
          {[1, 2, 3, 4].map((n) => (
            <div key={n} className="wm-skeleton" style={{ height: 310 }} />
          ))}
        </div>
      </div>
    );
  }

  return (
    <div className="wm-container">
      {/* Hero Slider */}
      {sliders.length > 0 && (
        <div className="wm-hero">
          <Link to={sliders[slide]?.link || '/search'} className="wm-hero-slide">
            <img src={sliders[slide]?.image} alt={`Slide ${slide + 1}`} />
          </Link>
          {sliders.length > 1 && (
            <>
              <button
                type="button"
                className="wm-slider-arrow prev"
                onClick={() => setSlide((s) => (s - 1 + sliders.length) % sliders.length)}
                aria-label="Previous slide"
              >
                <ChevronLeft size={20} />
              </button>
              <button
                type="button"
                className="wm-slider-arrow next"
                onClick={() => setSlide((s) => (s + 1) % sliders.length)}
                aria-label="Next slide"
              >
                <ChevronRight size={20} />
              </button>
              <div className="wm-slider-dots">
                {sliders.map((_, idx) => (
                  <button
                    key={idx}
                    type="button"
                    className={`wm-slider-dot ${idx === slide ? 'active' : ''}`}
                    onClick={() => setSlide(idx)}
                    aria-label={`Slide ${idx + 1}`}
                  />
                ))}
              </div>
            </>
          )}
        </div>
      )}

      {/* Featured Categories */}
      {data?.featured_categories?.length > 0 && (
        <section className="wm-section">
          <div className="wm-section-head">
            <h2 className="wm-section-title">Shop by Category</h2>
            <Link to="/categories" className="wm-view-all">
              All Categories
            </Link>
          </div>
          <div className="wm-cat-strip">
            {data.featured_categories.map((cat) => (
              <Link key={cat.id} to={`/category/${cat.slug}`} className="wm-cat-tile">
                <img src={cat.banner || cat.icon} alt={cat.name} loading="lazy" />
                <div className="wm-cat-tile-title">{cat.name}</div>
              </Link>
            ))}
          </div>
        </section>
      )}

      {/* Flash Deal */}
      {data?.flash_deal && (
        <section
          className="wm-section"
          style={{
            background: '#fff',
            border: '1px solid var(--wm-border)',
            borderRadius: 18,
            padding: 18,
          }}
        >
          <div className="wm-section-head" style={{ flexWrap: 'wrap' }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: 10 }}>
              <Flame color="#dc2626" />
              <h2 className="wm-section-title" style={{ margin: 0 }}>{data.flash_deal.title}</h2>
            </div>
            <CountdownTimer endUnix={data.flash_deal.end_date} />
            <Link to={`/flash-deal/${data.flash_deal.slug}`} className="wm-view-all">
              View All
            </Link>
          </div>
          <div className="wm-prod-grid">
            {data.flash_deal.products.slice(0, 4).map((p) => (
              <ProductCard key={p.id} product={p} />
            ))}
          </div>
        </section>
      )}

      {/* Banner Set 1 */}
      {data?.banner1?.length > 0 && (
        <section className="wm-section">
          <div className="wm-banner-grid">
            {data.banner1.map((b, i) => (
              <Link key={i} to={b.link || '/search'} className="wm-banner-card">
                <img src={b.image} alt={`Offer ${i + 1}`} loading="lazy" />
              </Link>
            ))}
          </div>
        </section>
      )}

      <ProductSection title="Featured Collection" products={data?.featured_products} viewAllLink="/search?sort_by=newest" />
      <ProductSection title="Best Selling" products={data?.best_selling} viewAllLink="/search?sort_by=popular" />

      {/* Banner Set 2 */}
      {data?.banner2?.length > 0 && (
        <section className="wm-section">
          <div className="wm-banner-grid">
            {data.banner2.map((b, i) => (
              <Link key={i} to={b.link || '/search'} className="wm-banner-card">
                <img src={b.image} alt={`Highlight ${i + 1}`} loading="lazy" />
              </Link>
            ))}
          </div>
        </section>
      )}

      {/* Home Category Rows */}
      {data?.home_categories?.map((catRow) => (
        <ProductSection
          key={catRow.id}
          title={catRow.name}
          products={catRow.products}
          viewAllLink={`/category/${catRow.slug}`}
        />
      ))}

      <ProductSection title="New Arrivals" products={data?.new_arrivals} viewAllLink="/search?sort_by=newest" />

      {/* Brands */}
      {data?.brands?.length > 0 && (
        <section className="wm-section">
          <div className="wm-section-head">
            <h2 className="wm-section-title">Featured Brands</h2>
            <Link to="/brands" className="wm-view-all">
              All Brands
            </Link>
          </div>
          <div className="wm-cat-strip">
            {data.brands.map((b) => (
              <Link
                key={b.id}
                to={`/brand/${b.slug}`}
                className="wm-cat-tile"
                style={{ padding: 14, display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center', gap: 8 }}
              >
                <img src={b.logo} alt={b.name} style={{ height: 54, width: 'auto', objectFit: 'contain' }} loading="lazy" />
                <div style={{ fontSize: 13, fontWeight: 700 }}>{b.name}</div>
              </Link>
            ))}
          </div>
        </section>
      )}
    </div>
  );
}
