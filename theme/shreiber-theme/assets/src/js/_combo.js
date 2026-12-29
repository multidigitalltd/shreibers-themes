/**
 * Suggestions inside a text field: the rest of the first match in grey on the same line, and a
 * list under the field. The field stays free text, and nothing is filled without a choice.
 */
const MOST = 40;
const plain = (text) => text.toLowerCase().replace(/["'׳״`]/g, '').replace(/[-־\s]+/g, ' ').trimStart();

/** Matches: names that start with the text, then a word that does, then any place. */
const find = (names, text) => {
  const groups = [[], [], []];
  for (const name of names) {
    const at = name.plain.indexOf(text);
    if (at === 0) groups[0].push(name.text);
    else if (at > 0) groups[name.plain.includes(` ${text}`) ? 1 : 2].push(name.text);
  }
  return groups.flat().slice(0, MOST);
};

export default (input) => {
  const wrap = document.createElement('span');
  const ghost = document.createElement('span');
  const typed = document.createElement('span');
  const rest = document.createElement('span');
  const list = document.createElement('ul');
  let names = [];
  let shown = [];
  let active = -1;

  wrap.className = 'combo';
  ghost.className = 'combo__ghost';
  ghost.setAttribute('aria-hidden', 'true');
  ghost.append(typed, rest);
  list.className = 'combo__list';
  list.id = `${input.id}_options`;
  list.hidden = true;
  list.setAttribute('role', 'listbox');
  list.setAttribute('aria-label', (input.labels[0]?.textContent || '').replace('*', '').trim());
  const focused = document.activeElement === input;
  input.replaceWith(wrap);
  wrap.append(input, ghost, list);
  if (focused) input.focus();
  // The grey text has to sit exactly on the line of the field.
  const match = () => {
    const style = getComputedStyle(input);
    for (const name of ['font', 'letterSpacing', 'paddingInline', 'direction']) ghost.style[name] = style[name];
  };
  for (const [name, value] of Object.entries({ role: 'combobox', 'aria-autocomplete': 'both', 'aria-expanded': 'false', 'aria-controls': list.id })) input.setAttribute(name, value);

  const hint = (name) => {
    const { value } = input;
    const more = name && value && name.startsWith(value) && input.selectionStart === value.length ? name.slice(value.length) : '';
    typed.textContent = more ? value : '';
    rest.textContent = more;
    if (more) match();
  };
  const hide = () => {
    list.hidden = true;
    active = -1;
    hint('');
    input.setAttribute('aria-expanded', 'false');
    input.removeAttribute('aria-activedescendant');
  };
  const choose = (name) => {
    input.value = name;
    hide();
    input.dispatchEvent(new Event('change', { bubbles: true }));
  };
  const mark = (index) => {
    list.children[active]?.setAttribute('aria-selected', 'false');
    active = (index + shown.length) % shown.length;
    const option = list.children[active];
    option.setAttribute('aria-selected', 'true');
    option.scrollIntoView({ block: 'nearest' });
    input.setAttribute('aria-activedescendant', option.id);
    hint('');
  };
  const draw = () => {
    const text = plain(input.value);
    shown = text ? find(names, text) : [];
    // The whole name is already written.
    if (document.activeElement !== input || !shown.length || (shown.length === 1 && shown[0] === input.value)) {
      hide();
      return;
    }
    list.replaceChildren(...shown.map((name, index) => {
      const option = document.createElement('li');
      option.id = `${list.id}_${index}`;
      option.setAttribute('role', 'option');
      option.setAttribute('aria-selected', 'false');
      const value = input.value.trim();
      const at = name.indexOf(value);
      if (at < 0) {
        option.textContent = name;
      } else {
        const bold = document.createElement('b');
        bold.textContent = value;
        option.append(name.slice(0, at), bold, name.slice(at + value.length));
      }
      return option;
    }));
    list.hidden = false;
    list.scrollTop = 0;
    active = -1;
    input.setAttribute('aria-expanded', 'true');
    input.removeAttribute('aria-activedescendant');
    hint(shown[0]);
  };

  input.addEventListener('input', (event) => { if (event.isTrusted) draw(); });
  input.addEventListener('blur', hide);
  input.addEventListener('click', () => { if (list.hidden) draw(); });
  input.addEventListener('keydown', (event) => {
    if (event.isComposing) return;
    const { key } = event;
    if (list.hidden) {
      if (key === 'ArrowDown') draw();
      return;
    }
    if (key === 'ArrowDown' || key === 'ArrowUp') {
      event.preventDefault();
      mark(key === 'ArrowDown' ? active + 1 : Math.max(active, 0) - 1);
    } else if (key === 'Escape') {
      event.preventDefault();
      hide();
    } else if ((key === 'Enter' && (active >= 0 || rest.textContent)) || (key === 'ArrowLeft' && rest.textContent)) {
      event.preventDefault();
      choose(shown[Math.max(active, 0)]);
    }
  });
  // Keeps the cursor in the field while the list is clicked or scrolled.
  list.addEventListener('mousedown', (event) => event.preventDefault());
  list.addEventListener('click', (event) => {
    const option = event.target.closest('li');
    if (option) choose(shown[[...list.children].indexOf(option)]);
  });

  return (values) => {
    names = [...new Set(values)].filter(Boolean).sort((a, b) => a.localeCompare(b, 'he')).map((text) => ({ text, plain: plain(text) }));
    if (document.activeElement === input && input.value) draw();
    else hide();
  };
};
