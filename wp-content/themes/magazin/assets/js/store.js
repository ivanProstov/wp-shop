// Корзина и избранное хранятся в localStorage (без аккаунта).
// Корзина: [{ id, size, qty }], избранное: [id]
const KEYS = { cart: 'shop.cart.v1', fav: 'shop.fav.v1' };

function read(key) {
  try {
    const v = JSON.parse(localStorage.getItem(key));
    return Array.isArray(v) ? v : [];
  } catch {
    return [];
  }
}
function save(key, value) {
  try {
    localStorage.setItem(key, JSON.stringify(value));
  } catch {
    /* приватный режим / квота — работаем в памяти */
  }
}

let cart = read(KEYS.cart);
let fav = read(KEYS.fav);
const listeners = new Set();
const emit = () => listeners.forEach((fn) => fn());

export function subscribe(fn) {
  listeners.add(fn);
  return () => listeners.delete(fn);
}

// синхронизация между вкладками
window.addEventListener('storage', (e) => {
  if (e.key === KEYS.cart || e.key === KEYS.fav || e.key === null) {
    cart = read(KEYS.cart);
    fav = read(KEYS.fav);
    emit();
  }
});

// ── корзина ──
const same = (a, id, size) => a.id === id && (a.size ?? null) === (size ?? null);
export const getCart = () => cart;
export const cartCount = () => cart.reduce((s, i) => s + i.qty, 0);

export function addToCart(id, size = null, qty = 1) {
  const item = cart.find((i) => same(i, id, size));
  if (item) item.qty = Math.min(99, item.qty + qty);
  else cart.push({ id, size: size ?? null, qty });
  save(KEYS.cart, cart);
  emit();
}
export function setQty(id, size, qty) {
  const item = cart.find((i) => same(i, id, size));
  if (!item) return;
  if (qty <= 0) return removeFromCart(id, size);
  item.qty = Math.min(99, qty);
  save(KEYS.cart, cart);
  emit();
}
export function removeFromCart(id, size) {
  cart = cart.filter((i) => !same(i, id, size));
  save(KEYS.cart, cart);
  emit();
}
export function clearCart() {
  cart = [];
  save(KEYS.cart, cart);
  emit();
}

// ── избранное ──
export const getFavs = () => fav;
export const favCount = () => fav.length;
export const isFav = (id) => fav.includes(id);
export function toggleFav(id) {
  const on = !isFav(id);
  fav = on ? [...fav, id] : fav.filter((x) => x !== id);
  save(KEYS.fav, fav);
  emit();
  return on;
}
export function removeFav(id) {
  if (!isFav(id)) return;
  toggleFav(id);
}
