/** Side cart: opens from the header and after a product is added. Without it the links and forms work as usual. */
const drawer = document.querySelector('[data-drawer]');

if (drawer) {
  const content = drawer.querySelector('[data-drawer-content]');
  const line = drawer.querySelector('[data-drawer-message]');
  const say = (text, failed) => {
    line.textContent = text;
    line.classList.toggle('is-error', Boolean(failed));
  };
  const $body = () => window.jQuery && window.jQuery(document.body);

  /** Send a change, and draw the answer. Requests run one after the other, so quick presses add up. */
  let queue = Promise.resolve();
  const send = (body) => {
    const run = async () => {
      drawer.setAttribute('aria-busy', 'true');
      try {
        const response = await fetch(drawer.dataset.drawer, { method: 'POST', body, credentials: 'same-origin' });
        const answer = await response.json();
        draw(answer);
        return answer;
      } catch (error) {
        say(drawer.dataset.failed, true);
        return null;
      } finally {
        drawer.removeAttribute('aria-busy');
      }
    };
    queue = queue.then(run, run);
    return queue;
  };

  /** Where the focus is, in words that still fit after the content is replaced. */
  const place = () => {
    const node = document.activeElement;
    if (!content.contains(node)) return null;
    const item = node.closest('[data-key]');
    const what = node.dataset.step ? `[data-step="${node.dataset.step}"]` : '';
    return { selector: item && what ? `[data-key="${item.dataset.key}"] ${what}` : '' };
  };

  function draw(answer) {
    const focus = place();
    content.innerHTML = answer.html;
    say(answer.message, answer.failed);
    if (focus) {
      const next = focus.selector && content.querySelector(focus.selector);
      (next && !next.disabled ? next : drawer.querySelector('.drawer__title')).focus();
    }
    document.dispatchEvent(new CustomEvent('shreiber:cart', { detail: answer.count }));
  }

  const open = () => {
    if (!drawer.open) drawer.showModal();
  };
  const data = (fields) => {
    const body = new FormData();
    Object.entries(fields).forEach(([key, value]) => body.set(key, value));
    return body;
  };
  const change = (fields) => send(data({ token: content.querySelector('[data-token]').dataset.token, ...fields }));

  document.addEventListener('click', (event) => {
    const link = event.target.closest('[data-open-cart]');
    if (!link || event.ctrlKey || event.metaKey || event.shiftKey) return;
    event.preventDefault();
    say('');
    open();
    send(data({ do: 'show' }));
  });

  drawer.addEventListener('click', (event) => {
    const { target } = event;
    // The dialog itself is pressed only outside its content.
    if (target === drawer || target.closest('[data-drawer-close]')) {
      drawer.close();
      return;
    }
    const item = target.closest('[data-key]');
    const step = target.closest('[data-step]');
    const remove = target.closest('[data-uncoupon]');
    if (step) {
      const count = item.querySelector('[data-count]');
      const quantity = Math.max(0, Number(count.textContent) + Number(step.dataset.step));
      count.textContent = quantity;
      change({ do: 'quantity', key: item.dataset.key, quantity });
    } else if (target.closest('[data-remove]')) {
      change({ do: 'quantity', key: item.dataset.key, quantity: 0 });
    } else if (remove) {
      change({ do: 'uncoupon', code: remove.dataset.uncoupon });
    }
  });
  drawer.addEventListener('submit', (event) => {
    if (!event.target.matches('[data-coupon]')) return;
    event.preventDefault();
    change({ do: 'coupon', code: event.target.elements.code.value });
  });

  // The product form is sent as it is, so WooCommerce and the plugins read the same fields.
  document.addEventListener('submit', async (event) => {
    const form = event.target;
    const button = event.submitter;
    if (event.defaultPrevented || !form.matches('form.cart') || !button || !button.matches('.single_add_to_cart_button')) return;
    event.preventDefault();
    const body = new FormData(form);
    if (button.name) body.set(button.name, button.value);
    body.set('do', 'add');
    button.classList.add('loading');
    button.setAttribute('aria-disabled', 'true');
    const answer = await send(body);
    button.classList.remove('loading');
    button.removeAttribute('aria-disabled');
    open();
    if (answer && !answer.failed && $body()) {
      $body().trigger('added_to_cart', [answer.fragments, answer.cart_hash, window.jQuery(button)]);
    }
  });
}
