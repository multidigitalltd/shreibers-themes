/** Control panel: homepage, header and shop settings. */
import { data, el, button, blank, fieldset, rows, start } from './_admin.js';

const { __ } = window.wp.i18n;
const D = 'shreiber-theme';
const state = { header: data.header, home: data.home };

function home() {
  const view = rows({
    items: state.home,
    className: 'shr-rows--sections',
    head: (item) => [data.types[item.type].label, item.title].filter(Boolean).join(': '),
    body: (item, refresh) => fieldset(data.types[item.type].fields, item, refresh),
  });
  const select = el('select', { id: 'shr-add-type' }, ...Object.entries(data.types).map(([key, type]) => el('option', { value: key }, type.label)));
  return el('div', {}, view.holder, el('p', { class: 'shr-add' },
    el('label', { for: 'shr-add-type' }, __('אזור חדש:', D)), select,
    button(__('הוספה', D), () => view.add({ type: select.value, enabled: true, ...blank(data.types[select.value].fields) }))));
}

start(
  state,
  [__('עמוד הבית', D), home()],
  [__('הידר ופרטי קשר', D), fieldset(data.headerFields, state.header)],
  [__('קטלוג, מוצר ומשלוחים', D), fieldset(data.shopFields, state.header)],
  [__('קופה, עמוד תודה וסגירת שבת', D), fieldset(data.orderFields, state.header)],
);
