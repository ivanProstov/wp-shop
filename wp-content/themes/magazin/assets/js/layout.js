// Общий каркас: шапка, подвал, счётчики, уведомления, действия «в корзину» / «в избранное».
// Подключается на каждой странице одним вызовом mountLayout().
import { getProduct, defaultSize } from './data.js';
import { icons, cartUrl, favoritesUrl } from './render.js';
import { subscribe, favCount, toggleFav, isFav } from './store.js';
import { escapeHtml as esc } from './format.js';

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// ── уведомления ──
let toastWrap;
export function toast(message, link) {
  if (!toastWrap) {
    toastWrap = document.createElement('div');
    toastWrap.className = 'toast-wrap';
    toastWrap.setAttribute('role', 'status');
    toastWrap.setAttribute('aria-live', 'polite');
    document.body.append(toastWrap);
  }
  const el = document.createElement('div');
  el.className = 'toast';
  el.innerHTML = `<span class="toast__icon">${icons.check}</span><span>${message}</span>${link ? `<a href="${link.href}">${link.label}</a>` : ''}`;
  toastWrap.append(el);
  while (toastWrap.children.length > 3) toastWrap.firstChild.remove();
  setTimeout(() => {
    el.classList.add('is-out');
    setTimeout(() => el.remove(), 250);
  }, 3200);
}

// ── появление блоков при прокрутке ──
let io;
export function observeReveals(root = document) {
  const items = root.querySelectorAll('.reveal:not(.is-visible)');
  if (reduceMotion || !('IntersectionObserver' in window)) {
    items.forEach((el) => el.classList.add('is-visible'));
    return;
  }
  io ||= new IntersectionObserver(
    (entries) => {
      entries.forEach((e) => {
        if (e.isIntersecting) {
          e.target.classList.add('is-visible');
          io.unobserve(e.target);
        }
      });
    },
    { rootMargin: '0px 0px -6% 0px', threshold: 0.08 },
  );
  items.forEach((el, i) => {
    el.style.transitionDelay = (i % 4) * 60 + 'ms';
    io.observe(el);
  });
}

// ── обновление счётчиков и кнопок «в избранное» ──
function setCount(name, n) {
  const el = document.querySelector(`[data-count="${name}"]`);
  if (!el) return;
  const changed = el.textContent !== String(n);
  el.textContent = n;
  el.hidden = n === 0;
  if (changed && n > 0 && !reduceMotion) {
    el.classList.remove('bump');
    void el.offsetWidth;
    el.classList.add('bump');
  }
}

export function syncUi() {
  setCount('fav', favCount());
  document.querySelectorAll('[data-toggle-fav]').forEach((btn) => {
    const on = isFav(btn.dataset.toggleFav);
    btn.classList.toggle('is-active', on);
    btn.setAttribute('aria-pressed', String(on));
    const label = btn.querySelector('.js-fav-text');
    if (label) label.textContent = on ? 'В избранном' : 'В избранное';
  });
}

function flash(btn) {
  if (btn.dataset.flash) return;
  const old = btn.innerHTML;
  btn.dataset.flash = '1';
  btn.classList.add('is-done');
  btn.innerHTML = icons.check + '<span>Добавлено</span>';
  setTimeout(() => {
    btn.innerHTML = old;
    btn.classList.remove('is-done');
    delete btn.dataset.flash;
  }, 1300);
}

async function addWcProduct(product, size) {
  const body = new FormData();
  const variationId = size && product.variations ? product.variations[size] : 0;
  // В WooCommerce 11 в корзину кладётся id вариации, если размер выбран.
  body.append('product_id', String(variationId || product.wcId));
  body.append('quantity', '1');
  const response = await fetch(window.SHOP.wcAjax + 'add_to_cart', {
    method: 'POST',
    body,
    credentials: 'same-origin',
  });
  const data = await response.json().catch(() => ({}));
  if (!response.ok || data.error) {
    throw new Error('cart');
  }
  return data;
}

function bindActions() {
  document.addEventListener('click', (e) => {
    const add = e.target.closest('[data-add-cart]');
    if (add) {
      const p = getProduct(add.dataset.addCart);
      if (!p || !p.wcId) return;
      const size = add.dataset.size ? Number(add.dataset.size) : defaultSize(p);
      addWcProduct(p, size)
        .then(() => {
          const badge = document.querySelector('[data-count="cart"]');
          const current = badge ? Number(badge.textContent) || 0 : 0;
          setCount('cart', current + 1);
          flash(add);
          toast(`«${esc(p.name)}» добавлен в корзину`, { href: cartUrl(), label: 'В корзину' });
        })
        .catch(() => {
          toast('Не удалось добавить в корзину');
        });
      return;
    }
    const fav = e.target.closest('[data-toggle-fav]');
    if (fav) {
      const p = getProduct(fav.dataset.toggleFav);
      const on = toggleFav(fav.dataset.toggleFav);
      toast(on ? 'Добавлено в избранное' : 'Удалено из избранного', on ? { href: favoritesUrl(), label: 'Открыть' } : null);
      void p;
    }
  });
}

function bindHeader() {
  const header = document.querySelector('[data-header]');
  const burger = header.querySelector('[data-burger]');
  const close = () => {
    header.classList.remove('is-open');
    burger.setAttribute('aria-expanded', 'false');
    burger.innerHTML = icons.burger;
    document.body.classList.remove('no-scroll');
  };
  burger.addEventListener('click', () => {
    const open = header.classList.toggle('is-open');
    burger.setAttribute('aria-expanded', String(open));
    burger.innerHTML = open ? icons.close : icons.burger;
    document.body.classList.toggle('no-scroll', open);
  });
  header.addEventListener('click', (event) => {
    const toggle = event.target.closest('.nav__toggle');
    if (!toggle || !header.contains(toggle)) return;
    const item = toggle.closest('.nav__item');
    const list = item?.querySelector(':scope > .nav__sub');
    if (!item || !list) return;
    const open = toggle.getAttribute('aria-expanded') !== 'true';
    item.classList.toggle('is-open', open);
    list.hidden = !open;
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    toggle.setAttribute('aria-label', open ? 'Скрыть подкатегории' : 'Показать подкатегории');
  });
  header.querySelectorAll('.nav__link').forEach((a) => a.addEventListener('click', close));
  document.addEventListener('keydown', (e) => e.key === 'Escape' && close());
  window.matchMedia('(min-width: 1081px)').addEventListener('change', close);
  const syncHeaderHeight = () => {
    if (header.classList.contains('is-open')) return;
    document.documentElement.style.setProperty('--header-h', `${header.offsetHeight}px`);
  };
  syncHeaderHeight();
  if (window.ResizeObserver) new ResizeObserver(syncHeaderHeight).observe(header);
}

function initDemoNotice() {
  const el = document.getElementById('magazin-demo-notice');
  if (!el) return;
  const key = el.dataset.storageKey || 'magazin_demo_notice_dismissed';
  try {
    if (localStorage.getItem(key) === '1') {
      el.remove();
      return;
    }
  } catch {
    /* private mode / blocked storage — всё равно показываем */
  }
  el.hidden = false;
  document.body.classList.add('has-demo-notice');
  el.querySelector('[data-dismiss]')?.addEventListener('click', () => {
    try {
      localStorage.setItem(key, '1');
    } catch {
      /* ignore */
    }
    el.classList.add('is-out');
    document.body.classList.remove('has-demo-notice');
    setTimeout(() => el.remove(), 280);
  });
}

export function mountLayout() {
  bindHeader();
  bindActions();
  subscribe(syncUi);
  syncUi();
  observeReveals();
  initDemoNotice();
}

