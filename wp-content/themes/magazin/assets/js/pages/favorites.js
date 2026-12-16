// Избранное хранит id в браузере, а названия и цены читает из товаров WooCommerce.
import { getProduct } from '../data.js';
import { mountLayout, observeReveals } from '../layout.js';
import { breadcrumbs, emptyState, productGrid, categoryLinks, icons, homeUrl, categoryUrl, searchUrl } from '../render.js';
import { plural } from '../format.js';
import { getFavs, removeFav, subscribe } from '../store.js';

mountLayout();

document.getElementById('fav-breadcrumbs').innerHTML = breadcrumbs([{ label: 'Главная', href: homeUrl() }, { label: 'Избранное' }]);
const root = document.getElementById('fav-root');

function render() {
  const list = getFavs().map(getProduct).filter(Boolean);
  const n = list.length;
  document.getElementById('fav-count').textContent = n ? n + ' ' + plural(n, ['товар', 'товара', 'товаров']) : '';
  if (!n) {
    root.innerHTML = emptyState({
      icon: 'heart',
      title: 'В избранном пока пусто',
      text: 'Нажимайте на сердечко на карточке товара, чтобы сохранить его здесь.',
      actions: `<a class="btn btn--accent" href="${categoryUrl()}">Перейти в каталог</a><a class="btn btn--ghost" href="${searchUrl()}">Поиск</a><div class="empty__links">${categoryLinks()}</div>`,
    });
  } else {
    root.innerHTML = productGrid(list, {
      footer: p => `<button type="button" class="link-btn card__remove" data-remove-fav="${p.id}">${icons.trash}Удалить из избранного</button>`,
    });
  }
  observeReveals(root);
}

root.addEventListener('click', (e) => {
  const b = e.target.closest('[data-remove-fav]');
  if (b) removeFav(b.dataset.removeFav);
});

subscribe(render);
render();
