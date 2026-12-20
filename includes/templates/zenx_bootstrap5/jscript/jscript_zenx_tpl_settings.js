/* Template Settings feature toggles for image effects. */
document.addEventListener('DOMContentLoaded', function () {
  var b = document.body;
  if (b.dataset.zenxImgSlider === '0') {
    document.querySelectorAll('.swiper').forEach(function (el) {
      if (el.swiper) el.swiper.destroy(true, true);
    });
    document.querySelectorAll('.swiper-button-next,.swiper-button-prev,.swiper-pagination').forEach(function (el) { el.style.display = 'none'; });
  }
  if (b.dataset.zenxImgLightbox === '0') {
    document.querySelectorAll('a.glightbox,[data-glightbox]').forEach(function (a) {
      a.classList.remove('glightbox');
      a.addEventListener('click', function (e) { e.preventDefault(); }, true);
    });
  }
});
