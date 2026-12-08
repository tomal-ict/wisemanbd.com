import React, { useEffect, useState } from 'react';
import { useParams } from 'react-router-dom';
import { CheckCircle2, Clock, ShieldCheck, Sparkles, Star, Truck } from 'lucide-react';
import { secureApi } from '../lib/secureApi';
import { useStore } from '../context/StoreContext';

const DELIVERY_AREAS = [
  { value: 'In Dhaka City', label: 'ঢাকার ভিতরে (ডেলিভারি চার্জ ৬০ টাকা)', charge: 60 },
  { value: 'Sub City Of Dhaka', label: 'ঢাকা সাব-সিটি (ডেলিভারি চার্জ ১০০ টাকা)', charge: 100 },
  { value: 'Out Of Dhaka City', label: 'ঢাকার বাইরে (ডেলিভারি চার্জ ১২০ টাকা)', charge: 120 },
];

export default function LandingPage() {
  const { id } = useParams();
  const { formatPrice, notify } = useStore();

  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [selectedColor, setSelectedColor] = useState('');
  const [selectedSize, setSelectedSize] = useState('');
  const [qty, setQty] = useState(1);
  const [name, setName] = useState('');
  const [phone, setPhone] = useState('');
  const [address, setAddress] = useState('');
  const [deliveryArea, setDeliveryArea] = useState('In Dhaka City');
  const [partialId, setPartialId] = useState(null);
  const [submitting, setSubmitting] = useState(false);
  const [orderSuccess, setOrderSuccess] = useState(null);
  const [errorMsg, setErrorMsg] = useState('');

  useEffect(() => {
    let active = true;
    setLoading(true);
    secureApi
      .get(`/landing/${id}`)
      .then((res) => {
        if (!active) return;
        setData(res);
        setSelectedColor(res.product?.colors?.[0]?.name || '');
        setSelectedSize(res.product?.sizes?.[0] || '');
      })
      .catch(() => active && setData(null))
      .finally(() => active && setLoading(false));
    return () => {
      active = false;
    };
  }, [id]);

  // Partial lead auto-save once customer enters 11 digits
  useEffect(() => {
    const digits = phone.replace(/[^0-9]/g, '');
    if (digits.length < 11 || !data?.landing_page) return;
    const t = setTimeout(() => {
      secureApi
        .post(`/landing/${id}/partial-order`, {
          partial_id: partialId,
          name,
          phone,
          address,
          delivery_area: deliveryArea,
          quantity: qty,
          color: selectedColor,
          size: selectedSize,
        })
        .then((res) => {
          if (res?.ok && res?.id) setPartialId(res.id);
        })
        .catch(() => {});
    }, 650);
    return () => clearTimeout(t);
  }, [id, partialId, name, phone, address, deliveryArea, qty, selectedColor, selectedSize, data?.landing_page]);

  if (loading) {
    return (
      <div style={{ maxWidth: 960, margin: '30px auto', padding: 16 }}>
        <div className="wm-skeleton" style={{ height: 420 }} />
      </div>
    );
  }

  if (!data?.landing_page || !data?.product) {
    return (
      <div style={{ textAlign: 'center', padding: '70px 16px' }}>
        <h2>Landing Page Not Found</h2>
      </div>
    );
  }

  const lp = data.landing_page;
  const product = data.product;
  const tpl = lp.template_data || {};
  const isEditorial = lp.template === 'editorial';
  const freeDelivery = isEditorial && Number(tpl.free_delivery ?? 1) === 1;

  const areaObj = DELIVERY_AREAS.find((a) => a.value === deliveryArea) || DELIVERY_AREAS[0];
  const shippingCost = freeDelivery ? 0 : areaObj.charge;
  const unitPrice = Number(data.discounted_price || 0);
  const subTotal = unitPrice * qty;
  const grandTotal = subTotal + shippingCost;

  const submitOrder = async (e) => {
    e.preventDefault();
    setErrorMsg('');
    setOrderSuccess(null);
    setSubmitting(true);
    try {
      const res = await secureApi.post(`/landing/${id}/order`, {
        name,
        phone,
        address,
        delivery_area: deliveryArea,
        quantity: qty,
        color: selectedColor,
        size: selectedSize,
        partial_id: partialId,
      });
      setOrderSuccess(res.message || 'আপনার অর্ডারটি কনফার্ম হয়েছে।');
      notify('Order confirmed!');
      setName('');
      setPhone('');
      setAddress('');
      setPartialId(null);
    } catch (err) {
      setErrorMsg(err.message || 'দয়া করে সঠিক তথ্য দিয়ে আবার চেষ্টা করুন।');
    } finally {
      setSubmitting(false);
    }
  };

  const renderOrderForm = (accentColor = 'var(--wm-purple)') => (
    <section
      id="order-form-box"
      style={{
        background: '#fff',
        borderRadius: 18,
        padding: 24,
        border: `2px solid ${accentColor}`,
        boxShadow: '0 16px 38px rgba(0,0,0,0.08)',
      }}
    >
      <h2 style={{ textAlign: 'center', margin: '0 0 6px', fontSize: 22, color: accentColor }}>
        {isEditorial ? tpl.order_heading || 'অর্ডার করতে ফর্মটি পূরণ করুন' : 'অর্ডার কনফার্ম করতে নিচের ফর্মটি পূরণ করুন'}
      </h2>
      {isEditorial && tpl.order_shipping_note && (
        <p style={{ textAlign: 'center', margin: '0 0 18px', fontSize: 13.5, color: '#15803d', fontWeight: 700 }}>
          {tpl.order_shipping_note}
        </p>
      )}

      {orderSuccess && (
        <div style={{ background: '#ecfdf5', border: '1px solid #10b981', color: '#065f46', padding: 14, borderRadius: 12, marginBottom: 16, fontWeight: 700 }}>
          {orderSuccess}
        </div>
      )}
      {errorMsg && (
        <div style={{ background: '#fef2f2', border: '1px solid #ef4444', color: '#991b1b', padding: 12, borderRadius: 10, marginBottom: 14, fontWeight: 600 }}>
          {errorMsg}
        </div>
      )}

      {!data.campaign_open ? (
        <div style={{ background: '#fff7ed', color: '#9a3412', padding: 16, borderRadius: 12, textAlign: 'center', fontWeight: 700 }}>
          এই অফারটি এখন সক্রিয় নেই।
        </div>
      ) : (
        <form onSubmit={submitOrder} style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(280px, 1fr))', gap: 20 }}>
          <div style={{ display: 'flex', flexDirection: 'column', gap: 12 }}>
            {product.colors?.length > 0 && (
              <div>
                <span className="wm-opt-label">কালার সিলেক্ট করুন: {selectedColor}</span>
                <div className="wm-pill-group" style={{ marginBottom: 4 }}>
                  {product.colors.map((c) => (
                    <button
                      key={c.code}
                      type="button"
                      className={`wm-opt-pill ${selectedColor === c.name ? 'active' : ''}`}
                      onClick={() => setSelectedColor(c.name)}
                    >
                      {c.name}
                    </button>
                  ))}
                </div>
              </div>
            )}

            {product.sizes?.length > 0 && (
              <div>
                <span className="wm-opt-label">সাইজ সিলেক্ট করুন: {selectedSize}</span>
                <div className="wm-pill-group" style={{ marginBottom: 4 }}>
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

            <div>
              <label className="wm-opt-label">আপনার নাম *</label>
              <input
                type="text"
                required
                placeholder="সম্পূর্ণ নাম লিখুন"
                value={name}
                onChange={(e) => setName(e.target.value)}
                style={{ width: '100%', padding: '10px 12px', borderRadius: 10, border: '1px solid #d1d5db', fontSize: 14 }}
              />
            </div>
            <div>
              <label className="wm-opt-label">মোবাইল নম্বর *</label>
              <input
                type="tel"
                required
                placeholder="01XXXXXXXXX"
                value={phone}
                onChange={(e) => setPhone(e.target.value)}
                style={{ width: '100%', padding: '10px 12px', borderRadius: 10, border: '1px solid #d1d5db', fontSize: 14 }}
              />
            </div>
            <div>
              <label className="wm-opt-label">সম্পূর্ণ ঠিকানা *</label>
              <textarea
                required
                rows={2}
                placeholder="বাসা/রোড, এলাকা, থানা, জেলা"
                value={address}
                onChange={(e) => setAddress(e.target.value)}
                style={{ width: '100%', padding: '10px 12px', borderRadius: 10, border: '1px solid #d1d5db', fontSize: 14 }}
              />
            </div>
            <div>
              <label className="wm-opt-label">ডেলিভারি এলাকা *</label>
              <select
                value={deliveryArea}
                onChange={(e) => setDeliveryArea(e.target.value)}
                style={{ width: '100%', padding: '10px 12px', borderRadius: 10, border: '1px solid #d1d5db', fontSize: 14, background: '#fff' }}
              >
                {DELIVERY_AREAS.map((a) => (
                  <option key={a.value} value={a.value}>
                    {freeDelivery ? `${a.value} (ডেলিভারি ফ্রি)` : a.label}
                  </option>
                ))}
              </select>
            </div>
          </div>

          <div style={{ background: '#fafafa', border: '1px solid #e5e7eb', borderRadius: 14, padding: 18, display: 'flex', flexDirection: 'column', gap: 12 }}>
            <h3 style={{ margin: 0, fontSize: 16 }}>অর্ডার সামারি</h3>
            <div style={{ display: 'flex', gap: 12, alignItems: 'center' }}>
              <img src={product.thumbnail} alt={product.name} style={{ width: 64, height: 64, borderRadius: 10, objectFit: 'cover' }} />
              <div style={{ flex: 1 }}>
                <div style={{ fontWeight: 700, fontSize: 14 }}>{product.name}</div>
                <div style={{ fontSize: 13, color: '#6b7280' }}>
                  {formatPrice(unitPrice)} × {qty}
                </div>
              </div>
            </div>

            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <span style={{ fontWeight: 600, fontSize: 14 }}>পরিমাণ:</span>
              <div className="wm-qty-stepper" style={{ marginBottom: 0 }}>
                <button type="button" onClick={() => setQty((q) => Math.max(1, q - 1))}>-</button>
                <span>{qty}</span>
                <button type="button" onClick={() => setQty((q) => Math.min(99, q + 1))}>+</button>
              </div>
            </div>

            <div style={{ borderTop: '1px dashed #d1d5db', paddingTop: 10, fontSize: 14, display: 'flex', flexDirection: 'column', gap: 6 }}>
              <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                <span>পণ্যের মূল্য</span>
                <strong>{formatPrice(subTotal)}</strong>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                <span>ডেলিভারি চার্জ</span>
                <strong style={{ color: shippingCost === 0 ? '#15803d' : undefined }}>
                  {shippingCost === 0 ? 'ফ্রি' : formatPrice(shippingCost)}
                </strong>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: 18, fontWeight: 800, color: accentColor, paddingTop: 6, borderTop: '1px solid #e5e7eb' }}>
                <span>সর্বমোট</span>
                <span>{formatPrice(grandTotal)}</span>
              </div>
            </div>

            <button
              type="submit"
              disabled={submitting}
              className="wm-btn"
              style={{
                background: accentColor,
                color: '#fff',
                padding: '13px 16px',
                fontSize: 15.5,
                marginTop: 'auto',
              }}
            >
              {submitting ? 'অর্ডার সম্পন্ন হচ্ছে...' : `অর্ডার কনফার্ম করুন (${formatPrice(grandTotal)})`}
            </button>
          </div>
        </form>
      )}
    </section>
  );

  // ================= TEMPLATE 2: WISEMAN EDITORIAL (PDF DESIGN) =================
  if (isEditorial) {
    const heroImgs = tpl.hero_image_urls?.length ? tpl.hero_image_urls : product.photos;
    const galleryImgs = tpl.gallery_image_urls?.length ? tpl.gallery_image_urls : product.photos;
    const galleryLabels = String(tpl.gallery_labels || '').split(',').map((s) => s.trim());

    return (
      <div className="wm-ed-page">
        {/* Top Editorial Hero */}
        <section className="wm-ed-hero">
          <div style={{ maxWidth: 1120, margin: '0 auto', display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(300px, 1fr))', gap: 28, alignItems: 'center' }}>
            <div>
              {tpl.delivery_badge && <span className="wm-ed-pill">{tpl.delivery_badge}</span>}
              <h1 style={{ fontSize: 'clamp(28px, 4vw, 42px)', fontWeight: 800, margin: '0 0 12px', lineHeight: 1.2 }}>
                {lp.title}
              </h1>
              {tpl.subtitle && (
                <p style={{ fontSize: 16, lineHeight: 1.65, color: 'rgba(255,255,255,0.9)', margin: '0 0 18px' }}>
                  {tpl.subtitle}
                </p>
              )}
              <div style={{ display: 'flex', alignItems: 'baseline', gap: 14, marginBottom: 18 }}>
                <span style={{ fontSize: 32, fontWeight: 800, color: '#fde68a' }}>
                  {formatPrice(unitPrice)}
                </span>
                {data.base_price > unitPrice && (
                  <span style={{ fontSize: 18, textDecoration: 'line-through', opacity: 0.7 }}>
                    {formatPrice(data.base_price)}
                  </span>
                )}
              </div>

              <a
                href="#order-form-box"
                className="wm-btn"
                style={{ background: '#fff', color: 'var(--wm-maroon)', padding: '13px 26px', fontSize: 16, borderRadius: 999 }}
              >
                {tpl.cta_text || 'এখনই অর্ডার করুন'}
              </a>
              {tpl.cta_subtext && (
                <div style={{ fontSize: 13, marginTop: 10, opacity: 0.9 }}>{tpl.cta_subtext}</div>
              )}

              {Array.isArray(tpl.trust_badges) && tpl.trust_badges.length > 0 && (
                <div style={{ display: 'flex', flexWrap: 'wrap', gap: 8, marginTop: 16 }}>
                  {tpl.trust_badges.map((tb, i) => (
                    <span
                      key={i}
                      style={{
                        background: 'rgba(255,255,255,0.12)',
                        padding: '5px 12px',
                        borderRadius: 999,
                        fontSize: 12.5,
                        display: 'inline-flex',
                        alignItems: 'center',
                        gap: 5,
                      }}
                    >
                      <CheckCircle2 size={14} color="#fde68a" /> {tb}
                    </span>
                  ))}
                </div>
              )}
            </div>

            <div style={{ background: '#fff', padding: 12, borderRadius: 20, boxShadow: '0 22px 48px rgba(0,0,0,0.28)' }}>
              <img
                src={heroImgs?.[0] || product.thumbnail}
                alt={product.name}
                style={{ width: '100%', borderRadius: 14, maxHeight: 440, objectFit: 'cover' }}
              />
            </div>
          </div>
        </section>

        <div style={{ maxWidth: 1080, margin: '0 auto', padding: '36px 16px', display: 'flex', flexDirection: 'column', gap: 36 }}>
          {/* Features Grid */}
          {Array.isArray(tpl.features) && tpl.features.length > 0 && (
            <section>
              <h2 style={{ textAlign: 'center', color: 'var(--wm-maroon)', fontSize: 26, marginBottom: 20 }}>
                {tpl.features_heading}
              </h2>
              <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(260px, 1fr))', gap: 14 }}>
                {tpl.features.map((f, idx) => (
                  <div key={idx} className="wm-ed-feature-card">
                    <Sparkles size={20} color="#6d0e1a" style={{ flexShrink: 0 }} />
                    <div>
                      <div style={{ fontWeight: 700, fontSize: 15, color: 'var(--wm-maroon)' }}>{f.title}</div>
                      <div style={{ fontSize: 13.5, color: '#5c4b4e' }}>{f.subtitle}</div>
                    </div>
                  </div>
                ))}
              </div>
            </section>
          )}

          {/* Fabric & Specs */}
          {Number(tpl.show_fabric ?? 1) === 1 && Array.isArray(tpl.fabric_specs) && (
            <section style={{ background: '#fff', borderRadius: 18, padding: 24, border: '1px solid #f0dfd9' }}>
              <h2 style={{ color: 'var(--wm-maroon)', marginTop: 0, textAlign: 'center' }}>{tpl.fabric_heading}</h2>
              <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(260px, 1fr))', gap: 20, alignItems: 'center' }}>
                {tpl.fabric_image_url && (
                  <img src={tpl.fabric_image_url} alt="Fabric Quality" style={{ borderRadius: 14, width: '100%', objectFit: 'cover' }} />
                )}
                <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
                  {tpl.fabric_specs.map((sp, i) => (
                    <div key={i} style={{ display: 'flex', justifyContent: 'space-between', padding: '10px 14px', background: 'var(--wm-cream)', borderRadius: 10 }}>
                      <strong>{sp.label}</strong>
                      <span>{sp.value}</span>
                    </div>
                  ))}
                </div>
              </div>
            </section>
          )}

          {/* Video & Gallery */}
          {Number(tpl.show_media ?? 1) === 1 && (
            <section>
              <h2 style={{ textAlign: 'center', color: 'var(--wm-maroon)', marginBottom: 18 }}>{tpl.media_heading}</h2>
              {tpl.video_embed_url && (
                <div style={{ maxWidth: 680, margin: '0 auto 20px', borderRadius: 16, overflow: 'hidden', boxShadow: 'var(--wm-shadow)' }}>
                  <iframe
                    src={tpl.video_embed_url}
                    title="Product Video"
                    style={{ width: '100%', aspectRatio: '16 / 9', border: 0 }}
                    allowFullScreen
                  />
                </div>
              )}
              {galleryImgs?.length > 0 && (
                <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(180px, 1fr))', gap: 14 }}>
                  {galleryImgs.map((src, idx) => (
                    <div key={idx} style={{ background: '#fff', borderRadius: 14, overflow: 'hidden', border: '1px solid #f0dfd9' }}>
                      <img src={src} alt={galleryLabels[idx] || `Gallery ${idx + 1}`} style={{ width: '100%', aspectRatio: '1 / 1', objectFit: 'cover' }} />
                      {galleryLabels[idx] && (
                        <div style={{ padding: 8, textAlign: 'center', fontWeight: 700, fontSize: 13 }}>{galleryLabels[idx]}</div>
                      )}
                    </div>
                  ))}
                </div>
              )}
            </section>
          )}

          {/* Comparison Table */}
          {Number(tpl.show_comparison ?? 1) === 1 && Array.isArray(tpl.comparison_rows) && (
            <section style={{ background: '#fff', borderRadius: 18, padding: 22, border: '1px solid #f0dfd9', overflowX: 'auto' }}>
              <h2 style={{ textAlign: 'center', color: 'var(--wm-maroon)', marginTop: 0 }}>{tpl.comparison_heading}</h2>
              <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: 14 }}>
                <thead>
                  <tr style={{ background: 'var(--wm-maroon)', color: '#fff' }}>
                    <th style={{ padding: 12, textAlign: 'left' }}>বৈশিষ্ট্য</th>
                    <th style={{ padding: 12, textAlign: 'left' }}>{tpl.comparison_col1}</th>
                    <th style={{ padding: 12, textAlign: 'left' }}>{tpl.comparison_col2}</th>
                  </tr>
                </thead>
                <tbody>
                  {tpl.comparison_rows.map((r, i) => (
                    <tr key={i} style={{ borderBottom: '1px solid #f3e8e4' }}>
                      <td style={{ padding: 11, fontWeight: 700 }}>{r.feature}</td>
                      <td style={{ padding: 11, color: '#15803d', fontWeight: 700 }}>{r.wiseman}</td>
                      <td style={{ padding: 11, color: '#6b7280' }}>{r.other}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </section>
          )}

          {/* Customer Reviews */}
          {Number(tpl.show_reviews ?? 1) === 1 && Array.isArray(tpl.review_items) && (
            <section>
              <h2 style={{ textAlign: 'center', color: 'var(--wm-maroon)' }}>{tpl.reviews_heading}</h2>
              <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))', gap: 14 }}>
                {tpl.review_items.map((rev, idx) => (
                  <div key={idx} style={{ background: '#fff', borderRadius: 14, padding: 16, border: '1px solid #f0dfd9' }}>
                    <div style={{ display: 'flex', gap: 3, color: '#eab308', marginBottom: 6 }}>
                      {[1, 2, 3, 4, 5].map((s) => <Star key={s} size={14} fill="currentColor" />)}
                    </div>
                    <p style={{ margin: '0 0 8px', fontSize: 14 }}>{rev.comment}</p>
                    <strong style={{ fontSize: 13, color: 'var(--wm-maroon)' }}>— {rev.name}</strong>
                  </div>
                ))}
              </div>
            </section>
          )}

          {/* Order Form */}
          {renderOrderForm('#6d0e1a')}

          {/* Delivery & Exchange Policy */}
          {Number(tpl.show_policy ?? 1) === 1 && Array.isArray(tpl.policy_rows) && (
            <section style={{ background: '#fff', borderRadius: 16, padding: 20, border: '1px solid #f0dfd9' }}>
              <h3 style={{ marginTop: 0, color: 'var(--wm-maroon)' }}>{tpl.policy_heading}</h3>
              <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
                {tpl.policy_rows.map((pr, idx) => (
                  <div key={idx} style={{ fontSize: 14 }}>
                    <strong>{pr.label}:</strong> {pr.value}
                  </div>
                ))}
              </div>
            </section>
          )}
        </div>

        <footer style={{ background: 'var(--wm-maroon-dark)', color: '#fff', textAlign: 'center', padding: '24px 16px', fontSize: 13.5 }}>
          <div style={{ fontWeight: 700, marginBottom: 4 }}>{tpl.footer_company || 'WISEMAN Innovations Ltd.'}</div>
          <div>{tpl.footer_address} {tpl.footer_phone && `| ${tpl.footer_phone}`}</div>
          <div style={{ marginTop: 8, opacity: 0.8 }}>{lp.footer_text || tpl.footer_copyright}</div>
        </footer>
      </div>
    );
  }

  // ================= TEMPLATE 1: CLASSIC LANDING PAGE =================
  return (
    <div style={{ background: '#f7f5fb', minHeight: '100vh', paddingBottom: 48 }}>
      <div style={{ background: 'var(--wm-purple)', color: '#fff', padding: '28px 16px', textAlign: 'center' }}>
        <div style={{ maxWidth: 960, margin: '0 auto' }}>
          {lp.header_text && (
            <div style={{ display: 'inline-block', background: 'rgba(255,255,255,0.16)', padding: '5px 14px', borderRadius: 999, fontSize: 13, marginBottom: 10 }}>
              {lp.header_text}
            </div>
          )}
          <h1 style={{ margin: '0 0 10px', fontSize: 'clamp(24px, 3.6vw, 38px)' }}>{lp.title}</h1>
          <div style={{ display: 'inline-flex', alignItems: 'baseline', gap: 12, background: 'rgba(255,255,255,0.12)', padding: '8px 20px', borderRadius: 12 }}>
            <span style={{ fontSize: 28, fontWeight: 800, color: '#fde68a' }}>{formatPrice(unitPrice)}</span>
            {data.base_price > unitPrice && (
              <span style={{ fontSize: 16, textDecoration: 'line-through', opacity: 0.75 }}>{formatPrice(data.base_price)}</span>
            )}
          </div>
        </div>
      </div>

      <div style={{ maxWidth: 980, margin: '24px auto 0', padding: '0 16px', display: 'flex', flexDirection: 'column', gap: 24 }}>
        <div style={{ background: '#fff', borderRadius: 18, padding: 20, border: '1px solid var(--wm-border)', display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(280px, 1fr))', gap: 22, alignItems: 'center' }}>
          <img
            src={product.photos?.[0] || product.thumbnail}
            alt={product.name}
            style={{ width: '100%', borderRadius: 14, maxHeight: 380, objectFit: 'cover' }}
          />
          <div>
            <h2 style={{ marginTop: 0, color: 'var(--wm-purple)' }}>{product.name}</h2>
            <div
              style={{ fontSize: 14.5, lineHeight: 1.7, color: '#374151', marginBottom: 16 }}
              dangerouslySetInnerHTML={{ __html: lp.description || product.description || '' }}
            />
            <div style={{ display: 'flex', flexWrap: 'wrap', gap: 12, marginBottom: 16, fontSize: 13.5, fontWeight: 600 }}>
              <span style={{ display: 'inline-flex', alignItems: 'center', gap: 6 }}>
                <Truck size={16} color="#15803d" /> সারা বাংলাদেশে দ্রুত ডেলিভারি
              </span>
              <span style={{ display: 'inline-flex', alignItems: 'center', gap: 6 }}>
                <ShieldCheck size={16} color="#6c3baa" /> ক্যাশ অন ডেলিভারি
              </span>
              <span style={{ display: 'inline-flex', alignItems: 'center', gap: 6 }}>
                <Clock size={16} color="#dc2626" /> সীমিত স্টক
              </span>
            </div>
            <a href="#order-form-box" className="wm-btn wm-btn-primary" style={{ padding: '12px 24px', fontSize: 15 }}>
              এখনই অর্ডার করুন
            </a>
          </div>
        </div>

        {renderOrderForm('var(--wm-purple)')}

        {lp.footer_text && (
          <div style={{ textAlign: 'center', fontSize: 13.5, color: 'var(--wm-muted)' }}>
            {lp.footer_text}
          </div>
        )}
      </div>
    </div>
  );
}
