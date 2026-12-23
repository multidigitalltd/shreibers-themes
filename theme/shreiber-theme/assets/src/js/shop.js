/**
 * Catalog: filters and "more products" without reloading. Every state has its own address,
 * and each step falls back to a normal page load when the request fails.
 */
const listing = document.querySelector('[data-listing]');
const form = listing && listing.querySelector('[data-filters]');

if (form) {
  const results = listing.querySelector('[data-results]');
  const parts = ['[data-status]', '[data-clear]', '[data-results]'];
  let request;

  /** The short address of the chosen filters. */
  const address = () => {
    const values = new Map();
    new FormData(form).forEach((value, key) => {
      if (value === '') return;
      const name = key.replace('[]', '');
      values.set(name, values.has(name) ? `${values.get(name)},${value}` : value);
    });
    const url = new URL(form.action);
    values.forEach((value, name) => url.searchParams.set(name, value));
    return url.href.replace(/%2C/g, ',');
  };

  const load = async (url) => {
    if (request) request.abort();
    request = new AbortController();
    const response = await fetch(url, { signal: request.signal });
    if (!response.ok) throw new Error(response.status);
    return new DOMParser().parseFromString(await response.text(), 'text/html');
  };

  const show = async (url, push) => {
    results.setAttribute('aria-busy', 'true');
    try {
      const page = await load(url);
      parts.forEach((part) => listing.querySelector(part).replaceChildren(...page.querySelector(`[data-listing] ${part}`).childNodes));
      if (push) window.history.pushState({ shreiber: true }, '', url);
      results.removeAttribute('aria-busy');
      return page;
    } catch (error) {
      if (error.name !== 'AbortError') window.location.assign(url);
      return null;
    }
  };

  let timer;
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    clearTimeout(timer);
    show(address(), true);
  });
  // "change" also comes from the order list, which belongs to the form but sits outside it.
  listing.addEventListener('change', (event) => {
    if (event.target.form !== form) return;
    clearTimeout(timer);
    timer = setTimeout(() => show(address(), true), 250);
  });

  listing.addEventListener('click', async (event) => {
    const clear = event.target.closest('[data-clear] a');
    if (clear) {
      event.preventDefault();
      form.querySelectorAll('input[type="checkbox"]').forEach((box) => { box.checked = false; });
      form.querySelectorAll('input[type="number"]').forEach((field) => { field.value = ''; });
      listing.querySelector('[name="orderby"]').value = '';
      await show(clear.href, true);
      listing.querySelector('[name="orderby"]').focus();
      return;
    }

    const more = event.target.closest('[data-more-link]');
    if (!more) return;
    event.preventDefault();
    if (more.getAttribute('aria-disabled') === 'true') return;
    more.setAttribute('aria-disabled', 'true');
    try {
      const page = await load(more.href);
      const cards = [...page.querySelectorAll('[data-grid] > li')];
      results.querySelector('[data-grid]').append(...cards);
      results.querySelector('[data-more]').replaceWith(page.querySelector('[data-more]'));
      const first = cards[0] && cards[0].querySelector('.card__title a');
      if (first) first.focus({ preventScroll: true });
    } catch (error) {
      if (error.name !== 'AbortError') window.location.assign(more.href);
    }
  });

  // Back and forward restore the filters from the page itself.
  window.addEventListener('popstate', () => window.location.reload());

  const toggle = listing.querySelector('[data-filters-toggle]');
  if (toggle) toggle.addEventListener('click', () => toggle.setAttribute('aria-expanded', String(toggle.getAttribute('aria-expanded') !== 'true')));
}
