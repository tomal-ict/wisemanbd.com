import React, { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { secureApi } from '../lib/secureApi';

export function BlogListPage() {
  const [blogs, setBlogs] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    secureApi.get('/blogs', 30000).then((r) => setBlogs(r.blogs || [])).finally(() => setLoading(false));
  }, []);

  return (
    <div className="wm-container" style={{ paddingTop: 22 }}>
      <h1 className="wm-section-title" style={{ marginBottom: 18 }}>Journal & Style Guide</h1>
      {loading ? (
        <div className="wm-skeleton" style={{ height: 220 }} />
      ) : blogs.length === 0 ? (
        <div style={{ background: '#fff', padding: 48, borderRadius: 16, textAlign: 'center' }}>No blog posts published yet.</div>
      ) : (
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(280px, 1fr))', gap: 18 }}>
          {blogs.map((b) => (
            <Link key={b.id} to={`/blog/${b.slug}`} style={{ background: '#fff', border: '1px solid var(--wm-border)', borderRadius: 16, overflow: 'hidden' }}>
              {b.banner && <img src={b.banner} alt={b.title} style={{ width: '100%', height: 190, objectFit: 'cover' }} />}
              <div style={{ padding: 16 }}>
                <div style={{ fontSize: 12, color: 'var(--wm-accent)', fontWeight: 700, marginBottom: 4 }}>{b.category || b.created_at}</div>
                <h3 style={{ margin: '0 0 8px', fontSize: 17 }}>{b.title}</h3>
                <p style={{ fontSize: 13.5, color: 'var(--wm-muted)', margin: 0 }}>{b.short_description}</p>
              </div>
            </Link>
          ))}
        </div>
      )}
    </div>
  );
}

export function BlogDetailPage() {
  const { slug } = useParams();
  const [blog, setBlog] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    setLoading(true);
    secureApi.get(`/blogs/${slug}`, 30000).then((r) => setBlog(r.blog)).catch(() => setBlog(null)).finally(() => setLoading(false));
  }, [slug]);

  if (loading) return <div className="wm-container" style={{ paddingTop: 24 }}><div className="wm-skeleton" style={{ height: 320 }} /></div>;
  if (!blog) return <div className="wm-container" style={{ padding: '60px 16px', textAlign: 'center' }}><h2>Post not found</h2></div>;

  return (
    <div className="wm-container" style={{ paddingTop: 24 }}>
      <article style={{ maxWidth: 820, margin: '0 auto', background: '#fff', border: '1px solid var(--wm-border)', borderRadius: 18, padding: 24 }}>
        <div style={{ fontSize: 12.5, color: 'var(--wm-accent)', fontWeight: 700, marginBottom: 6 }}>{blog.category} · {blog.created_at}</div>
        <h1 style={{ margin: '0 0 16px', color: 'var(--wm-purple)' }}>{blog.title}</h1>
        {blog.banner && <img src={blog.banner} alt={blog.title} style={{ width: '100%', borderRadius: 14, marginBottom: 18 }} />}
        <div style={{ lineHeight: 1.8, fontSize: 15 }} dangerouslySetInnerHTML={{ __html: blog.description || '' }} />
      </article>
    </div>
  );
}

export function CmsPage() {
  const { slug } = useParams();
  const [page, setPage] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    setLoading(true);
    secureApi.get(`/pages/${slug}`, 60000).then((r) => setPage(r.page)).catch(() => setPage(null)).finally(() => setLoading(false));
  }, [slug]);

  if (loading) return <div className="wm-container" style={{ paddingTop: 24 }}><div className="wm-skeleton" style={{ height: 280 }} /></div>;
  if (!page) {
    return (
      <div className="wm-container" style={{ padding: '70px 16px', textAlign: 'center' }}>
        <h2>Page Not Found</h2>
        <Link to="/" className="wm-btn wm-btn-primary">Return Home</Link>
      </div>
    );
  }

  return (
    <div className="wm-container" style={{ paddingTop: 24 }}>
      <div style={{ maxWidth: 920, margin: '0 auto', background: '#fff', border: '1px solid var(--wm-border)', borderRadius: 18, padding: 28 }}>
        <h1 style={{ margin: '0 0 18px', color: 'var(--wm-purple)' }}>{page.title}</h1>
        <div style={{ lineHeight: 1.75, fontSize: 15 }} dangerouslySetInnerHTML={{ __html: page.content || '' }} />
      </div>
    </div>
  );
}
