// Контент карточки выводится PHP; этот модуль добавляет только интерактивность.
import { mountLayout, observeReveals, syncUi } from '../layout.js';

mountLayout();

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
