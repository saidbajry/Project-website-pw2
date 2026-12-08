<script>
(function () {
  document.querySelectorAll('[data-tabs]').forEach(function (root) {
    var key = 'tab:' + location.pathname + ':' + (root.dataset.tabs || ''),
        btns = [].slice.call(root.querySelectorAll('[data-tab]')), panels = [].slice.call(root.querySelectorAll('[data-panel]'));
    function show(id) {
      btns.forEach(function (b) { var on = b.dataset.tab === id; b.classList.toggle('on', on); b.setAttribute('aria-selected', on); });
      panels.forEach(function (p) { p.hidden = p.dataset.panel !== id; });
      try { sessionStorage.setItem(key, id); } catch (e) {}
    }
    var saved = null; try { saved = sessionStorage.getItem(key); } catch (e) {}
    var hash = location.hash.replace('#', ''), has = function (id) { return btns.some(function (b) { return b.dataset.tab === id; }); };
    show(has(hash) ? hash : (has(saved) ? saved : btns[0].dataset.tab));
    btns.forEach(function (b) { b.addEventListener('click', function () { show(b.dataset.tab); }); });
    root.querySelectorAll('[data-goto]').forEach(function (g) { g.addEventListener('click', function () { show(g.dataset.goto); }); });
  });
})();
</script>
