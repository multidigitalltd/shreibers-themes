/** Renewing a club membership. SimplyClub redraws its box often, so slots are looked up each time. */
const words = window.shreiberClub;
const asked = new Set();
let adding = false;

const slots = (token) => [...document.querySelectorAll('[data-club]')].filter((slot) => !token || slot.dataset.club === token);

async function send(action, token, more = {}) {
  const body = new URLSearchParams({ action: `shreiber_club_${action}`, token, ...more });
  const response = await fetch(words.url, { method: 'POST', body, credentials: 'same-origin' });
  const answer = await response.json();
  if (!answer.success) throw Object.assign(new Error(), { text: answer.data && answer.data.message });
  return answer.data;
}

function show(token, html) {
  slots(token).forEach((slot) => {
    const old = slot.querySelector('details');
    const open = old && old.open;
    slot.innerHTML = html;
    slot.dataset.checked = '1';
    const details = slot.querySelector('details');
    if (details && open) details.open = true;
  });
}

function say(token, text) {
  slots(token).forEach((slot) => {
    const line = slot.querySelector('[data-club-message]');
    if (line) line.textContent = text;
  });
}

/** Ask once for the state of each new box. */
function check() {
  slots().filter((slot) => !slot.dataset.checked && !asked.has(slot.dataset.club)).forEach(async (slot) => {
    const token = slot.dataset.club;
    asked.add(token);
    try {
      const { html } = await send('status', token);
      if (!adding) show(token, html);
    } catch (error) {
      // The box stays as it was printed.
    }
  });
}

document.addEventListener('click', async (event) => {
  const button = event.target.closest('[data-club-renew]');
  if (!button || adding) return;
  const ask = 'ask' in button.dataset;
  if (ask && !window.confirm(words.confirm)) return;
  const token = button.closest('[data-club]').dataset.club;
  adding = true;
  button.disabled = true;
  say(token, words.adding);
  try {
    const answer = await send('renew', token, { confirmed: ask ? '1' : '0' });
    show(token, answer.html);
    if (answer.confirm) {
      // The state changed since the page was drawn, so the customer is asked on the next press.
      slots(token).forEach((slot) => slot.querySelectorAll('details').forEach((details) => { details.open = true; }));
    } else if (document.querySelector('form.checkout') && window.jQuery) {
      // Refresh the totals without losing the fields that were filled.
      window.jQuery(document.body).trigger('update_checkout');
    } else {
      window.location.assign(answer.checkout);
    }
  } catch (error) {
    say(token, error.text || words.failed);
  }
  adding = false;
  button.disabled = false;
});

check();
let timer;
new MutationObserver(() => {
  clearTimeout(timer);
  timer = setTimeout(check, 100);
}).observe(document.body, { childList: true, subtree: true });
