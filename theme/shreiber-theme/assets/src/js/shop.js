/**
 * Catalog: filters without reloading, and more products while scrolling. Every state has its own
 * address. The links between the pages stay in the document, for search engines and without
 * JavaScript, and the link to the next page shows when a request fails.
 */
const listing = document.querySelector('[data-listing]');
const form = listing && listing.querySelector('[data-filters]');

if (form) {
  const results = listing.querySelector('[data-results]');
  const parts = ['[data-status]', '[data-clear]', '[data-results]'];
  const status = listing.querySelector('[data-status]');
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
      follow();
      return page;
    } catch (error) {
      if (error.name !== 'AbortError') window.location.assign(url);
      return null;
    }
  };

  /** Add the next page to the list. Products that moved between the pages are not shown twice. */
  const more = async () => {
    const box = results.querySelector('[data-more]');
    const link = box && box.querySelector('[data-more-link]');
    if (!link || box.classList.contains('is-loading') || results.hasAttribute('aria-busy')) return;
    box.classList.remove('is-stuck');
    box.classList.add('is-loading');
    try {
      const page = await load(link.href);
      const grid = results.querySelector('[data-grid]');
      const id = (card) => [...card.classList].find((name) => /^post-\d+$/.test(name));
      const shown = new Set([...grid.children].map(id));
      grid.append(...[...page.querySelectorAll('[data-grid] > li')].filter((card) => !id(card) || !shown.has(id(card))));
      box.replaceWith(page.querySelector('[data-more]'));
      status.textContent = listing.dataset.shown.replace('%', grid.querySelectorAll('.card').length);
      follow();
    } catch (error) {
      box.classList.remove('is-loading');
      if (error.name !== 'AbortError') box.classList.add('is-stuck');
    }
  };

  // The next page is asked for well before the visitor reaches the end of the list.
  const near = new IntersectionObserver((entries) => {
    if (entries.some((entry) => entry.isIntersecting)) more();
  }, { rootMargin: '1200px 0px' });
  /** Watch the end of the list. Watching anew reports again when the end is still near. */
  function follow() {
    near.disconnect();
    const box = results.querySelector('[data-more]');
    if (box && box.querySelector('[data-more-link]')) near.observe(box);
  }

  // Coming back from a product returns to the same place in the list.
  const place = 'shreiber-listing';
  const first = results.querySelectorAll('[data-grid] > li').length;
  window.addEventListener('pagehide', () => {
    try {
      const grown = results.querySelectorAll('[data-grid] > li').length > first && !results.hasAttribute('aria-busy');
      if (grown) sessionStorage.setItem(place, JSON.stringify({ url: window.location.href, time: Date.now(), top: window.scrollY, html: results.innerHTML }));
      else sessionStorage.removeItem(place);
    } catch { /* No room or no permission: the list starts from its beginning. */ }
  });
  const [visit] = performance.getEntriesByType('navigation');
  if (visit && visit.type === 'back_forward') {
    try {
      const kept = JSON.parse(sessionStorage.getItem(place));
      if (kept && kept.url === window.location.href && Date.now() - kept.time < 18e5) {
        window.history.scrollRestoration = 'manual';
        results.innerHTML = kept.html;
        results.querySelectorAll('.is-loading').forEach((box) => box.classList.remove('is-loading'));
        const back = () => window.scrollTo({ top: kept.top, behavior: 'instant' });
        back();
        window.addEventListener('load', () => {
          back();
          window.history.scrollRestoration = 'auto';
        }, { once: true });
      }
    } catch { /* The list starts from its beginning. */ }
  }
  follow();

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

    if (event.target.closest('[data-more-link]')) {
      event.preventDefault();
      more();
    }
  });

  // Back and forward restore the filters from the page itself.
  window.addEventListener('popstate', () => window.location.reload());

  const toggle = listing.querySelector('[data-filters-toggle]');
  if (toggle) toggle.addEventListener('click', () => toggle.setAttribute('aria-expanded', String(toggle.getAttribute('aria-expanded') !== 'true')));
}
