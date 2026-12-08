import { useEffect, useState } from 'react';
import { api, type CartResult } from './api';
import type { CartItem } from './cart';

const EMPTY: CartResult = { lines: [], total_cents: 0, ok: true };

/** Asks the server for the TRUE price and stock of everything in the cart (the browser only knows offer ids). */
export function useCartLines(items: CartItem[]) {
  const [result, setResult] = useState<CartResult>(EMPTY);
  const [loading, setLoading] = useState(items.length > 0);
  const [error, setError] = useState<string | null>(null);
  const key = JSON.stringify(items);

  useEffect(() => {
    if (items.length === 0) {
      setResult(EMPTY);
      setLoading(false);
      return;
    }
    const ctrl = new AbortController();
    setLoading(true);
    api<CartResult>('/api/cart/validate', { method: 'POST', body: { items }, signal: ctrl.signal })
      .then((r) => {
        setResult(r);
        setError(null);
      })
      .catch((e: Error) => {
        if (e.name !== 'AbortError') setError(e.message);
      })
      .finally(() => setLoading(false));
    return () => ctrl.abort();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [key]);

  return { result, loading, error };
}
