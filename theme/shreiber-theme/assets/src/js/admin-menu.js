/** Appearance > Menus: pick or clear the image of a menu item. */
document.addEventListener('click', (event) => {
  const button = event.target.closest('.shreiber-menu-image [data-pick], .shreiber-menu-image [data-clear]');
  if (!button) return;
  const box = button.closest('.shreiber-menu-image');
  const set = (id, url) => {
    const preview = box.querySelector('[data-preview]');
    preview.textContent = '';
    if (url) {
      const image = new Image(60);
      image.src = url;
      image.alt = '';
      preview.append(image);
    }
    box.querySelector('input').value = id;
    box.querySelector('[data-clear]').hidden = !id;
  };
  if (button.matches('[data-clear]')) {
    set('', '');
    return;
  }
  const frame = window.wp.media({ library: { type: 'image' }, multiple: false });
  frame.on('select', () => {
    const image = frame.state().get('selection').first().toJSON();
    set(image.id, (image.sizes && image.sizes.thumbnail ? image.sizes.thumbnail : image).url);
  });
  frame.open();
});
