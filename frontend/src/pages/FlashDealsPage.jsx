import React, { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { secureApi } from '../lib/secureApi';
import ProductCard from '../components/ProductCard';

export default function FlashDealsPage() {
  const { slug } = useParams();
  const [deals, setDeals] = useState([]);
  const [deal, setDeal] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    setLoading(true);
    const url = slug ? `/flash-deals?slug=${encodeURIComponent(slug)}` : '/flash-deals';
    secureApi
      .get(url, 15000)
      .then((res) => {
        if (slug) setDeal(res.deal || null);
        else setDeals(res.deals || []);
      })
      .finally(() => setLoading(false));
  }, [slug]);

  if (loading) {
    return <div className="wm-container" style={{ paddingTop: 24 }}><div className="wm-skeleton" style={{ height: 260 }} /></div>;
  }

  if (slug && deal) {
    return (
      <div className="wm-container" style={{ paddingTop: 22 }}>
        {deal.banner && <img src={deal.banner} alt={deal.title} style={{ width: '100%', maxHeight: 320, objectFit: 'cover', borderRadius: 16, marginBottom: 18 }} />}
        <h1 className="wm-section-title" style={{ marginBottom: 18 }}>{deal.title}</h1>
        <div className="wm-prod-grid">
          {deal.products?.map((p) => <ProductCard key={p.id} product={p} />)}
        </div>
      </div>
    );
  }

  return (
    <div className="wm-container" style={{ paddingTop: 22 }}>
      <h1 className="wm-section-title" style={{ marginBottom: 18 }}>Flash Deals</h1>
      {deals.length === 0 ? (
        <div style={{ background: '#fff', padding: 48, textAlign: 'center', borderRadius: 16 }}>No active flash deals right now.</div>
      ) : (
        <div className="wm-banner-grid">
          {deals.map((d) => (
            <Link key={d.id} to={`/flash-deal/${d.slug}`} className="wm-banner-card" style={{ background: '#fff', border: '1px solid var(--wm-border)' }}>
              {d.banner && <img src={d.banner} alt={d.title} style={{ height: 210 }} />}
              <div style={{ padding: 14, fontWeight: 700, fontSize: 16, color: 'var(--wm-purple)' }}>{d.title}</div>
            </Link>
          ))}
        </div>
      )}
    </div>
  );
}
