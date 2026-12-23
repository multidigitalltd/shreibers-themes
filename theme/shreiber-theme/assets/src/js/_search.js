/** Live results under the search box. Without them the form still opens the results page. */
const form = document.querySelector('[data-live-search]');

if (form) {
  const input = form.querySelector('input[type="search"]');
  const box = form.querySelector('[data-search-results]');
  const status = form.querySelector('[data-search-status]');
  const text = form.dataset;
  const known = new Map();
  let timer;
  let request;

  const hide = () => { box.hidden = true; };
  const link = (item, className) => {
    const a = document.createElement('a');
    a.href = item.url;
    a.className = className;
    return a;
  };
  const row = (child) => {
    const li = document.createElement('li');
    li.append(child);
    return li;
  };

  const draw = (phrase, data) => {
    const rows = data.categories.map((item) => {
      const a = link(item, 'live__category');
      a.textContent = `${text.category} ${item.title}`;
      return row(a);
    });
    data.products.forEach((item) => {
      const a = link(item, 'live__product');
      const image = new Image(48, 48);
      image.alt = '';
      if (item.image) image.src = item.image;
      const title = document.createElement('span');
      title.textContent = item.title;
      const price = document.createElement('span');
      price.className = 'live__price';
      price.innerHTML = item.price; // Price markup of this site's own server.
      a.append(image, title, price);
      rows.push(row(a));
    });
    if (data.more) {
      const a = link({ url: `${form.action}?${new URLSearchParams(new FormData(form))}` }, 'live__all');
      a.textContent = text.all;
      rows.push(row(a));
    }
    const empty = !rows.length;
    status.textContent = empty ? text.none : `${data.products.length + data.categories.length} ${text.found}`;
    if (empty) {
      const p = document.createElement('p');
      p.className = 'live__none';
      p.textContent = text.none;
      rows.push(row(p));
    }
    box.replaceChildren(...rows);
    box.hidden = false;
  };

  const search = async () => {
    const phrase = input.value.trim();
    if (request) request.abort();
    if (phrase.length < 2) {
      hide();
      return;
    }
    if (!known.has(phrase)) {
      request = new AbortController();
      try {
        const url = new URL(text.liveSearch);
        url.searchParams.set('q', phrase);
        const response = await fetch(url, { signal: request.signal });
        if (!response.ok) return;
        known.set(phrase, await response.json());
      } catch (error) {
        return; // Aborted by the next letter, or offline.
      }
    }
    if (input.value.trim() === phrase && form.contains(document.activeElement)) draw(phrase, known.get(phrase));
  };

  input.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(search, 220);
  });
  input.addEventListener('focus', () => { if (input.value.trim().length > 1 && box.childElementCount) box.hidden = false; });
  form.addEventListener('keydown', (event) => {
    if (box.hidden) return;
    if (event.key === 'Escape') {
      event.preventDefault();
      hide();
      input.focus();
      box.hidden = true;
      return;
    }
    if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
    const stops = [input, ...box.querySelectorAll('a')];
    const at = stops.indexOf(document.activeElement);
    if (at < 0) return;
    event.preventDefault();
    stops[(at + (event.key === 'ArrowDown' ? 1 : -1) + stops.length) % stops.length].focus();
  });
  form.addEventListener('focusout', (event) => { if (event.relatedTarget && !form.contains(event.relatedTarget)) hide(); });
  document.addEventListener('click', (event) => { if (!form.contains(event.target)) hide(); });
}
