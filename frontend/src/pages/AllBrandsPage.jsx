import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { secureApi } from '../lib/secureApi';

export default function AllBrandsPage() {
  const [brands, setBrands] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    secureApi.get('/brands', 60000).then((r) => setBrands(r.brands || [])).finally(() => setLoading(false));
  }, []);

  return (
    <div className="wm-container" style={{ paddingTop: 22 }}>
      <h1 className="wm-section-title" style={{ marginBottom: 20 }}>All Brands</h1>
      {loading ? (
        <div className="wm-cat-strip">{[1, 2, 3, 4].map((n) => <div key={n} className="wm-skeleton" style={{ height: 140 }} />)}</div>
      ) : (
        <div className="wm-cat-strip">
          {brands.map((b) => (
            <Link key={b.id} to={`/brand/${b.slug}`} className="wm-cat-tile" style={{ padding: 16 }}>
              <img src={b.logo} alt={b.name} style={{ height: 70, width: 'auto', margin: '0 auto', objectFit: 'contain' }} />
              <div className="wm-cat-tile-title">{b.name}</div>
            </Link>
          ))}
        </div>
      )}
    </div>
  );
}
