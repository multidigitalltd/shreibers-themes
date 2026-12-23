/** Main menu: submenu buttons, mobile menu button, Escape and click outside. */
const nav = document.getElementById('site-nav');
const burger = document.querySelector('[data-burger]');

if (nav && burger) {
  const open = (button, value) => button.setAttribute('aria-expanded', String(value));
  const isOpen = (button) => button.getAttribute('aria-expanded') === 'true';
  const closeAll = (scope) => scope.querySelectorAll('[data-nav-toggle][aria-expanded="true"]').forEach((b) => open(b, false));

  const toggleMenu = (value) => {
    open(burger, value);
    nav.classList.toggle('is-open', value);
  };
  burger.addEventListener('click', () => toggleMenu(!isOpen(burger)));

  nav.addEventListener('click', (event) => {
    const button = event.target.closest('[data-nav-toggle]');
    if (!button) return;
    const next = !isOpen(button);
    closeAll(button.closest('ul'));
    open(button, next);
  });

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    const inside = nav.contains(document.activeElement);
    const expanded = [...nav.querySelectorAll('[data-nav-toggle][aria-expanded="true"]')];
    const current = expanded.reverse().find((b) => b.parentElement.contains(document.activeElement));
    if (current) {
      open(current, false);
      current.focus();
    } else if (isOpen(burger)) {
      toggleMenu(false);
      if (inside) burger.focus();
    }
    // A panel opened by hover closes too, until the pointer leaves the menu.
    if (nav.matches(':hover')) nav.classList.add('nav-dismissed');
  });
  nav.addEventListener('mouseleave', () => nav.classList.remove('nav-dismissed'));

  const desktop = window.matchMedia('(min-width: 1025px)');
  const leave = (target) => {
    if (desktop.matches && !nav.contains(target)) closeAll(nav);
  };
  // Hovering another item closes the panel that a button opened.
  nav.querySelectorAll('.nav-top__item').forEach((item) => item.addEventListener('mouseenter', () => {
    if (desktop.matches && !item.querySelector(':scope > [aria-expanded="true"]')) closeAll(nav);
  }));
  document.addEventListener('click', (event) => leave(event.target));
  nav.addEventListener('focusout', (event) => event.relatedTarget && leave(event.relatedTarget));
}
