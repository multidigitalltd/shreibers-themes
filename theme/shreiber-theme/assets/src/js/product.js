import carousels from './_carousel.js';
import './_gallery.js';
import './_variations.js';
import './_tabs.js';
import './_recent.js';

carousels();

/** Plus and minus around the quantity. */
document.querySelectorAll('form.cart .quantity').forEach((box) => {
  const input = box.querySelector('input.qty');
  if (!input || input.type === 'hidden' || input.readOnly) return;
  const words = document.querySelector('[data-words]').dataset;
  const add = (label, sign, step) => {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'quantity__button';
    button.textContent = sign;
    button.setAttribute('aria-label', label);
    button.addEventListener('click', () => {
      // An empty or partly typed number would make the step fail.
      if (input.value === '') input.value = input.min || 1;
      if (step > 0) input.stepUp();
      else input.stepDown();
      input.dispatchEvent(new Event('change', { bubbles: true }));
    });
    return button;
  };
  input.before(add(words.less, '−', -1));
  input.after(add(words.more, '+', 1));
});

/** Flashy adds product data without a price, which Google reports as an error. */
const incomplete = (node) => {
  if (node.nodeName !== 'SCRIPT' || node.type !== 'application/ld+json') return false;
  try {
    const data = JSON.parse(node.textContent);
    return data['@type'] === 'Product' && !data.offers && Boolean(data.aggregateRating);
  } catch (error) {
    return false;
  }
};
const watcher = new MutationObserver((changes) => changes.forEach((change) => change.addedNodes.forEach((node) => {
  if (incomplete(node)) node.remove();
})));
[document.head, document.body].forEach((parent) => watcher.observe(parent, { childList: true }));
document.querySelectorAll('[data-inject-flashy-element]').forEach((element) => watcher.observe(element, { childList: true, subtree: true }));
setTimeout(() => watcher.disconnect(), 15000);
