/* zenX template JS — vanilla + Swiper/GLightbox (vendored locally).
   Bootstrap bundle handles nav/offcanvas/dropdowns. */
document.addEventListener('DOMContentLoaded', function () {
  var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

  /* ---- Sticky header: compact bar once scrolled past the topbar ---- */
  var stickyHeader = document.querySelector('.zenx-header--sticky');
  if (stickyHeader) {
    /* Move the mobile offcanvas out of the sticky header: the header's
       stacking context would otherwise put the menu under its backdrop. */
    var mobileNav = document.getElementById('zenxMobileNav');
    if (mobileNav) document.body.appendChild(mobileNav);
    var ticking = false;
    /* Hysteresis: compacting shrinks the in-flow sticky header, which
       shifts the page and can move scrollY back across a single
       threshold — compact/expand oscillation (the header jiggle the store owner
       saw when wheeling with the cursor in the header). Enter compact
       well past the header-height change, leave it near the top, so
       the layout shift can never re-cross the other threshold. */
    var compact = document.body.classList.contains('zenx-scrolled');
    var updateSticky = function () {
      var y = window.scrollY;
      if (!compact && y > 200) compact = true;
      else if (compact && y < 60) compact = false;
      document.body.classList.toggle('zenx-scrolled', compact);
      ticking = false;
    };
    window.addEventListener('scroll', function () {
      if (!ticking) { ticking = true; window.requestAnimationFrame(updateSticky); }
    }, { passive: true });
    updateSticky();
  }

  /* ---- Second top utility banner: rotate welcome messages ---- */
  var utilityMessages = document.querySelector('[data-zenx-utility-rotate="1"]');
  if (utilityMessages && !reducedMotion) {
    var utilitySlides = Array.prototype.slice.call(
      utilityMessages.querySelectorAll('.zenx-utility-message'));
    if (utilitySlides.length > 1) {
      var utilityIndex = 0;
      var utilityTimer = null;
      var utilityAdvance = function () {
        utilitySlides[utilityIndex].classList.remove('is-active');
        utilityIndex = (utilityIndex + 1) % utilitySlides.length;
        utilitySlides[utilityIndex].classList.add('is-active');
      };
      var utilityStart = function () {
        if (!utilityTimer) utilityTimer = window.setInterval(utilityAdvance, 4000);
      };
      var utilityStop = function () {
        if (utilityTimer) { window.clearInterval(utilityTimer); utilityTimer = null; }
      };
      utilityMessages.addEventListener('mouseenter', utilityStop);
      utilityMessages.addEventListener('mouseleave', utilityStart);
      utilityMessages.addEventListener('focusin', utilityStop);
      utilityMessages.addEventListener('focusout', utilityStart);
      document.addEventListener('visibilitychange', function () {
        if (document.hidden) utilityStop(); else utilityStart();
      });
      utilityStart();
    }
  }

  /* ---- Homepage hero slideshow (Template Settings > Homepage) ----
     Bootstrap carousel; auto-play honors the admin toggle/seconds and
     never auto-plays under prefers-reduced-motion. Arrows/dots/touch
     work either way. Without JS the first slide simply shows. */
  var homeHero = document.querySelector('[data-zenx-home-hero]');
  if (homeHero && window.bootstrap && bootstrap.Carousel) {
    var heroAutoplay = homeHero.getAttribute('data-zenx-hero-autoplay') === '1' && !reducedMotion;
    var heroInterval = parseInt(homeHero.getAttribute('data-zenx-hero-interval'), 10);
    if (!heroInterval || heroInterval < 3 || heroInterval > 15) heroInterval = 6;
    new bootstrap.Carousel(homeHero, {
      interval: heroAutoplay ? heroInterval * 1000 : false,
      ride: heroAutoplay ? 'carousel' : false,
      pause: 'hover',
      wrap: true,
      touch: true
    });
  }

  /* ---- Rotating search placeholder (typewriter, like live) ----
     Placeholder only — never touches the typed value. Pauses while the
     shopper is focused on the box or has typed anything, while the tab
     is hidden, and entirely under prefers-reduced-motion (the first
     phrase stays as a static placeholder). The input keeps its
     "Search products" label, so screen readers get a stable name. */
  var searchInput = document.querySelector('[data-zenx-search-phrases]');
  if (searchInput && !reducedMotion) {
    var searchPhrases = [];
    try { searchPhrases = JSON.parse(searchInput.getAttribute('data-zenx-search-phrases') || '[]'); }
    catch (e) { searchPhrases = []; }
    searchPhrases = searchPhrases.filter(function (p) { return typeof p === 'string' && p.trim() !== ''; });
    if (searchPhrases.length > 1) {
      var searchSpeed = parseInt(searchInput.getAttribute('data-zenx-search-speed'), 10);
      if (!searchSpeed || searchSpeed < 30 || searchSpeed > 300) searchSpeed = 85;
      var searchPhraseIndex = 0;
      var searchCharIndex = searchPhrases[0].length;
      var searchDeleting = false;
      var searchTimer = null;
      var searchPaused = function () {
        return document.hidden || document.activeElement === searchInput || searchInput.value !== '';
      };
      var searchTick = function () {
        if (searchPaused()) { searchTimer = window.setTimeout(searchTick, 500); return; }
        var phrase = searchPhrases[searchPhraseIndex];
        var delay;
        if (searchDeleting) {
          searchCharIndex = Math.max(0, searchCharIndex - 1);
          searchInput.setAttribute('placeholder', phrase.substring(0, searchCharIndex));
          delay = Math.max(20, Math.round(searchSpeed / 2));
          if (searchCharIndex === 0) {
            searchDeleting = false;
            searchPhraseIndex = (searchPhraseIndex + 1) % searchPhrases.length;
            delay = 400;
          }
        } else {
          searchCharIndex = Math.min(phrase.length, searchCharIndex + 1);
          searchInput.setAttribute('placeholder', phrase.substring(0, searchCharIndex));
          delay = searchSpeed;
          if (searchCharIndex === phrase.length) {
            searchDeleting = true;
            delay = 2000;
          }
        }
        searchTimer = window.setTimeout(searchTick, delay);
      };
      /* Start from the full first phrase already in the markup: hold it,
         then delete and type through the rest, like live. */
      searchDeleting = true;
      searchTimer = window.setTimeout(searchTick, 2000);
      searchInput.addEventListener('focus', function () {
        if (searchTimer) { window.clearTimeout(searchTimer); searchTimer = null; }
      });
      searchInput.addEventListener('blur', function () {
        if (!searchTimer && searchInput.value === '') {
          searchTimer = window.setTimeout(searchTick, 400);
        }
      });
    }
  }


  /* ---- Instant search suggestions ---- */
  var suggestInput = document.querySelector('[data-zenx-search-suggest]');
  var suggestBox = document.getElementById('zenxSearchSuggestions');
  if (suggestInput && suggestBox) {
    var suggestMin = parseInt(suggestInput.getAttribute('data-zenx-search-min'), 10) || 2;
    var suggestTimer = null, suggestSeq = 0, suggestItems = [], suggestActive = -1;
    var suggestClose = function () {
      suggestBox.hidden = true; suggestBox.textContent = '';
      suggestItems = []; suggestActive = -1;
      suggestInput.setAttribute('aria-expanded', 'false');
      suggestInput.removeAttribute('aria-activedescendant');
    };
    var suggestSetActive = function (idx) {
      suggestItems.forEach(function (el, i) {
        el.classList.toggle('zenx-suggest-active', i === idx);
        el.setAttribute('aria-selected', i === idx ? 'true' : 'false');
      });
      suggestActive = idx;
      if (idx >= 0 && suggestItems[idx]) {
        suggestInput.setAttribute('aria-activedescendant', suggestItems[idx].id);
        suggestItems[idx].scrollIntoView({ block: 'nearest' });
      } else suggestInput.removeAttribute('aria-activedescendant');
    };
    var suggestEl = function (tag, cls, text) {
      var el = document.createElement(tag);
      if (cls) el.className = cls;
      if (text != null) el.textContent = text;
      return el;
    };
    var suggestAdd = function (item, kind) {
      var a = suggestEl('a', 'zenx-suggest-item');
      a.href = item.url; a.setAttribute('role', 'option'); a.setAttribute('aria-selected', 'false');
      a.id = 'zenxSuggest-' + suggestItems.length;
      if (kind === 'product' || item.image) {
        if (item.image) {
          var img = suggestEl('img', 'zenx-suggest-thumb');
          img.src = item.image; img.alt = ''; img.loading = 'lazy'; img.decoding = 'async';
          a.appendChild(img);
        } else a.appendChild(suggestEl('span', 'zenx-suggest-thumb zenx-suggest-noimg', 'No picture'));
      }
      var main = suggestEl('span', 'zenx-suggest-main');
      main.appendChild(suggestEl('span', 'zenx-suggest-name', item.name || ''));
      var meta = [item.brand, item.model].filter(Boolean).join(' · ');
      if (meta) main.appendChild(suggestEl('span', 'zenx-suggest-meta', meta));
      a.appendChild(main);
      if (item.price) a.appendChild(suggestEl('span', 'zenx-suggest-price', item.price));
      suggestBox.appendChild(a); suggestItems.push(a);
    };
    var suggestRender = function (data) {
      suggestBox.textContent = ''; suggestItems = []; suggestActive = -1;
      var groups = [['Products', data.products || [], 'product'],
                    ['Brands', data.brands || [], 'brand']];
      var any = false;
      groups.forEach(function (g) {
        if (!g[1].length) return;
        any = true;
        suggestBox.appendChild(suggestEl('div', 'zenx-suggest-heading', g[0]));
        g[1].forEach(function (item) { suggestAdd(item, g[2]); });
      });
      if (!any) {
        suggestBox.appendChild(suggestEl('div', 'px-3 py-2 text-muted', 'No matches yet — press Enter to search.'));
      } else if (data.view_all_url) {
        var all = suggestEl('a', 'zenx-suggest-all', 'View all results');
        all.href = data.view_all_url; all.setAttribute('role', 'option'); all.setAttribute('aria-selected', 'false');
        all.id = 'zenxSuggest-' + suggestItems.length;
        suggestBox.appendChild(all); suggestItems.push(all);
      }
      suggestBox.hidden = false;
      suggestInput.setAttribute('aria-expanded', 'true');
    };
    var suggestFetch = function () {
      var q = suggestInput.value.trim();
      if (q.length < suggestMin) { suggestClose(); return; }
      var seq = ++suggestSeq;
      var fd = new FormData();
      fd.append('keyword', q);
      fd.append('securityToken', suggestInput.getAttribute('data-zenx-security-token') || '');
      fetch(suggestInput.getAttribute('data-zenx-search-endpoint'), {
        method: 'POST', credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }, body: fd
      }).then(function (r) { return r.json(); }).then(function (data) {
        if (seq !== suggestSeq || document.activeElement !== suggestInput) return;
        if (data && data.ok) suggestRender(data); else suggestClose();
      }).catch(function () { if (seq === suggestSeq) suggestClose(); });
    };
    suggestInput.addEventListener('input', function () {
      window.clearTimeout(suggestTimer);
      suggestTimer = window.setTimeout(suggestFetch, 180);
    });
    suggestInput.addEventListener('focus', function () {
      if (suggestInput.value.trim().length >= suggestMin) suggestFetch();
    });
    suggestInput.addEventListener('keydown', function (e) {
      if (suggestBox.hidden || !suggestItems.length) {
        if (e.key === 'Escape') suggestClose();
        return;
      }
      if (e.key === 'ArrowDown') { e.preventDefault(); suggestSetActive((suggestActive + 1) % suggestItems.length); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); suggestSetActive((suggestActive - 1 + suggestItems.length) % suggestItems.length); }
      else if (e.key === 'Enter' && suggestActive >= 0) { e.preventDefault(); window.location.href = suggestItems[suggestActive].href; }
      else if (e.key === 'Escape') { e.preventDefault(); suggestClose(); }
    });
    document.addEventListener('click', function (e) {
      if (!e.target.closest('.zenx-search-form')) suggestClose();
    });
    suggestInput.addEventListener('blur', function () {
      window.setTimeout(function () {
        if (!suggestBox.contains(document.activeElement)) suggestClose();
      }, 150);
    });
  }

  /* ---- Vertical mega menu: left rail open/close ----
     Desktop only; mobile uses the offcanvas accordion. Hover or focus
     opens the rail, click toggles it (touch laptops), Escape/outside
     click closes it. Flyouts reuse the mega-menu hover logic below. */
  var verticalNav = document.querySelector('.zenx-nav--vertical');
  if (verticalNav) {
    var verticalToggle = verticalNav.querySelector('.zenx-vertical-toggle');
    var verticalRail = verticalNav.querySelector('.zenx-vertical-rail');
    var verticalDesktop = window.matchMedia('(min-width: 992px)');
    var verticalCloseTimer = null;
    var verticalSet = function (open) {
      verticalNav.classList.toggle('zenx-vertical-open', !!open);
      if (verticalToggle) verticalToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    };
    var verticalCancelClose = function () {
      if (verticalCloseTimer) { window.clearTimeout(verticalCloseTimer); verticalCloseTimer = null; }
    };
    var verticalScheduleClose = function () {
      verticalCancelClose();
      verticalCloseTimer = window.setTimeout(function () {
        if (!verticalNav.contains(document.activeElement)) verticalSet(false);
      }, 320);
    };
    if (verticalToggle && verticalRail) {
      verticalToggle.addEventListener('click', function () {
        if (!verticalDesktop.matches) return;
        verticalCancelClose();
        verticalSet(!verticalNav.classList.contains('zenx-vertical-open'));
      });
      [verticalToggle, verticalRail].forEach(function (el) {
        el.addEventListener('pointerenter', function (e) {
          if (verticalDesktop.matches && (e.pointerType === 'mouse' || e.pointerType === 'pen')) {
            verticalCancelClose(); verticalSet(true);
          }
        });
        el.addEventListener('pointerleave', function (e) {
          if (verticalDesktop.matches && (e.pointerType === 'mouse' || e.pointerType === 'pen')) {
            verticalScheduleClose();
          }
        });
      });
      verticalNav.addEventListener('focusin', function () {
        if (verticalDesktop.matches) { verticalCancelClose(); verticalSet(true); }
      });
      verticalNav.addEventListener('focusout', function (e) {
        if (!verticalNav.contains(e.relatedTarget)) verticalScheduleClose();
      });
      verticalNav.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { verticalSet(false); verticalToggle.focus(); }
      });
      document.addEventListener('pointerdown', function (e) {
        if (!verticalNav.contains(e.target)) verticalSet(false);
      });
      window.addEventListener('resize', function () {
        if (!verticalDesktop.matches) verticalSet(false);
      });
    }
  }

  /* ---- Mega menu: hover intent, viewport-capped internal scroll ----
     CSS :hover alone dropped the panel when the pointer crossed the navbar
     padding below the link, and tall panels (Installation Materials) ran
     past the viewport with the wheel scrolling the page instead. The CSS
     bridge + this open/close-delay state keep the panel reachable; the
     panel's max-height is set from its actual on-screen top so it fits
     whether the sticky header is expanded or compacted. */
  var megaItems = Array.prototype.slice.call(
    document.querySelectorAll('.zenx-nav .nav-item.zenx-nav-item--mega'));
  if (megaItems.length) {
    var megaDesktop = window.matchMedia('(min-width: 992px)');
    /* Hover intent: a brief dwell on the category link itself opens the
       panel. Passing through the nav on the way to the breadcrumb (or
       across several categories) no longer pops a panel open. */
    var megaOpenDelay = 180;
    var megaCloseDelay = 320;
    var megaOpenTimers = new WeakMap();
    var megaTimers = new WeakMap();
    var megaSuppressFocusOpen = new WeakSet();

    var megaPanel = function (item) { return item.querySelector('.zenx-mega-menu'); };
    var megaLink = function (item) { return item.querySelector('.nav-link'); };
    var megaFit = function (item) {
      var panel = megaPanel(item);
      if (!panel || !megaDesktop.matches) return;
      var top = panel.getBoundingClientRect().top;
      var available = Math.max(240, window.innerHeight - top - 12);
      if (Math.abs(available - (parseFloat(panel.style.maxHeight) || 0)) > 2) {
        panel.style.maxHeight = available + 'px';
      }
    };
    var megaCancelClose = function (item) {
      var timer = megaTimers.get(item);
      if (timer) { window.clearTimeout(timer); megaTimers.delete(item); }
    };
    var megaCancelOpen = function (item) {
      var timer = megaOpenTimers.get(item);
      if (timer) { window.clearTimeout(timer); megaOpenTimers.delete(item); }
    };
    var megaClose = function (item) {
      megaCancelOpen(item);
      megaCancelClose(item);
      item.classList.remove('zenx-mega-open');
      var link = megaLink(item);
      if (link) link.setAttribute('aria-expanded', 'false');
    };
    var megaCloseOthers = function (except) {
      megaItems.forEach(function (item) { if (item !== except) megaClose(item); });
    };
    var megaOpen = function (item) {
      if (!megaDesktop.matches) return;
      megaCancelOpen(item);
      megaCancelClose(item);
      megaCloseOthers(item);
      item.classList.add('zenx-mega-open');
      var link = megaLink(item);
      if (link) link.setAttribute('aria-expanded', 'true');
      window.requestAnimationFrame(function () { megaFit(item); });
    };
    var megaScheduleClose = function (item) {
      megaCancelOpen(item);
      megaCancelClose(item);
      megaTimers.set(item, window.setTimeout(function () { megaClose(item); }, megaCloseDelay));
    };
    var megaScheduleOpen = function (item) {
      if (!megaDesktop.matches || item.classList.contains('zenx-mega-open')) {
        megaCancelClose(item);
        return;
      }
      /* Switching between categories while a panel is already open stays
         immediate; only the first opening requires hover intent. */
      var anotherOpen = megaItems.some(function (other) {
        return other !== item && other.classList.contains('zenx-mega-open');
      });
      if (anotherOpen) { megaOpen(item); return; }
      megaCancelOpen(item);
      megaOpenTimers.set(item, window.setTimeout(function () {
        megaOpenTimers.delete(item);
        megaOpen(item);
      }, megaOpenDelay));
    };
    var megaRefitOpen = function () {
      megaItems.forEach(function (item) {
        if (item.classList.contains('zenx-mega-open')) megaFit(item);
      });
    };

    megaItems.forEach(function (item) {
      var link = megaLink(item);
      var panel = megaPanel(item);
      if (!link || !panel) return;

      /* Only dwelling on the nav link schedules an opening. Entering the
         item/panel can preserve an already-open panel, but cannot open a
         closed one; leaving before the delay cancels the pending open. */
      link.addEventListener('pointerenter', function (e) {
        if (e.pointerType === 'mouse' || e.pointerType === 'pen') megaScheduleOpen(item);
      });
      link.addEventListener('pointerleave', function (e) {
        if (e.pointerType !== 'mouse' && e.pointerType !== 'pen') return;
        megaCancelOpen(item);
        if (item.classList.contains('zenx-mega-open') &&
            !panel.contains(e.relatedTarget) &&
            !item.contains(document.activeElement)) megaScheduleClose(item);
      });
      panel.addEventListener('pointerenter', function (e) {
        if ((e.pointerType === 'mouse' || e.pointerType === 'pen') &&
            item.classList.contains('zenx-mega-open')) megaCancelClose(item);
      });
      item.addEventListener('pointerenter', function (e) {
        if ((e.pointerType === 'mouse' || e.pointerType === 'pen') &&
            item.classList.contains('zenx-mega-open')) megaCancelClose(item);
      });
      item.addEventListener('pointerleave', function (e) {
        if (e.pointerType !== 'mouse' && e.pointerType !== 'pen') return;
        megaCancelOpen(item);
        if (!item.contains(document.activeElement)) megaScheduleClose(item);
      });
      item.addEventListener('focusin', function () {
        if (megaSuppressFocusOpen.has(item)) { megaSuppressFocusOpen.delete(item); return; }
        megaOpen(item);
      });
      item.addEventListener('focusout', function (e) {
        if (!item.contains(e.relatedTarget) && !(finePointer && item.matches(':hover'))) {
          megaScheduleClose(item);
        }
      });
      item.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && item.classList.contains('zenx-mega-open')) {
          megaClose(item);
          megaSuppressFocusOpen.add(item);
          link.focus();
        }
      });
      var lastPointerType = '';
      link.addEventListener('pointerdown', function (e) {
        lastPointerType = e.pointerType || '';
      });
      link.addEventListener('click', function (e) {
        if (!megaDesktop.matches) return;
        /* Mega links are real category links (no Bootstrap dropdown toggle
           in the markup). Decide by the actual input that produced this
           click, not matchMedia: hybrid touchscreen laptops can report a
           coarse primary pointer while the store owner is clicking with a mouse,
           which made desktop clicks act like a first tap and do nothing.
           Mouse/pen and keyboard (detail 0) always navigate; a first
           touch tap opens the panel, the second navigates. */
        e.stopPropagation();
        var pointerType = lastPointerType;
        lastPointerType = '';
        if (pointerType === 'touch' && !item.classList.contains('zenx-mega-open')) {
          e.preventDefault();
          megaOpen(item);
        }
      });
      /* Wheel over the panel scrolls the panel, never the page behind it.
         Drive the panel scroll explicitly (and preventDefault) whenever
         the panel is scrollable, so the wheel can never chain through to
         the page — including at the panel's top/bottom edge. */
      panel.addEventListener('wheel', function (e) {
        if (!megaDesktop.matches || !item.classList.contains('zenx-mega-open')) return;
        if (e.shiftKey || e.deltaY === 0) return;
        var delta = e.deltaY;
        if (e.deltaMode === 1) delta *= 16;
        else if (e.deltaMode === 2) delta *= panel.clientHeight;
        /* Only capture the wheel while the panel can actually move in
           that direction. At the panel's edge (or when it isn't
           scrollable) let the wheel chain to the page — capturing it
           unconditionally trapped page scrolling whenever the cursor
           was over the header/panel, which read as a jiggle. */
        var maxScroll = panel.scrollHeight - panel.clientHeight;
        var canScroll = maxScroll > 1 &&
          ((delta > 0 && panel.scrollTop < maxScroll - 1) ||
           (delta < 0 && panel.scrollTop > 1));
        if (!canScroll) return;
        panel.scrollTop += delta;
        e.preventDefault();
      }, { passive: false });
    });

    document.addEventListener('pointerdown', function (e) {
      megaItems.forEach(function (item) {
        if (item.classList.contains('zenx-mega-open') && !item.contains(e.target)) megaClose(item);
      });
    });
    /* Wheeling with the cursor in the header (not over the panel) means
       "scroll the page": dismiss any open panel so it can't cover the
       content or keep refitting while the header compacts. */
    var megaHeader = document.querySelector('.zenx-header--sticky');
    if (megaHeader) {
      megaHeader.addEventListener('wheel', function (e) {
        if (!e.target.closest || !e.target.closest('.zenx-mega-menu')) {
          megaCloseOthers(null);
        }
      }, { passive: true });
    }
    window.addEventListener('resize', function () {
      if (!megaDesktop.matches) megaCloseOthers(null);
      megaRefitOpen();
    });
    var megaScrollTicking = false;
    var megaRefitTimer = null;
    window.addEventListener('scroll', function () {
      if (megaScrollTicking) return;
      megaScrollTicking = true;
      window.requestAnimationFrame(function () {
        megaScrollTicking = false;
        megaRefitOpen();
        /* One trailing refit after the header settles — not a fresh
           timer per scroll event, which kept resizing the panel. */
        if (megaRefitTimer) window.clearTimeout(megaRefitTimer);
        megaRefitTimer = window.setTimeout(megaRefitOpen, 240);
      });
    }, { passive: true });
  }

  /* ---- Product gallery styles: Zen default, lightbox, slider, Elevate ---- */
  var gallery = document.querySelector('[data-zenx-gallery]');
  var galleryStyle = gallery ? (gallery.getAttribute('data-zenx-image-style') || 'slider-zoom-lightbox') : '';
  var galleryIsSlider = galleryStyle === 'slider-lightbox' || galleryStyle === 'slider-zoom-lightbox';
  if (gallery && galleryIsSlider && typeof Swiper !== 'undefined') {
    var thumbsEl = document.getElementById('zenxGalleryThumbs');
    var thumbPosition = gallery.getAttribute('data-zenx-thumb-position') || 'bottom';
    var sideThumbsQuery = window.matchMedia('(min-width: 768px)');
    function thumbsAreVertical() {
      return (thumbPosition === 'left' || thumbPosition === 'right') && sideThumbsQuery.matches;
    }
    function createThumbs(initialSlide) {
      return new Swiper(thumbsEl, {
        direction: thumbsAreVertical() ? 'vertical' : 'horizontal',
        initialSlide: initialSlide || 0,
        spaceBetween: 8,
        slidesPerView: 'auto',
        freeMode: true,
        watchSlidesProgress: true,
        mousewheel: { forceToAxis: true },
        a11y: { enabled: true }
      });
    }
    var thumbs = thumbsEl ? createThumbs(0) : null;
    var mainConfig = {
      spaceBetween: 0,
      loop: false,
      speed: reducedMotion ? 0 : 350,
      keyboard: { enabled: true, onlyInViewport: true },
      a11y: {
        enabled: true,
        prevSlideMessage: 'Previous image',
        nextSlideMessage: 'Next image',
        firstSlideMessage: 'First image',
        lastSlideMessage: 'Last image'
      },
      /* Pinch / double-tap zoom on touch devices. */
      zoom: { maxRatio: 3, minRatio: 1, toggle: true }
    };
    if (gallery.querySelector('.swiper-button-next')) {
      mainConfig.navigation = {
        nextEl: '.zenx-gallery-main .swiper-button-next',
        prevEl: '.zenx-gallery-main .swiper-button-prev'
      };
    }
    if (gallery.querySelector('.swiper-pagination')) {
      mainConfig.pagination = {
        el: '.zenx-gallery-main .swiper-pagination',
        clickable: true
      };
    }
    if (thumbs) mainConfig.thumbs = { swiper: thumbs };
    var main = new Swiper('#zenxGalleryMain', mainConfig);

    /* Side thumbnails are vertical on desktop and horizontal below the main
       picture on phones. Swiper direction cannot be changed in place, so
       rebuild only the thumbnail strip when crossing that breakpoint and
       relink it to the untouched main slider/lightbox. */
    if (thumbsEl && (thumbPosition === 'left' || thumbPosition === 'right')) {
      var rebuildThumbs = function () {
        var activeIndex = main ? main.activeIndex : 0;
        if (thumbs) thumbs.destroy(true, true);
        thumbs = createThumbs(activeIndex);
        if (main && main.thumbs) {
          main.thumbs.swiper = thumbs;
          main.thumbs.init();
          main.thumbs.update(true);
        }
      };
      if (typeof sideThumbsQuery.addEventListener === 'function') {
        sideThumbsQuery.addEventListener('change', rebuildThumbs);
      } else if (typeof sideThumbsQuery.addListener === 'function') {
        sideThumbsQuery.addListener(rebuildThumbs);
      }
    }

    /* Arrows navigate only. Swiper's own handler is already registered, so
       stopping propagation here does not block slide changes; it prevents an
       arrow click from ever being treated as a gallery/lightbox click. The
       disabled-arrow CSS override keeps end-of-gallery clicks from falling
       through to the video link underneath. */
    gallery.querySelectorAll('.zenx-gallery-btn').forEach(function (btn) {
      btn.addEventListener('click', function (e) { e.stopPropagation(); });
    });

    /* Hover pan-zoom (desktop fine pointer only). Click still opens lightbox;
       a drag/swipe must not. */
    if (finePointer && galleryStyle === 'slider-zoom-lightbox') {
      gallery.querySelectorAll('.zenx-gallery-main .swiper-slide img').forEach(function (img) {
        var wrap = img.closest('.zenx-zoom-wrap');
        if (!wrap || wrap.classList.contains('zenx-video-slide')) return;
        wrap.addEventListener('mouseenter', function () {
          if (!main.zoom || main.zoom.scale <= 1) img.classList.add('zenx-hover-zoom');
        });
        wrap.addEventListener('mousemove', function (e) {
          var r = wrap.getBoundingClientRect();
          var x = ((e.clientX - r.left) / r.width) * 100;
          var y = ((e.clientY - r.top) / r.height) * 100;
          img.style.transformOrigin = x + '% ' + y + '%';
        });
        wrap.addEventListener('mouseleave', function () {
          img.classList.remove('zenx-hover-zoom');
          img.style.transformOrigin = '';
        });
      });
    }
    /* Suppress lightbox click after a swipe/drag. */
    var downX = null, downY = null;
    gallery.addEventListener('pointerdown', function (e) { downX = e.clientX; downY = e.clientY; }, true);
    gallery.addEventListener('click', function (e) {
      if (downX !== null && Math.hypot(e.clientX - downX, e.clientY - downY) > 10) {
        e.preventDefault();
        e.stopPropagation();
      }
      downX = downY = null;
    }, true);
  } else if (gallery) {
    /* Zen Cart Default / Lightbox / Elevate Zoom: one main picture, thumbnail
       strip swaps it. Videos remain slides; lightbox styles keep GLightbox. */
    var staticSlides = Array.prototype.slice.call(gallery.querySelectorAll('.zenx-gallery-static-slide'));
    var staticThumbs = Array.prototype.slice.call(gallery.querySelectorAll('.zenx-thumb-static'));
    var staticPrev = gallery.querySelector('.zenx-gallery-static-prev');
    var staticNext = gallery.querySelector('.zenx-gallery-static-next');
    var staticIndex = 0;
    staticSlides.forEach(function (slide, i) {
      if (slide.classList.contains('is-active')) staticIndex = i;
    });
    var hideElevate = function () {};
    function activateStatic(index) {
      if (!staticSlides.length) return;
      staticIndex = Math.max(0, Math.min(staticSlides.length - 1, index));
      staticSlides.forEach(function (slide, i) {
        slide.classList.toggle('is-active', i === staticIndex);
        slide.setAttribute('aria-hidden', i === staticIndex ? 'false' : 'true');
      });
      staticThumbs.forEach(function (thumb, i) {
        var active = i === staticIndex;
        thumb.classList.toggle('is-active', active);
        thumb.setAttribute('aria-pressed', active ? 'true' : 'false');
        if (active && thumb.scrollIntoView) {
          thumb.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: reducedMotion ? 'auto' : 'smooth' });
        }
      });
      if (staticPrev) {
        staticPrev.disabled = staticIndex === 0;
        staticPrev.classList.toggle('swiper-button-disabled', staticIndex === 0);
      }
      if (staticNext) {
        staticNext.disabled = staticIndex === staticSlides.length - 1;
        staticNext.classList.toggle('swiper-button-disabled', staticIndex === staticSlides.length - 1);
      }
      hideElevate();
    }
    staticThumbs.forEach(function (thumb) {
      var choose = function () { activateStatic(parseInt(thumb.getAttribute('data-zenx-gallery-index'), 10) || 0); };
      thumb.addEventListener('click', choose);
      thumb.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); choose(); }
      });
    });
    if (staticPrev) staticPrev.addEventListener('click', function (e) {
      e.stopPropagation(); activateStatic(staticIndex - 1);
    });
    if (staticNext) staticNext.addEventListener('click', function (e) {
      e.stopPropagation(); activateStatic(staticIndex + 1);
    });
    var staticMain = gallery.querySelector('.zenx-gallery-main');
    var staticDownX = null;
    var staticSuppressClick = false;
    if (staticMain) {
      staticMain.addEventListener('pointerdown', function (e) { staticDownX = e.clientX; }, true);
      staticMain.addEventListener('pointerup', function (e) {
        if (staticDownX === null) return;
        var delta = e.clientX - staticDownX;
        staticDownX = null;
        if (Math.abs(delta) > 45) {
          staticSuppressClick = true;
          activateStatic(staticIndex + (delta < 0 ? 1 : -1));
          window.setTimeout(function () { staticSuppressClick = false; }, 0);
        }
      }, true);
      staticMain.addEventListener('click', function (e) {
        if (!staticSuppressClick) return;
        e.preventDefault();
        e.stopPropagation();
      }, true);
    }
    if ((galleryStyle === 'elevate-vertical' || galleryStyle === 'elevate-horizontal') && finePointer) {
      var elevatePane = document.createElement('div');
      elevatePane.className = 'zenx-elevate-pane';
      elevatePane.setAttribute('aria-hidden', 'true');
      gallery.appendChild(elevatePane);
      var elevateLens = document.createElement('div');
      elevateLens.className = 'zenx-elevate-lens';
      elevateLens.setAttribute('aria-hidden', 'true');
      hideElevate = function () {
        elevatePane.classList.remove('is-visible');
        elevateLens.style.display = 'none';
      };
      gallery.querySelectorAll('.zenx-gallery-static-slide img').forEach(function (img) {
        var wrap = img.closest('.zenx-zoom-wrap');
        if (!wrap || wrap.classList.contains('zenx-video-slide')) return;
        wrap.addEventListener('mousemove', function (e) {
          if (window.innerWidth < 992 || !img.naturalWidth || !img.naturalHeight) { hideElevate(); return; }
          var wrapRect = wrap.getBoundingClientRect();
          var imgRect = img.getBoundingClientRect();
          var style = window.getComputedStyle(img);
          var padLeft = parseFloat(style.paddingLeft) || 0;
          var padRight = parseFloat(style.paddingRight) || 0;
          var padTop = parseFloat(style.paddingTop) || 0;
          var padBottom = parseFloat(style.paddingBottom) || 0;
          var boxW = Math.max(1, imgRect.width - padLeft - padRight);
          var boxH = Math.max(1, imgRect.height - padTop - padBottom);
          var scale = Math.min(boxW / img.naturalWidth, boxH / img.naturalHeight);
          var contentW = img.naturalWidth * scale;
          var contentH = img.naturalHeight * scale;
          var contentLeft = imgRect.left + padLeft + ((boxW - contentW) / 2);
          var contentTop = imgRect.top + padTop + ((boxH - contentH) / 2);
          if (e.clientX < contentLeft || e.clientX > contentLeft + contentW
              || e.clientY < contentTop || e.clientY > contentTop + contentH) {
            hideElevate();
            return;
          }
          var x = (e.clientX - contentLeft) / contentW;
          var y = (e.clientY - contentTop) / contentH;
          var mainRect = staticMain.getBoundingClientRect();
          elevatePane.style.width = mainRect.width + 'px';
          elevatePane.style.height = mainRect.height + 'px';
          elevatePane.style.backgroundImage = 'url("' + (img.currentSrc || img.src).replace(/"/g, '%22') + '")';
          elevatePane.style.backgroundSize = (contentW * 2) + 'px ' + (contentH * 2) + 'px';
          var bgX = Math.max(elevatePane.clientWidth - (contentW * 2),
            Math.min(0, (elevatePane.clientWidth / 2) - (x * contentW * 2)));
          var bgY = Math.max(elevatePane.clientHeight - (contentH * 2),
            Math.min(0, (elevatePane.clientHeight / 2) - (y * contentH * 2)));
          elevatePane.style.backgroundPosition = bgX + 'px ' + bgY + 'px';
          elevatePane.classList.add('is-visible');
          if (elevateLens.parentNode !== wrap) wrap.appendChild(elevateLens);
          var lensW = Math.min(contentW, elevatePane.clientWidth / 2);
          var lensH = Math.min(contentH, elevatePane.clientHeight / 2);
          elevateLens.style.width = lensW + 'px';
          elevateLens.style.height = lensH + 'px';
          elevateLens.style.left = Math.max(contentLeft - wrapRect.left,
            Math.min(contentLeft - wrapRect.left + contentW - lensW,
              e.clientX - wrapRect.left - (lensW / 2))) + 'px';
          elevateLens.style.top = Math.max(contentTop - wrapRect.top,
            Math.min(contentTop - wrapRect.top + contentH - lensH,
              e.clientY - wrapRect.top - (lensH / 2))) + 'px';
          elevateLens.style.display = 'block';
        });
        wrap.addEventListener('mouseleave', hideElevate);
      });
    }
    activateStatic(staticIndex);
  }

  /* ---- Lightbox: full screen, captions, prev/next, pinch zoom, video ---- */
  if (typeof GLightbox !== 'undefined' && document.querySelector('.zenx-lightbox')) {
    GLightbox({
      selector: '.zenx-lightbox',
      touchNavigation: true,
      keyboardNavigation: true,
      closeButton: true,
      zoomable: true,
      draggable: true,
      loop: false,
      openEffect: reducedMotion ? 'none' : 'zoom',
      closeEffect: reducedMotion ? 'none' : 'zoom',
      slideEffect: reducedMotion ? 'none' : 'slide'
    });
  }

  /* ---- Listing view toggle (grid/list) persists for the session only ---- */
  var toggle = document.getElementById('zenxViewToggle');
  var grid = document.getElementById('zenxListingGrid');
  /* #zenxListingGrid is a wrapper; the Bootstrap row is its child.
     Toggling row classes on the wrapper squeezed the inner row into
     narrow strips (Dec 23 2026), so swap classes on the row itself
     and keep zenx-list-view on the wrapper for the card CSS. */
  var gridRow = grid ? grid.querySelector(':scope > .row') : null;
  if (toggle && grid && gridRow) {
    toggle.addEventListener('click', function () {
      var list = grid.classList.toggle('zenx-list-view');
      gridRow.className = list
        ? 'row row-cols-1 g-3'
        : 'row row-cols-2 row-cols-md-3 row-cols-xl-4 g-3';
      toggle.textContent = list ? 'Grid view' : 'List view';
      toggle.setAttribute('aria-pressed', list ? 'true' : 'false');
    });
  }

  /* ---- Ajax pop-up cart (ZENX_TPL_POPUP_CART) ----
     Modern replacement for Mobile Ajax Add To Cart Popup v1.1 (2019):
     vanilla fetch + Bootstrap 5 offcanvas, securityToken on every POST,
     DOM text nodes only (no innerHTML with product data, no eval). */
  var cartPopupEl = document.getElementById('zenxCartPopup');
  if (cartPopupEl && document.body.getAttribute('data-zenx-popup-cart') === '1') {
    var endpoint = cartPopupEl.getAttribute('data-zenx-cart-endpoint');
    var securityToken = cartPopupEl.getAttribute('data-zenx-security-token') || '';
    var itemsEl = document.getElementById('zenxCartPopupItems');
    var accessoriesEl = document.getElementById('zenxCartPopupAccessories');
    var messageEl = document.getElementById('zenxCartPopupMessage');
    var subtotalEl = document.getElementById('zenxCartPopupSubtotal');
    /* Discount coupon + order instructions (ported from the old
     * cart drawer). Elements live in the pop-up footer in
     * tpl_main_page.php; state comes from the cart state response. */
    var couponStateEl = document.getElementById('zenxCartCouponState');
    var couponEntryEl = document.getElementById('zenxCartCouponEntry');
    var couponInput = document.getElementById('zenxCartCouponCode');
    var couponApplyBtn = document.getElementById('zenxCartCouponApply');
    var couponSelect = document.getElementById('zenxCartCouponSelect');
    var couponError = document.getElementById('zenxCartCouponError');
    var couponAppliedEl = document.getElementById('zenxCartCouponApplied');
    var couponAppliedCode = document.getElementById('zenxCartCouponAppliedCode');
    var couponRemoveBtn = document.getElementById('zenxCartCouponRemove');
    var discountRow = document.getElementById('zenxCartPopupDiscountRow');
    var discountLabel = document.getElementById('zenxCartPopupDiscountLabel');
    var discountEl = document.getElementById('zenxCartPopupDiscount');
    var totalRow = document.getElementById('zenxCartPopupTotalRow');
    var totalEl = document.getElementById('zenxCartPopupTotal');
    var notesInput = document.getElementById('zenxCartNotesInput');
    var notesStateEl = document.getElementById('zenxCartNotesState');
    var notesSaved = document.getElementById('zenxCartNotesSaved');
    var notesTimer = null;
    var notesSavedTimer = null;
    var offcanvas = (typeof bootstrap !== 'undefined')
      ? bootstrap.Offcanvas.getOrCreateInstance(cartPopupEl) : null;

    /* Header "My Cart" reopens the pop-up instead of navigating away.
     * The link also carries data-bs-toggle="offcanvas" (Bootstrap's own
     * data API prevents the default on <a> toggles), so this handler is
     * belt-and-braces: it covers the case where Bootstrap's data API
     * hasn't bound yet, and refreshes state via show.bs.offcanvas. */
    document.addEventListener('click', function (e) {
      var opener = e.target.closest('[data-zenx-cart-open]');
      if (!opener) return;
      e.preventDefault();
      if (offcanvas) offcanvas.show();
    });

    function el(tag, cls, text) {
      var node = document.createElement(tag);
      if (cls) node.className = cls;
      if (text != null) node.textContent = text;
      return node;
    }
    function safeUrl(url) {
      try {
        var u = new URL(url, window.location.origin);
        return u.origin === window.location.origin ? u.href : '#';
      } catch (e) { return '#'; }
    }
    function updateBadge(count) {
      var badge = document.getElementById('zenxCartCount');
      if (!badge) return;
      badge.firstChild.textContent = String(count);
      badge.classList.toggle('d-none', !(count > 0));
    }
    function showMessage(text, isError) {
      messageEl.textContent = text || '';
      messageEl.className = 'alert ' + (isError ? 'alert-warning' : 'alert-success')
        + (text ? '' : ' d-none');
    }
    function renderFreeShipping(fs, hasItems) {
      var banner = document.getElementById('zenxFreeShippingBanner');
      if (!banner || !fs) return;
      var text = document.getElementById('zenxFreeShippingText');
      var bar = document.getElementById('zenxFreeShippingBar');
      var wrap = document.getElementById('zenxFreeShippingBarWrap');
      banner.classList.toggle('zenx-free-shipping--qualified', !!fs.qualified);
      if (fs.qualified) {
        text.textContent = "You've qualified for FREE shipping on eligible items!";
      } else if (fs.has_eligible) {
        text.textContent = "You're " + fs.remaining + ' away from FREE shipping on eligible items';
      } else if (hasItems) {
        text.textContent = 'FREE shipping on eligible items over ' + fs.threshold + ' — nothing in this cart counts toward it yet';
      } else {
        text.textContent = 'FREE shipping on eligible items over ' + fs.threshold;
      }
      bar.style.width = (fs.percent || 0) + '%';
      wrap.setAttribute('aria-valuenow', String(fs.percent || 0));
    }
    function renderCoupon(data) {
      if (!couponStateEl) return;
      var coupon = data.coupon || null;
      couponStateEl.textContent = coupon ? coupon.code + ' applied' : '';
      if (couponError) couponError.classList.add('d-none');
      if (couponEntryEl) couponEntryEl.classList.toggle('d-none', !!coupon);
      if (couponAppliedEl) couponAppliedEl.classList.toggle('d-none', !coupon);
      if (couponAppliedCode) couponAppliedCode.textContent = coupon ? 'Coupon applied: ' + coupon.code : '';
      if (discountRow) discountRow.classList.toggle('d-none', !coupon);
      if (totalRow) totalRow.classList.toggle('d-none', !coupon);
      if (coupon) {
        if (discountLabel) discountLabel.textContent = 'Discount (' + coupon.code + ')';
        if (discountEl) discountEl.textContent = '−' + coupon.discount_formatted;
        if (totalEl) totalEl.textContent = coupon.total_formatted;
      }
      /* Active-promotions dropdown: only when a promo is live. */
      if (couponSelect) {
        var list = Array.isArray(data.active_coupons) ? data.active_coupons : [];
        while (couponSelect.options.length > 1) couponSelect.remove(1);
        list.forEach(function (c) {
          var opt = document.createElement('option');
          opt.value = c.code;
          opt.textContent = c.code + (c.name ? ' — ' + c.name : '');
          if (c.description) opt.title = c.description;
          couponSelect.appendChild(opt);
        });
        couponSelect.classList.toggle('d-none', list.length === 0);
        if (list.length === 0) couponSelect.value = '';
      }
    }
    function renderNotes(data) {
      if (!notesInput) return;
      var comments = data.comments || '';
      /* Never clobber text the customer is typing or has typed but
       * not yet saved. */
      if (document.activeElement !== notesInput && notesInput.getAttribute('data-dirty') !== '1') {
        notesInput.value = comments;
      }
      if (notesStateEl) {
        var t = comments.trim();
        notesStateEl.textContent = t ? 'Added: ' + (t.length > 28 ? t.slice(0, 28) + '…' : t) : '';
      }
    }
    function render(data) {
      updateBadge(data.count || 0);
      renderFreeShipping(data.free_shipping, (data.items || []).length > 0);
      subtotalEl.textContent = data.subtotal || '$0.00';
      renderCoupon(data);
      renderNotes(data);
      if (data.cart_url) document.getElementById('zenxCartPopupView').href = safeUrl(data.cart_url);
      if (data.checkout_url) document.getElementById('zenxCartPopupCheckout').href = safeUrl(data.checkout_url);
      itemsEl.textContent = '';
      if (!data.items || !data.items.length) {
        itemsEl.appendChild(el('p', 'text-muted', 'Your cart is empty.'));
      }
      (data.items || []).forEach(function (item) {
        var row = el('div', 'd-flex gap-3 py-3 border-bottom zenx-cart-popup-item');
        if (item.image) {
          var img = el('img', 'zenx-cart-popup-img');
          img.src = safeUrl(item.image); img.alt = ''; img.loading = 'lazy';
          row.appendChild(img);
        }
        var body = el('div', 'flex-grow-1');
        var link = el('a', 'fw-semibold text-decoration-none', item.name);
        link.href = safeUrl(item.url);
        body.appendChild(link);
        if (item.model) body.appendChild(el('div', 'small text-muted', item.model));
        body.appendChild(el('div', 'small',
          'Qty ' + item.qty_display + ' × ' + item.unit_price));
        /* Per-item shipping labels (ported from the old test-site drawer):
         * availability — In Stock (on the shelf) vs Ships from Vendor
         * (the store owner drop-ships it, never "Out of Stock") — plus whether
         * this line ships free / counts toward the $100 free-shipping
         * threshold or doesn't. Eligible lines show "Ships FREE" once
         * the cart itself qualifies. */
        var flags = el('div', 'd-flex flex-wrap gap-1 mt-1 zenx-cart-item-flags');
        flags.appendChild(el('span', 'badge ' + (item.availability === 'in_stock' ? 'bg-success' : 'bg-secondary'),
          item.availability === 'in_stock' ? 'In Stock' : 'Ships from Vendor'));
        var fsQualified = !!(data.free_shipping && data.free_shipping.qualified);
        var shipLabel;
        var shipCls;
        if (item.always_free || (item.free_eligible && fsQualified)) {
          shipLabel = 'Ships FREE';
          shipCls = 'bg-success';
        } else if (item.free_eligible) {
          shipLabel = 'Counts toward FREE shipping';
          shipCls = 'bg-primary-subtle text-primary-emphasis border';
        } else {
          shipLabel = 'Does not ship FREE';
          shipCls = 'bg-light text-muted border';
        }
        flags.appendChild(el('span', 'badge ' + shipCls, shipLabel));
        body.appendChild(flags);
        var remove = el('button', 'btn btn-link btn-sm p-0 text-danger', 'Remove');
        remove.type = 'button';
        remove.setAttribute('aria-label', 'Remove ' + item.name + ' from cart');
        remove.addEventListener('click', function () {
          var fd = new FormData();
          fd.append('uprid', item.uprid);
          post('remove', fd, remove);
        });
        body.appendChild(remove);
        row.appendChild(body);
        row.appendChild(el('div', 'fw-bold', item.line_total));
        itemsEl.appendChild(row);
      });
      // Responses without an accessories list (older endpoint) keep the
      // current panel instead of blanking it.
      if (!Array.isArray(data.accessories)) return;
      accessoriesEl.textContent = '';
      var hasAccessories = data.accessories.length > 0;
      cartPopupEl.classList.toggle('zenx-cart-has-accessories', hasAccessories);
      accessoriesEl.classList.toggle('d-none', !hasAccessories);
      if (hasAccessories) {
        accessoriesEl.appendChild(el('h3', 'h6 fw-bold mb-3', 'You may also need'));
        data.accessories.forEach(function (acc) {
          var row = el('div', 'zenx-cart-accessory-card d-flex align-items-center gap-3');
          if (acc.image) {
            var img = el('img', 'zenx-cart-popup-img zenx-cart-popup-img--sm');
            img.src = safeUrl(acc.image); img.alt = ''; img.loading = 'lazy';
            row.appendChild(img);
          }
          var body = el('div', 'flex-grow-1');
          var link = el('a', 'small fw-semibold text-decoration-none', acc.name);
          link.href = safeUrl(acc.url);
          body.appendChild(link);
          body.appendChild(el('div', 'small text-muted', acc.price));
          row.appendChild(body);
          var add = el('button', 'btn btn-primary btn-sm', 'Add');
          add.type = 'button';
          add.setAttribute('aria-label', 'Add ' + acc.name + ' to cart');
          add.addEventListener('click', function () {
            var fd = new FormData();
            fd.append('products_id', acc.products_id);
            fd.append('cart_quantity', acc.qty || 1);
            post('add', fd, add);
          });
          row.appendChild(add);
          accessoriesEl.appendChild(row);
        });
      }
    }
    function post(method, formData, button, opts) {
      opts = opts || {};
      formData.append('securityToken', securityToken);
      var original = button ? button.textContent : '';
      if (button) { button.disabled = true; button.textContent = 'Working…'; }
      return fetch(endpoint + '&method=' + method, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: formData
      }).then(function (resp) {
        return resp.json();
      }).then(function (data) {
        if (opts.quiet) return data;
        if (data && data.ok) {
          render(data);
          showMessage(data.notice || data.message || 'Added to cart', !!data.notice);
          if (offcanvas) offcanvas.show();
        } else if (data && data.error === 'needs_options' && data.product_url) {
          window.location.href = safeUrl(data.product_url);
        } else {
          if (data && data.items) render(data);
          /* Coupon failures are shown inline under the coupon field,
           * not in the pop-up banner. */
          if (!data || data.error !== 'coupon') {
            showMessage((data && data.message) || 'Could not add that product. Call ' + (document.body.dataset.callUsPhone || 'the store') + '.', true);
          }
          if (offcanvas) offcanvas.show();
        }
        return data;
      }).catch(function () {
        if (!opts.quiet) {
          showMessage('Connection problem — your cart was not changed. Please try again or call ' + (document.body.dataset.callUsPhone || 'the store') + '.', true);
          if (offcanvas) offcanvas.show();
        }
      }).finally(function () {
        if (button) { button.disabled = false; button.textContent = original; }
      });
    }
    /* ---- Discount coupon ---- */
    function showCouponError(msg) {
      if (!couponError) return;
      couponError.textContent = msg || '';
      couponError.classList.toggle('d-none', !msg);
    }
    function applyCouponCode(code) {
      if (!code) { showCouponError('Please enter a coupon code.'); return; }
      var fd = new FormData();
      fd.append('code', code);
      post('applyCoupon', fd, couponApplyBtn).then(function (data) {
        if (data && !data.ok && data.error === 'coupon') showCouponError(data.message);
      });
    }
    if (couponApplyBtn) {
      couponApplyBtn.addEventListener('click', function () {
        applyCouponCode(couponInput ? couponInput.value.trim() : '');
      });
    }
    if (couponInput) {
      couponInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); applyCouponCode(couponInput.value.trim()); }
      });
    }
    if (couponSelect) {
      couponSelect.addEventListener('change', function () {
        if (couponSelect.value && couponInput) {
          couponInput.value = couponSelect.value;
          applyCouponCode(couponSelect.value);
        }
      });
    }
    if (couponRemoveBtn) {
      couponRemoveBtn.addEventListener('click', function () {
        post('removeCoupon', new FormData(), couponRemoveBtn);
      });
    }
    /* ---- Order instructions: debounced quiet save, never re-renders
     * the pop-up while the customer is typing. ---- */
    function saveNotes() {
      if (!notesInput) return;
      var fd = new FormData();
      fd.append('comments', notesInput.value);
      post('saveComments', fd, null, { quiet: true }).then(function (data) {
        if (data && data.ok) {
          notesInput.setAttribute('data-dirty', '');
          if (notesSaved) {
            notesSaved.classList.remove('d-none');
            window.clearTimeout(notesSavedTimer);
            notesSavedTimer = window.setTimeout(function () { notesSaved.classList.add('d-none'); }, 2500);
          }
          if (notesStateEl) {
            var t = notesInput.value.trim();
            notesStateEl.textContent = t ? 'Added: ' + (t.length > 28 ? t.slice(0, 28) + '…' : t) : '';
          }
        }
      });
    }
    if (notesInput) {
      notesInput.addEventListener('input', function () {
        notesInput.setAttribute('data-dirty', '1');
        if (notesSaved) notesSaved.classList.add('d-none');
        window.clearTimeout(notesTimer);
        notesTimer = window.setTimeout(saveNotes, 600);
      });
      notesInput.addEventListener('blur', function () {
        window.clearTimeout(notesTimer);
        saveNotes();
      });
    }
    /* Refresh the pop-up (items, coupon, notes) whenever it is opened,
     * so it is never stale after a cart-page change. */
    if (cartPopupEl && typeof bootstrap !== 'undefined') {
      cartPopupEl.addEventListener('show.bs.offcanvas', function () {
        post('state', new FormData(), null, { quiet: true }).then(function (data) {
          if (data && data.ok) render(data);
        });
      });
    }
    /* Listing / homepage / accessory Add to Cart buttons. */
    document.addEventListener('click', function (e) {
      var button = e.target.closest('[data-zenx-add-cart]');
      if (!button) return;
      e.preventDefault();
      var fd = new FormData();
      fd.append('products_id', button.getAttribute('data-zenx-add-cart'));
      fd.append('cart_quantity', button.getAttribute('data-zenx-qty') || '1');
      post('add', fd, button);
    });
    /* Product page form (attributes included). File uploads use normal submit. */
    var addForm = document.getElementById('addToCartForm');
    if (addForm) {
      addForm.addEventListener('submit', function (e) {
        if (addForm.querySelector('input[type="file"]')) return;
        e.preventDefault();
        var button = addForm.querySelector('[type="submit"]');
        post('add', new FormData(addForm), button);
      });
    }
  }

  /* ---- Homepage brand logo scroller: arrows + optional auto-scroll ---- */
  document.querySelectorAll('[data-zenx-brand-scroller],[data-zenx-review-scroller]').forEach(function (scroller) {
    var track = scroller.querySelector('[data-zenx-brand-track],[data-zenx-review-track]');
    var prev = scroller.querySelector('[data-zenx-brand-prev],[data-zenx-review-prev]');
    var next = scroller.querySelector('[data-zenx-brand-next],[data-zenx-review-next]');
    if (!track) return;
    var auto = scroller.getAttribute('data-autoscroll') === '1' && !reducedMotion;
    var speed = Math.max(5, Math.min(120, parseInt(scroller.getAttribute('data-speed') || '40', 10) || 40));
    var paused = false;
    var resumeTimer = null;
    var lastTime = null;
    var fractional = 0;

    function maxScroll() { return Math.max(0, track.scrollWidth - track.clientWidth); }
    function updateButtons() {
      var max = maxScroll();
      if (prev) prev.disabled = max <= 1 || track.scrollLeft <= 1;
      if (next) next.disabled = max <= 1 || track.scrollLeft >= max - 1;
    }
    function pauseFor(ms) {
      paused = true;
      window.clearTimeout(resumeTimer);
      resumeTimer = window.setTimeout(function () { paused = false; lastTime = null; }, ms || 4000);
    }
    function step(direction) {
      pauseFor(5000);
      track.scrollBy({ left: direction * Math.max(240, track.clientWidth * 0.8), behavior: reducedMotion ? 'auto' : 'smooth' });
    }
    if (prev) prev.addEventListener('click', function () { step(-1); });
    if (next) next.addEventListener('click', function () { step(1); });
    track.addEventListener('scroll', updateButtons, { passive: true });
    window.addEventListener('resize', updateButtons);
    scroller.addEventListener('mouseenter', function () { paused = true; });
    scroller.addEventListener('mouseleave', function () { paused = false; lastTime = null; });
    scroller.addEventListener('focusin', function () { paused = true; });
    scroller.addEventListener('focusout', function () { paused = false; lastTime = null; });
    track.addEventListener('touchstart', function () { pauseFor(5000); }, { passive: true });
    track.addEventListener('pointerdown', function () { pauseFor(5000); });
    document.addEventListener('visibilitychange', function () { lastTime = null; });

    function tick(now) {
      if (auto && !paused && !document.hidden) {
        if (lastTime !== null) {
          fractional += speed * ((now - lastTime) / 1000);
          var whole = Math.floor(fractional);
          if (whole > 0) {
            fractional -= whole;
            if (track.scrollLeft >= maxScroll() - 1) {
              track.scrollLeft = 0;
              pauseFor(2500);
            } else {
              track.scrollLeft += whole;
            }
          }
        }
        lastTime = now;
      } else {
        lastTime = null;
      }
      window.requestAnimationFrame(tick);
    }
    updateButtons();
    if (auto) window.requestAnimationFrame(tick);
  });

  /* ---- Homepage carousels: arrows, dots, autoplay with pause ---- */
  document.querySelectorAll('[data-zenx-carousel]').forEach(function (carousel) {
    var track = carousel.querySelector('[data-zenx-carousel-track]');
    if (!track) return;
    var prev = carousel.querySelector('[data-zenx-carousel-prev]');
    var next = carousel.querySelector('[data-zenx-carousel-next]');
    var dotsWrap = carousel.querySelector('[data-zenx-carousel-dots]');
    var items = Array.prototype.slice.call(track.children);
    if (!items.length) return;
    var auto = carousel.getAttribute('data-autoplay') === '1' && !reducedMotion;
    var interval = Math.max(3000, Math.min(15000,
      parseInt(carousel.getAttribute('data-interval') || '5000', 10) || 5000));
    var pauseOnHover = carousel.getAttribute('data-pause-hover') === '1';
    var paused = false;
    var timer = null;
    var resumeTimer = null;
    var dots = [];

    function maxScroll() { return Math.max(0, track.scrollWidth - track.clientWidth); }
    function pageCount() {
      var max = maxScroll();
      if (max <= 1) return 1;
      return Math.max(1, Math.round(max / Math.max(1, track.clientWidth)) + 1);
    }
    function currentPage() {
      var max = maxScroll();
      if (max <= 1) return 0;
      return Math.min(pageCount() - 1,
        Math.round((track.scrollLeft / max) * (pageCount() - 1)));
    }
    function buildDots() {
      if (!dotsWrap) return;
      dotsWrap.innerHTML = '';
      dots = [];
      var n = pageCount();
      if (n <= 1) { dotsWrap.style.display = 'none'; return; }
      dotsWrap.style.display = '';
      for (var i = 0; i < n; i++) {
        var dot = document.createElement('button');
        dot.type = 'button';
        dot.className = 'zenx-carousel-dot';
        dot.setAttribute('aria-label', 'Go to page ' + (i + 1));
        (function (page) {
          dot.addEventListener('click', function () { goToPage(page); pauseFor(8000); });
        })(i);
        dotsWrap.appendChild(dot);
        dots.push(dot);
      }
      update();
    }
    function update() {
      var max = maxScroll();
      if (prev) prev.disabled = max <= 1 || track.scrollLeft <= 1;
      if (next) next.disabled = max <= 1 || track.scrollLeft >= max - 1;
      var page = currentPage();
      dots.forEach(function (dot, i) {
        dot.classList.toggle('is-active', i === page);
      });
    }
    function goToPage(page) {
      var max = maxScroll();
      var n = pageCount();
      var left = n <= 1 ? 0 : (max / (n - 1)) * page;
      track.scrollTo({ left: left, behavior: reducedMotion ? 'auto' : 'smooth' });
    }
    function step(direction) {
      pauseFor(8000);
      var max = maxScroll();
      var target = track.scrollLeft + direction * track.clientWidth;
      if (direction > 0 && track.scrollLeft >= max - 1) target = 0;
      if (direction < 0 && track.scrollLeft <= 1) target = max;
      track.scrollTo({ left: Math.max(0, Math.min(max, target)),
        behavior: reducedMotion ? 'auto' : 'smooth' });
    }
    function pauseFor(ms) {
      if (!pauseOnHover) return;
      paused = true;
      window.clearTimeout(resumeTimer);
      resumeTimer = window.setTimeout(function () { paused = false; }, ms || 6000);
    }
    function startAuto() {
      if (!auto || timer) return;
      timer = window.setInterval(function () {
        if (paused || document.hidden) return;
        var max = maxScroll();
        if (max <= 1) return;
        if (track.scrollLeft >= max - 1) {
          track.scrollTo({ left: 0, behavior: reducedMotion ? 'auto' : 'smooth' });
        } else {
          track.scrollBy({ left: track.clientWidth,
            behavior: reducedMotion ? 'auto' : 'smooth' });
        }
      }, interval);
    }
    if (prev) prev.addEventListener('click', function () { step(-1); });
    if (next) next.addEventListener('click', function () { step(1); });
    track.addEventListener('scroll', update, { passive: true });
    var resizeTimer = null;
    window.addEventListener('resize', function () {
      window.clearTimeout(resizeTimer);
      resizeTimer = window.setTimeout(buildDots, 200);
    });
    if (pauseOnHover) {
      carousel.addEventListener('mouseenter', function () { paused = true; });
      carousel.addEventListener('mouseleave', function () { paused = false; });
      carousel.addEventListener('focusin', function () { paused = true; });
      carousel.addEventListener('focusout', function () { paused = false; });
      track.addEventListener('touchstart', function () { pauseFor(8000); }, { passive: true });
      track.addEventListener('pointerdown', function () { pauseFor(8000); });
    }
    buildDots();
    update();
    startAuto();
  });

  /* ---- Product Quick View (ZENX_TPL_QUICKVIEW) ----
     Modal from any product card (listing/home/search/brand/accessories).
     Includes the same calculators as the product page; quantity updates
     before Add to Cart, which reuses the pop-up cart Ajax handler. */
  var qvModalEl = document.getElementById('zenxQuickviewModal');
  if (qvModalEl && document.body.getAttribute('data-zenx-quickview-enabled') === '1') {
    var qvBody = document.getElementById('zenxQuickviewBody');
    var qvTitle = document.getElementById('zenxQuickviewTitle');
    var qvEndpoint = qvModalEl.getAttribute('data-zenx-quickview-endpoint');
    var qvToken = qvModalEl.getAttribute('data-zenx-security-token') || '';
    var qvModal = (typeof bootstrap !== 'undefined')
      ? bootstrap.Modal.getOrCreateInstance(qvModalEl) : null;
    var qvLastTrigger = null;

    function qvEl(tag, cls, text) {
      var node = document.createElement(tag);
      if (cls) node.className = cls;
      if (text != null) node.textContent = text;
      return node;
    }
    function qvSafeUrl(url) {
      try {
        var u = new URL(url, window.location.origin);
        return u.origin === window.location.origin ? u.href : '#';
      } catch (e) { return '#'; }
    }
    function qvField(labelText, input, colCls) {
      var wrap = qvEl('div', colCls || 'col-12 col-sm-6');
      var label = qvEl('label', 'form-label', labelText);
      label.htmlFor = input.id;
      wrap.appendChild(label);
      wrap.appendChild(input);
      return wrap;
    }
    function qvInput(id, attrs) {
      var input = qvEl('input', 'form-control');
      input.id = id;
      input.type = 'number';
      input.inputMode = 'decimal';
      Object.keys(attrs || {}).forEach(function (key) { input.setAttribute(key, attrs[key]); });
      return input;
    }
    function qvBuildCalculator(product, qtyInput) {
      var calc = product.calculator || {};
      var mode = parseInt(calc.mode, 10) || 0;
      if (mode <= 0) return null;
      var section = qvEl('section', 'card rounded-4 bg-light border mb-3');
      section.setAttribute('aria-labelledby', 'zenxQvCalcHeading');
      section.setAttribute('data-zenx-calculator', '');
      section.setAttribute('data-calc-mode', String(mode));
      section.setAttribute('data-calc-coverage', String(calc.coverage || 1));
      section.setAttribute('data-calc-price', String(calc.price || 0));
      section.setAttribute('data-calc-min', String(calc.min || product.min_qty || 1));
      section.setAttribute('data-calc-cfp', (calc.is_cfp || calc.is_map) ? '1' : '0');
      section.setAttribute('data-calc-override', JSON.stringify(calc.override || null));
      var body = qvEl('div', 'card-body');
      var heading = qvEl('h3', 'h6 fw-bold mb-3',
        mode === 3 ? 'How Much Thinset Do I Need?'
          : mode === 4 ? 'How Much Grout Do I Need?'
          : mode === 5 ? 'How Much Do I Need?' : (document.body.dataset.labelCalculator || 'Quantity Calculator'));
      heading.id = 'zenxQvCalcHeading';
      body.appendChild(heading);
      var row = qvEl('div', 'row g-2');
      var area = qvInput('zenxQvCalcArea', { min: '0', step: 'any', placeholder: 'e.g. 500' });
      area.setAttribute('data-zenx-calc-area', '');
      if (mode >= 3 && mode <= 5) {
        row.appendChild(qvField(mode === 4 ? 'Area to Grout (Sq Ft)' : 'Area to Cover (Sq Ft)', area));
        if (mode === 3) {
          var trowel = qvEl('select', 'form-select');
          trowel.id = 'zenxQvCalcTrowel';
          trowel.setAttribute('data-zenx-calc-trowel', '');
          row.appendChild(qvField('Trowel Notch Size', trowel));
        } else if (mode === 4) {
          [['zenxQvCalcTileL', 'Tile Length (in)', document.body.getAttribute('data-zenx-calc-tile-l') || '12', 'data-zenx-calc-tile-l'],
           ['zenxQvCalcTileW', 'Tile Width (in)', document.body.getAttribute('data-zenx-calc-tile-w') || '12', 'data-zenx-calc-tile-w'],
           ['zenxQvCalcTileT', 'Tile Thick (in)', document.body.getAttribute('data-zenx-calc-tile-t') || '0.375', 'data-zenx-calc-tile-t'],
           ['zenxQvCalcJoint', 'Joint Width (in)', '0.125', 'data-zenx-calc-joint']].forEach(function (spec) {
            var input = qvInput(spec[0], { min: '0', step: 'any', value: spec[2] });
            input.setAttribute(spec[3], '');
            row.appendChild(qvField(spec[1], input, 'col-6 col-sm-3'));
          });
        } else {
          var thick = qvInput('zenxQvCalcThick', { min: '0', step: '0.125', placeholder: 'e.g. 0.25' });
          thick.setAttribute('data-zenx-calc-thick', '');
          var thickWrap = qvField('Pour Thickness (inches)', thick);
          var range = qvEl('div', 'form-text');
          range.setAttribute('data-zenx-calc-thick-range', '');
          thickWrap.appendChild(range);
          row.appendChild(thickWrap);
        }
        var overage = qvEl('select', 'form-select');
        overage.id = 'zenxQvCalcOverage';
        overage.setAttribute('data-zenx-calc-overage', '');
        var overageValues = [0, 5, 10, 15, 20, 25];
        if (overageValues.indexOf(calc.overage) === -1) overageValues.push(calc.overage);
        overageValues.forEach(function (value) {
          var option = qvEl('option', '', value + '%');
          option.value = String(value);
          option.selected = value === calc.overage;
          overage.appendChild(option);
        });
        row.appendChild(qvField('Overage %', overage));
      } else {
        var waste = qvInput('zenxQvCalcWaste', {
          min: '0', max: '50', step: '1', value: String(calc.waste || 0)
        });
        waste.setAttribute('data-zenx-calc-waste', '');
        row.appendChild(qvField('Area to Cover (Sq Ft)', area, 'col-7'));
        row.appendChild(qvField('Waste %', waste, 'col-5'));
      }
      body.appendChild(row);

      var results = qvEl('div', 'bg-white border rounded-3 p-3 mt-3');
      results.setAttribute('aria-live', 'polite');
      function resultLine(label, attr, suffix, strongCls) {
        var line = qvEl('div', '');
        line.appendChild(document.createTextNode(label + ' '));
        var strong = qvEl('strong', strongCls || 'text-primary', '0');
        strong.setAttribute(attr, '');
        line.appendChild(strong);
        if (suffix) line.appendChild(document.createTextNode(' ' + suffix));
        return line;
      }
      if (mode >= 3 && mode <= 5) {
        var unitsLine = qvEl('div', 'fs-6', mode === 4 ? 'Units Needed: ' : 'Bags Needed: ');
        var units = qvEl('strong', 'text-primary', '0');
        units.setAttribute('data-zenx-calc-units', '');
        unitsLine.appendChild(units);
        if (mode === 4) {
          var unitLabel = qvEl('span', '', 'bags');
          unitLabel.setAttribute('data-zenx-calc-unit-label', '');
          unitsLine.appendChild(document.createTextNode(' '));
          unitsLine.appendChild(unitLabel);
        }
        results.appendChild(unitsLine);
        var detail = qvEl('div', 'small text-muted');
        detail.setAttribute('data-zenx-calc-detail', '');
        results.appendChild(detail);
      } else if (mode === 2) {
        var coverageText = String(Math.round((calc.coverage || 1) * 100) / 100);
        results.appendChild(qvEl('div', 'fw-semibold', 'Sold by the Box: ' + coverageText + ' sq ft per box'));
        results.appendChild(qvEl('div', '', 'Price per Sq Ft: ' +
          (calc.is_map ? calc.map_message : (calc.is_cfp ? 'Call for Price' + (document.body.dataset.callUsPhone ? ' — ' + document.body.dataset.callUsPhone : '') : calc.price_formatted))));
        results.appendChild(resultLine('Boxes Needed:', 'data-zenx-calc-boxes', ''));
        var totalCoverage = resultLine('Total Coverage:', 'data-zenx-calc-coverage-total', 'sq ft');
        totalCoverage.querySelector('strong').textContent = '0.00';
        results.appendChild(totalCoverage);
        var underlayment = resultLine('Estimated Underlayment:', 'data-zenx-calc-underlayment', 'rolls (' + (parseInt(document.body.getAttribute('data-zenx-underlayment-roll'), 10) || 100) + ' sq ft rolls)');
        underlayment.className = 'small text-muted';
        results.appendChild(underlayment);
      } else {
        results.appendChild(qvEl('div', '', 'Price per Sq Yd: ' +
          (calc.is_map ? calc.map_message : (calc.is_cfp ? 'Call for Price' + (document.body.dataset.callUsPhone ? ' — ' + document.body.dataset.callUsPhone : '') : calc.price_formatted + ' × 9'))));
        var orderTotal = resultLine('Total to Order:', 'data-zenx-calc-coverage-total', 'sq ft', 'text-success');
        orderTotal.querySelector('strong').textContent = '0.00';
        results.appendChild(orderTotal);
        var yards = resultLine('Equivalent to', 'data-zenx-calc-yards', 'sq yards');
        yards.className = 'small text-muted';
        results.appendChild(yards);
        if (mode === 1) {
          var pad = resultLine('Estimated Pad Needed:', 'data-zenx-calc-pad', 'rolls (30 yd rolls)');
          pad.className = 'small text-muted';
          results.appendChild(pad);
        }
      }
      if (mode >= 3 && mode <= 5) {
        var note = qvEl('div', 'alert alert-warning py-2 px-3 mt-3 mb-0 d-none');
        note.setAttribute('data-zenx-calc-note', '');
        results.appendChild(note);
        results.appendChild(qvEl('div', 'small text-muted mt-2',
          'Estimate only — actual coverage varies with substrate flatness, tile back pattern, trowel angle, and installer technique. When in doubt, round up.'));
      }
      body.appendChild(results);
      section.appendChild(body);
      return section;
    }

    function qvRender(product) {
      qvTitle.textContent = product.name;
      qvBody.textContent = '';
      var row = qvEl('div', 'row g-4');

      var galleryCol = qvEl('div', 'col-12 col-lg-6');
      var mainWrap = qvEl('div', 'zenx-qv-main');
      if (product.images && product.images.length) {
        var mainImg = qvEl('img', 'zenx-qv-main-img');
        mainImg.src = qvSafeUrl(product.images[0]);
        mainImg.alt = product.name;
        mainWrap.appendChild(mainImg);
        if (product.images.length > 1) {
          var prev = qvEl('button', 'btn btn-light zenx-qv-arrow zenx-qv-arrow--prev', '‹');
          prev.type = 'button';
          prev.setAttribute('aria-label', 'Previous image');
          var next = qvEl('button', 'btn btn-light zenx-qv-arrow zenx-qv-arrow--next', '›');
          next.type = 'button';
          next.setAttribute('aria-label', 'Next image');
          mainWrap.appendChild(prev);
          mainWrap.appendChild(next);
          var thumbs = qvEl('div', 'd-flex flex-wrap gap-2 mt-2');
          thumbs.setAttribute('aria-label', 'Product image thumbnails');
          var current = 0;
          var thumbButtons = [];
          function showImage(index) {
            current = (index + product.images.length) % product.images.length;
            mainImg.src = qvSafeUrl(product.images[current]);
            mainImg.alt = product.name + (current ? ' — additional image ' + (current + 1) : '');
            thumbButtons.forEach(function (button, i) {
              button.classList.toggle('active', i === current);
              button.setAttribute('aria-current', i === current ? 'true' : 'false');
            });
          }
          product.images.forEach(function (src, i) {
            var button = qvEl('button', 'zenx-qv-thumb' + (i === 0 ? ' active' : ''));
            button.type = 'button';
            button.setAttribute('aria-label', 'Show image ' + (i + 1) + ' of ' + product.images.length);
            button.setAttribute('aria-current', i === 0 ? 'true' : 'false');
            var thumb = qvEl('img', '');
            thumb.src = qvSafeUrl(src);
            thumb.alt = '';
            thumb.loading = 'lazy';
            button.appendChild(thumb);
            button.addEventListener('click', function () { showImage(i); });
            thumbButtons.push(button);
            thumbs.appendChild(button);
          });
          prev.addEventListener('click', function () { showImage(current - 1); });
          next.addEventListener('click', function () { showImage(current + 1); });
          galleryCol.appendChild(mainWrap);
          galleryCol.appendChild(thumbs);
        } else {
          galleryCol.appendChild(mainWrap);
        }
      } else {
        mainWrap.appendChild(qvEl('span', 'zenx-noimg py-5', 'Picture Coming Soon'));
        galleryCol.appendChild(mainWrap);
      }
      row.appendChild(galleryCol);

      var infoCol = qvEl('div', 'col-12 col-lg-6');
      if (product.brand) infoCol.appendChild(qvEl('div', 'zenx-brand', product.brand));
      infoCol.appendChild(qvEl('h3', 'h3 fw-bold', product.name));
      if (product.model) infoCol.appendChild(qvEl('p', 'text-muted mb-2', 'Model: ' + product.model));
      var priceLine = qvEl('div', 'fs-3 mb-2');
      if (product.regular_price) {
        priceLine.appendChild(qvEl('span', 'text-decoration-line-through text-muted small me-2', product.regular_price));
        priceLine.appendChild(qvEl('span', 'zenx-price text-danger', product.sale_price));
        if (product.save_percent) {
          priceLine.appendChild(qvEl('span', 'badge text-bg-danger ms-2 align-middle', 'Save ' + product.save_percent + '%'));
        }
      } else {
        priceLine.appendChild(qvEl('span', (product.is_cfp || product.is_map) ? 'zenx-cfp' : 'zenx-price', product.price));
      }
      if (product.unit && !product.is_cfp && !product.is_map) priceLine.appendChild(qvEl('span', 'zenx-unit', product.unit));
      infoCol.appendChild(priceLine);
      var stockLine = qvEl('p', '');
      stockLine.appendChild(qvEl('span', 'badge ' + product.stock_class, product.stock_text));
      if (product.min_qty > 1) {
        stockLine.appendChild(qvEl('span', 'text-muted small ms-2',
          'Minimum order: ' + String(Math.round(product.min_qty * 100) / 100)));
      }
      infoCol.appendChild(stockLine);
      if (product.description) infoCol.appendChild(qvEl('p', '', product.description));

      if (product.swatches && product.swatches.length > 1) {
        var swatchWrap = qvEl('div', 'mb-4');
        swatchWrap.appendChild(qvEl('h4', 'h6 fw-bold', ((document.body.dataset.labelColorOptions || 'Color Options') + ':')));
        var swatchList = qvEl('div', 'd-flex flex-wrap gap-2');
        product.swatches.forEach(function (swatch) {
          var button = qvEl('button', 'zenx-swatch zenx-qv-swatch' + (swatch.current ? ' active' : ''));
          button.type = 'button';
          button.title = swatch.name;
          button.setAttribute('aria-label', 'Quick view ' + swatch.name);
          if (swatch.current) button.setAttribute('aria-current', 'true');
          if (swatch.image) {
            var img = qvEl('img', '');
            img.src = qvSafeUrl(swatch.image);
            img.alt = '';
            img.loading = 'lazy';
            button.appendChild(img);
          } else {
            button.appendChild(qvEl('span', 'zenx-noimg zenx-qv-swatch-empty', '—'));
          }
          button.appendChild(qvEl('span', '', swatch.name.length > 28 ? swatch.name.slice(0, 27) + '…' : swatch.name));
          button.addEventListener('click', function () {
            if (!swatch.current) qvLoad(swatch.products_id);
          });
          swatchList.appendChild(button);
        });
        swatchWrap.appendChild(swatchList);
        infoCol.appendChild(swatchWrap);
      }

      var form = qvEl('form', '');
      form.method = 'post';
      var productUrl = qvSafeUrl(product.url);
      form.action = productUrl + (productUrl.indexOf('?') === -1 ? '?' : '&') + 'action=add_product';
      var hiddenId = qvEl('input', '');
      hiddenId.type = 'hidden';
      hiddenId.name = 'products_id';
      hiddenId.value = String(product.products_id);
      form.appendChild(hiddenId);
      var hiddenToken = qvEl('input', '');
      hiddenToken.type = 'hidden';
      hiddenToken.name = 'securityToken';
      hiddenToken.value = qvToken;
      form.appendChild(hiddenToken);

      var qtyWrap = qvEl('div', '');
      var qtyLabel = qvEl('label', 'form-label',
        'Quantity' + ([1, 2, 6].indexOf(product.calculator.mode) !== -1 ? ' (sq ft)' : ''));
      qtyLabel.htmlFor = 'zenxQvQty';
      var qtyInput = qvEl('input', 'form-control zenx-qv-qty');
      qtyInput.id = 'zenxQvQty';
      qtyInput.type = 'number';
      qtyInput.name = 'cart_quantity';
      qtyInput.value = String(product.min_qty || 1);
      qtyInput.min = String(product.min_qty || 1);
      qtyInput.step = String(product.qty_step || 'any');
      qtyWrap.appendChild(qtyLabel);
      qtyWrap.appendChild(qtyInput);

      var calculator = qvBuildCalculator(product, qtyInput);
      if (calculator) form.appendChild(calculator);

      if (product.requires_attributes) {
        form.appendChild(qvEl('div', 'alert alert-info',
          'This product has options to choose on the full product page.'));
      }
      var actions = qvEl('div', 'd-flex align-items-end gap-2 flex-wrap');
      actions.appendChild(qtyWrap);
      if (product.requires_attributes) {
        var choose = qvEl('a', 'btn btn-primary btn-lg', 'Choose Options');
        choose.href = productUrl;
        actions.appendChild(choose);
      } else if (product.allow_add) {
        var add = qvEl('button', 'btn btn-primary btn-lg', 'Add to Cart');
        add.setAttribute('aria-label', 'Add ' + product.name + ' to cart');
        if (document.body.getAttribute('data-zenx-popup-cart') === '1') {
          add.type = 'button';
          add.setAttribute('data-zenx-add-cart', String(product.products_id));
          add.setAttribute('data-zenx-qty', qtyInput.value);
          add.addEventListener('click', function () {
            add.setAttribute('data-zenx-qty', qtyInput.value || String(product.min_qty || 1));
            if (qvModal) qvModal.hide();
          });
        } else {
          add.type = 'submit';
        }
        actions.appendChild(add);
      } else {
        if (document.body.dataset.callUsPhone && document.body.dataset.callUsTel) {
          var call = qvEl('a', 'btn btn-primary btn-lg', 'Call ' + document.body.dataset.callUsPhone);
          call.href = document.body.dataset.callUsTel;
          actions.appendChild(call);
        }
      }
      var full = qvEl('a', 'btn btn-outline-secondary btn-lg', 'Full Details');
      full.href = productUrl;
      actions.appendChild(full);
      form.appendChild(actions);
      if (product.calculator_url) {
        var calcLink = qvEl('a', 'd-inline-block small mt-2', 'Open calculator on full product page');
        calcLink.href = qvSafeUrl(product.calculator_url);
        form.appendChild(calcLink);
      }
      infoCol.appendChild(form);
      row.appendChild(infoCol);
      qvBody.appendChild(row);

      if (calculator && window.ZenxCalculator) {
        window.ZenxCalculator.init(calculator, qtyInput);
      }
    }

    function qvLoad(productsId) {
      qvBody.textContent = '';
      qvBody.appendChild(qvEl('p', 'text-muted mb-0', 'Loading product…'));
      var fd = new FormData();
      fd.append('products_id', String(productsId));
      fd.append('securityToken', qvToken);
      return fetch(qvEndpoint + '&method=product', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: fd
      }).then(function (resp) {
        return resp.json();
      }).then(function (data) {
        if (data && data.ok && data.product) {
          qvRender(data.product);
        } else {
          qvBody.textContent = '';
          qvBody.appendChild(qvEl('div', 'alert alert-warning mb-0',
            (data && data.message) || 'Could not load that product. Call ' + (document.body.dataset.callUsPhone || 'the store') + '.'));
        }
      }).catch(function () {
        qvBody.textContent = '';
        qvBody.appendChild(qvEl('div', 'alert alert-warning mb-0',
          'Connection problem — Quick View could not load. Please try again or call ' + (document.body.dataset.callUsPhone || 'the store') + '.'));
      });
    }

    document.addEventListener('click', function (e) {
      var button = e.target.closest('button.zenx-quickview-btn[data-zenx-quickview]');
      if (!button) return;
      e.preventDefault();
      qvLastTrigger = button;
      if (qvModal) qvModal.show();
      qvLoad(button.getAttribute('data-zenx-quickview'));
    });
    qvModalEl.addEventListener('hidden.bs.modal', function () {
      if (qvLastTrigger && document.contains(qvLastTrigger)) qvLastTrigger.focus();
    });
  }

  /* ---- Homepage newsletter pop-up ----
     Same own signup endpoint/list/the welcome coupon as the footer. Shows once after
     the configured delay or on desktop exit intent, whichever comes first.
     A close is remembered for the configured days; a signup for a year.
     The server also suppresses it for logged-in subscribers. */
  var newsletterPopupEl = document.getElementById('zenxNewsletterPopup');
  /* Single-popup guard: if the Newsletter Signup plugin overlay is on the
     page, it is the popup that shows - drop the template modal. */
  if (newsletterPopupEl && document.getElementById('zenxNewsletterOverlay')) {
    newsletterPopupEl.remove();
    newsletterPopupEl = null;
  }
  if (newsletterPopupEl && window.bootstrap && bootstrap.Modal) {
    var newsletterCookie = function () {
      var match = document.cookie.match(/(?:^|;\s*)zenx_newsletter_popup=([^;]*)/);
      return match ? decodeURIComponent(match[1]) : '';
    };
    var setNewsletterCookie = function (value, days) {
      var maxAge = Math.max(1, days) * 24 * 60 * 60;
      document.cookie = 'zenx_newsletter_popup=' + encodeURIComponent(value)
        + '; Max-Age=' + maxAge + '; Path=/; SameSite=Lax'
        + (window.location.protocol === 'https:' ? '; Secure' : '');
    };
    if (newsletterCookie() === 'closed' || newsletterCookie() === 'subscribed') {
      newsletterPopupEl.remove();
    } else {
      var newsletterModal = bootstrap.Modal.getOrCreateInstance(newsletterPopupEl);
      var newsletterDelay = parseInt(
        newsletterPopupEl.getAttribute('data-zenx-newsletter-delay'), 10);
      if (isNaN(newsletterDelay) || newsletterDelay < 0 || newsletterDelay > 120) {
        newsletterDelay = 8;
      }
      var newsletterCloseDays = parseInt(
        newsletterPopupEl.getAttribute('data-zenx-newsletter-close-days'), 10);
      if (isNaN(newsletterCloseDays) || newsletterCloseDays < 1 || newsletterCloseDays > 365) {
        newsletterCloseDays = 30;
      }
      var newsletterExitIntent =
        newsletterPopupEl.getAttribute('data-zenx-newsletter-exit-intent') === '1';
      var newsletterShown = false;
      var newsletterSubscribed = false;
      var newsletterTimer = null;
      var showNewsletterPopup = function () {
        if (newsletterShown || newsletterCookie()) return;
        /* Never stack on Quick View, cart, mobile menu, or another modal. */
        if (document.querySelector('.modal.show, .offcanvas.show')) {
          newsletterTimer = window.setTimeout(showNewsletterPopup, 1000);
          return;
        }
        newsletterShown = true;
        if (newsletterTimer) { window.clearTimeout(newsletterTimer); newsletterTimer = null; }
        newsletterModal.show();
      };
      newsletterTimer = window.setTimeout(showNewsletterPopup, newsletterDelay * 1000);
      if (newsletterExitIntent && finePointer) {
        document.addEventListener('mouseout', function (event) {
          if (!event.relatedTarget && event.clientY <= 8) showNewsletterPopup();
        });
      }
      newsletterPopupEl.addEventListener('shown.bs.modal', function () {
        var email = document.getElementById('zenxNewsletterPopupEmail');
        if (email) email.focus();
      });
      newsletterPopupEl.addEventListener('hidden.bs.modal', function () {
        if (!newsletterSubscribed) setNewsletterCookie('closed', newsletterCloseDays);
      });
      var newsletterForm = newsletterPopupEl.querySelector('.zenx-newsletter-popup-form');
      if (newsletterForm) {
        newsletterForm.addEventListener('submit', function (event) {
          event.preventDefault();
          var msg = newsletterForm.querySelector('.zenx-newsletter-popup-msg');
          var btn = newsletterForm.querySelector('button[type="submit"]');
          if (btn) btn.disabled = true;
          if (msg) {
            msg.className = 'zenx-newsletter-popup-msg small mt-3 mb-0';
            msg.textContent = 'Signing you up...';
          }
          fetch(newsletterForm.action, {
            method: 'POST',
            body: new FormData(newsletterForm),
            credentials: 'same-origin',
            headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}
          }).then(function (response) {
            return response.json();
          }).then(function (data) {
            if (msg) {
              msg.textContent = data.message || '';
              msg.className = 'zenx-newsletter-popup-msg alert mt-3 mb-0 '
                + (data.ok ? 'alert-success' : 'alert-danger');
            }
            if (data.ok) {
              newsletterSubscribed = true;
              setNewsletterCookie('subscribed', 365);
              newsletterForm.querySelectorAll('input, button[type="submit"]').forEach(function (field) {
                field.disabled = true;
              });
            } else if (btn) {
              btn.disabled = false;
            }
          }).catch(function () {
            if (msg) {
              msg.textContent = 'Something went wrong. Please call us at ' + (document.body.dataset.callUsPhone || 'the store') + '.';
              msg.className = 'zenx-newsletter-popup-msg alert alert-danger mt-3 mb-0';
            }
            if (btn) btn.disabled = false;
          });
        });
      }
    }
  }

});

/* Homepage polish: sale countdown, recently viewed cookie,
   back-to-top, cookie notice. Settings: Template Settings > Homepage Polish. */
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  function setCookie(name, value, days) {
    var d = new Date(Date.now() + days * 86400000);
    document.cookie = name + '=' + encodeURIComponent(value) + '; expires=' + d.toUTCString()
      + '; path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
  }
  function getCookie(name) {
    var m = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));
    return m ? decodeURIComponent(m[1]) : '';
  }

  // Recently viewed: record product pages (id from URL or Report a Price link).
  if (document.body && /productinfo/i.test(document.body.id || '')) {
    var pid = 0;
    var q = new URLSearchParams(location.search).get('products_id');
    if (q) pid = parseInt(q, 10) || 0;
    if (!pid) {
      var link = document.querySelector('a[href*="report_a_price"][href*="products_id="]');
      if (link) {
        var m = link.getAttribute('href').match(/products_id=(\d+)/);
        if (m) pid = parseInt(m[1], 10) || 0;
      }
    }
    if (pid > 0) {
      var ids = getCookie('zenx_recently_viewed').split(',')
        .map(function (v) { return parseInt(v, 10) || 0; })
        .filter(function (v, i, a) { return v > 0 && v !== pid && a.indexOf(v) === i; });
      ids.unshift(pid);
      setCookie('zenx_recently_viewed', ids.slice(0, 12).join(','), parseInt(document.body.getAttribute('data-zenx-recent-days'), 10) || 30);
    }
  }
  var clearBtn = document.querySelector('[data-zenx-recent-clear]');
  if (clearBtn) {
    clearBtn.addEventListener('click', function () {
      setCookie('zenx_recently_viewed', '', -1);
      var section = clearBtn.closest('section');
      if (section) section.remove();
    });
  }

  // Sale countdown clock.
  document.querySelectorAll('[data-zenx-countdown]').forEach(function (clock) {
    var ends = parseInt(clock.getAttribute('data-ends'), 10) * 1000;
    var d = clock.querySelector('[data-zenx-cd-d]'), h = clock.querySelector('[data-zenx-cd-h]'),
        m = clock.querySelector('[data-zenx-cd-m]'), s = clock.querySelector('[data-zenx-cd-s]');
    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function tick() {
      var left = ends - Date.now();
      if (left <= 0) {
        var section = clock.closest('.zenx-countdown');
        if (section) section.remove();
        clearInterval(timer);
        return;
      }
      var sec = Math.floor(left / 1000);
      d.textContent = Math.floor(sec / 86400);
      h.textContent = pad(Math.floor(sec % 86400 / 3600));
      m.textContent = pad(Math.floor(sec % 3600 / 60));
      s.textContent = pad(sec % 60);
    }
    var timer = setInterval(tick, 1000);
    tick();
  });

  // Back to top (sits above the Chatra button, bottom-right).
  var topBtn = document.querySelector('[data-zenx-back-to-top]');
  if (topBtn) {
    var threshold = parseInt(topBtn.getAttribute('data-threshold'), 10) || 600;
    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function onScroll() { topBtn.hidden = window.scrollY < threshold; }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
    topBtn.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: reduced ? 'auto' : 'smooth' });
    });
  }

  // Product page: buy-box links (review stars, short-desc "Read more") open
  // the matching information tab/accordion panel and scroll to it.
  document.querySelectorAll('[data-zenx-open-tab]').forEach(function (link) {
    link.addEventListener('click', function (e) {
      var tab = link.getAttribute('data-zenx-open-tab');
      var pid = link.getAttribute('data-zenx-pid');
      if (!tab || !pid) return;
      var btn = document.getElementById('zenxTabBtn-' + pid + '-' + tab);
      var panel = document.getElementById('zenxTab-' + pid + '-' + tab);
      if (!btn) { // accordion style
        var head = document.getElementById('zenxAccHead-' + pid + '-' + tab);
        btn = head ? head.querySelector('button') : null;
        panel = document.getElementById('zenxAcc-' + pid + '-' + tab);
      }
      if (!btn || !panel) return; // fall back to the plain #anchor
      e.preventDefault();
      if (!btn.classList.contains('active') && btn.getAttribute('aria-expanded') !== 'true') btn.click();
      var target = panel.closest('section') || panel;
      var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      target.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'start' });
    });
  });

  // Cookie notice accept (remembered for the days set in Template Settings).
  var notice = document.querySelector('[data-zenx-cookie-notice]');
  if (notice) {
    if (getCookie('zenx_cookie_notice') === 'accepted') {
      notice.remove();
    } else {
      var accept = notice.querySelector('[data-zenx-cookie-accept]');
      if (accept) accept.addEventListener('click', function () {
        setCookie('zenx_cookie_notice', 'accepted', parseInt(document.body.getAttribute('data-zenx-cookie-days'), 10) || 180);
        notice.remove();
      });
    }
  }
});


/* Header category nav overflow: keep the bar on one row. Categories that
   do not fit move into a trailing "More" dropdown; they move back when
   there is room again (resize / font load). Vertical-rail style and the
   mobile offcanvas menu are untouched. */
document.addEventListener('DOMContentLoaded', function () {
  var nav = document.querySelector('.zenx-nav:not(.zenx-nav--vertical)');
  if (!nav) return;
  var collapse = nav.querySelector('.navbar-collapse');
  var list = nav.querySelector('.navbar-nav');
  if (!collapse || !list) return;
  var items = Array.prototype.slice.call(list.children).filter(function (li) {
    return li.classList && li.classList.contains('nav-item');
  });
  if (items.length < 2) { collapse.classList.add('zenx-nav--more-ready'); return; }

  var moreLi = document.createElement('li');
  moreLi.className = 'nav-item dropdown zenx-nav-more';
  moreLi.innerHTML = '<a class="nav-link dropdown-toggle" href="#" role="button" ' +
    'data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">More</a>' +
    '<ul class="dropdown-menu dropdown-menu-end zenx-nav-more-menu" aria-label="More categories"></ul>';
  var moreMenu = moreLi.querySelector('.zenx-nav-more-menu');
  var desktop = window.matchMedia('(min-width: 992px)');
  var lastWidth = -1;

  function restoreAll() {
    items.forEach(function (li) { list.appendChild(li); });
    if (moreLi.parentNode) moreLi.parentNode.removeChild(moreLi);
  }
  function layout() {
    if (!desktop.matches) { restoreAll(); lastWidth = -1; return; }
    var avail = collapse.clientWidth;
    if (!avail || avail === lastWidth) return;
    lastWidth = avail;
    restoreAll();
    var widths = items.map(function (li) { return li.getBoundingClientRect().width; });
    var total = widths.reduce(function (a, b) { return a + b; }, 0);
    if (total <= avail) { collapse.classList.add('zenx-nav--more-ready'); return; }
    list.appendChild(moreLi);
    var moreWidth = moreLi.getBoundingClientRect().width;
    var used = moreWidth;
    var keep = 0;
    while (keep < items.length && used + widths[keep] <= avail) {
      used += widths[keep];
      keep++;
    }
    /* Always keep at least the first category visible. */
    if (keep === 0) keep = 1;
    items.slice(keep).forEach(function (li) { moreMenu.appendChild(li); });
    collapse.classList.add('zenx-nav--more-ready');
  }
  /* Inside More, a simple-dropdown category opens its subcategories on
     hover/focus (CSS); clicking its name goes to the category instead of
     letting Bootstrap toggle-and-close the whole More menu. */
  moreMenu.addEventListener('click', function (e) {
    var link = e.target.closest ? e.target.closest('.zenx-nav-link--simple') : null;
    if (link && moreMenu.contains(link)) {
      e.preventDefault();
      e.stopPropagation();
      window.location.href = link.href;
    }
  }, true);
  layout();
  var timer = null;
  window.addEventListener('resize', function () {
    clearTimeout(timer);
    timer = setTimeout(layout, 120);
  });
  if (document.fonts && document.fonts.ready) {
    document.fonts.ready.then(function () { lastWidth = -1; layout(); });
  }
});
