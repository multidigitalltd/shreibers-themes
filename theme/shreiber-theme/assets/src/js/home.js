import carousels from './_carousel.js';

carousels();

/** Entrances and counters start when they are scrolled to. Without a script everything just shows. */
if (window.matchMedia('(prefers-reduced-motion: no-preference)').matches && 'IntersectionObserver' in window) {
  const count = (node) => {
    const total = Number(node.textContent);
    const start = performance.now();
    node.style.minWidth = `${node.offsetWidth}px`;
    const step = (now) => {
      const part = Math.min(1, (now - start) / 1500);
      node.textContent = Math.round(total * part);
      if (part < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  };
  const seen = new IntersectionObserver((entries) => entries.forEach(({ isIntersecting, target }) => {
    if (!isIntersecting) return;
    seen.unobserve(target);
    if ('count' in target.dataset) count(target);
    else target.classList.replace('is-waiting', 'is-entering');
  }), { threshold: 0.1 });

  document.querySelectorAll('[data-enter], [data-count]').forEach((node) => {
    // What is on the screen when the page opens stays as it is.
    if (node.getBoundingClientRect().top < window.innerHeight) return;
    if ('enter' in node.dataset) node.classList.add('is-waiting');
    seen.observe(node);
  });
}
