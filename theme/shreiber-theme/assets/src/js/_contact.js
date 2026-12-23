/** Contact form: fetch a fresh token, send, and announce the result. */
const form = document.querySelector('.contact-form');

if (form) {
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const messages = JSON.parse(form.dataset.messages);
    const status = form.querySelector('[role="status"]');
    const button = form.querySelector('[type="submit"]');
    button.disabled = true;
    status.textContent = messages.sending;
    let result = 'error';
    try {
      const { token } = await (await fetch(form.dataset.endpoint, { credentials: 'omit', cache: 'no-store' })).json();
      const body = new FormData(form);
      body.set('token', token);
      const response = await fetch(form.dataset.endpoint, { method: 'POST', body, credentials: 'omit' });
      result = (await response.json()).status;
    } catch (error) {
      result = 'error';
    }
    status.textContent = messages[result] || messages.error;
    if (result === 'sent') form.reset();
    button.disabled = false;
  });
}
