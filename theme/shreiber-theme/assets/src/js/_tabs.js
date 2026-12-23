/** Product tabs. Without JavaScript all the panels are shown, one under the other. */
const box = document.querySelector('.wc-tabs-wrapper');

if (box) {
  const tabs = [...box.querySelectorAll('.wc-tabs [role="tab"]')];
  const panel = (tab) => document.getElementById(tab.getAttribute('aria-controls'));
  const choose = (tab, focus) => {
    tabs.forEach((other) => {
      const on = other === tab;
      other.setAttribute('aria-selected', String(on));
      other.tabIndex = on ? 0 : -1;
      if (panel(other)) panel(other).hidden = !on;
    });
    if (focus) tab.focus();
  };
  // The tab's link carries its name; its list item only holds the label's id.
  tabs.forEach((tab) => {
    tab.id = `link-${tab.getAttribute('aria-controls')}`;
    if (panel(tab)) panel(tab).setAttribute('aria-labelledby', tab.id);
    tab.addEventListener('click', (event) => {
      event.preventDefault();
      choose(tab);
    });
  });
  box.querySelector('.wc-tabs').addEventListener('keydown', (event) => {
    const at = tabs.indexOf(document.activeElement);
    const next = { ArrowLeft: at + 1, ArrowRight: at - 1, Home: 0, End: tabs.length - 1 }[event.key];
    if (at < 0 || next === undefined) return;
    event.preventDefault();
    choose(tabs[(next + tabs.length) % tabs.length], true);
  });
  const byHash = (hash) => tabs.find((tab) => `#${tab.getAttribute('aria-controls')}` === decodeURIComponent(hash));
  choose(byHash(window.location.hash) || tabs[0]);

  document.querySelectorAll('.chart-link a').forEach((link) => link.addEventListener('click', (event) => {
    const tab = byHash(link.hash);
    if (!tab) return;
    event.preventDefault();
    choose(tab, true);
    box.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
  }));
}
