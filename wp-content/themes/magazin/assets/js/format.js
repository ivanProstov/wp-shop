// Форматирование цен и текстов

export function formatPrice(n) {
  const [int, frac] = Number(n).toFixed(2).split('.');
  const spaced = int.replace(/\B(?=(\d{3})+(?!\d))/g, '\u00A0');
  return spaced + ',' + frac + '\u00A0BYN';
}

// plural(5, ['отзыв', 'отзыва', 'отзывов']) → «отзывов»
export function plural(n, forms) {
  const a = Math.abs(n) % 100;
  const b = a % 10;
  if (a > 10 && a < 20) return forms[2];
  if (b > 1 && b < 5) return forms[1];
  if (b === 1) return forms[0];
  return forms[2];
}

export function escapeHtml(s) {
  return String(s).replace(/[&<>"']/g, (ch) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch]);
}

export const normalize = (s) => String(s).toLowerCase().replaceAll('ё', 'е').trim();
