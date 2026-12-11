/* JNS attribute image swap (2026-12-10): option styles 6/8 swap the main
   gallery image to the chosen attribute image; restoring the original
   when a value without an image (or "please select") is chosen.
   Fields are annotated server-side by auto.jns_attrib_image_swap.php:
   radio/checkbox carry data-jns-attrib-image, selects carry a JSON map
   in data-jns-attrib-images. Works with the Bootstrap 5 Swiper/static
   gallery: first slide image + lightbox link + first thumbnail. */
(function () {
  'use strict';
  var original = null;
  function galleryParts() {
    var main = document.querySelector('#jnsGalleryMain .jns-gallery-link img, #jnsGalleryMain img');
    if (!main) return null;
    var link = main.closest('a');
    var thumb = document.querySelector('#jnsGalleryThumbs .jns-thumb-slide img');
    return { main: main, link: link, thumb: thumb };
  }
  function remember(parts) {
    if (original || !parts) return;
    original = {
      src: parts.main.getAttribute('src'),
      href: parts.link ? parts.link.getAttribute('href') : null,
      thumb: parts.thumb ? parts.thumb.getAttribute('src') : null
    };
  }
  function swap(image) {
    var parts = galleryParts();
    if (!parts) return;
    remember(parts);
    if (image) {
      parts.main.setAttribute('src', image);
      if (parts.link) parts.link.setAttribute('href', image);
      if (parts.thumb) parts.thumb.setAttribute('src', image);
    } else if (original) {
      parts.main.setAttribute('src', original.src);
      if (parts.link && original.href) parts.link.setAttribute('href', original.href);
      if (parts.thumb && original.thumb) parts.thumb.setAttribute('src', original.thumb);
    }
    var gallery = document.querySelector('[data-jns-gallery]');
    if (gallery) gallery.setAttribute('data-jns-attrib-swapped', image ? '1' : '0');
  }
  document.addEventListener('change', function (e) {
    var el = e.target;
    if (!el || !el.matches) return;
    if (el.matches('select[data-jns-attrib-images]')) {
      var map = {};
      try { map = JSON.parse(el.getAttribute('data-jns-attrib-images') || '{}'); } catch (err) { map = {}; }
      swap(map[el.value] || '');
    } else if (el.matches('input[data-jns-attrib-image]')) {
      if ((el.type === 'checkbox' && !el.checked)) { swap(''); return; }
      swap(el.getAttribute('data-jns-attrib-image') || '');
    }
  });
  // Apply a pre-selected attribute (default / returning from cart) on load.
  function init() {
    var sel = document.querySelector('select[data-jns-attrib-images]');
    if (sel && sel.value) {
      var map = {};
      try { map = JSON.parse(sel.getAttribute('data-jns-attrib-images') || '{}'); } catch (err) { map = {}; }
      if (map[sel.value]) swap(map[sel.value]);
      return;
    }
    var checked = document.querySelector('input[data-jns-attrib-image]:checked');
    if (checked) swap(checked.getAttribute('data-jns-attrib-image') || '');
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
