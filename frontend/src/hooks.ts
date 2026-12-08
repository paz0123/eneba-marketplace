import { useEffect, useState } from 'react';
import { api } from './api';

export interface FetchState<T> {
  data: T | null;
  error: string | null;
  loading: boolean;
}

/** GET a path; refetches when the path changes; pass null to skip. Cancels stale requests. */
export function useApi<T>(path: string | null, reloadKey = 0): FetchState<T> {
  const [state, setState] = useState<FetchState<T>>({ data: null, error: null, loading: path !== null });

  useEffect(() => {
    if (path === null) return;
    const ctrl = new AbortController();
    setState((s) => ({ data: s.data, error: null, loading: true }));
    api<T>(path, { signal: ctrl.signal })
      .then((data) => setState({ data, error: null, loading: false }))
      .catch((e: Error) => {
        if (e.name !== 'AbortError') setState({ data: null, error: e.message, loading: false });
      });
    return () => ctrl.abort();
  }, [path, reloadKey]);

  return state;
}

export function useDebounced<T>(value: T, ms: number): T {
  const [v, setV] = useState(value);
  useEffect(() => {
    const t = setTimeout(() => setV(value), ms);
    return () => clearTimeout(t);
  }, [value, ms]);
  return v;
}
