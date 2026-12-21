// Шапка на страницах WooCommerce (корзина, оформление), где нет скрипта витрины.
import { mountLayout } from './layout.js';

mountLayout();

if (document.body.classList.contains('woocommerce-checkout')) {
  initPayOnDelivery();
  initPickupCheckout();
  initBillingSameAddress();
}

if (document.body.classList.contains('woocommerce-order-pay')) {
  initOrderPayActions();
}

initAccountTabs();

function initOrderPayActions() {
  const pay = document.querySelector('.woocommerce a.checkout-button');
  const cancel = document.querySelector('.woocommerce a.cancel');
  if (!pay || !cancel || pay.closest('.magazin-order-pay-actions')) return;
  const wrap = document.createElement('div');
  wrap.className = 'magazin-order-pay-actions';
  pay.before(wrap);
  wrap.append(pay, cancel);
  if (pay.textContent.includes('"')) pay.textContent = pay.textContent.replace(/"/g, '');
}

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
  const sync = () => {
    const methods = document.querySelector('.wc-block-checkout__payment-method');
    if (!methods) return;
    document.getElementById('cod-confirm')?.closest('.cod-check')?.remove();
    document.querySelector('.cod-check__note')?.remove();
    methods.classList.remove('is-cod-checkbox');
    methods.querySelector('.wc-block-components-radio-control')?.removeAttribute('aria-hidden');
  };

  const observer = new MutationObserver(() => {
    observer.disconnect();
    sync();
    observer.observe(document.body, { childList: true, subtree: true });
  });
  observer.observe(document.body, { childList: true, subtree: true });
  sync();
}

function initBillingSameAddress() {
  const sync = () => {
    const input = document.querySelector('.wc-block-checkout__use-address-for-billing input');
    if (!input || input.checked) return;
    input.click();
  };
  const root = document.querySelector('.wc-block-checkout') || document.body;
  const wait = new MutationObserver(() => {
    if (!document.querySelector('.wc-block-checkout__use-address-for-billing')) return;
    wait.disconnect();
    sync();
  });
  wait.observe(root, { childList: true, subtree: true });
  sync();
}

function initPickupCheckout() {
  const courierFields = ['country', 'address_1', 'city', 'state'];

  const methodId = (input) => (input?.value || '').split(':')[0];

  const checkedMethodIds = () => [...document.querySelectorAll('.wc-block-components-radio-control__input:checked')].map(methodId);

  const postService = () => {
    const tab = document.querySelector('.wc-block-checkout__shipping-method-option--selected');
    if (tab && /самовывоз/i.test(tab.textContent || '')) return '';
    const ids = checkedMethodIds();
    if (ids.includes('magazin_europochta')) return 'europost';
    if (ids.includes('magazin_belpost')) return 'belpost';
    return '';
  };

  const syncOfficeField = (post) => {
    const input = document.getElementById('order-magazin-office-address');
    if (!input) return;
    const required = !!post;
    if (input.required !== required) input.required = required;
    markLabel(input, required);
    const postcode = document.getElementById('order-magazin-office-postcode');
    if (postcode) {
      const needIndex = post === 'belpost';
      if (postcode.required !== needIndex) postcode.required = needIndex;
      markLabel(postcode, needIndex);
    }
    for (const id of ['order-magazin-recipient-first-name', 'order-magazin-recipient-last-name']) {
      const nameInput = document.getElementById(id);
      if (!nameInput) continue;
      if (nameInput.required) nameInput.required = false;
      markLabel(nameInput, false);
    }
  };

  const fieldWrap = (id) => {
    const input = document.getElementById(id);
    if (!input) return null;
    return input.closest('.wc-block-components-text-input, .wc-block-components-country-input, .wc-block-components-combobox, .wc-block-components-select-input') || input.parentElement;
  };

  const groupDeliveryInfo = (isPickup, courier, post) => {
    const anchor = document.getElementById('shipping-option') || document.getElementById('pickup-options');
    if (!anchor) return;
    let section = document.getElementById('magazin-delivery-info');
    if (!section) {
      section = document.createElement('section');
      section.id = 'magazin-delivery-info';
      section.className = 'magazin-delivery-info';
      section.innerHTML = '<h2 class="magazin-delivery-info__title">Информация о доставке</h2><div class="magazin-delivery-info__fields"></div><div class="magazin-delivery-info__rest" hidden></div>';
    }
    if (section.previousElementSibling !== anchor) anchor.after(section);
    const container = section.querySelector('.magazin-delivery-info__fields');
    const rest = section.querySelector('.magazin-delivery-info__rest');
    const phoneId = (isPickup && document.getElementById('billing-phone')) || !document.getElementById('shipping-phone')
      ? 'billing-phone'
      : 'shipping-phone';
    const names = ['order-magazin-recipient-first-name', 'order-magazin-recipient-last-name'];
    let ids = ['email', phoneId, ...names];
    if (courier) ids = ['email', 'shipping-country', 'shipping-address_1', 'shipping-city', 'shipping-state', phoneId, ...names];
    if (post === 'belpost') ids = ['email', phoneId, ...names, 'order-magazin-office-address', 'order-magazin-office-postcode'];
    if (post === 'europost') ids = ['email', phoneId, ...names, 'order-magazin-office-address'];
    const nodes = ids.map((id) => fieldWrap(id)).filter(Boolean);
    const same = nodes.length === container.children.length && nodes.every((node, index) => container.children[index] === node);
    if (!same) {
      nodes.forEach((node) => container.appendChild(node));
      [...container.children].forEach((child) => {
        if (!nodes.includes(child)) rest.appendChild(child);
      });
    }
    const method = isPickup
      ? 'magazin_pickup'
      : courier
        ? 'magazin_courier'
        : post === 'belpost'
          ? 'magazin_belpost'
          : post === 'europost'
            ? 'magazin_europochta'
            : '';
    let description = section.querySelector('.magazin-delivery-info__description');
    const html = (window.magazinShippingDescriptions || {})[method] || '';
    if (!html) {
      description?.remove();
    } else {
      if (!description) {
        description = document.createElement('div');
        description.className = 'magazin-delivery-info__description';
        section.querySelector('.magazin-delivery-info__title')?.after(description);
      }
      if (description.dataset.method !== method) {
        description.dataset.method = method;
        description.innerHTML = html;
        description.querySelectorAll('a[target="_blank"]').forEach((link) => {
          link.rel = 'noopener noreferrer';
        });
      }
    }
    document.body.classList.add('has-delivery-info');
  };

  const isCourier = () => {
    const tab = document.querySelector('.wc-block-checkout__shipping-method-option--selected');
    if (tab && /самовывоз/i.test(tab.textContent || '')) return false;
    return checkedMethodIds().includes('magazin_courier');
  };

  const optionalLabel = (text, required) => {
    const base = text.replace(/\s*\((?:необязательно|опционально)\)/gi, '').replace(/\s+$/, '');
    return required ? base : `${base} (необязательно)`;
  };

  const markLabel = (input, required) => {
    const label = document.querySelector(`label[for="${input.id}"]`);
    const node = [...(label?.childNodes || [])].find((item) => item.nodeType === Node.TEXT_NODE && item.textContent.trim());
    if (node) {
      const next = optionalLabel(node.textContent, required);
      if (node.textContent !== next) node.textContent = next;
    }
    const aria = input.getAttribute('aria-label');
    if (!aria) return;
    const nextAria = optionalLabel(aria, required);
    if (aria !== nextAria) input.setAttribute('aria-label', nextAria);
  };

  const sync = () => {
    const selected = document.querySelector('.wc-block-checkout__shipping-method-option--selected');
    const isPickup = !!selected && /самовывоз/i.test(selected.textContent || '');
    const courier = isCourier();
    const post = postService();
    document.body.classList.toggle('is-store-pickup', isPickup);
    document.body.classList.toggle('is-post-office', !!post);
    document.body.classList.toggle('is-belpost', post === 'belpost');
    document.body.classList.toggle('is-courier', courier);
    groupDeliveryInfo(isPickup, courier, post);
    const select = document.getElementById('order-magazin-pickup-store');
    if (select?.required) select.required = false;
    syncOfficeField(post);
    for (const prefix of ['shipping', 'billing']) {
      for (const key of courierFields) {
        const input = document.getElementById(`${prefix}-${key}`);
        if (!input) continue;
        const required = courier && prefix === 'shipping';
        if (input.required !== required) input.required = required;
        markLabel(input, required);
      }
    }
  };

  document.addEventListener('click', (event) => {
    const target = event.target.closest?.(
      '.wc-block-checkout__shipping-method-option, .wc-block-components-radio-control__option'
    );
    if (!target) return;
    setTimeout(sync, 0);
  });

  const root = document.querySelector('.wc-block-checkout') || document.body;
  const watch = new MutationObserver(() => {
    watch.disconnect();
    sync();
    watch.observe(root, { childList: true, subtree: true });
  });
  watch.observe(root, { childList: true, subtree: true });
  sync();
}
