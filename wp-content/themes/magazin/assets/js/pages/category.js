// Список, фильтры и сортировка берутся из товаров WooCommerce (window.SHOP.products).
import { CATEGORIES, PRODUCTS, getCategory, productsByCat, discountPercent } from '../data.js';
import { mountLayout, observeReveals } from '../layout.js';
import { productGrid, breadcrumbs, emptyState, categoryUrl, categoryLinks, icons, homeUrl, searchUrl } from '../render.js';
import { plural, escapeHtml as esc } from '../format.js';

mountLayout();

const params = new URLSearchParams(location.search);
const cat = getCategory(window.SHOP.cat || params.get('cat'));
const base = cat ? productsByCat(cat.id) : PRODUCTS;

// ── заголовок, крошки ──
document.getElementById('cat-breadcrumbs').innerHTML = breadcrumbs(
  cat ? [{ label: 'Главная', href: homeUrl() }, { label: 'Каталог', href: categoryUrl() }, { label: cat.name }] : [{ label: 'Главная', href: homeUrl() }, { label: 'Каталог' }],
);
document.getElementById('cat-title').textContent = cat ? cat.title : 'Все товары';
document.title = (cat ? cat.title : 'Каталог') + ' — Магазин';

// ── границы фильтров ──
const prices = base.map((p) => p.price);
const LO = Math.floor(Math.min(...prices) / 10) * 10;
const HI = Math.ceil(Math.max(...prices) / 10) * 10;
const brands = [...new Set(base.map((p) => p.brand))].sort();
const sizes = cat && cat.sizeLabel ? [...new Set(base.flatMap((p) => p.sizes))].sort((a, b) => a - b) : [];

const state = {
  min: LO,
  max: HI,
  brands: new Set(),
  sizes: new Set(),
  sort: ['popular', 'price-asc', 'price-desc', 'discount', 'rating', 'new'].includes(params.get('sort')) ? params.get('sort') : 'popular',
};

const PAGE_SIZE = 21;
const requestedPage = Number(params.get('page'));
let page = Number.isInteger(requestedPage) && requestedPage > 0 ? requestedPage : 1;

// ── боковая панель ──
const filtersEl = document.getElementById('filters');
const catList = CATEGORIES.map((c) => {
  const n = productsByCat(c.id).length;
  return `<li><a class="filters__cat ${cat && cat.id === c.id ? 'is-active' : ''}" href="${categoryUrl(c.id)}"><span>${c.name}</span><b>${n}</b></a></li>`;
}).join('');
const allLink = `<li><a class="filters__cat ${!cat ? 'is-active' : ''}" href="${categoryUrl()}"><span>Все товары</span><b>${PRODUCTS.length}</b></a></li>`;

filtersEl.innerHTML = `
  <div class="filters__head"><strong>Фильтры</strong><button type="button" class="icon-btn" id="filters-close" aria-label="Закрыть фильтры">${icons.close}</button></div>
  <section class="filters__block"><h2 class="filters__title">Категории</h2><ul class="filters__cats">${allLink}${catList}</ul></section>
  <section class="filters__block">
    <h2 class="filters__title">Цена, BYN</h2>
    <div class="price-inputs">
      <label><span class="visually-hidden">Цена от</span><input type="number" inputmode="numeric" id="p-min" min="${LO}" max="${HI}" placeholder="от ${LO}"></label>
      <label><span class="visually-hidden">Цена до</span><input type="number" inputmode="numeric" id="p-max" min="${LO}" max="${HI}" placeholder="до ${HI}"></label>
    </div>
    <div class="range" id="range" style="--a:0;--b:100">
      <span class="range__track"></span><span class="range__fill"></span>
      <input type="range" id="r-min" min="${LO}" max="${HI}" step="1" value="${LO}" aria-label="Минимальная цена">
      <input type="range" id="r-max" min="${LO}" max="${HI}" step="1" value="${HI}" aria-label="Максимальная цена">
    </div>
  </section>
  <section class="filters__block"><h2 class="filters__title">Бренд</h2><div class="checks">
    ${brands.map((b) => `<label class="check"><input type="checkbox" value="${esc(b)}" data-brand><span class="check__box"></span><span class="check__label">${esc(b)}</span><b>${base.filter((p) => p.brand === b).length}</b></label>`).join('')}
  </div></section>
  ${sizes.length ? `<section class="filters__block"><h2 class="filters__title">${cat.sizeLabel}</h2><div class="sizes">${sizes.map((s) => `<button type="button" class="size-btn" data-size="${s}" aria-pressed="false">${s}</button>`).join('')}</div></section>` : ''}
  <div class="filters__foot"><button type="button" class="btn btn--ghost btn--sm" id="filters-reset">Сбросить</button><button type="button" class="btn btn--accent btn--sm" id="filters-apply">Показать</button></div>`;

const $ = (id) => document.getElementById(id);
const pMin = $('p-min'), pMax = $('p-max'), rMin = $('r-min'), rMax = $('r-max'), range = $('range');

function paintRange() {
  range.style.setProperty('--a', ((state.min - LO) / (HI - LO)) * 100);
  range.style.setProperty('--b', ((state.max - LO) / (HI - LO)) * 100);
  rMin.value = state.min;
  rMax.value = state.max;
  pMin.value = state.min > LO ? state.min : '';
  pMax.value = state.max < HI ? state.max : '';
}

// ── фильтрация и сортировка ──
function filtered() {
  const list = base.filter(
    (p) =>
      p.price >= state.min &&
      p.price <= state.max &&
      (!state.brands.size || state.brands.has(p.brand)) &&
      (!state.sizes.size || p.sizes.some((s) => state.sizes.has(s))),
  );
  const by = {
    popular: (a, b) => b.reviews - a.reviews,
    'price-asc': (a, b) => a.price - b.price,
    'price-desc': (a, b) => b.price - a.price,
    discount: (a, b) => discountPercent(b) - discountPercent(a) || b.reviews - a.reviews,
    rating: (a, b) => b.rating - a.rating || b.reviews - a.reviews,
    new: (a, b) => (b.badge === 'new') - (a.badge === 'new') || b.reviews - a.reviews,
  };
  return list.sort(by[state.sort]);
}

function activeCount() {
  return (state.min > LO || state.max < HI ? 1 : 0) + state.brands.size + state.sizes.size;
}

function renderChips() {
  const chips = [];
  if (state.min > LO || state.max < HI) chips.push(['price', '', `Цена: ${state.min}–${state.max} BYN`]);
  state.brands.forEach((b) => chips.push(['brand', b, `Бренд: ${esc(b)}`]));
  state.sizes.forEach((s) => chips.push(['size', s, `${cat.sizeLabel.split(',')[0]}: ${s}`]));
  const chipsHtml = chips.length
    ? chips.map(([t, v, l]) => `<button type="button" class="chip" data-chip="${t}" data-value="${esc(v)}">${l} <span aria-hidden="true">×</span></button>`).join('') +
      `<button type="button" class="chip-reset" data-chip="all">Сбросить всё</button>`
    : '';
  if ($('chips').innerHTML !== chipsHtml) $('chips').innerHTML = chipsHtml;
  const n = activeCount();
  $('filters-n').hidden = !n;
  $('filters-n').textContent = n;
}

function pageCount(total) {
  return Math.max(1, Math.ceil(total / PAGE_SIZE));
}

function pagerHtml(pages, current) {
  if (pages < 2) return '';
  const btn = (n, label, currentPage) => {
    const disabled = n < 1 || n > pages ? ' disabled' : '';
    const here = currentPage ? ' is-current' : '';
    const aria = currentPage ? ' aria-current="page"' : '';
    return `<button type="button" class="pager__btn${here}" data-page="${n}"${disabled}${aria}>${label}</button>`;
  };
  let html = `<nav class="pager" aria-label="Страницы">${btn(current - 1, 'Назад', false)}`;
  for (let i = 1; i <= pages; i++) html += btn(i, String(i), i === current);
  html += `${btn(current + 1, 'Дальше', false)}</nav>`;
  return html;
}

function syncPageParam() {
  const url = new URL(location.href);
  if (page > 1) url.searchParams.set('page', String(page));
  else url.searchParams.delete('page');
  if (url.href !== location.href) history.replaceState(null, '', url);
}

let lastKey = '';
function update(scroll) {
  const list = filtered();
  const n = list.length;
  const pages = pageCount(n);
  if (page > pages) page = pages;
  if (page < 1) page = 1;
  const word = plural(n, ['товар', 'товара', 'товаров']);
  $('cat-count').textContent = n + ' ' + word;
  $('filters-apply').textContent = 'Показать ' + n + ' ' + word;
  renderChips();
  // не перерисовываем сетку, если результат не изменился (иначе теряются клики по элементам внутри)
  const key = state.sort + '|' + page + '|' + list.map((p) => p.id).join(',');
  if (key === lastKey) return;
  lastKey = key;
  syncPageParam();
  const slice = list.slice((page - 1) * PAGE_SIZE, page * PAGE_SIZE);
  $('catalog-main').innerHTML = n
    ? productGrid(slice) + pagerHtml(pages, page)
    : emptyState({
        icon: 'filter',
        title: 'Нет товаров по выбранным фильтрам',
        text: 'Попробуйте изменить диапазон цены или снять часть фильтров.',
        actions: `<button type="button" class="btn btn--accent" data-chip="all">Сбросить фильтры</button><a class="btn btn--ghost" href="${searchUrl()}">Перейти к поиску</a>`,
      });
  observeReveals($('catalog-main'));
  if (scroll) document.getElementById('cat-title').scrollIntoView({ block: 'start' });
}

function refine() {
  page = 1;
  update();
}

function reset() {
  state.min = LO;
  state.max = HI;
  state.brands.clear();
  state.sizes.clear();
  filtersEl.querySelectorAll('[data-brand]').forEach((c) => (c.checked = false));
  filtersEl.querySelectorAll('.size-btn').forEach((b) => { b.classList.remove('is-active'); b.setAttribute('aria-pressed', 'false'); });
  paintRange();
  refine();
}

// ── события ──
rMin.addEventListener('input', () => { state.min = Math.min(Number(rMin.value), state.max); paintRange(); refine(); });
rMax.addEventListener('input', () => { state.max = Math.max(Number(rMax.value), state.min); paintRange(); refine(); });
pMin.addEventListener('change', () => {
  const v = pMin.value === '' ? LO : Number(pMin.value);
  state.min = Math.max(LO, Math.min(v, state.max));
  paintRange(); refine();
});
pMax.addEventListener('change', () => {
  const v = pMax.value === '' ? HI : Number(pMax.value);
  state.max = Math.min(HI, Math.max(v, state.min));
  paintRange(); refine();
});
filtersEl.addEventListener('change', (e) => {
  const c = e.target.closest('[data-brand]');
  if (!c) return;
  c.checked ? state.brands.add(c.value) : state.brands.delete(c.value);
  refine();
});
filtersEl.addEventListener('click', (e) => {
  const b = e.target.closest('.size-btn');
  if (!b) return;
  const s = Number(b.dataset.size);
  const on = !state.sizes.has(s);
  on ? state.sizes.add(s) : state.sizes.delete(s);
  b.classList.toggle('is-active', on);
  b.setAttribute('aria-pressed', String(on));
  refine();
});
$('sort').value = state.sort;
$('sort').addEventListener('change', (e) => { state.sort = e.target.value; refine(); });
$('filters-reset').addEventListener('click', reset);

document.addEventListener('click', (e) => {
  const chip = e.target.closest('[data-chip]');
  if (!chip) return;
  const { chip: t, value } = chip.dataset;
  if (t === 'all') return reset();
  if (t === 'price') { state.min = LO; state.max = HI; paintRange(); }
  if (t === 'brand') { state.brands.delete(value); filtersEl.querySelectorAll('[data-brand]').forEach((c) => { if (c.value === value) c.checked = false; }); }
  if (t === 'size') {
    state.sizes.delete(Number(value));
    filtersEl.querySelectorAll('.size-btn').forEach((b) => { if (b.dataset.size === value) { b.classList.remove('is-active'); b.setAttribute('aria-pressed', 'false'); } });
  }
  refine();
});

// мобильная панель фильтров
const openPanel = (on) => {
  filtersEl.classList.toggle('is-open', on);
  $('filters-backdrop').classList.toggle('is-open', on);
  document.body.classList.toggle('no-scroll', on);
};
$('filters-open').addEventListener('click', () => openPanel(true));
$('filters-close').addEventListener('click', () => openPanel(false));
$('filters-apply').addEventListener('click', () => openPanel(false));
$('filters-backdrop').addEventListener('click', () => openPanel(false));
document.addEventListener('keydown', (e) => e.key === 'Escape' && openPanel(false));

$('catalog-main').addEventListener('click', (e) => {
  const btn = e.target.closest('[data-page]');
  if (!btn || btn.disabled) return;
  const next = Number(btn.dataset.page);
  if (!next || next === page) return;
  page = next;
  update(true);
});

paintRange();
update();
void categoryLinks;
