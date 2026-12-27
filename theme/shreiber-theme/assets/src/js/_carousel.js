/** Carousels: native scrolling, with buttons only when there is something to scroll. */
const start = (root) => {
  const track = root.querySelector('[data-track]');
  const buttons = { prev: root.querySelector('[data-prev]'), next: root.querySelector('[data-next]') };
  const loop = root.dataset.carousel === 'loop';
  const sign = getComputedStyle(track).direction === 'rtl' ? -1 : 1;

  const update = () => {
    const room = track.scrollWidth - track.clientWidth;
    const position = Math.abs(track.scrollLeft);
    buttons.prev.hidden = room < 2;
    buttons.next.hidden = room < 2;
    buttons.prev.disabled = !loop && position < 2;
    buttons.next.disabled = !loop && position > room - 2;
  };
  const move = (direction) => {
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const room = track.scrollWidth - track.clientWidth;
    let position = Math.abs(track.scrollLeft) + direction * track.clientWidth;
    if (loop && position < -2) position = room;
    if (loop && position > room + 2) position = 0;
    track.scrollTo({ left: sign * position, behavior: calm ? 'auto' : 'smooth' });
  };
  buttons.prev.addEventListener('click', () => move(-1));
  buttons.next.addEventListener('click', () => move(1));
  track.addEventListener('scroll', update, { passive: true });
  new ResizeObserver(update).observe(track);
};

export default function carousels(scope = document) {
  scope.querySelectorAll('[data-carousel]').forEach(start);
}
