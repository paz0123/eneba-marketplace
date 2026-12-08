import { useEffect, useState } from 'react';
import { useSearchParams } from 'react-router-dom';
import type { Facet, Filters, ProductList } from '../api';
import { useApi } from '../hooks';
import ProductCard from '../components/ProductCard';

const csv = (v: string | null): string[] => (v ? v.split(',').filter(Boolean) : []);

/** A group of checkboxes (platform / region / genre). */
function CheckGroup({ title, options, selected, onChange }: { title: string; options: Facet[]; selected: string[]; onChange: (next: string[]) => void }) {
  const [showAll, setShowAll] = useState(false);
  const visible = showAll ? options : options.slice(0, 8);
  const toggle = (name: string) => onChange(selected.includes(name) ? selected.filter((s) => s !== name) : [...selected, name]);
  return (
    <fieldset className="filter-group">
      <legend>{title}</legend>
      {visible.map((o) => (
        <label key={o.name} className="check">
          <input type="checkbox" checked={selected.includes(o.name)} onChange={() => toggle(o.name)} />
          <span>{o.name}</span>
          <span className="muted small">{o.count}</span>
        </label>
      ))}
      {options.length > 8 && (
        <button type="button" className="link-btn" onClick={() => setShowAll((s) => !s)}>
          {showAll ? 'Show less' : `Show all (${options.length})`}
        </button>
      )}
    </fieldset>
  );
}

/**
 * The Store AND the search results page. All state lives in the URL (?q=&platform=&sort=...), so every
 * filtered view can be shared, bookmarked, and the back button just works.
 */
export default function Store() {
  const [params, setParams] = useSearchParams();
  const filters = useApi<Filters>('/api/filters');
  const [showFilters, setShowFilters] = useState(false);

  const q = params.get('q') ?? '';
  const platforms = csv(params.get('platform'));
  const regions = csv(params.get('region'));
  const genres = csv(params.get('genre'));
  const sort = params.get('sort') ?? '';
  const page = Number(params.get('page') ?? '1') || 1;

  // Price inputs are typed freely, applied when the user leaves the field or presses Enter
  const [minP, setMinP] = useState(params.get('min_price') ?? '');
  const [maxP, setMaxP] = useState(params.get('max_price') ?? '');
  useEffect(() => {
    setMinP(params.get('min_price') ?? '');
    setMaxP(params.get('max_price') ?? '');
  }, [params]);

  /** Change some params; any change except paging resets to page 1. */
  const update = (patch: Record<string, string | null>) => {
    const next = new URLSearchParams(params);
    for (const [k, v] of Object.entries(patch)) {
      if (v === null || v === '') next.delete(k);
      else next.set(k, v);
    }
    if (!('page' in patch)) next.delete('page');
    setParams(next);
  };

  const apiQuery = new URLSearchParams(params);
  if (!apiQuery.get('per_page')) apiQuery.set('per_page', '24');
  const list = useApi<ProductList>('/api/products?' + apiQuery.toString());

  const activeCount = platforms.length + regions.length + genres.length + (params.get('min_price') ? 1 : 0) + (params.get('max_price') ? 1 : 0);
  const effectiveSort = sort || list.data?.sort || 'popular';

  const filterPanel = filters.data && (
    <aside className={'filters' + (showFilters ? ' open' : '')}>
      <CheckGroup title="Platform" options={filters.data.platforms} selected={platforms} onChange={(v) => update({ platform: v.join(',') })} />
      <CheckGroup title="Region" options={filters.data.regions} selected={regions} onChange={(v) => update({ region: v.join(',') })} />
      <CheckGroup title="Genre" options={filters.data.genres} selected={genres} onChange={(v) => update({ genre: v.join(',') })} />
      <fieldset className="filter-group">
        <legend>Price (EUR)</legend>
        <form
          className="price-inputs"
          onSubmit={(e) => {
            e.preventDefault();
            update({ min_price: minP, max_price: maxP });
          }}
        >
          <input inputMode="decimal" placeholder={String(Math.floor(filters.data.price_min_cents / 100))} value={minP} onChange={(e) => setMinP(e.target.value)} aria-label="Minimum price" />
          <span>–</span>
          <input inputMode="decimal" placeholder={String(Math.ceil(filters.data.price_max_cents / 100))} value={maxP} onChange={(e) => setMaxP(e.target.value)} aria-label="Maximum price" />
          <button className="btn btn-small" type="submit">
            Apply
          </button>
        </form>
      </fieldset>
      {activeCount > 0 && (
        <button className="link-btn" onClick={() => setParams(q ? { q } : {})}>
          Clear all filters
        </button>
      )}
    </aside>
  );

  return (
    <div className="container page">
      <div className="store-head">
        <div>
          <h1>{q ? `Results for “${q}”` : 'All products'}</h1>
          {list.data && (
            <div className="muted">
              {list.data.total} product{list.data.total === 1 ? '' : 's'}
            </div>
          )}
        </div>
        <div className="store-controls">
          <button className="btn btn-ghost filters-toggle" onClick={() => setShowFilters((s) => !s)}>
            Filters{activeCount ? ` (${activeCount})` : ''}
          </button>
          <label className="sort">
            <span className="muted small">Sort by</span>
            <select value={effectiveSort} onChange={(e) => update({ sort: e.target.value })}>
              {(filters.data?.sorts ?? [{ value: effectiveSort, label: '…' }]).map((s) => (
                <option key={s.value} value={s.value}>
                  {s.label}
                </option>
              ))}
            </select>
          </label>
        </div>
      </div>

      <div className="store-layout">
        {filterPanel}
        <div className="store-results">
          {list.error && <div className="notice">{list.error}</div>}
          {list.loading && !list.data && (
            <div className="grid">
              {Array.from({ length: 8 }, (_, i) => (
                <div key={i} className="card skeleton" />
              ))}
            </div>
          )}
          {list.data && list.data.items.length === 0 && (
            <div className="empty">
              <h2>No products found</h2>
              <p className="muted">Try a different spelling or remove some filters.</p>
              {(activeCount > 0 || q) && (
                <button className="btn" onClick={() => setParams({})}>
                  Reset search
                </button>
              )}
            </div>
          )}
          {list.data && list.data.items.length > 0 && (
            <div className={'grid' + (list.loading ? ' dim' : '')}>
              {list.data.items.map((p) => (
                <ProductCard key={p.id} p={p} />
              ))}
            </div>
          )}
          {list.data && list.data.pages > 1 && (
            <div className="pager">
              <button className="btn btn-ghost" disabled={page <= 1} onClick={() => update({ page: String(page - 1) })}>
                ← Previous
              </button>
              <span className="muted">
                Page {list.data.page} of {list.data.pages}
              </span>
              <button className="btn btn-ghost" disabled={page >= list.data.pages} onClick={() => update({ page: String(page + 1) })}>
                Next →
              </button>
            </div>
          )}
        </div>
      </div>
    </div>
  );
}
