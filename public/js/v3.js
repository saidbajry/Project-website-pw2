(function () {
  'use strict';
  // Dashboard eksekutif: data real-time harian (polling 30 detik)
  var live = document.querySelector('[data-live-url]');
  if (!live) return;
  var idr = function (n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); };

  function draw(rows) {
    var c = document.getElementById('daily'); if (!c || !rows) return;
    var max = Math.max.apply(null, rows.map(function (r) { return Math.max(r.bengkel, r.penjualan); }).concat([1]));
    c.innerHTML = '';
    rows.forEach(function (r) {
      var g = document.createElement('div'); g.className = 'g';
      var a = document.createElement('i'); a.style.height = Math.max(r.penjualan / max * 100, 1.5) + '%'; a.title = 'Penjualan ' + idr(r.penjualan);
      var b = document.createElement('i'); b.className = 'b'; b.style.height = Math.max(r.bengkel / max * 100, 1.5) + '%'; b.title = 'Bengkel ' + idr(r.bengkel) + ' · ' + r.wo + ' WO';
      var s = document.createElement('small'); s.textContent = r.label;
      g.appendChild(a); g.appendChild(b); g.appendChild(s); c.appendChild(g);
    });
  }
  function pull() {
    fetch(live.dataset.liveUrl, { headers: { Accept: 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        document.querySelectorAll('[data-live]').forEach(function (el) {
          var v = d.kpi[el.dataset.live]; if (v === undefined) return;
          el.textContent = el.dataset.fmt === 'rp' ? idr(v) : v;
        });
        var t = document.getElementById('live-at'); if (t) t.textContent = d.at;
        draw(d.daily);
      }).catch(function () {});
  }
  pull(); setInterval(pull, 30000);
})();
