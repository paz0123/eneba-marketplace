import { useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import type { ProductDetail } from '../api';
import { useCart } from '../cart';
import { money } from '../format';
import { useApi } from '../hooks';
import Cover from '../components/Cover';
import ProductCard from '../components/ProductCard';
import Stars from '../components/Stars';

export default function Product() {
  const { slug } = useParams();
  const { data, error, loading } = useApi<ProductDetail>(slug ? `/api/products/${encodeURIComponent(slug)}` : null);
  const cart = useCart();
  const navigate = useNavigate();
  const [region, setRegion] = useState<string>('');
  const [justAdded, setJustAdded] = useState<number | null>(null);

  if (loading) return <div className="container page center-text">Loading…</div>;
  if (error || !data) {
    return (
      <div className="container page empty">
        <h2>{error ?? 'Product not found'}</h2>
        <Link to="/store" className="btn">
          Back to store
        </Link>
      </div>
    );
  }

  const { product: p, offers, related } = data;
  const regions = Array.from(new Set(offers.map((o) => o.region)));
  const shown = region ? offers.filter((o) => o.region === region) : offers;
  const cheapestId = offers[0]?.id; // offers arrive cheapest first

  const addToCart = (offerId: number, goToCart: boolean) => {
    cart.add(offerId);
    if (goToCart) navigate('/cart');
    else {
      setJustAdded(offerId);
      setTimeout(() => setJustAdded((cur) => (cur === offerId ? null : cur)), 1500);
    }
  };

  return (
    <div className="container page">
      <div className="crumbs">
        <Link to="/">Home</Link> / <Link to="/store">Store</Link> / <Link to={`/store?platform=${encodeURIComponent(p.platform)}`}>{p.platform}</Link>
      </div>

      <div className="product-top">
        <Cover hue={p.cover_hue} title={p.title} platform={p.platform} large />
        <div>
          <h1>{p.title}</h1>
          <div className="tags">
            <span className="tag">{p.platform}</span>
            <span className="tag">{p.genre}</span>
            <span className="tag">{p.release_year}</span>
            <Stars value={p.rating} />
          </div>
          <p className="muted">Publisher: {p.publisher}</p>
          <p>{p.description}</p>
          {offers.length > 0 ? (
            <div className="from-box">
              <span className="muted">Best price</span>
              <span className="price big-price">{money(offers[0].price_cents)}</span>
              {offers[0].discount_pct > 0 && <span className="badge badge-discount">-{offers[0].discount_pct}%</span>}
            </div>
          ) : (
            <div className="notice">Sold out: no seller currently has this in stock.</div>
          )}
        </div>
      </div>

      <section className="section">
        <div className="section-head">
          <h2>Compare offers ({shown.length})</h2>
          {regions.length > 1 && (
            <div className="chips" role="group" aria-label="Filter by region">
              <button className={'chip' + (region === '' ? ' active' : '')} onClick={() => setRegion('')}>
                All regions
              </button>
              {regions.map((r) => (
                <button key={r} className={'chip' + (region === r ? ' active' : '')} onClick={() => setRegion(r)}>
                  {r}
                </button>
              ))}
            </div>
          )}
        </div>
        <div className="offers">
          {shown.map((o) => (
            <div key={o.id} className={'offer' + (o.id === cheapestId ? ' offer-best' : '')}>
              <div className="offer-seller">
                <div className="seller-name">
                  {o.seller.name}
                  {o.id === cheapestId && <span className="badge badge-best">Best price</span>}
                </div>
                <div className="muted small">
                  <Stars value={o.seller.rating} /> · {o.seller.sales_count.toLocaleString()} sales
                </div>
              </div>
              <div className="offer-info">
                <span className="tag">{o.region}</span>
                <span className="muted small">Delivery ~{o.seller.response_mins} min</span>
                <span className={'small ' + (o.stock <= 3 ? 'warn' : 'muted')}>{o.stock <= 3 ? `Only ${o.stock} left` : `${o.stock} in stock`}</span>
              </div>
              <div className="offer-price">
                <span className="price">{money(o.price_cents)}</span>
                {o.discount_pct > 0 && <span className="old-price">{money(o.original_price_cents)}</span>}
              </div>
              <div className="offer-actions">
                <button className="btn" onClick={() => addToCart(o.id, true)}>
                  Buy now
                </button>
                <button className="btn btn-ghost" onClick={() => addToCart(o.id, false)}>
                  {justAdded === o.id ? '✓ Added' : 'Add to cart'}
                </button>
              </div>
            </div>
          ))}
        </div>
      </section>

      {related.length > 0 && (
        <section className="section">
          <div className="section-head">
            <h2>More {p.genre} games</h2>
          </div>
          <div className="rail">
            {related.map((r) => (
              <ProductCard key={r.id} p={r} />
            ))}
          </div>
        </section>
      )}
    </div>
  );
}
