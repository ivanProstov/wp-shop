// Карточка собирается из товара WooCommerce: id, цена, фото и вариации размера приходят в window.SHOP.products.
import { getProduct, getCategory, productsByCat, imgUrl, defaultSize, discountPercent } from '../data.js';
import { mountLayout, observeReveals, syncUi } from '../layout.js';
import { breadcrumbs, emptyState, productGrid, categoryLinks, stars, reviewsText, badgeList, priceHtml, icons, homeUrl, categoryUrl, searchUrl } from '../render.js';
import { formatPrice, escapeHtml as esc } from '../format.js';
import { isFav } from '../store.js';

mountLayout();

const root = document.getElementById('product-root');
const p = getProduct(window.SHOP.productId || new URLSearchParams(location.search).get('id'));

if (!p) {
  document.title = 'Товар не найден — Магазин';
  root.innerHTML =
    breadcrumbs([{ label: 'Главная', href: homeUrl() }, { label: 'Каталог', href: categoryUrl() }, { label: 'Товар не найден' }]) +
    emptyState({
      title: 'Товар не найден',
      text: 'Возможно, ссылка устарела. Выберите товар в каталоге.',
      actions: `<a class="btn btn--accent" href="${categoryUrl()}">В каталог</a><a class="btn btn--ghost" href="${searchUrl()}">Поиск</a>`,
    });
} else {
  const cat = getCategory(p.cat);
  document.title = p.name + ' — Магазин';
  let size = defaultSize(p);
  const views = [0, 1, 2];
  const d = discountPercent(p);
  const sizeBlock = p.sizes.length
    ? `<div class="opt"><div class="opt__label">${cat.sizeLabel}</div><div class="sizes" id="sizes">${p.sizes.map((s) => `<button type="button" class="size-btn ${s === size ? 'is-active' : ''}" data-size="${s}" aria-pressed="${s === size}">${s}</button>`).join('')}</div></div>`
    : '';

  root.innerHTML = `
    ${breadcrumbs([{ label: 'Главная', href: homeUrl() }, { label: 'Каталог', href: categoryUrl() }, { label: cat.name, href: categoryUrl(cat.id) }, { label: p.name }])}
    <div class="product">
      <div class="gallery">
        <div class="gallery__main"><span class="card__badges">${badgeList(p).map((b) => `<span class="badge badge--${b.kind}">${b.text}</span>`).join('')}</span><img id="g-main" src="${imgUrl(p, 0)}" alt="${esc(p.name)}" width="800" height="600"></div>
        <div class="gallery__thumbs" role="tablist" aria-label="Фотографии товара">
          ${views.map((v) => `<button type="button" class="thumb ${v === 0 ? 'is-active' : ''}" data-view="${v}" role="tab" aria-selected="${v === 0}" aria-label="Фото ${v + 1}"><img src="${imgUrl(p, v)}" alt="" width="800" height="600"></button>`).join('')}
        </div>
      </div>
      <div class="info">
        <a class="info__brand" href="${searchUrl(p.brand)}">${esc(p.brand)}</a>
        <h1 class="info__title">${esc(p.name)}</h1>
        <div class="rating rating--lg">${stars(p.rating)}<b>${p.rating.toFixed(1).replace('.', ',')}</b><span class="rating__count">${reviewsText(p.reviews)}</span></div>
        <div class="info__price price price--lg">${priceHtml(p)}${d ? `<span class="badge badge--sale">−${d}%</span>` : ''}</div>
        <p class="info__short">${esc(p.short)}</p>
        ${sizeBlock}
        <div class="info__buy">
          <button type="button" class="btn btn--accent btn--lg" id="buy" data-add-cart="${p.id}" ${size ? `data-size="${size}"` : ''}>В корзину</button>
          <button type="button" class="btn btn--ghost btn--lg btn--fav ${isFav(p.id) ? 'is-active' : ''}" data-toggle-fav="${p.id}" aria-pressed="${isFav(p.id)}">${icons.heart}<span class="js-fav-text">${isFav(p.id) ? 'В избранном' : 'В избранное'}</span></button>
        </div>
        <ul class="info__perks">
          <li>${icons.truck}<span>Бесплатная доставка от 300 BYN</span></li>
          <li>${icons.refresh}<span>14 дней на возврат</span></li>
          <li>${icons.shield}<span>Гарантия производителя</span></li>
        </ul>
        <section class="info__block"><h2>Описание</h2><p>${esc(p.desc)}</p></section>
        <section class="info__block"><h2>Характеристики</h2>
          <dl class="specs">${[['Бренд', p.brand], ['Категория', cat.name], ...p.specs].map(([k, v]) => `<div><dt>${esc(k)}</dt><dd>${esc(v)}</dd></div>`).join('')}</dl>
        </section>
      </div>
    </div>
    <section class="section section--tight">
      <div class="section__head"><h2 class="section__title">Похожие товары</h2><a class="link-more" href="${categoryUrl(cat.id)}">Все: ${cat.name} →</a></div>
      ${productGrid(productsByCat(cat.id).filter((x) => x.id !== p.id).slice(0, 4))}
    </section>`;

  const main = document.getElementById('g-main');
  document.querySelector('.gallery__thumbs').addEventListener('click', (e) => {
    const t = e.target.closest('.thumb');
    if (!t) return;
    document.querySelectorAll('.thumb').forEach((b) => { b.classList.toggle('is-active', b === t); b.setAttribute('aria-selected', String(b === t)); });
    main.src = imgUrl(p, Number(t.dataset.view));
    main.classList.remove('swap');
    void main.offsetWidth;
    main.classList.add('swap');
  });
  const sizesEl = document.getElementById('sizes');
  if (sizesEl) {
    sizesEl.addEventListener('click', (e) => {
      const b = e.target.closest('.size-btn');
      if (!b) return;
      size = Number(b.dataset.size);
      sizesEl.querySelectorAll('.size-btn').forEach((x) => { x.classList.toggle('is-active', x === b); x.setAttribute('aria-pressed', String(x === b)); });
      document.getElementById('buy').dataset.size = size;
    });
  }
  syncUi();
}
observeReveals();
void categoryLinks; void formatPrice;
