import carousels from './_carousel.js';

/** Products seen before. The list stays in the visitor's browser. */
const section = document.querySelector('[data-recent]');

if (section) {
  const current = Number(section.dataset.product);
  let seen = [];
  try {
    seen = JSON.parse(localStorage.getItem('shreiberSeen') || '[]').filter(Number.isInteger);
    localStorage.setItem('shreiberSeen', JSON.stringify([current, ...seen.filter((id) => id !== current)].slice(0, 11)));
  } catch (error) {
    seen = []; // Storage is blocked or damaged: the section stays hidden.
  }
  const others = seen.filter((id) => id !== current).slice(0, 10);
  if (others.length) {
    fetch(`${section.dataset.recent}?ids=${others.join(',')}`)
      .then((response) => (response.ok ? response.json() : Promise.reject(response.status)))
      .then(({ html }) => {
        if (!html) return;
        section.querySelector('[data-recent-list]').innerHTML = html;
        section.hidden = false;
        carousels(section);
      })
      .catch(() => {}); // An extra: the page is complete without it.
  }
}
