// Каталог витрины. Товары и категории приходят из WooCommerce
// через window.SHOP (wp_localize не используем: данные печатаются в head до модуля).

const shop = window.SHOP || {};

export const CATEGORIES = Array.isArray(shop.categories) ? shop.categories : [];
export const PRODUCTS = Array.isArray(shop.products) ? shop.products : [];

export const BRANDS = [
  ...new Set(PRODUCTS.map((p) => p.brand).filter(Boolean)),
].sort();

export const NO_PHOTO =
  "data:image/svg+xml;utf8," +
  encodeURIComponent(`
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 600" width="800" height="600">
  <rect width="800" height="600" fill="#f3f1ee"/>
  <text x="400" y="320" text-anchor="middle" font-family="Arial, sans-serif" font-size="40" fill="#8d8880">Нет фото</text>
</svg>`);

export const getProduct = (id) => PRODUCTS.find((p) => p.id === id) || null;
export const getCategory = (id) => CATEGORIES.find((c) => c.id === id) || null;
export const productsByCat = (cat) =>
  PRODUCTS.filter((p) => p.cats.includes(cat));

const CAT_BY_ID = Object.fromEntries(PRODUCTS.map((p) => [p.id, p.cat]));

export const imgUrl = (p, view = 0) => {
  if (Array.isArray(p.images) && p.images.length) {
    return p.images[Math.min(view, p.images.length - 1)];
  }
  const base = (window.SHOP.img || "").replace(/\/?$/, "/");
  return (
    base + (p.cat || CAT_BY_ID[p.id] || "") + "/" + p.id + "-" + view + ".webp"
  );
};

export const defaultSize = (p) =>
  p.sizes && p.sizes.length ? p.sizes[Math.floor(p.sizes.length / 2)] : null;
export const discountPercent = (p) =>
  p.oldPrice ? Math.round((1 - p.price / p.oldPrice) * 100) : 0;
