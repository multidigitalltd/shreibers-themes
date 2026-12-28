/**
 * Run a function when jQuery is ready. Plugins that speed up the site may load jQuery only after
 * the visitor's first touch, long after this script.
 *
 * @param {(jQuery: Function) => void} run Function.
 */
export default (run) => {
  let done = false;
  const go = () => {
    if (done || !window.jQuery) return;
    done = true;
    run(window.jQuery);
  };
  go();
  // The last two are sent by LiteSpeed Cache and by later.js after the scripts they held back.
  ['DOMContentLoaded', 'DOMContentLiteSpeedLoaded', 'shreiber:scripts'].forEach((name) => document.addEventListener(name, go));
  window.addEventListener('load', go);
  window.addEventListener('DOMContentLiteSpeedLoaded', go);
};
