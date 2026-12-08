import { useState } from 'react';
import { Link } from 'react-router-dom';
import type { ProductSummary } from '../api';
import { useApi } from '../hooks';
import ProductCard from './ProductCard';

/**
 * One homepage block. It fetches its OWN endpoint, so blocks load, fail and retry independently,
 * and the page contains no product data of its own.
 */
export default function ProductSection({ title, endpoint, seeAll }: { title: string; endpoint: string; seeAll: string }) {
  const [tries, setTries] = useState(0);
  const { data, error, loading } = useApi<{ items: ProductSummary[] }>(endpoint, tries);

  if (!loading && !error && data && data.items.length === 0) return null; // empty block: hide it

  return (
    <section className="section">
      <div className="section-head">
        <h2>{title}</h2>
        <Link to={seeAll} className="link">
          See all
        </Link>
      </div>
      {error ? (
        <div className="notice">
          Couldn't load this block. <button className="link-btn" onClick={() => setTries((t) => t + 1)}>Retry</button>
        </div>
      ) : (
        <div className="rail">
          {loading || !data
            ? Array.from({ length: 6 }, (_, i) => <div key={i} className="card skeleton" />)
            : data.items.map((p) => <ProductCard key={p.id} p={p} />)}
        </div>
      )}
    </section>
  );
}
