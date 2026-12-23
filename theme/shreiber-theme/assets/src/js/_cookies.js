/** Notice about cookies, shown until it is confirmed. Kept in the browser, because pages are cached. */
const notice = document.querySelector('[data-cookies]');
if (notice) {
  const key = 'shreiberCookies';
  let seen = false;
  try {
    seen = localStorage.getItem(key) === notice.dataset.cookies;
  } catch (error) {
    // Storage is blocked: the notice is shown on every page.
  }
  notice.hidden = seen;
  notice.querySelector('button').addEventListener('click', () => {
    notice.hidden = true;
    try {
      localStorage.setItem(key, notice.dataset.cookies);
    } catch (error) {
      // Nothing to keep.
    }
  });
}
