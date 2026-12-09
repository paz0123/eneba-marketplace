// All talking to the PHP backend goes through this file: one place for the base URL, the auth header and errors.

const BASE = ((import.meta.env.VITE_API_URL as string | undefined) ?? 'http://localhost:8000').replace(/\/$/, '');
const TOKEN_KEY = 'eneba_token';

export const tokenStore = {
  get: (): string | null => {
    try {
      return localStorage.getItem(TOKEN_KEY);
    } catch {
      return null;
    }
  },
  set: (t: string | null): void => {
    try {
      if (t) localStorage.setItem(TOKEN_KEY, t);
      else localStorage.removeItem(TOKEN_KEY);
    } catch {
      /* private mode: the session just won't survive a refresh */
    }
  },
};

export class ApiError extends Error {
  status: number;
  details: Record<string, any>;
  constructor(status: number, message: string, details: Record<string, any> = {}) {
    super(message);
    this.status = status;
    this.details = details;
  }
}

export async function api<T>(path: string, opts: { method?: string; body?: unknown; signal?: AbortSignal } = {}): Promise<T> {
  const headers: Record<string, string> = {};
  const token = tokenStore.get();
  if (token) headers.Authorization = `Bearer ${token}`;
  if (opts.body !== undefined) headers['Content-Type'] = 'application/json';

  let res: Response;
  try {
  // Free host's anti-bot page is skipped when the URL has i=1
  const sep = path.includes('?') ? '&' : '?';
  res = await fetch(`${BASE}${path}${sep}i=1`, {
      method: opts.method ?? 'GET',
      headers,
      body: opts.body !== undefined ? JSON.stringify(opts.body) : undefined,
      signal: opts.signal,
    });
  } catch (e) {
    if ((e as Error).name === 'AbortError') throw e;
    throw new ApiError(0, 'Cannot reach the server. Is the API running?');
  }
  const data = await res.json().catch(() => ({}));
  if (!res.ok) throw new ApiError(res.status, data.error ?? 'Request failed', data.details ?? {});
  return data as T;
}

// ---- types mirroring the JSON the backend sends ---------------------------------------------------

export interface ProductSummary {
  id: number;
  slug: string;
  title: string;
  platform: string;
  genre: string;
  publisher: string;
  release_year: number;
  rating: number;
  cover_hue: number;
  sales_count: number;
  price_cents: number;
  original_price_cents: number;
  discount_pct: number;
  offer_count: number;
  regions: string[];
}

export interface ProductList {
  items: ProductSummary[];
  total: number;
  page: number;
  pages: number;
  per_page: number;
  sort: string;
  query: string;
}

export interface Facet {
  name: string;
  count: number;
}

export interface Filters {
  platforms: Facet[];
  genres: Facet[];
  regions: Facet[];
  price_min_cents: number;
  price_max_cents: number;
  sorts: { value: string; label: string }[];
}

export interface Banner {
  id: number;
  title: string;
  subtitle: string;
  cta_label: string;
  cta_link: string;
  hue_from: number;
  hue_to: number;
}

export interface Offer {
  id: number;
  region: string;
  price_cents: number;
  original_price_cents: number;
  discount_pct: number;
  stock: number;
  seller: { id: number; name: string; rating: number; sales_count: number; response_mins: number };
}

export interface ProductDetail {
  product: {
    id: number;
    slug: string;
    title: string;
    description: string;
    platform: string;
    genre: string;
    publisher: string;
    release_year: number;
    rating: number;
    cover_hue: number;
  };
  offers: Offer[];
  related: ProductSummary[];
}

export interface CartLine {
  offer_id: number;
  qty: number;
  available: boolean;
  reason: string | null;
  stock?: number;
  unit_price_cents?: number;
  original_price_cents?: number;
  subtotal_cents?: number;
  region?: string;
  seller?: string;
  product?: { id: number; slug: string; title: string; platform: string; cover_hue: number };
}

export interface CartResult {
  lines: CartLine[];
  total_cents: number;
  ok: boolean;
}

export interface OrderItem {
  title: string;
  slug: string;
  platform: string;
  cover_hue: number;
  region: string;
  seller: string;
  price_cents: number;
  key: string | null;
}

export interface Order {
  id: number;
  total_cents: number;
  status: string;
  created_at: string;
  items: OrderItem[];
}

export interface User {
  id: number;
  email: string;
  name: string;
}
