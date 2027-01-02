(function () {
  var kok = document.documentElement;
  var GUNES = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>';
  var AY = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 0 1 9.5 4 8.5 8.5 0 1 0 20 14.5z"/></svg>';
  var dugmeler = [];
  function yaz() {
    var koyu = kok.dataset.tema !== 'acik';
    dugmeler.forEach(function (d) {
      d.innerHTML = koyu ? GUNES : AY;
      d.title = koyu ? 'Açık temaya geç' : 'Koyu temaya geç';
      d.setAttribute('aria-label', d.title);
    });
  }
  function bagla(d) {
    d.addEventListener('click', function () {
      kok.dataset.tema = kok.dataset.tema === 'acik' ? 'koyu' : 'acik';
      try { localStorage.setItem('ig-tema', kok.dataset.tema); } catch (e) {}
      yaz();
    });
    dugmeler.push(d);
  }
  // Yeni tasarımda düğme sayfayla gelir, eskisinde burada eklenir.
  var hazir = document.querySelectorAll('.ig-tema');
  hazir.forEach(bagla);
  if (!hazir.length) document.querySelectorAll('.site-header-main-section-right').forEach(function (yer) {
    var d = document.createElement('button');
    d.type = 'button';
    d.className = 'ig-tema';
    bagla(d);
    yer.closest('#mobile-header') ? yer.prepend(d) : yer.append(d);
  });
  yaz();

  // "mı?", "mi?" gibi soru eki önceki sözcüğe bağlı kalsın.
  document.querySelectorAll('.entry-title a, h1.entry-title').forEach(function (b) {
    if (!b.children.length) b.textContent = b.textContent.replace(/ (m[ıiuü]\?)$/, '\u00a0$1');
  });

  document.querySelectorAll('article[class*="ig-dk-"]').forEach(function (a) {
    var meta = a.querySelector('.entry-meta');
    if (!meta) return;
    var s = document.createElement('span');
    s.className = 'ig-sure';
    s.textContent = a.className.match(/ig-dk-(\d+)/)[1] + ' dk okuma';
    meta.append(s);
  });
})();
