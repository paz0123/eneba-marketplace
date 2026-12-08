import { coverGradient } from '../format';

/** Generated cover art: gradient from the product hue + initials. Stands in for real game artwork. */
export default function Cover({ hue, title, platform, large = false }: { hue: number; title: string; platform?: string; large?: boolean }) {
  const initials = title
    .replace(/[^A-Za-z0-9 ]/g, '')
    .split(' ')
    .filter(Boolean)
    .slice(0, 3)
    .map((w) => w[0])
    .join('')
    .toUpperCase();
  return (
    <div className={'cover' + (large ? ' cover-large' : '')} style={{ background: coverGradient(hue) }} role="img" aria-label={title}>
      <span className="cover-initials">{initials}</span>
      {platform && <span className="cover-platform">{platform}</span>}
    </div>
  );
}
