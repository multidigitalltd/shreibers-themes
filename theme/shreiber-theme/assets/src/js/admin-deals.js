/** Deals and labels. */
import { data, el, button, blank, fieldset, rows, start } from './_admin.js';

const { __ } = window.wp.i18n;
const D = 'shreiber-theme';
const state = { deals: data.deals, labels: data.labels, settings: data.settings, known: ['screen', ...data.deals, ...data.labels].map((item) => item.id || item) };

/** The server describes the deal as it is typed, so the sentence is the one customers get. */
function checked(item, refresh) {
  const line = el('p', { class: 'shr-check', role: 'status' });
  let timer;
  let last = 0;
  const check = () => {
    refresh();
    clearTimeout(timer);
    timer = setTimeout(async () => {
      last += 1;
      const ticket = last;
      const answer = await window.wp.apiFetch({ path: '/shreiber/v1/deal-check', method: 'POST', data: item }).catch(() => null);
      if (!answer || ticket !== last) return;
      line.replaceChildren(el('strong', {}, answer.text), ...answer.warnings.map((text) => el('span', { class: 'shr-check__warning' }, `⚠ ${text}`)));
    }, 400);
  };
  const body = el('div', {}, line, fieldset(data.types[item.type].fields, item, check));
  // Asked only when the deal is opened, not for the whole list at once.
  new IntersectionObserver((entries, observer) => {
    if (!entries.some((entry) => entry.isIntersecting)) return;
    observer.disconnect();
    check();
  }).observe(line);
  return body;
}

function deals() {
  const view = rows({
    items: state.deals,
    className: 'shr-rows--sections',
    copy: true,
    onLabel: __('פעיל', D),
    head: (item) => [item.title || __('מבצע חדש', D), data.types[item.type].label.replace(/ \(.*/, '')].join(' · '),
    body: checked,
  });
  const select = el('select', { id: 'shr-add-deal' }, ...Object.entries(data.types).map(([key, type]) => el('option', { value: key }, type.label)));
  return el('div', {}, view.holder, el('p', { class: 'shr-add' },
    el('label', { for: 'shr-add-deal' }, __('מבצע חדש:', D)), select,
    button(__('הוספה', D), () => view.add({ type: select.value, enabled: true, ...blank(data.types[select.value].fields) }))));
}

function labels() {
  const view = rows({
    items: state.labels,
    className: 'shr-rows--sections',
    copy: true,
    head: (item) => item.title || __('תווית חדשה', D),
    body: (item, refresh) => fieldset(data.labelFields, item, refresh),
  });
  return el('div', {}, view.holder, button(__('הוספת תווית', D), () => view.add({ type: 'label', enabled: true, ...blank(data.labelFields) })));
}

start(
  state,
  [__('מבצעים', D), el('p', {}, __('מבצע גבוה ברשימה קודם לאלה שמתחתיו. אפשר לגרור כדי לשנות את הסדר.', D)), deals(), fieldset(data.settingFields, state.settings)],
  [__('תוויות', D), el('p', {}, __('תווית ידנית אפשר לסמן כאן, בעמוד המוצר, או להרבה מוצרים יחד ברשימת המוצרים (פעולות מרובות).', D)), labels()],
);
