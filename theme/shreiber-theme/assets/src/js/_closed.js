/** While the store is closed only the message can be reached. */
const closed = document.querySelector('[data-closed]');
if (closed) {
  [...document.body.children].forEach((node) => {
    if (node !== closed && !['SCRIPT', 'STYLE'].includes(node.nodeName)) node.inert = true;
  });
  closed.focus();
}
