/* zenX attribute image swap: option styles 6/8 swap the main
   gallery image to the chosen attribute image; restoring the original
   when a value without an image (or "please select") is chosen.
   Fields are annotated server-side by auto.zenx_attrib_image_swap.php:
   radio/checkbox carry data-zenx-attrib-image, selects carry a JSON map
   in data-zenx-attrib-images. The legacy data-jns-attrib-image(s) names
   are also accepted so older observers keep working. Works with the
   Bootstrap 5 Swiper/static gallery: first slide image + lightbox link
   + first thumbnail.
   If zenX Attribute Stock is present with its own catalog image swap
   enabled, it owns the gallery and this script stands down, so the
   two never fight over the original image.
   Lightbox: GLightbox caches each link's href when the page loads, so
   after a swap a click would still open the ORIGINAL product image
   big. While swapped, clicks on the first slide are intercepted and
   the swapped attribute image is opened in its own lightbox instead.
   This works no matter which script performed the swap, because both
   set data-zenx-attrib-swapped="1" and point the link at the image. */
(function () {
  'use strict';
  var original = null;
  function attributeStockOwnsSwap() {
    var stock = window.zenxAttributeStock;
    return !!(stock && stock.config && stock.config.swapImage);
  }
  function galleryParts() {
    var main = document.querySelector('#zenxGalleryMain .zenx-gallery-link img, #zenxGalleryMain img');
    if (!main) return null;
    var link = main.closest('a');
    var thumb = document.querySelector('#zenxGalleryThumbs .zenx-thumb-slide img');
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
    if (attributeStockOwnsSwap()) return;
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
    var gallery = document.querySelector('[data-zenx-gallery]');
    if (gallery) gallery.setAttribute('data-zenx-attrib-swapped', image ? '1' : '0');
  }
  function imageMap(el) {
    try {
      return JSON.parse(el.getAttribute('data-zenx-attrib-images')
        || el.getAttribute('data-jns-attrib-images') || '{}');
    } catch (err) {
      return {};
    }
  }
  function fieldImage(el) {
    return el.getAttribute('data-zenx-attrib-image')
      || el.getAttribute('data-jns-attrib-image') || '';
  }
  document.addEventListener('change', function (e) {
    var el = e.target;
    if (!el || !el.matches) return;
    if (el.matches('select[data-zenx-attrib-images], select[data-jns-attrib-images]')) {
      swap(imageMap(el)[el.value] || '');
    } else if (el.matches('input[data-zenx-attrib-image], input[data-jns-attrib-image]')) {
      if ((el.type === 'checkbox' && !el.checked)) { swap(''); return; }
      swap(fieldImage(el));
    }
  });
  document.addEventListener('click', function (e) {
    if (typeof GLightbox === 'undefined') return;
    var gallery = document.querySelector('[data-zenx-gallery]');
    if (!gallery || gallery.getAttribute('data-zenx-attrib-swapped') !== '1') return;
    var link = e.target && e.target.closest
      ? e.target.closest('#zenxGalleryMain .zenx-gallery-link') : null;
    if (!link) return;
    // Only the first slide carries the swapped attribute image.
    if (link !== document.querySelector('#zenxGalleryMain .zenx-gallery-link')) return;
    var href = link.getAttribute('href');
    if (!href) return;
    e.preventDefault();
    e.stopPropagation();
    var title = link.getAttribute('data-title') || '';
    var sel = document.querySelector('select[data-zenx-attrib-images], select[data-jns-attrib-images]');
    if (sel && sel.selectedIndex >= 0 && sel.options[sel.selectedIndex]) {
      var label = sel.options[sel.selectedIndex].textContent.trim();
      if (label && !/please select/i.test(label)) title = title ? title + ' — ' + label : label;
    }
    GLightbox({
      elements: [{ href: href, type: 'image', title: title }],
      touchNavigation: true,
      keyboardNavigation: true,
      closeButton: true,
      zoomable: true,
      draggable: true,
      loop: false
    }).open();
  }, true);
  // Apply a pre-selected attribute (default / returning from cart) on load.
  function init() {
    var sel = document.querySelector('select[data-zenx-attrib-images], select[data-jns-attrib-images]');
    if (sel && sel.value) {
      var map = imageMap(sel);
      if (map[sel.value]) swap(map[sel.value]);
      return;
    }
    var checked = document.querySelector('input[data-zenx-attrib-image]:checked, input[data-jns-attrib-image]:checked');
    if (checked) swap(fieldImage(checked));
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
