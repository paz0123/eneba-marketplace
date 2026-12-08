import { useRef, useState, type FormEvent } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { api, ApiError, type Order } from '../api';
import { useCart } from '../cart';
import { money } from '../format';
import { useCartLines } from '../useCartLines';

const groupDigits = (v: string) => v.replace(/\D/g, '').slice(0, 19).replace(/(.{4})/g, '$1 ').trim();
const formatExp = (v: string) => {
  const d = v.replace(/\D/g, '').slice(0, 4);
  return d.length > 2 ? `${d.slice(0, 2)}/${d.slice(2)}` : d;
};

/** Checkout: only reachable when signed in (see <Protected> in App.tsx). Payment is simulated by the backend. */
export default function Checkout() {
  const cart = useCart();
  const navigate = useNavigate();
  const { result, loading } = useCartLines(cart.items);
  const [card, setCard] = useState({ name: '', number: '', exp: '', cvc: '' });
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [message, setMessage] = useState<string | null>(null);
  const [paying, setPaying] = useState(false);
  const submitting = useRef(false); // blocks double-clicks: one payment per click

  if (cart.items.length === 0) {
    return (
      <div className="container page empty">
        <h1>Nothing to pay for</h1>
        <Link to="/store" className="btn">
          Browse the store
        </Link>
      </div>
    );
  }

  const pay = async (e: FormEvent) => {
    e.preventDefault();
    if (submitting.current) return;
    submitting.current = true;
    setPaying(true);
    setErrors({});
    setMessage(null);
    try {
      const r = await api<{ order: Order }>('/api/checkout', { method: 'POST', body: { items: cart.items, payment: card } });
      cart.clear();
      navigate(`/orders/${r.order.id}`, { replace: true, state: { justPaid: true } });
    } catch (err) {
      if (err instanceof ApiError) {
        if (err.status === 422) setErrors(err.details as Record<string, string>);
        if (err.status === 409) setMessage(err.message + ' Go back to your cart to review it.');
        else setMessage(err.message);
      } else setMessage('Unexpected error');
      submitting.current = false;
      setPaying(false);
    }
  };

  return (
    <div className="container page">
      <h1>Checkout</h1>
      <div className="cart-layout">
        <form className="panel" onSubmit={pay} noValidate>
          <h2>Payment</h2>
          <div className="notice info">
            Simulated payment: no real money is charged. Use <b>4242 4242 4242 4242</b> with any future date and CVC. Use{' '}
            <b>4000 0000 0000 0002</b> to see a declined card.
          </div>
          {message && <div className="notice error">{message}</div>}
          <label className="field">
            <span>Name on card</span>
            <input value={card.name} onChange={(e) => setCard({ ...card, name: e.target.value })} autoComplete="cc-name" />
          </label>
          <label className="field">
            <span>Card number</span>
            <input
              value={card.number}
              onChange={(e) => setCard({ ...card, number: groupDigits(e.target.value) })}
              inputMode="numeric"
              autoComplete="cc-number"
              placeholder="4242 4242 4242 4242"
              aria-invalid={!!errors.number}
            />
            {errors.number && <small className="field-error">{errors.number}</small>}
          </label>
          <div className="field-row">
            <label className="field">
              <span>Expiry (MM/YY)</span>
              <input value={card.exp} onChange={(e) => setCard({ ...card, exp: formatExp(e.target.value) })} inputMode="numeric" autoComplete="cc-exp" placeholder="12/30" aria-invalid={!!errors.exp} />
              {errors.exp && <small className="field-error">{errors.exp}</small>}
            </label>
            <label className="field">
              <span>CVC</span>
              <input value={card.cvc} onChange={(e) => setCard({ ...card, cvc: e.target.value.replace(/\D/g, '').slice(0, 4) })} inputMode="numeric" autoComplete="cc-csc" placeholder="123" aria-invalid={!!errors.cvc} />
              {errors.cvc && <small className="field-error">{errors.cvc}</small>}
            </label>
          </div>
          <button className="btn btn-block" disabled={paying || loading || !result.ok}>
            {paying ? 'Processing…' : `Pay ${money(result.total_cents)}`}
          </button>
          {!result.ok && !loading && (
            <p className="warn small">
              Something in your cart changed. <Link to="/cart">Review your cart</Link>.
            </p>
          )}
        </form>

        <aside className="summary">
          <h2>Your order</h2>
          {result.lines.map((l) => (
            <div key={l.offer_id} className="summary-row">
              <span>
                {l.product?.title ?? 'Unavailable item'} × {l.qty}
              </span>
              <span>{l.unit_price_cents !== undefined ? money(l.unit_price_cents * l.qty) : '-'}</span>
            </div>
          ))}
          <div className="summary-row summary-total">
            <span>Total</span>
            <span className="price">{money(result.total_cents)}</span>
          </div>
          <p className="muted small">Your keys appear on the next page and in My orders right after payment.</p>
        </aside>
      </div>
    </div>
  );
}
