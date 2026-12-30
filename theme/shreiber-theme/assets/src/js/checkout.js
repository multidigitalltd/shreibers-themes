import withJQuery from './_jquery.js';
import quantity from './_quantity.js';
import streets from './_streets.js';

streets();

/** Cart page: buttons around each quantity, and the cart is updated by itself after a change. */
const steppers = () => quantity('.woocommerce-cart-form .quantity');
if (document.querySelector('.woocommerce-cart-form')) {
  steppers();
  let timer;
  document.addEventListener('change', (event) => {
    if (!event.target.matches('.woocommerce-cart-form input.qty')) return;
    clearTimeout(timer);
    timer = setTimeout(() => {
      const button = document.querySelector('.woocommerce-cart-form [name="update_cart"]');
      if (button) {
        button.disabled = false;
        button.click();
      }
    }, 600);
  });
  // All the offers share one form, so only the one that is being added has to have a choice.
  document.addEventListener('click', (event) => {
    const button = event.target.closest('[name="shreiber_choice"]');
    if (!button) return;
    document.querySelectorAll('.offer__product select').forEach((select) => {
      select.required = button.parentElement.contains(select);
    });
  }, true);
  // WooCommerce draws the table again after every update.
  withJQuery(($) => $(document.body).on('updated_wc_div', steppers));
}

/** Waiting screen while an order is sent, so it is not sent twice or left in the middle. */
const screen = document.querySelector('[data-waiting]');
// The old snippet with the same screen, while it is still active, does this by itself.
if (screen && !document.getElementById('bbCheckoutOverlay')) {
  const show = () => { if (!screen.open) screen.showModal(); };
  const hide = () => { if (screen.open) screen.close(); };
  screen.addEventListener('cancel', (event) => event.preventDefault());

  // WooCommerce marks the form while it sends the order, and removes the mark after an error.
  // Following the mark keeps out of the way of payment plugins that send the form themselves.
  const form = document.querySelector('form.checkout');
  if (form) {
    new MutationObserver(() => {
      if (form.classList.contains('processing')) show();
      else hide();
    }).observe(form, { attributes: true, attributeFilter: ['class'] });
  }

  // The payment page of an existing order is an ordinary form.
  const pay = document.querySelector('form#order_review');
  if (pay) pay.addEventListener('submit', (event) => setTimeout(() => { if (!event.defaultPrevented) show(); }));

  // Returning with the "back" button brings the page as it was left.
  window.addEventListener('pageshow', (event) => { if (event.persisted) hide(); });
}

/** Pickup from a branch. WooCommerce draws the list again after every update, so the document listens. */
document.addEventListener('change', (event) => {
  const select = event.target;
  // The list of the previous plugin has the same ID, and a script of its own.
  if (select.id !== 'shipping-pickup-store-select' || !document.getElementById('pickup-info')) return;
  const name = document.querySelector('[data-pickup-name]');
  const line = document.querySelector('[data-pickup-time]');
  name.hidden = !select.value;
  name.textContent = select.value;
  const time = select.selectedOptions[0]?.dataset.time || '';
  line.hidden = !time;
  line.querySelector('span').textContent = time;
  if ('priced' in select.dataset) withJQuery(($) => $(document.body).trigger('update_checkout'));
});

/** The coupon box inside the order. WooCommerce checks the code and the order is drawn again. */
const coupon = document.querySelector('.coupon-box');
if (coupon) {
  const open = coupon.querySelector('[aria-controls]');
  const form = document.getElementById('coupon-box-form');
  const input = form.querySelector('input');
  const button = form.querySelector('[data-apply]');
  const answer = form.querySelector('[role="status"]');
  const send = async () => {
    const settings = window.wc_checkout_params;
    if (!settings || button.disabled || !input.value.trim()) return;
    button.disabled = true;
    answer.innerHTML = '';
    try {
      const response = await fetch(settings.wc_ajax_url.replace('%%endpoint%%', 'apply_coupon'), {
        method: 'POST',
        body: new URLSearchParams({ security: settings.apply_coupon_nonce, coupon_code: input.value.trim(), billing_email: document.getElementById('billing_email')?.value || '' }),
      });
      answer.innerHTML = await response.text();
      if (!answer.querySelector('.woocommerce-error, .is-error')) input.value = '';
      withJQuery(($) => $(document.body).trigger('applied_coupon_in_checkout', ['']).trigger('update_checkout', { update_shipping_method: false }));
    } finally {
      button.disabled = false;
    }
  };
  open.addEventListener('keydown', (event) => { if (event.key === ' ') { event.preventDefault(); open.click(); } });
  open.addEventListener('click', (event) => {
    event.preventDefault();
    form.hidden = !form.hidden;
    open.setAttribute('aria-expanded', String(!form.hidden));
    if (!form.hidden) input.focus();
  });
  button.addEventListener('click', send);
  // Enter would send the whole order.
  input.addEventListener('keydown', (event) => {
    if (event.key !== 'Enter') return;
    event.preventDefault();
    send();
  });
}
