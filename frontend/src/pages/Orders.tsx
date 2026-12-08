import { useState } from 'react';
import { Link, useLocation, useParams } from 'react-router-dom';
import type { Order } from '../api';
import { formatDate, money } from '../format';
import { useApi } from '../hooks';
import Cover from '../components/Cover';

function KeyBox({ code }: { code: string | null }) {
  const [copied, setCopied] = useState(false);
  if (!code) return <span className="muted small">Key unavailable</span>;
  const copy = async () => {
    try {
      await navigator.clipboard.writeText(code);
      setCopied(true);
      setTimeout(() => setCopied(false), 1500);
    } catch {
      /* clipboard blocked: the key is still selectable */
    }
  };
  return (
    <div className="keybox">
      <code>{code}</code>
      <button className="btn btn-small btn-ghost" onClick={copy}>
        {copied ? 'Copied ✓' : 'Copy'}
      </button>
    </div>
  );
}

function OrderCard({ o }: { o: Order }) {
  return (
    <article className="panel order">
      <header className="order-head">
        <div>
          <b>Order #{o.id}</b>
          <div className="muted small">{formatDate(o.created_at)}</div>
        </div>
        <div className="order-total">
          <span className="tag tag-ok">{o.status}</span> <span className="price">{money(o.total_cents)}</span>
        </div>
      </header>
      {o.items.map((it, i) => (
        <div key={i} className="order-item">
          <div className="cart-cover">
            <Cover hue={it.cover_hue} title={it.title} />
          </div>
          <div className="order-item-info">
            <Link to={`/product/${it.slug}`} className="cart-title">
              {it.title}
            </Link>
            <div className="muted small">
              {it.platform} · {it.region} · sold by {it.seller} · {money(it.price_cents)}
            </div>
            <KeyBox code={it.key} />
          </div>
        </div>
      ))}
    </article>
  );
}

export function OrderList() {
  const { data, error, loading } = useApi<{ items: Order[] }>('/api/orders');
  if (loading) return <div className="container page center-text">Loading…</div>;
  return (
    <div className="container page">
      <h1>My orders</h1>
      {error && <div className="notice error">{error}</div>}
      {data && data.items.length === 0 && (
        <div className="empty">
          <p className="muted">You have not bought anything yet.</p>
          <Link to="/store" className="btn">
            Browse the store
          </Link>
        </div>
      )}
      {data?.items.map((o) => <OrderCard key={o.id} o={o} />)}
    </div>
  );
}

export function OrderDetail() {
  const { id } = useParams();
  const location = useLocation();
  const justPaid = (location.state as { justPaid?: boolean } | null)?.justPaid;
  const { data, error, loading } = useApi<{ order: Order }>(id ? `/api/orders/${id}` : null);
  if (loading) return <div className="container page center-text">Loading…</div>;
  if (error || !data) return <div className="container page empty"><h2>{error ?? 'Order not found'}</h2><Link to="/orders" className="btn">My orders</Link></div>;
  return (
    <div className="container page">
      {justPaid && (
        <div className="notice success">
          <b>Payment successful!</b> Your key{data.order.items.length > 1 ? 's are' : ' is'} below and will always be in My orders.
        </div>
      )}
      <OrderCard o={data.order} />
      <Link to="/orders" className="link">
        ← All orders
      </Link>
    </div>
  );
}
