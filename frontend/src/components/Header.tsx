import { useEffect, useRef, useState, type FormEvent } from 'react';
import { Link, useLocation, useNavigate } from 'react-router-dom';
import { api, type ProductSummary } from '../api';
import { useAuth } from '../auth';
import { useCart } from '../cart';
import { money } from '../format';
import { useDebounced } from '../hooks';
import Cover from './Cover';

/** Search box: lives in the header, so search works from every page. */
function SearchBox() {
  const navigate = useNavigate();
  const location = useLocation();
  const [value, setValue] = useState('');
  const [open, setOpen] = useState(false);
  const [items, setItems] = useState<ProductSummary[]>([]);
  const debounced = useDebounced(value.trim(), 200);
  const box = useRef<HTMLFormElement>(null);

  // Keep the input in sync with the URL (e.g. when arriving at /store?q=elden)
  useEffect(() => {
    if (location.pathname === '/store') setValue(new URLSearchParams(location.search).get('q') ?? '');
  }, [location.pathname, location.search]);

  // Fetch suggestions as the user types (debounced so we don't call the API on every keystroke)
  useEffect(() => {
    if (debounced.length < 2) {
      setItems([]);
      return;
    }
    const ctrl = new AbortController();
    api<{ items: ProductSummary[] }>('/api/search/suggest?q=' + encodeURIComponent(debounced), { signal: ctrl.signal })
      .then((r) => setItems(r.items))
      .catch(() => undefined);
    return () => ctrl.abort();
  }, [debounced]);

  // Click outside closes the dropdown
  useEffect(() => {
    const onDown = (e: MouseEvent) => {
      if (box.current && !box.current.contains(e.target as Node)) setOpen(false);
    };
    document.addEventListener('mousedown', onDown);
    return () => document.removeEventListener('mousedown', onDown);
  }, []);

  const submit = (e: FormEvent) => {
    e.preventDefault();
    setOpen(false);
    const q = value.trim();
    navigate(q ? `/store?q=${encodeURIComponent(q)}` : '/store');
  };

  return (
    <form className="search" onSubmit={submit} ref={box} role="search">
      <input
        type="search"
        placeholder="Search games, gift cards and more"
        value={value}
        onChange={(e) => {
          setValue(e.target.value);
          setOpen(true);
        }}
        onFocus={() => setOpen(true)}
        aria-label="Search"
      />
      <button type="submit" className="search-btn" aria-label="Search">
        🔍
      </button>
      {open && items.length > 0 && debounced.length >= 2 && (
        <div className="suggest">
          {items.map((p) => (
            <Link key={p.id} to={`/product/${p.slug}`} className="suggest-row" onClick={() => setOpen(false)}>
              <div className="suggest-cover">
                <Cover hue={p.cover_hue} title={p.title} />
              </div>
              <div className="suggest-text">
                <div className="suggest-title">{p.title}</div>
                <div className="muted small">{p.platform}</div>
              </div>
              <div className="price small-price">{money(p.price_cents)}</div>
            </Link>
          ))}
          <Link to={`/store?q=${encodeURIComponent(debounced)}`} className="suggest-all" onClick={() => setOpen(false)}>
            See all results for “{debounced}”
          </Link>
        </div>
      )}
    </form>
  );
}

export default function Header() {
  const { user, logout } = useAuth();
  const { count } = useCart();
  const navigate = useNavigate();

  return (
    <header className="header">
      <div className="container header-inner">
        <Link to="/" className="logo" aria-label="Eneba home">
          eneba<span>.</span>
        </Link>
        <Link to="/store" className="nav-link">
          Store
        </Link>
        <SearchBox />
        <nav className="header-actions">
          {user ? (
            <>
              <Link to="/orders" className="nav-link">
                My orders
              </Link>
              <span className="nav-user" title={user.email}>
                Hi, {user.name.split(' ')[0]}
              </span>
              <button
                className="link-btn"
                onClick={() => {
                  logout();
                  navigate('/');
                }}
              >
                Sign out
              </button>
            </>
          ) : (
            <>
              <Link to="/login" className="nav-link">
                Sign in
              </Link>
              <Link to="/register" className="btn btn-small">
                Sign up
              </Link>
            </>
          )}
          <Link to="/cart" className="cart-link" aria-label={`Cart, ${count} items`}>
            🛒
            {count > 0 && <span className="cart-count">{count}</span>}
          </Link>
        </nav>
      </div>
    </header>
  );
}
