import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';

export interface CartItem {
  offer_id: number;
  qty: number;
}

export const MAX_QTY = 5;
const KEY = 'eneba_cart';

interface CartValue {
  items: CartItem[];
  count: number;
  add: (offerId: number, qty?: number) => void;
  setQty: (offerId: number, qty: number) => void;
  remove: (offerId: number) => void;
  clear: () => void;
}

const CartContext = createContext<CartValue | null>(null);

function load(): CartItem[] {
  try {
    const raw = JSON.parse(localStorage.getItem(KEY) ?? '[]');
    if (!Array.isArray(raw)) return [];
    return raw
      .filter((r) => r && Number.isInteger(r.offer_id) && Number.isInteger(r.qty))
      .map((r) => ({ offer_id: r.offer_id, qty: Math.max(1, Math.min(MAX_QTY, r.qty)) }));
  } catch {
    return [];
  }
}

/**
 * The cart is ONLY a list of {offer_id, qty} in localStorage. No prices are stored here, because prices
 * must come from the server (see POST /api/cart/validate), otherwise a user could edit their own prices.
 */
export function CartProvider({ children }: { children: ReactNode }) {
  const [items, setItems] = useState<CartItem[]>(load);

  useEffect(() => {
    try {
      localStorage.setItem(KEY, JSON.stringify(items));
    } catch {
      /* ignore */
    }
  }, [items]);

  const add = useCallback((offerId: number, qty = 1) => {
    setItems((cur) => {
      const found = cur.find((i) => i.offer_id === offerId);
      if (found) return cur.map((i) => (i.offer_id === offerId ? { ...i, qty: Math.min(MAX_QTY, i.qty + qty) } : i));
      return [...cur, { offer_id: offerId, qty: Math.min(MAX_QTY, qty) }];
    });
  }, []);
  const setQty = useCallback((offerId: number, qty: number) => {
    setItems((cur) => cur.map((i) => (i.offer_id === offerId ? { ...i, qty: Math.max(1, Math.min(MAX_QTY, qty)) } : i)));
  }, []);
  const remove = useCallback((offerId: number) => setItems((cur) => cur.filter((i) => i.offer_id !== offerId)), []);
  const clear = useCallback(() => setItems([]), []);

  const value = useMemo(
    () => ({ items, count: items.reduce((n, i) => n + i.qty, 0), add, setQty, remove, clear }),
    [items, add, setQty, remove, clear]
  );
  return <CartContext.Provider value={value}>{children}</CartContext.Provider>;
}

export function useCart(): CartValue {
  const ctx = useContext(CartContext);
  if (!ctx) throw new Error('useCart must be used inside <CartProvider>');
  return ctx;
}
