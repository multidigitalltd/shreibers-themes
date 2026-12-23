import carousels from './_carousel.js';
import quantity from './_quantity.js';
import './_gallery.js';
import './_variations.js';
import './_tabs.js';
import './_recent.js';

carousels();

quantity('form.cart .quantity');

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
