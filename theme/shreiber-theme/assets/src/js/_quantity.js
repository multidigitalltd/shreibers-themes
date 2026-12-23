/** Plus and minus around quantity fields. */
export default function quantity(selector) {
  const holder = document.querySelector('[data-words]');
  if (!holder) return;
  const words = holder.dataset;
  document.querySelectorAll(selector).forEach((box) => {
    const input = box.querySelector('input.qty');
    if (!input || input.type === 'hidden' || input.readOnly || box.querySelector('.quantity__button')) return;
    const add = (label, sign, step) => {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'quantity__button';
      button.textContent = sign;
      button.setAttribute('aria-label', label);
      button.addEventListener('click', () => {
        // An empty or partly typed number would make the step fail.
        if (input.value === '') input.value = input.min || 1;
        if (step > 0) input.stepUp();
        else input.stepDown();
        input.dispatchEvent(new Event('change', { bubbles: true }));
      });
      return button;
    };
    input.before(add(words.less, '−', -1));
    input.after(add(words.more, '+', 1));
  });
}
