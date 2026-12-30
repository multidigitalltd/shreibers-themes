/**
 * Shared parts of the admin screens. A form is drawn from the field definitions the server
 * sends, edits the values in place, and is posted back as one JSON field.
 */
const { __ } = window.wp.i18n;
const data = window.shreiberPanel;
const form = document.getElementById('shreiber-panel');
const D = 'shreiber-theme';
let counter = 0;
let dirty = false;

function touch() {
  if (dirty) return;
  dirty = true;
  form.querySelector('[data-state]').textContent = __('יש שינויים שלא נשמרו', D);
}

function el(tag, attributes = {}, ...children) {
  const node = document.createElement(tag);
  Object.entries(attributes).forEach(([key, value]) => {
    if (key.startsWith('on')) node.addEventListener(key.slice(2), value);
    else if (value === true) node.setAttribute(key, '');
    else if (value !== false && value !== null && value !== undefined) node.setAttribute(key, value);
  });
  node.append(...children.filter((child) => child !== null && child !== undefined));
  return node;
}

const button = (label, onclick, extra = {}) => el('button', { type: 'button', class: 'button', onclick, ...extra }, label);

/** An empty value set for a list of fields. */
function blank(fields) {
  const values = {};
  Object.entries(fields).forEach(([key, field]) => {
    if (field.type === 'list') values[key] = Array.from({ length: field.rows || 0 }, () => blank(field.fields));
    else if (['spots', 'products', 'categories'].includes(field.type)) values[key] = [];
    else if (field.type === 'select') values[key] = Object.keys(field.options)[0];
    else values[key] = field.default === undefined ? '' : field.default;
  });
  return values;
}

/** Search posts, pages, products and categories of the site. */
async function search(term, kinds) {
  if (!kinds) return window.wp.apiFetch({ path: `/shreiber/v1/pick?q=${encodeURIComponent(term)}` }).catch(() => []);
  const lists = await Promise.all(kinds.map((kind) => window.wp.apiFetch({
    path: `/wp/v2/search?per_page=8&${kind}&search=${encodeURIComponent(term)}`,
  }).catch(() => [])));
  const decode = (html) => new DOMParser().parseFromString(html, 'text/html').documentElement.textContent;
  return lists.flat().map((item) => ({ id: item.id, title: decode(item.title), url: item.url }));
}

/** Attach a list of search results to a text input. */
function suggest(input, kinds, choose) {
  const list = el('ul', { class: 'shr-results', hidden: true });
  let timer;
  let last = 0;
  input.addEventListener('input', () => {
    clearTimeout(timer);
    const term = input.value.trim();
    last += 1;
    const ticket = last;
    list.hidden = true;
    if (term.length < 2 || /^(\/|https?:|tel:|mailto:|#)/.test(term)) return;
    timer = setTimeout(async () => {
      const results = await search(term, kinds);
      if (ticket !== last) return;
      list.replaceChildren(...(results.length ? results.map((item) => el('li', {}, button(item.title, () => {
        list.hidden = true;
        choose(item);
      }, { class: 'button-link' }))) : [el('li', {}, __('לא נמצאו תוצאות', D))]));
      list.hidden = false;
    }, 300);
  });
  return list;
}

function pickImage(done) {
  const frame = window.wp.media({ library: { type: 'image' }, multiple: false });
  frame.on('select', () => {
    const image = frame.state().get('selection').first().toJSON();
    const size = image.sizes && (image.sizes.medium_large || image.sizes.large || image.sizes.full);
    data.media.images[image.id] = (size || image).url;
    done(image.id);
  });
  frame.open();
}

/** A list of chosen items, with a control that adds to it. */
function chips(chosen, set, id, control, name) {
  const items = [...(chosen || [])];
  const box = el('div', { class: 'shr-chips' });
  const list = el('ul', {});
  const draw = () => list.replaceChildren(...items.map((item) => el('li', {}, name(item) || `#${item}`, button('×', () => {
    change([], [item]);
    box.querySelector(`#${id}`).focus();
  }, { class: 'shr-chips__cut', 'aria-label': `${__('הסרה:', D)} ${name(item) || item}` }))));
  function change(add, cut = []) {
    const next = [...new Set([...items, ...add])].filter((item) => !cut.includes(item));
    items.splice(0, items.length, ...next);
    set([...items]);
    draw();
    box.dispatchEvent(new Event('shr-chosen'));
  }
  box.append(list, control(change, items, box));
  draw();
  return box;
}

/**
 * Choose products from a list that opens with what is already chosen. Every product has a
 * checkbox, and its sizes are folded under it.
 */
function productPicker(field, id, change, items, box, categories) {
  const input = el('input', { type: 'text', id, class: 'large-text', placeholder: __('חיפוש לפי שם או מק"ט', D), 'aria-label': `${field.label}: ${__('חיפוש', D)}`, autocomplete: 'off' });
  const list = el('ul', { class: 'shr-pick__list' });
  const count = el('p', { class: 'shr-pick__count', role: 'status' });
  const panel = el('div', { class: 'shr-pick', hidden: true }, count, list);
  let marks = [];
  let timer;
  let last = 0;

  const mark = () => {
    marks.forEach((refresh) => refresh());
    count.textContent = items.length ? `${__('נבחרו:', D)} ${items.length}` : __('עוד לא נבחרו מוצרים', D);
  };
  const check = (item, cut = []) => {
    const control = el('input', { type: 'checkbox', onchange: () => {
      data.media.products[item.id] = item.title;
      if (control.checked) change([item.id], cut);
      else change([], [item.id]);
    } });
    return control;
  };
  const row = (item) => {
    const sizes = item.sizes.map((size) => size.id);
    const own = check(item, sizes);
    const note = el('span', { class: 'shr-pick__note' });
    const line = el('label', { class: 'shr-pick__item' }, own,
      item.image ? el('img', { src: item.image, alt: '', width: 40, height: 40, loading: 'lazy' }) : el('span', { class: 'shr-pick__blank' }),
      el('span', { class: 'shr-pick__text' }, item.title, note));
    const parts = item.sizes.map((size) => [size.id, check(size), size.label || size.title]);
    marks.push(() => {
      const whole = items.includes(item.id);
      const some = sizes.filter((size) => items.includes(size)).length;
      const through = data.categories.find((category) => categories().includes(category.id) && item.categories.includes(category.id));
      own.checked = whole;
      own.indeterminate = !whole && some > 0;
      line.classList.toggle('is-in', whole || some > 0 || Boolean(through));
      note.textContent = [
        whole ? __('נבחר', D) : '',
        !whole && some ? `${__('נבחרו מידות:', D)} ${some} ${__('מתוך', D)} ${sizes.length}` : '',
        through ? `${__('כלול דרך הקטגוריה', D)} ${through.name.replace(/^(— )+/, '')}` : '',
      ].filter(Boolean).join(' · ');
      parts.forEach(([size, size_]) => {
        size_.checked = whole || items.includes(size);
        size_.disabled = whole;
        size_.parentElement.classList.toggle('is-in', size_.checked);
      });
    });
    return el('li', {}, line, sizes.length ? el('details', { open: sizes.some((size) => items.includes(size)) && !items.includes(item.id) },
      el('summary', { 'aria-label': `${__('בחירת מידות:', D)} ${item.title}` }, `${__('רק חלק מהמידות', D)} (${sizes.length})`),
      el('div', { class: 'shr-pick__sizes' }, ...parts.map(([, size_, title]) => el('label', {}, size_, title)))) : null);
  };
  const load = async () => {
    last += 1;
    const ticket = last;
    const term = input.value.trim();
    const found = await window.wp.apiFetch({ path: `/shreiber/v1/pick?q=${encodeURIComponent(term)}&chosen=${items.slice(0, 200).join(',')}` }).catch(() => null);
    if (ticket !== last) return;
    marks = [];
    const chosen = (found || []).filter((item) => item.chosen);
    const rest = (found || []).filter((item) => !item.chosen);
    const head = (text) => el('li', { class: 'shr-pick__head' }, text);
    list.replaceChildren(
      ...(chosen.length ? [head(__('כבר במבצע הזה', D)), ...chosen.map(row)] : []),
      ...(rest.length ? [head(term ? __('תוצאות נוספות', D) : __('מוצרים אחרונים', D)), ...rest.map(row)] : []),
      ...(found && found.length ? [] : [head(found ? __('לא נמצאו תוצאות', D) : __('הטעינה נכשלה. כדאי לרענן את העמוד.', D))]),
    );
    mark();
    list.scrollTop = 0;
    if (!panel.hidden) return;
    panel.hidden = false;
    panel.scrollIntoView({ block: 'nearest' });
  };
  input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(load, 300); });
  input.addEventListener('focus', () => { if (panel.hidden) load(); });
  input.addEventListener('click', () => { if (panel.hidden) load(); });
  const wrap = el('div', { class: 'shr-search' }, input, panel);
  wrap.addEventListener('keydown', (e) => {
    // Enter in the search would save the whole screen.
    if (e.key === 'Enter' && e.target === input) e.preventDefault();
    if (e.key !== 'Escape' || panel.hidden) return;
    if (e.target !== input) input.focus();
    last += 1;
    panel.hidden = true;
  });
  // Closed when the focus or a click goes elsewhere.
  ['focusin', 'click'].forEach((event) => document.addEventListener(event, (e) => {
    if (e.target.isConnected && !box.contains(e.target)) { clearTimeout(timer); last += 1; panel.hidden = true; }
  }));
  box.addEventListener('shr-chosen', mark);
  return wrap;
}

const inputs = {
  text: (field, value, set, id, type = 'text') => el('input', { type, id, value, class: 'large-text', oninput: (e) => set(e.target.value) }),
  email: (field, value, set, id) => inputs.text(field, value, set, id, 'email'),
  datetime: (field, value, set, id) => el('input', { type: 'datetime-local', id, value, oninput: (e) => set(e.target.value) }),
  number: (field, value, set, id) => el('input', { type: 'number', id, value, min: field.min, max: field.max, class: 'small-text', oninput: (e) => set(e.target.value) }),
  money: (field, value, set, id) => el('input', { type: 'number', id, value: value === '' ? 0 : value, min: 0, step: 0.01, class: 'small-text shr-money', oninput: (e) => set(Number(e.target.value)) }),
  color: (field, value, set, id) => el('input', { type: 'color', id, value: value || field.default, oninput: (e) => set(e.target.value) }),
  products: (field, value, set, id, categories) => chips(value, set, id,
    (change, items, box) => productPicker(field, id, change, items, box, categories), (item) => data.media.products[item]),
  categories: (field, value, set, id) => chips(value, set, id, (change) => el('select', { id, 'aria-label': `${field.label}: ${__('הוספה', D)}`, onchange: (e) => { if (Number(e.target.value)) change([Number(e.target.value)]); e.target.value = 0; } },
    el('option', { value: 0 }, __('הוספת קטגוריה', D)),
    ...data.categories.map((item) => el('option', { value: item.id }, item.name))), (item) => (data.categories.find((category) => category.id === item) || { name: __('קטגוריה שנמחקה', D) }).name.replace(/^(— )+/, '')),
  textarea: (field, value, set, id) => el('textarea', { id, rows: 3, class: 'large-text', oninput: (e) => set(e.target.value) }, value),
  html: (field, value, set, id) => inputs.textarea(field, value, set, id),
  checkbox: (field, value, set, id) => el('input', { type: 'checkbox', id, checked: value === '1', onchange: (e) => set(e.target.checked ? '1' : '') }),
  select: (field, value, set, id) => el('select', { id, onchange: (e) => set(e.target.value) },
    ...Object.entries(field.options).map(([key, label]) => el('option', { value: key, selected: key === value }, label))),
  category: (field, value, set, id) => el('select', { id, onchange: (e) => set(Number(e.target.value)) },
    el('option', { value: 0 }, __('בחירת קטגוריה', D)),
    ...data.categories.map((item) => el('option', { value: item.id, selected: item.id === Number(value) }, item.name))),
  url: (field, value, set, id) => {
    const readable = (url) => { try { return decodeURI(url); } catch (e) { return url; } };
    const input = el('input', { type: 'text', id, value: readable(value), dir: 'ltr', class: 'large-text', autocomplete: 'off', placeholder: __('שם של קטגוריה, מוצר או עמוד, או כתובת', D), oninput: (e) => set(e.target.value) });
    const list = suggest(input, ['type=term&subtype=product_cat', 'type=post&subtype=page,product'], (item) => {
      input.value = readable(item.url.startsWith(data.origin) ? item.url.slice(data.origin.length) : item.url);
      set(input.value);
      input.focus();
    });
    input.addEventListener('change', () => {
      const valid = input.value === '' || /^(\/|#|https?:\/\/|tel:|mailto:)/i.test(input.value);
      input.setCustomValidity(valid ? '' : __('צריך לבחור מהרשימה, או להדביק כתובת מלאה.', D));
      if (!valid && !list.contains(document.activeElement)) input.setAttribute('aria-invalid', 'true');
      else input.removeAttribute('aria-invalid');
    });
    return el('div', { class: 'shr-search' }, input, list);
  },
  image: (field, value, set, id, onchange) => {
    const box = el('div', { class: 'shr-image' });
    const draw = (current) => {
      const url = data.media.images[current];
      const choose = () => pickImage((next) => { set(next); draw(next); if (onchange) onchange(); box.querySelector('button').focus(); });
      box.replaceChildren(
        url ? el('img', { src: url, alt: '' }) : '',
        button(url ? __('החלפת תמונה', D) : __('בחירת תמונה', D), choose, { id }),
        url ? button(__('הסרה', D), () => { set(0); draw(0); if (onchange) onchange(); }, { class: 'button-link button-link-delete' }) : '',
      );
    };
    draw(Number(value));
    return box;
  },
};

/** Product points on an image. */
function spots(field, values, key) {
  const box = el('div', { class: 'shr-spots' });
  const points = values[key];
  const draw = () => {
    const url = data.media.images[Number(values[field.image])];
    if (!url) {
      box.replaceChildren(el('p', { class: 'description' }, __('קודם בוחרים תמונה.', D)));
      return;
    }
    const stage = el('div', { class: 'shr-stage' }, el('img', { src: url, alt: '', draggable: 'false' }));
    const place = (event) => {
      const frame = stage.getBoundingClientRect();
      const percent = (at, size) => Math.round(Math.min(100, Math.max(0, (at / size) * 100)) * 10) / 10;
      return { x: percent(event.clientX - frame.left, frame.width), y: percent(event.clientY - frame.top, frame.height) };
    };
    stage.addEventListener('click', (event) => {
      if (event.target.closest('.shr-dot')) return;
      points.push({ product: 0, ...place(event) });
      touch();
      draw();
      box.querySelector('.shr-spot:last-child input').focus();
    });
    points.forEach((point, index) => {
      const dot = el('span', { class: 'shr-dot', style: `left:${point.x}%;top:${point.y}%` }, String(index + 1));
      dot.addEventListener('pointerdown', (event) => {
        event.preventDefault();
        dot.setPointerCapture(event.pointerId);
        dot.onpointermove = (move) => {
          Object.assign(point, place(move));
          delete point.mx;
          delete point.my;
          dot.style.left = `${point.x}%`;
          dot.style.top = `${point.y}%`;
          touch();
        };
        dot.onpointerup = () => { dot.onpointermove = null; draw(); };
      });
      stage.append(dot);
    });
    const rows = points.map((point, index) => {
      const input = el('input', { type: 'text', value: data.media.products[point.product] || '', placeholder: __('חיפוש מוצר', D), 'aria-label': `${__('מוצר בנקודה', D)} ${index + 1}`, autocomplete: 'off' });
      const list = suggest(input, ['type=post&subtype=product'], (item) => {
        point.product = item.id;
        data.media.products[item.id] = item.title;
        input.value = item.title;
        input.focus();
        touch();
      });
      input.addEventListener('blur', () => { input.value = data.media.products[point.product] || ''; list.contains(document.activeElement) || setTimeout(() => { list.hidden = true; }, 200); });
      const axis = (name, label) => el('input', { type: 'number', min: 0, max: 100, step: 0.1, value: point[name], class: 'small-text', 'aria-label': `${label} ${index + 1}`, onchange: (e) => { point[name] = Number(e.target.value); delete point.mx; delete point.my; touch(); draw(); } });
      return el('li', { class: 'shr-spot' },
        el('b', {}, String(index + 1)),
        el('div', { class: 'shr-search' }, input, list),
        axis('x', __('מיקום מצד שמאל, באחוזים, נקודה', D)),
        axis('y', __('מיקום מלמעלה, באחוזים, נקודה', D)),
        button(__('הסרה', D), () => { points.splice(index, 1); touch(); draw(); }, { class: 'button-link button-link-delete' }));
    });
    const add = button(__('הוספת נקודה', D), () => { points.push({ product: 0, x: 50, y: 50 }); touch(); draw(); box.querySelector('.shr-spot:last-child input').focus(); });
    box.replaceChildren(stage, el('div', {}, el('ol', {}, ...rows), add));
  };
  draw();
  box.redraw = draw;
  return box;
}

/** The fields of one object. */
function fieldset(fields, values, onchange = () => {}) {
  const wrap = el('div', { class: 'shr-fields' });
  const redraws = [];
  // Rarely used fields are folded away, unless one of them is in use.
  const rest = Object.fromEntries(Object.entries(fields).filter(([, field]) => field.more));
  const usual = blank(rest);
  const used = Object.keys(rest).some((key) => JSON.stringify(values[key] || 0) !== JSON.stringify(usual[key] || 0));
  const more = el('div', { class: 'shr-fields' });
  Object.entries(fields).forEach(([key, field]) => {
    counter += 1;
    const id = `shr-${counter}`;
    let control;
    if (field.type === 'list') control = list(field, values[key], onchange);
    else if (field.type === 'spots') {
      control = spots(field, values, key);
      redraws.push(control.redraw);
    } else {
      const set = (value) => { values[key] = value; touch(); onchange(); toggle(); };
      control = inputs[field.type](field, values[key] ?? '', set, id, field.type === 'products' ? () => values[key.replace('products', 'categories')] || [] : () => redraws.forEach((redraw) => redraw()));
    }
    const group = ['list', 'spots', 'products', 'categories'].includes(field.type);
    (field.more ? more : wrap).append(el('div', { class: `shr-field shr-field--${field.type}`, 'data-key': key },
      group ? el('strong', {}, field.label) : el('label', { for: id }, field.label),
      control,
      field.help ? el('p', { class: 'description' }, field.help) : null));
  });
  if (more.children.length) wrap.append(el('details', { class: 'shr-more', open: used }, el('summary', {}, __('אפשרויות נוספות', D)), more));
  // Some fields matter only with a certain choice in another field, or once it is filled.
  function toggle() {
    [...wrap.children, ...more.children].forEach((node) => {
      if (!node.dataset.key) return;
      const conditions = Object.entries(fields[node.dataset.key].when || {});
      node.hidden = !conditions.every(([key, allowed]) => (allowed === true ? Boolean(values[key]) : allowed.includes(values[key])));
    });
  }
  toggle();
  return wrap;
}

/** Rows that can be opened, moved, removed and added. */
function rows({ items, head, body, className, open = false, onchange = () => {}, copy = false, onLabel = __('מוצג באתר', D) }) {
  const holder = el('ol', { class: `shr-rows ${className}` });
  const draw = (focus = -1, opened = new Set()) => {
    holder.replaceChildren(...items.map((item, index) => {
      const title = el('span', { class: 'shr-row__title' }, head(item) || `${index + 1}`);
      const details = el('details', { class: 'shr-row__body', open: open || opened.has(item) || index === focus }, el('summary', {}, title));
      details.append(body(item, () => { title.textContent = head(item) || `${index + 1}`; }));
      const reorder = (to) => {
        const isOpen = new Set([...holder.children].filter((row) => row.querySelector('details').open).map((row) => row.shrItem));
        items.splice(to, 0, items.splice(index, 1)[0]);
        touch();
        onchange();
        draw(-1, isOpen);
        const target = holder.children[to];
        (target.querySelector(to < index ? '[data-up]:not(:disabled)' : '[data-down]:not(:disabled)') || target.querySelector('summary')).focus();
      };
      const row = el('li', { class: 'shr-row' },
        el('span', { class: 'shr-handle dashicons dashicons-move', 'aria-hidden': 'true', title: __('גרירה לשינוי הסדר', D) }),
        details,
        el('div', { class: 'shr-row__tools' },
          item.type ? el('label', { class: 'shr-switch' }, el('input', { type: 'checkbox', checked: item.enabled, onchange: (e) => { item.enabled = e.target.checked; row.classList.toggle('is-off', !item.enabled); touch(); } }), onLabel) : null,
          button('', () => reorder(index - 1), { 'data-up': true, disabled: index === 0, class: 'button dashicons-before dashicons-arrow-up-alt2', 'aria-label': `${__('הזזה למעלה:', D)} ${title.textContent}` }),
          button('', () => reorder(index + 1), { 'data-down': true, disabled: index === items.length - 1, class: 'button dashicons-before dashicons-arrow-down-alt2', 'aria-label': `${__('הזזה למטה:', D)} ${title.textContent}` }),
          copy ? button('', () => {
            const twin = JSON.parse(JSON.stringify(item));
            delete twin.id;
            twin.enabled = false;
            items.splice(index + 1, 0, twin);
            touch();
            draw(index + 1);
          }, { class: 'button dashicons-before dashicons-admin-page', 'aria-label': `${__('שכפול:', D)} ${title.textContent}` }) : null,
          button('', () => {
            if (!window.confirm(`${__('להסיר?', D)} ${title.textContent}`)) return;
            items.splice(index, 1);
            touch();
            onchange();
            draw();
          }, { class: 'button dashicons-before dashicons-trash', 'aria-label': `${__('הסרה:', D)} ${title.textContent}` })));
      row.shrItem = item;
      row.classList.toggle('is-off', Boolean(item.type) && !item.enabled);
      return row;
    }));
    if (focus >= 0) holder.children[focus].querySelector('summary').focus();
  };
  draw();
  window.jQuery(holder).sortable({
    handle: '> .shr-handle',
    axis: 'y',
    stop: () => {
      const isOpen = new Set([...holder.children].filter((row) => row.querySelector('details').open).map((row) => row.shrItem));
      items.splice(0, items.length, ...[...holder.children].map((row) => row.shrItem));
      touch();
      draw(-1, isOpen);
    },
  });
  return { holder, add: (item) => { items.push(item); touch(); onchange(); draw(items.length - 1); } };
}

function list(field, items, onchange = () => {}) {
  // A heading such as ['qty', 'ב-', 'price', '₪'] reads the row's own values.
  const heading = (item) => (field.heading || []).map((part) => (part in field.fields ? item[part] : part)).join(' ');
  const view = rows({
    items,
    className: 'shr-rows--inner',
    open: Boolean(field.heading),
    head: (item) => heading(item) || [item.value, item.title || item.alt].filter(Boolean).join(' '),
    body: (item, refresh) => fieldset(field.fields, item, () => { refresh(); onchange(); }),
    onchange,
  });
  return el('div', {}, view.holder, button(field.add, () => view.add(blank(field.fields))));
}

/** Draw the sections of a screen, and send the state when it is saved. */
function start(state, ...sections) {
  form.querySelector('[data-app]').replaceChildren(...sections.map(([title, ...content]) => el('section', { class: 'shr-card' }, el('h2', {}, title), ...content)));
  form.addEventListener('submit', () => {
    form.elements.data.value = JSON.stringify(state);
    dirty = false;
  });
  // Enter in a text field must not save half-finished work.
  form.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && event.target.matches('input')) event.preventDefault();
  });
  window.addEventListener('beforeunload', (event) => { if (dirty) event.preventDefault(); });
}

export { data, el, button, blank, fieldset, rows, start };
