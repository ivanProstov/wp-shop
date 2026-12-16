// Результаты поиска и пагинацию формирует WooCommerce на сервере.
import { mountLayout } from '../layout.js';

mountLayout();

const input = document.getElementById('search-input');
const clear = document.getElementById('search-clear');
const form = document.getElementById('search-form');

form?.addEventListener('submit', (event) => {
  const q = input.value.trim();
  if (!q) {
    event.preventDefault();
    window.location.assign(window.SHOP.urls.search);
  }
});

clear?.addEventListener('click', (event) => {
  event.preventDefault();
  window.location.assign(window.SHOP.urls.search);
});
