import { Link, useNavigate } from 'react-router-dom';
import { MAX_QTY, useCart } from '../cart';
import { money } from '../format';
import { useCartLines } from '../useCartLines';
import Cover from '../components/Cover';

export default function Cart() {
  const cart = useCart();
  const navigate = useNavigate();
  const { result, loading, error } = useCartLines(cart.items);

  if (cart.items.length === 0) {
    return (
      <div className="container page empty">
        <h1>Your cart is empty</h1>
        <p className="muted">Find something you like and compare offers from several sellers.</p>
        <Link to="/store" className="btn">
          Browse the store
        </Link>
      </div>
    );
  }

  return (
    <div className="container page">
      <h1>Your cart</h1>
      {error && <div className="notice">{error}</div>}
      <div className="cart-layout">
        <div className="cart-lines">
          {result.lines.map((l) => (
            <div key={l.offer_id} className={'cart-line' + (l.available ? '' : ' unavailable')}>
              {l.product ? (
                <Link to={`/product/${l.product.slug}`} className="cart-cover">
                  <Cover hue={l.product.cover_hue} title={l.product.title} />
                </Link>
              ) : (
                <div className="cart-cover" />
              )}
              <div className="cart-info">
                <div className="cart-title">{l.product ? l.product.title : 'Item no longer available'}</div>
                {l.product && (
                  <div className="muted small">
                    {l.product.platform} · {l.region} · sold by {l.seller}
                  </div>
                )}
                {!l.available && <div className="warn small">{l.reason}</div>}
                {!l.available && (l.stock ?? 0) > 0 && (
                  <button className="link-btn" onClick={() => cart.setQty(l.offer_id, l.stock ?? 1)}>
                    Set quantity to {l.stock}
                  </button>
                )}
              </div>
              {l.unit_price_cents !== undefined && (
                <>
                  <select
                    value={l.qty}
                    onChange={(e) => cart.setQty(l.offer_id, Number(e.target.value))}
                    aria-label="Quantity"
                  >
                    {Array.from({ length: Math.min(MAX_QTY, Math.max(l.stock ?? 1, l.qty)) }, (_, i) => i + 1).map((n) => (
                      <option key={n} value={n}>
                        {n}
                      </option>
                    ))}
                  </select>
                  <div className="cart-price price">{money(l.unit_price_cents * l.qty)}</div>
                </>
              )}
              <button className="icon-btn" onClick={() => cart.remove(l.offer_id)} aria-label="Remove from cart">
                ✕
              </button>
            </div>
          ))}
          {loading && <div className="muted small">Updating prices…</div>}
        </div>

        <aside className="summary">
          <h2>Order summary</h2>
          <div className="summary-row">
            <span>Items ({cart.count})</span>
            <span>{money(result.total_cents)}</span>
          </div>
          <div className="summary-row summary-total">
            <span>Total</span>
            <span className="price">{money(result.total_cents)}</span>
          </div>
          <button className="btn btn-block" disabled={loading || !result.ok || result.lines.length === 0} onClick={() => navigate('/checkout')}>
            Go to checkout
          </button>
          {!result.ok && <p className="warn small">Fix the highlighted items to continue.</p>}
          <p className="muted small">You will be asked to sign in before paying.</p>
        </aside>
      </div>
    </div>
  );
}
