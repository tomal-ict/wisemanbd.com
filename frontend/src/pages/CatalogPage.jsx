import React, { useEffect, useState } from 'react';
import { useParams, useSearchParams } from 'react-router-dom';
import { secureApi } from '../lib/secureApi';
import ProductCard from '../components/ProductCard';

export default function CatalogPage() {
  const { slug } = useParams();
  const [searchParams, setSearchParams] = useSearchParams();
  const path = typeof window !== 'undefined' ? window.location.pathname : '';
  const isCategory = path.includes('/category/');
  const isBrand = path.includes('/brand/');

  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);

  const keyword = searchParams.get('keyword') || searchParams.get('q') || '';
  const sortBy = searchParams.get('sort_by') || 'newest';
  const page = Number(searchParams.get('page') || 1);

  useEffect(() => {
    let active = true;
    setLoading(true);
    const qs = new URLSearchParams();
    if (isCategory && slug) qs.set('category_slug', slug);
    if (isBrand && slug) qs.set('brand_slug', slug);
    if (keyword) qs.set('keyword', keyword);
    if (sortBy) qs.set('sort_by', sortBy);
    qs.set('page', String(page));

    secureApi
      .get(`/catalog?${qs.toString()}`, 15000)
      .then((res) => active && setData(res))
      .finally(() => active && setLoading(false));

    return () => {
      active = false;
    };
  }, [slug, isCategory, isBrand, keyword, sortBy, page]);

  const title =
    data?.category?.name ||
    data?.brand?.name ||
    (keyword ? `Search results for "${keyword}"` : 'All Products');

  const updateParam = (k, v) => {
    const next = new URLSearchParams(searchParams);
    next.set(k, String(v));
    if (k !== 'page') next.set('page', '1');
    setSearchParams(next);
  };

  return (
    <div className="wm-container" style={{ paddingTop: 20 }}>
      <div
        style={{
          display: 'flex',
          flexWrap: 'wrap',
          alignItems: 'center',
          justifyContent: 'space-between',
          gap: 12,
          marginBottom: 18,
          background: '#fff',
          padding: '14px 18px',
          borderRadius: 14,
          border: '1px solid var(--wm-border)',
        }}
      >
        <div>
          <h1 style={{ margin: 0, fontSize: 22, color: 'var(--wm-purple)' }}>{title}</h1>
          {data?.pagination && (
            <div style={{ fontSize: 13, color: 'var(--wm-muted)' }}>
              {data.pagination.total} items found
            </div>
          )}
        </div>
        <select
          value={sortBy}
          onChange={(e) => updateParam('sort_by', e.target.value)}
          style={{ padding: '8px 12px', borderRadius: 10, border: '1px solid var(--wm-border)', fontSize: 13.5 }}
        >
          <option value="newest">Newest Arrivals</option>
          <option value="popular">Best Selling</option>
          <option value="price-asc">Price: Low to High</option>
          <option value="price-desc">Price: High to Low</option>
        </select>
      </div>

      {loading ? (
        <div className="wm-prod-grid">
          {[1, 2, 3, 4, 5, 6, 7, 8].map((n) => (
            <div key={n} className="wm-skeleton" style={{ height: 300 }} />
          ))}
        </div>
      ) : data?.products?.length === 0 ? (
        <div style={{ background: '#fff', padding: 50, textAlign: 'center', borderRadius: 16 }}>
          <h3>No matching products found.</h3>
        </div>
      ) : (
        <>
          <div className="wm-prod-grid">
            {data.products.map((p) => (
              <ProductCard key={p.id} product={p} />
            ))}
          </div>

          {data.pagination?.last_page > 1 && (
            <div style={{ display: 'flex', justifyContent: 'center', gap: 8, marginTop: 28 }}>
              {Array.from({ length: data.pagination.last_page }, (_, idx) => idx + 1).map((pNum) => (
                <button
                  key={pNum}
                  type="button"
                  onClick={() => updateParam('page', pNum)}
                  className={`wm-btn ${pNum === data.pagination.current_page ? 'wm-btn-primary' : 'wm-btn-outline'}`}
                  style={{ minWidth: 40, padding: '8px 12px' }}
                >
                  {pNum}
                </button>
              ))}
            </div>
          )}
        </>
      )}
    </div>
  );
}
