// Корзина магазина — стандартная страница WooCommerce (/cart/).
// Старый шаблон с #cart-root только перенаправляет туда.
import { mountLayout } from '../layout.js';

mountLayout();

const root = document.getElementById('cart-root');
if (root && window.SHOP && window.SHOP.urls && window.SHOP.urls.cart) {
  location.replace(window.SHOP.urls.cart);
}
