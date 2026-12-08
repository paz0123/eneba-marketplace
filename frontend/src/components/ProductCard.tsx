import { Link } from 'react-router-dom';
import type { ProductSummary } from '../api';
import { money } from '../format';
import Cover from './Cover';

export default function ProductCard({ p }: { p: ProductSummary }) {
  return (
    <Link to={`/product/${p.slug}`} className="card">
      <div className="card-cover">
        <Cover hue={p.cover_hue} title={p.title} platform={p.platform} />
        {p.discount_pct > 0 && <span className="badge badge-discount">-{p.discount_pct}%</span>}
      </div>
      <div className="card-body">
        <div className="card-title" title={p.title}>
          {p.title}
        </div>
        <div className="card-meta">
          {p.platform}
          <span className="dot" />
          {p.regions.length === 1 ? p.regions[0] : `${p.regions.length} regions`}
        </div>
        <div className="card-price">
          <span className="from">From</span>
          <span className="price">{money(p.price_cents)}</span>
          {p.discount_pct > 0 && <span className="old-price">{money(p.original_price_cents)}</span>}
        </div>
        <div className="card-offers">
          {p.offer_count} offer{p.offer_count === 1 ? '' : 's'}
        </div>
      </div>
    </Link>
  );
}
