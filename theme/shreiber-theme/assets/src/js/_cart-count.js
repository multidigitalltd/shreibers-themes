import withJQuery from './_jquery.js';

/**
 * Cart count in the header. Pages are cached for everyone, so the number is read in the
 * browser, and only when WooCommerce's cookie says there is a cart.
 */
const badge = document.querySelector('[data-cart-count]');
const cookie = (name) => (document.cookie.match(new RegExp(`(?:^|; )${name}=([^;]*)`)) || [])[1];

function show(count) {
  badge.textContent = count;
  badge.hidden = !count;
}

function refresh() {
  const hash = cookie('woocommerce_cart_hash');
  if (!cookie('woocommerce_items_in_cart')) {
    show(0);
    return;
  }
  const [savedHash, savedCount] = (sessionStorage.getItem('shreiberCart') || '').split('|');
  if (hash && savedHash === hash) {
    show(Number(savedCount));
    return;
  }
  fetch(badge.dataset.cartCount, { credentials: 'same-origin', cache: 'no-store' })
    .then((response) => (response.ok ? response.json() : Promise.reject(response.status)))
    .then((cart) => {
      sessionStorage.setItem('shreiberCart', `${hash}|${cart.items_count}`);
      show(cart.items_count);
    })
    .catch(() => {}); // The badge is a hint: without a number the cart link still works.
}

if (badge) {
  refresh();
  window.addEventListener('pageshow', (event) => event.persisted && refresh());
  document.addEventListener('shreiber:cart', (event) => show(event.detail));
  // WooCommerce announces cart changes through jQuery events.
  withJQuery(($) => $(document.body).on('added_to_cart removed_from_cart updated_cart_totals wc_fragments_refreshed', refresh));
}
