import withJQuery from './_jquery.js';
import quantity from './_quantity.js';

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
