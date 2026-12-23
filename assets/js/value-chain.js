/* Steel value chain: run the animation only while it is on screen; pause button. */
(function () {
  'use strict';
  document.querySelectorAll('[data-rds-chain]').forEach(function (box) {
    var btn = box.querySelector('.rds-chain__btn');
    if (btn) btn.addEventListener('click', function () {
      var paused = box.classList.toggle('is-paused');
      btn.textContent = btn.getAttribute(paused ? 'data-play' : 'data-pause');
    });
    if (!('IntersectionObserver' in window)) { box.classList.add('is-live'); return; }
    new IntersectionObserver(function (e) { box.classList.toggle('is-live', e[0].isIntersecting); }, { rootMargin: '80px 0px' }).observe(box);
  });
})();
