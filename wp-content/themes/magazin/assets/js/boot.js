// Шапка на страницах WooCommerce (корзина, оформление), где нет скрипта витрины.
import { mountLayout } from './layout.js';

mountLayout();

if (document.body.classList.contains('woocommerce-checkout')) {
  initPayOnDelivery();
  initPickupCheckout();
}

initAccountTabs();

function initAccountTabs() {
  const root = document.getElementById('customer_login');
  const login = root?.querySelector('.col-1');
  const register = root?.querySelector('.col-2');
  if (!root || !login || !register) return;

  root.classList.add('is-tabs');
  const tabs = document.createElement('div');
  tabs.className = 'account-tabs';
  tabs.setAttribute('role', 'tablist');
  tabs.innerHTML = '<button type="button" class="account-tabs__btn is-active" role="tab" id="account-tab-login" aria-selected="true" aria-controls="account-panel-login">Вход</button><button type="button" class="account-tabs__btn" role="tab" id="account-tab-register" aria-selected="false" aria-controls="account-panel-register">Регистрация</button>';
  root.prepend(tabs);

  login.id = 'account-panel-login';
  register.id = 'account-panel-register';
  login.setAttribute('role', 'tabpanel');
  register.setAttribute('role', 'tabpanel');
  login.setAttribute('aria-labelledby', 'account-tab-login');
  register.setAttribute('aria-labelledby', 'account-tab-register');

  const buttons = tabs.querySelectorAll('button');
  const show = (name) => {
    const isLogin = name === 'login';
    login.hidden = !isLogin;
    register.hidden = isLogin;
    buttons[0].classList.toggle('is-active', isLogin);
    buttons[1].classList.toggle('is-active', !isLogin);
    buttons[0].setAttribute('aria-selected', isLogin ? 'true' : 'false');
    buttons[1].setAttribute('aria-selected', isLogin ? 'false' : 'true');
  };

  buttons[0].addEventListener('click', () => show('login'));
  buttons[1].addEventListener('click', () => show('register'));
  show('login');
}

function initPayOnDelivery() {
  const syncButton = (input) => {
    const button = document.querySelector('.wc-block-components-checkout-place-order-button');
    if (!button) return;
    button.disabled = !input.checked;
    button.setAttribute('aria-disabled', input.checked ? 'false' : 'true');
  };

  const mount = () => {
    const methods = document.querySelector('.wc-block-checkout__payment-method');
    const radio = methods?.querySelector('input[type="radio"]');
    if (!methods || !radio || document.getElementById('cod-confirm')) return;

    methods.classList.add('is-cod-checkbox');
    methods.querySelector('.wc-block-components-radio-control')?.setAttribute('aria-hidden', 'true');
    const slot = methods.querySelector('.wc-block-components-checkout-step__content') || methods;
    const label = document.createElement('label');
    label.className = 'cod-check';
    label.innerHTML = '<input type="checkbox" id="cod-confirm"><span>Оплата при получении</span>';
    const note = document.createElement('p');
    note.className = 'cod-check__note';
    note.textContent = 'Отметьте, что оплатите заказ при получении.';
    slot.prepend(note);
    slot.prepend(label);

    const input = label.querySelector('input');
    input.addEventListener('change', () => {
      if (input.checked && !radio.checked) radio.click();
      syncButton(input);
    });
    syncButton(input);
  };

  document.addEventListener('click', (event) => {
    const button = event.target.closest?.('.wc-block-components-checkout-place-order-button');
    const input = document.getElementById('cod-confirm');
    if (!button || !input || input.checked) return;
    event.preventDefault();
    event.stopPropagation();
    const note = document.querySelector('.cod-check__note');
    if (note) note.classList.add('is-error');
  }, true);

  const observer = new MutationObserver(mount);
  observer.observe(document.body, { childList: true, subtree: true });
  mount();
}

function initPickupCheckout() {
  const sync = () => {
    const selected = document.querySelector('.wc-block-checkout__shipping-method-option--selected');
    const isPickup = !!selected && /самовывоз/i.test(selected.textContent || '');
    document.body.classList.toggle('is-store-pickup', isPickup);
    const select = document.getElementById('order-magazin-pickup-store');
    if (select?.required) select.required = false;
  };

  document.addEventListener('click', (event) => {
    if (!event.target.closest?.('.wc-block-checkout__shipping-method-option')) return;
    setTimeout(sync, 0);
  });

  const wait = new MutationObserver(() => {
    if (!document.querySelector('.wc-block-checkout__shipping-method-option')) return;
    wait.disconnect();
    sync();
  });
  wait.observe(document.body, { childList: true, subtree: true });
  if (document.querySelector('.wc-block-checkout__shipping-method-option')) {
    wait.disconnect();
    sync();
  }
}
