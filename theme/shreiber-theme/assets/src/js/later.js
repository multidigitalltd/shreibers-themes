/**
 * Runs the scripts that inc/speed.php held back, in their order, after the visitor's first touch,
 * movement or key, and at most five seconds after the page has loaded.
 */
const signs = ['pointerdown', 'pointermove', 'touchstart', 'wheel', 'scroll', 'keydown'];
const quiet = { capture: true, passive: true };
// Clicks that only a held back script can answer. They are repeated when it is ready.
const answered = '#clubcta, .ajax_add_to_cart, a[href^="#"]:not([href="#main"])';
let started = false;
let finished = false;
let clicked = null;

const hold = (event) => {
  const target = !finished && event.target.closest && event.target.closest(answered);
  if (!target || (target.hash && target.hash.length > 1 && document.getElementById(target.hash.slice(1)))) return;
  if (event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey) return;
  event.preventDefault();
  clicked = target;
  start(); // eslint-disable-line no-use-before-define
};

/** Scripts that wait for the page to be ready are told so: that moment has already passed. */
function catchReady() {
  const waiting = [];
  const owners = [document, window];
  const names = ['DOMContentLoaded', 'load', 'readystatechange'];
  owners.forEach((owner) => {
    const add = owner.addEventListener;
    owner.addEventListener = function addLater(name, handler, options) {
      if (names.includes(name) && handler) waiting.push([owner, name, handler]);
      else add.call(owner, name, handler, options);
    };
  });
  const write = document.write;
  document.write = (html) => document.body.insertAdjacentHTML('beforeend', html);
  return () => {
    owners.forEach((owner) => { delete owner.addEventListener; });
    document.write = write;
    names.forEach((name) => waiting.filter((one) => one[1] === name).forEach(([owner, , handler]) => {
      try {
        if (handler.handleEvent) handler.handleEvent(new Event(name));
        else handler.call(owner, new Event(name));
      } catch (error) {
        setTimeout(() => { throw error; });
      }
    }));
  };
}

const run = (held) => new Promise((resolve) => {
  const script = document.createElement('script');
  [...held.attributes].forEach(({ name, value }) => {
    if (!['type', 'data-later', 'defer', 'async'].includes(name)) script.setAttribute(name, value);
  });
  if (held.src) {
    script.async = false;
    script.onload = resolve;
    script.onerror = resolve;
  } else {
    script.text = held.text;
  }
  held.replaceWith(script);
  if (!held.src) resolve();
});

async function start() {
  if (started) return;
  started = true;
  signs.forEach((name) => window.removeEventListener(name, start, quiet));
  const held = [...document.querySelectorAll('script[data-later]')];
  held.forEach(({ src }) => {
    if (src) document.head.append(Object.assign(document.createElement('link'), { rel: 'preload', as: 'script', href: src }));
  });
  const ready = catchReady();
  for (const script of held) {
    await run(script); // eslint-disable-line no-await-in-loop -- The order matters.
    // Let the page answer the visitor between two scripts.
    if (script.src) await new Promise((next) => { setTimeout(next); }); // eslint-disable-line no-await-in-loop
  }
  ready();
  document.dispatchEvent(new Event('shreiber:scripts'));
  setTimeout(() => {
    finished = true;
    document.removeEventListener('click', hold, true);
    if (clicked) clicked.click();
  }, 50);
}

if (document.querySelector('script[data-later]')) {
  signs.forEach((name) => window.addEventListener(name, start, quiet));
  document.addEventListener('click', hold, true);
  const timer = () => setTimeout(start, 5000);
  if (document.readyState === 'complete') timer();
  else window.addEventListener('load', timer);
}
