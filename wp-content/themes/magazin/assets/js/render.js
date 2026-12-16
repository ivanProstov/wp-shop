// Общие функции отрисовки: иконки, карточка товара, хлебные крошки, пустые состояния
import { imgUrl, discountPercent, CATEGORIES, getProduct } from './data.js';
import { formatPrice, plural, escapeHtml as esc } from './format.js';
import { isFav } from './store.js';

export const productUrl = (id) => {
  const product = getProduct(id);
  if (product && product.url) return product.url;
  return window.SHOP.urls.product.replace('%id%', encodeURIComponent(id));
};
export const categoryUrl = (cat) => (cat ? window.SHOP.urls.catalog.replace('%cat%', encodeURIComponent(cat)) : window.SHOP.urls.catalogAll);
export const searchUrl = (q = '') => window.SHOP.urls.search + (q ? '?q=' + encodeURIComponent(q) : '');
export const homeUrl = () => window.SHOP.urls.home;
export const cartUrl = () => window.SHOP.urls.cart;
export const favoritesUrl = () => window.SHOP.urls.favorites;

const svg = (body, size = 20) =>
  `<svg width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${body}</svg>`;

export const icons = {
  heart: svg('<path d="M12 20.5s-7.5-4.6-9.2-9.3C1.7 8 3.4 4.8 6.6 4.5c2-.2 3.7.9 5.4 3 1.7-2.1 3.4-3.2 5.4-3 3.2.3 4.9 3.5 3.8 6.7-1.7 4.7-9.2 9.3-9.2 9.3z"/>'),
  cart: svg('<path d="M3 4h2.2l2.1 10.2a1.5 1.5 0 0 0 1.5 1.2h8.2a1.5 1.5 0 0 0 1.5-1.1L20.4 8H6.2"/><circle cx="9.5" cy="19.5" r="1.4"/><circle cx="17" cy="19.5" r="1.4"/>'),
  search: svg('<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/>', 18),
  burger: svg('<path d="M4 7h16M4 12h16M4 17h16"/>', 22),
  close: svg('<path d="M6 6l12 12M18 6 6 18"/>', 18),
  trash: svg('<path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3"/>', 18),
  filter: svg('<path d="M4 6h16M7 12h10M10 18h4"/>', 18),
  truck: svg('<path d="M3 6h11v10H3zM14 10h4l3 3v3h-7"/><circle cx="7.5" cy="17.5" r="1.7"/><circle cx="17.5" cy="17.5" r="1.7"/>', 24),
  shield: svg('<path d="M12 3 5 6v5.5c0 4.4 2.9 8 7 9.5 4.1-1.5 7-5.1 7-9.5V6z"/><path d="m9 12 2.2 2.2L15.5 10"/>', 24),
  refresh: svg('<path d="M20 11a8 8 0 0 0-14.5-3.5L4 9M4 4v5h5M4 13a8 8 0 0 0 14.5 3.5L20 15M20 20v-5h-5"/>', 24),
  wallet: svg('<path d="M4 7a2 2 0 0 1 2-2h12v4M4 7v10a2 2 0 0 0 2 2h14V9H6a2 2 0 0 1-2-2z"/><circle cx="16.5" cy="14" r="1"/>', 24),
  arrow: svg('<path d="M5 12h14M13 6l6 6-6 6"/>', 18),
  check: svg('<path d="m5 12.5 4.5 4.5L19 7.5"/>', 18),
  plus: svg('<path d="M12 5v14M5 12h14"/>', 16),
  minus: svg('<path d="M5 12h14"/>', 16),
};

export function stars(rating) {
  const full = Math.round(rating);
  let s = '';
  for (let i = 1; i <= 5; i++) s += `<span class="star ${i <= full ? 'is-on' : ''}">★</span>`;
  return `<span class="stars" role="img" aria-label="Рейтинг ${rating} из 5">${s}</span>`;
}

export function reviewsText(n) {
  return n + ' ' + plural(n, ['отзыв', 'отзыва', 'отзывов']);
}

export function badgeList(p) {
  const list = [];
  const d = discountPercent(p);
  if (d) list.push({ kind: 'sale', text: '−' + d + '%' });
  if (p.badge === 'hit') list.push({ kind: 'hit', text: 'Хит' });
  if (p.badge === 'new') list.push({ kind: 'new', text: 'Новинка' });
  return list;
}

export function priceHtml(p) {
  return `<span class="price__now">${formatPrice(p.price)}</span>${p.oldPrice ? `<s class="price__old">${formatPrice(p.oldPrice)}</s>` : ''}`;
}

// «Кроссовки Runa Air» → бренд выделен жирным
function titleHtml(p) {
  const i = p.name.indexOf(p.brand);
  if (i < 0) return esc(p.name);
  return esc(p.name.slice(0, i)) + '<b>' + esc(p.brand) + '</b>' + esc(p.name.slice(i + p.brand.length));
}

export function productCard(p, opts = {}) {
  const fav = isFav(p.id);
  const badges = badgeList(p).slice(0, 2).map((b) => `<span class="badge badge--${b.kind}">${b.text}</span>`).join('');
  return `
  <article class="card reveal" data-id="${p.id}">
    <a class="card__media" href="${productUrl(p.id)}" aria-label="${esc(p.name)}">
      <span class="card__badges">${badges}</span>
      <img src="${imgUrl(p, 0)}" alt="${esc(p.name)}" width="800" height="600" loading="lazy" decoding="async">
    </a>
    <button type="button" class="fav-btn ${fav ? 'is-active' : ''}" data-toggle-fav="${p.id}" aria-pressed="${fav}" aria-label="В избранное">${icons.heart}</button>
    <div class="card__body">
      <a class="card__title" href="${productUrl(p.id)}">${titleHtml(p)}</a>
      <p class="card__sub">${esc(p.short)}</p>
      <div class="rating">${stars(p.rating)}<span class="rating__count">${reviewsText(p.reviews)}</span></div>
      <div class="card__buy">
        <div class="price">${priceHtml(p)}</div>
        ${p.external
          ? `<a class="btn btn--accent btn--sm" href="${esc(p.externalUrl)}" target="_blank" rel="nofollow sponsored noopener">${esc(p.buttonText || 'Перейти к товару')}</a>`
          : p.grouped
            ? `<a class="btn btn--accent btn--sm" href="${productUrl(p.id)}">Выбрать товары</a>`
            : p.variable
              ? `<a class="btn btn--accent btn--sm" href="${productUrl(p.id)}">Выбрать вариант</a>`
          : `<button type="button" class="btn btn--accent btn--sm" data-add-cart="${p.id}">В корзину</button>`}
      </div>
      ${typeof opts.footer === 'function' ? opts.footer(p) : opts.footer || ''}
    </div>
  </article>`;
}

export function productGrid(list, opts) {
  return `<div class="grid">${list.map((p) => productCard(p, opts)).join('')}</div>`;
}

export function breadcrumbs(items) {
  const parts = items.map((it, i) => {
    const last = i === items.length - 1;
    return last || !it.href
      ? `<li aria-current="page">${esc(it.label)}</li>`
      : `<li><a href="${it.href}">${esc(it.label)}</a></li>`;
  });
  return `<nav class="breadcrumbs" aria-label="Хлебные крошки"><ol>${parts.join('')}</ol></nav>`;
}

export function categoryLinks(cls = 'chip-link') {
  return CATEGORIES.map((c) => `<a class="${cls}" href="${categoryUrl(c.id)}">${c.name}</a>`).join('');
}

export function emptyState({ icon = 'search', title, text, actions = '' }) {
  return `<div class="empty reveal">
    <div class="empty__icon">${icons[icon] || icons.search}</div>
    <h2 class="empty__title">${title}</h2>
    <p class="empty__text">${text}</p>
    <div class="empty__actions">${actions}</div>
  </div>`;
}
