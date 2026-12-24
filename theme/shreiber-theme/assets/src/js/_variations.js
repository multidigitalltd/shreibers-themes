import withJQuery from './_jquery.js';

/**
 * Size and color buttons. They set WooCommerce's drop-down, and follow it when a choice is
 * cleared or becomes unavailable.
 */
document.querySelectorAll('form.variations_form').forEach((form) => {
  const groups = [...form.querySelectorAll('[data-choices]')].map((box) => ({
    box,
    select: box.parentElement.querySelector('select'),
  })).filter((group) => group.select);
  if (!groups.length) return;

  const follow = () => groups.forEach(({ box, select }) => {
    const available = new Set([...select.options].filter((option) => !option.disabled).map((option) => option.value));
    box.querySelectorAll('input').forEach((input) => {
      input.checked = input.value === select.value;
      input.disabled = !available.has(input.value);
    });
  });

  groups.forEach(({ box, select }) => {
    // Clicking the chosen button again clears it, as in the drop-down's empty option.
    let before = '';
    box.addEventListener('pointerdown', () => { before = select.value; });
    box.addEventListener('click', (event) => {
      // A click on the label arrives first, and then a second one on its input.
      if (!event.target.matches('input')) return;
      if (event.target.value === before) {
        select.value = '';
        select.dispatchEvent(new Event('change', { bubbles: true }));
      }
      before = '';
    });
    box.addEventListener('change', (event) => {
      select.value = event.target.value;
      select.dispatchEvent(new Event('change', { bubbles: true }));
    });
  });
  form.addEventListener('change', (event) => event.target.matches('select') && setTimeout(follow));
  withJQuery(($) => $(form).on('woocommerce_update_variation_values reset_data', () => setTimeout(follow)));
  setTimeout(follow);
});
