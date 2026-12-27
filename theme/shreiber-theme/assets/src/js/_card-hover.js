/** Second product image on hover. It is downloaded only when a mouse reaches the card. */
if (window.matchMedia('(hover: hover)').matches) {
  document.addEventListener('mouseover', (event) => {
    const media = event.target.closest && event.target.closest('[data-hover]');
    if (!media) return;
    const image = new Image();
    image.className = 'card__image card__image--hover';
    image.alt = '';
    image.src = media.dataset.hover;
    media.removeAttribute('data-hover');
    image.decode().then(() => media.querySelector('.card__frame').append(image)).catch(() => {}); // The first image stays.
  }, { passive: true });
}
