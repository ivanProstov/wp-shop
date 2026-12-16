// Поиск идёт по каталогу WooCommerce, который тема кладёт в window.SHOP.products.
import { PRODUCTS, getCategory } from '../data.js';
import { mountLayout, observeReveals } from '../layout.js';
import { breadcrumbs, emptyState, productGrid, categoryLinks, icons, searchUrl, homeUrl } from '../render.js';
import { plural, normalize, escapeHtml as esc } from '../format.js';

mountLayout();

document.getElementById('search-breadcrumbs').innerHTML = breadcrumbs([{ label: 'Главная', href: homeUrl() }, { label: 'Поиск' }]);
document.getElementById('search-icon').innerHTML = icons.search;

const input = document.getElementById('search-input');
const clear = document.getElementById('search-clear');
const root = document.getElementById('search-root');
const countEl = document.getElementById('search-count');
const hints = document.getElementById('search-hints');

const stem = (t) => (t.length >= 6 ? t.slice(0, -2) : t);
const index = PRODUCTS.map((p) => ({ p, hay: normalize([p.name, p.brand, getCategory(p.cat).name, p.cat, p.short].join(' ')) }));

// Поиск по названию, категории и бренду без учёта регистра; все слова запроса должны встретиться
export function search(q) {
  const tokens = normalize(q).split(/\s+/).filter(Boolean).map(stem);
  if (!tokens.length) return PRODUCTS;
  return index.filter(({ hay }) => tokens.every((t) => hay.includes(t))).map(({ p }) => p);
}

hints.innerHTML = `Часто ищут: ${['Runa', 'Sonora', 'наушники', 'рюкзак', 'Velto'].map((h) => `<a href="${searchUrl(h)}" data-hint="${h}">${h}</a>`).join('')}`;

function render(q) {
  const list = search(q);
  const n = list.length;
  const word = plural(n, ['товар', 'товара', 'товаров']);
  clear.hidden = !q;
  if (q.trim()) {
    countEl.textContent = n ? `найдено: ${n} ${word}` : '';
    document.title = `«${q.trim()}» — поиск — Магазин`;
  } else {
    countEl.textContent = `все товары: ${n}`;
    document.title = 'Поиск — Магазин';
  }
  root.innerHTML = n
    ? (q.trim() ? `<p class="results-line">По запросу <b>«${esc(q.trim())}»</b> найдено ${n} ${word}</p>` : `<p class="results-line">Введите запрос, чтобы сузить список. Пока показаны все товары.</p>`) + productGrid(list)
    : emptyState({
        title: 'Ничего не найдено',
        text: `По запросу «${esc(q.trim())}» товаров нет. Проверьте написание или выберите категорию.`,
        actions: `<div class="empty__links">${categoryLinks()}</div><button type="button" class="btn btn--ghost" id="search-reset">Сбросить поиск</button>`,
      });
  observeReveals(root);
}

input.addEventListener('input', () => {
  const q = input.value;
  history.replaceState(null, '', q.trim() ? searchUrl(q.trim()) : searchUrl());
  render(q);
});
document.getElementById('search-form').addEventListener('submit', (e) => e.preventDefault());
clear.addEventListener('click', (event) => {
  event.preventDefault();
  input.value = '';
  history.replaceState(null, '', searchUrl());
  render('');
  input.focus();
});
root.addEventListener('click', (e) => { if (e.target.closest('#search-reset')) clear.click(); });
hints.addEventListener('click', (e) => {
  const a = e.target.closest('[data-hint]');
  if (!a) return;
  e.preventDefault();
  input.value = a.dataset.hint;
  input.dispatchEvent(new Event('input'));
});

input.value = new URLSearchParams(location.search).get('q') || '';
render(input.value);
