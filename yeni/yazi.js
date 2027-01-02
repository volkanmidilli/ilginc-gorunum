
(function () {
  // Oynatınca izin Complianz'a yazılır, YouTube ancak ondan sonra yüklenir.
  document.querySelectorAll('.ig-video').forEach(function (v) {
    v.querySelector('.ig-oynat').addEventListener('click', function () {
      if (window.cmplz_set_service_consent && !(window.cmplz_has_service_consent && window.cmplz_has_service_consent('youtube', 'marketing'))) window.cmplz_set_service_consent('youtube', true);
      var f = document.createElement('iframe');
      f.src = 'https://www.youtube.com/embed/' + v.dataset.video + '?autoplay=1&playsinline=1&rel=0';
      f.title = document.querySelector('h1').textContent + ' (video)';
      f.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
      f.allowFullscreen = true;
      f.referrerPolicy = 'strict-origin-when-cross-origin';
      v.querySelector('.ig-ekran').replaceChildren(f);
      f.focus();
    });
  });
  // İçindekiler: geniş ekranda hep açık; okunan bölüm işaretlenir.
  var ic = document.querySelector('.ig-ic');
  if (!ic) return;
  var dar = matchMedia('(max-width:767px)');
  dar.addEventListener('change', function () { ic.open = !dar.matches; });
  ic.querySelector('summary').addEventListener('click', function (e) { if (!dar.matches) e.preventDefault(); });
  var bag = [].map.call(ic.querySelectorAll('a[href^="#"]'), function (a) { return [a, document.getElementById(decodeURIComponent(a.hash.slice(1)))]; }).filter(function (x) { return x[1]; });
  bag.forEach(function (x) { x[0].addEventListener('click', function () { if (dar.matches) ic.open = false; }); });
  var bekle = 0;
  function isaretle() {
    bekle = 0;
    var son = null;
    bag.forEach(function (x) { if (x[1].getBoundingClientRect().top < innerHeight * 0.3) son = x[0]; });
    bag.forEach(function (x) { if (x[0] === son) x[0].setAttribute('aria-current', 'true'); else x[0].removeAttribute('aria-current'); });
  }
  addEventListener('scroll', function () { if (!bekle) bekle = requestAnimationFrame(isaretle); }, { passive: true });
  isaretle();
})();
