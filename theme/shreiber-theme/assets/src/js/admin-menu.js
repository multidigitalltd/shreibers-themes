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

/** Category screen: question rows. */
document.addEventListener('click', (event) => {
  const box = event.target.closest('[data-faq]');
  if (!box) return;
  const list = box.querySelector('[data-faq-list]');
  if (event.target.matches('[data-faq-add]')) {
    list.append(box.querySelector('template').content.cloneNode(true));
    list.lastElementChild.querySelector('input').focus();
  } else if (event.target.matches('[data-faq-remove]')) {
    event.target.closest('.shreiber-faq-row').remove();
    box.querySelector('[data-faq-add]').focus();
  }
});
