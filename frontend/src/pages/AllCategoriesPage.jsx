import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { secureApi } from '../lib/secureApi';

export default function AllCategoriesPage() {
  const [cats, setCats] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    secureApi.get('/categories', 60000).then((r) => setCats(r.categories || [])).finally(() => setLoading(false));
  }, []);

  return (
    <div className="wm-container" style={{ paddingTop: 22 }}>
      <h1 className="wm-section-title" style={{ marginBottom: 20 }}>All Categories</h1>
      {loading ? (
        <div className="wm-cat-strip">{[1, 2, 3, 4, 5, 6].map((n) => <div key={n} className="wm-skeleton" style={{ height: 170 }} />)}</div>
      ) : (
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(260px, 1fr))', gap: 16 }}>
          {cats.map((c) => (
            <div key={c.id} style={{ background: '#fff', border: '1px solid var(--wm-border)', borderRadius: 16, padding: 16 }}>
              <Link to={`/category/${c.slug}`} style={{ display: 'flex', alignItems: 'center', gap: 12, marginBottom: 10 }}>
                {c.banner && <img src={c.banner} alt={c.name} style={{ width: 52, height: 52, borderRadius: 10, objectFit: 'cover' }} />}
                <strong style={{ fontSize: 16, color: 'var(--wm-purple)' }}>{c.name}</strong>
              </Link>
              {c.children?.length > 0 && (
                <div style={{ display: 'flex', flexWrap: 'wrap', gap: 6 }}>
                  {c.children.map((ch) => (
                    <Link
                      key={ch.id}
                      to={`/category/${ch.slug}`}
                      style={{ fontSize: 12.5, padding: '4px 10px', borderRadius: 999, background: 'var(--wm-lavender-soft)', color: 'var(--wm-purple)' }}
                    >
                      {ch.name}
                    </Link>
                  ))}
                </div>
              )}
            </div>
          ))}
        </div>
      )}
    </div>
  );
}
