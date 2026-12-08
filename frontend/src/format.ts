const eur = new Intl.NumberFormat('en-IE', { style: 'currency', currency: 'EUR' });

/** 1999 -> "€19.99". Prices travel as integer cents; we only convert here, for display. */
export const money = (cents: number): string => eur.format(cents / 100);

/** Cover art is generated from the product's hue: no image files needed. */
export const coverGradient = (hue: number): string =>
  `linear-gradient(135deg, hsl(${hue} 70% 38%) 0%, hsl(${(hue + 40) % 360} 75% 22%) 100%)`;

export const formatDate = (s: string): string => {
  const d = new Date(s.replace(' ', 'T') + 'Z');
  return isNaN(d.getTime()) ? s : d.toLocaleString();
};
