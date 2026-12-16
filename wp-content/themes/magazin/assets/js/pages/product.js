// Контент карточки выводится PHP; этот модуль добавляет только интерактивность.
import { mountLayout, observeReveals, syncUi } from '../layout.js';
import { formatPrice } from '../format.js';

mountLayout();

const reviewsDialog = document.getElementById('reviews');
if (reviewsDialog instanceof HTMLDialogElement) {
  const openReviews = () => {
    if (!reviewsDialog.open) reviewsDialog.showModal();
    if (window.location.hash !== '#reviews') {
      window.history.replaceState(null, '', `${window.location.pathname}${window.location.search}#reviews`);
    }
  };
  document.querySelectorAll('a[href="#reviews"]').forEach((trigger) => {
    trigger.addEventListener('click', (event) => {
      event.preventDefault();
      openReviews();
    });
  });
  reviewsDialog.querySelector('[data-reviews-close]')?.addEventListener('click', () => reviewsDialog.close());
  reviewsDialog.addEventListener('click', (event) => {
    const bounds = reviewsDialog.getBoundingClientRect();
    const clickedOutside = event.clientX < bounds.left
      || event.clientX > bounds.right
      || event.clientY < bounds.top
      || event.clientY > bounds.bottom;
    if (event.target === reviewsDialog && clickedOutside) reviewsDialog.close();
  });
  reviewsDialog.addEventListener('close', () => {
    if (window.location.hash === '#reviews') {
      window.history.replaceState(null, '', `${window.location.pathname}${window.location.search}`);
    }
  });
  if (window.location.hash === '#reviews') openReviews();
}

const variableForm = document.querySelector('.variable_form');
if (variableForm) {
  const selects = [...variableForm.querySelectorAll('select[name^="attribute_"]')];
  const variations = JSON.parse(variableForm.dataset.variations || '[]');
  const variationInput = variableForm.querySelector('[data-variation-id]');
  const submit = variableForm.querySelector('button[type="submit"]');
  const message = variableForm.querySelector('[data-variation-message]');
  const stockDisplay = variableForm.querySelector('[data-variation-stock]');
  const priceDisplay = document.querySelector('[data-variation-price]');
  const priceMeta = document.querySelector('meta[itemprop="price"]');
  const defaultPriceHtml = variableForm.dataset.defaultPrice || '';

  const updateVariation = () => {
    const complete = selects.length > 0 && selects.every((select) => select.value !== '');
    const selected = Object.fromEntries(selects.map((select) => [select.name, select.value]));
    const match = complete && variations.find((variation) => {
      if (!variation.is_purchasable || !variation.is_in_stock) return false;
      return Object.entries(selected).every(([name, value]) => {
        const variationValue = variation.attributes?.[name] ?? '';
        return variationValue === '' || variationValue === value;
      });
    });

    variationInput.value = match ? String(match.variation_id) : '0';
    submit.disabled = !match;
    if (priceDisplay) {
      if (!match) {
        priceDisplay.innerHTML = defaultPriceHtml;
      } else {
        const price = Number(match.display_price);
        const regularPrice = Number(match.display_regular_price);
        const currentPrice = formatPrice(price);
        priceDisplay.innerHTML = Number.isFinite(regularPrice) && regularPrice > price
          ? `<del>${formatPrice(regularPrice)}</del> ${currentPrice}`
          : currentPrice;
      }
    }
    if (priceMeta) priceMeta.content = match ? String(match.display_price) : priceMeta.dataset.defaultPrice || priceMeta.content;
    if (stockDisplay) {
      const quantity = Number(match?.max_qty);
      const hasStockQuantity = match && match.max_qty !== '' && match.max_qty != null
        && Number.isFinite(quantity) && quantity >= 0;
      stockDisplay.textContent = !match
        ? (complete ? '' : 'Выберите вариант, чтобы увидеть остаток.')
        : hasStockQuantity
          ? `Осталось ${quantity} шт.`
          : 'В наличии';
    }
    message.textContent = !complete
      ? 'Выберите характеристики товара.'
      : match
        ? ''
        : 'Такого варианта сейчас нет в наличии.';
  };

  selects.forEach((select) => select.addEventListener('change', updateVariation));
  variableForm.addEventListener('submit', (event) => {
    if (!variationInput.value || variationInput.value === '0') {
      event.preventDefault();
      updateVariation();
    }
  });
  if (priceMeta) priceMeta.dataset.defaultPrice = priceMeta.content;
  updateVariation();
}

const groupedForm = document.querySelector('.grouped_form');
groupedForm?.addEventListener('submit', (event) => {
  const hasSelection = [...groupedForm.querySelectorAll('input[name^="quantity["]')]
    .some((input) => Number(input.value) > 0);
  const error = groupedForm.querySelector('[data-grouped-error]');
  if (!hasSelection) {
    event.preventDefault();
    if (error) error.hidden = false;
  } else if (error) {
    error.hidden = true;
  }
});

const gallery = document.querySelector('.gallery');
const mainImage = document.getElementById('g-main');
gallery?.querySelector('.gallery__thumbs')?.addEventListener('click', (event) => {
  const thumb = event.target.closest('.thumb');
  if (!thumb || !mainImage) return;
  gallery.querySelectorAll('.thumb').forEach((button) => {
    const active = button === thumb;
    button.classList.toggle('is-active', active);
    button.setAttribute('aria-selected', String(active));
  });
  if (thumb.dataset.imageSrc) {
    mainImage.src = thumb.dataset.imageSrc;
    mainImage.classList.remove('swap');
    void mainImage.offsetWidth;
    mainImage.classList.add('swap');
  }
});

document.getElementById('sizes')?.addEventListener('click', (event) => {
  const button = event.target.closest('.size-btn');
  if (!button) return;
  document.querySelectorAll('#sizes .size-btn').forEach((item) => {
    const active = item === button;
    item.classList.toggle('is-active', active);
    item.setAttribute('aria-pressed', String(active));
  });
  const buy = document.getElementById('buy');
  if (buy) buy.dataset.size = button.dataset.size;
});

syncUi();
observeReveals();
