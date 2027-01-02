
(function () {
  var L = {
    sanki: ['Dayım anlattı, kesin doğru.', 'Ben öyle duydum.', 'Edison yapmıştır, hep o yapıyor.', 'İnternette yazıyordu.'],
    meger: ['Kaynağın kim?', 'Patentine baktım, öyle değil.', 'Dipnotu okudun mu?', 'Dayının kaynağı kim?']
  }, n = { sanki: 0, meger: 0 };
  var kisiler = document.querySelectorAll('.ig-kisi');
  kisiler.forEach(function (k) {
    k.addEventListener('click', function () {
      var b = k.parentElement.querySelector('.ig-balon'), w = k.dataset.kim;
      if (b) b.textContent = L[w][n[w]++ % 4];
    });
  });
  // Gözler imleci izler; hareket azaltma açıksa durur.
  var dur = matchMedia('(prefers-reduced-motion: reduce)'), bekle = 0;
  if (kisiler.length) document.addEventListener('mousemove', function (e) {
    if (dur.matches || bekle) return;
    bekle = requestAnimationFrame(function () {
      bekle = 0;
      kisiler.forEach(function (k) {
        var r = k.getBoundingClientRect(), x = e.clientX - r.left - r.width / 2, y = e.clientY - r.top - r.width * 0.4, u = Math.hypot(x, y) || 1, m = Math.min(4.5, u / 20);
        k.querySelectorAll('.ig-bebek').forEach(function (g) { g.setAttribute('transform', 'translate(' + (x / u * m).toFixed(1) + ' ' + (y / u * m).toFixed(1) + ')'); });
      });
    });
  }, { passive: true });
  // Telefon alt menüsündeki "Ara" arama kutusunu açar; kutu yoksa bağlantı arama sayfasına gider.
  var ac = document.querySelector('#mobile-header .search-toggle-open');
  document.querySelectorAll('.ig-altmenu .ig-s-ara > a').forEach(function (a) {
    if (ac) a.addEventListener('click', function (e) { e.preventDefault(); ac.click(); });
  });
})();
