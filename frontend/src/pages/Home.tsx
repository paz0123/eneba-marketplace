import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import type { Banner } from '../api';
import { useApi } from '../hooks';
import ProductSection from '../components/ProductSection';

/** Hero banner: slides come from GET /api/home/banners (nothing hardcoded here). */
function BannerCarousel() {
  const { data, error, loading } = useApi<{ items: Banner[] }>('/api/home/banners');
  const [i, setI] = useState(0);
  const items = data?.items ?? [];

  useEffect(() => {
    if (items.length < 2) return;
    const t = setInterval(() => setI((n) => (n + 1) % items.length), 6000);
    return () => clearInterval(t);
  }, [items.length]);

  if (loading) return <div className="hero skeleton" />;
  if (error || items.length === 0) return null;
  const b = items[i % items.length];

  return (
    <div className="hero" style={{ background: `linear-gradient(110deg, hsl(${b.hue_from} 70% 32%), hsl(${b.hue_to} 75% 20%))` }}>
      <div className="hero-text">
        <h1>{b.title}</h1>
        <p>{b.subtitle}</p>
        <Link to={b.cta_link} className="btn">
          {b.cta_label}
        </Link>
      </div>
      {items.length > 1 && (
        <div className="hero-dots">
          {items.map((x, n) => (
            <button key={x.id} className={'dot-btn' + (n === i ? ' active' : '')} onClick={() => setI(n)} aria-label={`Slide ${n + 1}`} />
          ))}
        </div>
      )}
    </div>
  );
}

export default function Home() {
  return (
    <div className="container page">
      <BannerCarousel />
      <ProductSection title="Best sellers" endpoint="/api/home/best-sellers" seeAll="/store?sort=popular" />
      <ProductSection title="Hot deals" endpoint="/api/home/deals" seeAll="/store?sort=discount" />
      <ProductSection title="New releases" endpoint="/api/home/new-releases" seeAll="/store?sort=newest" />
      <ProductSection title="Gift cards and subscriptions" endpoint="/api/home/gift-cards" seeAll="/store?genre=Gift%20Card,Subscription,Currency" />
    </div>
  );
}
