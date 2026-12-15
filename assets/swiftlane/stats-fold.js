/* Fold-away statistics bars (.sl-sf, from sl_statsFoldOpen in helpers/sl_view.php). Show / Hide opens and closes the
   tiles and charts above a page's list; the choice is kept in the sl_sf_{id} cookie so the server draws the page in
   the same state next time. A headline figure in the closed bar opens it and points at the matching tile. */
(function () {
  'use strict';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  function set(box, open, then) {
    var body = box.querySelector('.sl-sf-body'), btn = box.querySelector('.sl-sf-btn');
    if (box.classList.contains('is-open') === open) { if (then) then(); return; }
    box.classList.add('is-anim');
    box.classList.toggle('is-open', open);
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) body.removeAttribute('inert'); else body.setAttribute('inert', '');
    document.cookie = 'sl_sf_' + box.getAttribute('data-sf') + '=' + (open ? 'open' : 'closed') + ';path=/;max-age=31536000;SameSite=Lax';
    var done = false;
    function end() {
      if (done) return;
      done = true;
      box.classList.remove('is-anim');
      if (open) window.dispatchEvent(new Event('resize')); // charts measure themselves once visible
      if (then) then();
    }
    if (reduce) end();
    else { body.addEventListener('transitionend', function f(e) { if (e.target === body) { body.removeEventListener('transitionend', f); end(); } }); setTimeout(end, 450); }
  }
  document.addEventListener('click', function (e) {
    var box = e.target.closest && e.target.closest('.sl-sf');
    if (!box || !e.target.closest('.sl-sf-bar')) return;
    var pk = e.target.closest('[data-sf-peek]');
    if (pk) {
      var i = +pk.getAttribute('data-sf-peek');
      set(box, true, function () {
        var tiles = box.querySelector('[data-sf-tiles]');
        var tile = tiles && tiles.children[i];
        if (!tile) return;
        tile.scrollIntoView({ block: 'nearest', behavior: reduce ? 'auto' : 'smooth' });
        // data-sf-tiles="click": the tile opens its own detail (Customers), so press it rather than point at it.
        if (tiles.getAttribute('data-sf-tiles') === 'click') { tile.click(); return; }
        tile.classList.remove('sl-sf-flash'); void tile.offsetWidth; tile.classList.add('sl-sf-flash');
        if (tile.focus) tile.focus({ preventScroll: true });
      });
      return;
    }
    if (e.target.closest('[data-sf-toggle]')) set(box, !box.classList.contains('is-open'));
  });
})();
