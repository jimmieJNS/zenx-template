/* zenX product calculators: live modes 1/2/6 flooring, 3 thinset, 4 grout, 5 patch/leveler.
   Coverage profiles/formulas ported from the previous template product page (manufacturer TDS low ends). */
(function () {
  'use strict';
  function initBox(box, qtyInput) {
    if (!box || box.getAttribute('data-zenx-calc-initialized') === '1') return;
    var areaInput = box.querySelector('[data-zenx-calc-area]');
    var wasteInput = box.querySelector('[data-zenx-calc-waste]');
    qtyInput = qtyInput || document.getElementById('zenxQty');
    if (!areaInput || !qtyInput) return;
    box.setAttribute('data-zenx-calc-initialized', '1');

    var mode = parseInt(box.getAttribute('data-calc-mode'), 10) || 0;
    var coverage = parseFloat(box.getAttribute('data-calc-coverage')) || 1;
    var price = parseFloat(box.getAttribute('data-calc-price')) || 0;
    var minQty = parseFloat(box.getAttribute('data-calc-min')) || 1;
    var isCfp = box.getAttribute('data-calc-cfp') === '1';
    var initialQty = qtyInput.value;

    function setText(selector, value) {
      var el = box.querySelector(selector);
      if (el) el.textContent = value;
    }
    function money(value) {
      var c = {left: '$', right: '', point: '.', thousands: ',', places: 2, rate: 1};
      try { c = JSON.parse(box.getAttribute('data-calc-currency')) || c; } catch (e) {}
      var parts = (value * c.rate).toFixed(c.places).split('.');
      parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, c.thousands);
      return c.left + parts.join(c.point) + c.right;
    }
    function trimQty(value) {
      return String(Math.round(value * 100) / 100);
    }
    function setQty(value) {
      qtyInput.value = value;
      qtyInput.dispatchEvent(new Event('input', { bubbles: true }));
      qtyInput.dispatchEvent(new Event('change', { bubbles: true }));
    }


    if (mode >= 3 && mode <= 5) {
      var CALC_PROFILES = {
  "grout-epoxy": {
    "density": 100,
    "label": "Epoxy grout, 1-gal kit yield (MAPEI Kerapoxy CQ / IEG Part C)",
    "source": "MAPEI Kerapoxy CQ TDS: EU factor 1.6 g/cm3 = 100 lb/cu ft, confirmed against US chart (12x12x1/2 at 1/8in = 156 sq ft per 1-gal kit). Retailers list the 1-gal kit at 14 lb; 13.5 lb is the chart-consistent net grout weight. Kerapoxy IEG Part C bags share these figures (each bag = 1 gal mixed yield when combined with the Large kit liquids).",
    "type": "grout",
    "unit_label": "kit",
    "unit_lb": 13.5
  },
  "grout-ready": {
    "density": 112,
    "label": "Ready-to-use grout, 1-gal pail (MAPEI Flexcolor CQ)",
    "source": "MAPEI Flexcolor CQ TDS coverage chart (volume-consistent; 1-gal pail 15 lb => density ~112 lb/cu ft)",
    "type": "grout",
    "unit_label": "gallon",
    "unit_lb": 15
  },
  "grout-sanded": {
    "density": 100,
    "label": "Sanded cement grout 25 lb",
    "source": "ARDEX FH coverage chart (density ~99.5 lb/cu ft) + SGM grout calculator chart, 25 lb bag at 12x12x3/8, 1/8in joint = 392 sq ft (density ~98); 100 used (conservative: higher density = more grout)",
    "type": "grout",
    "unit_label": "bag",
    "unit_lb": 25
  },
  "grout-sanded-rapid": {
    "density": 107,
    "label": "Rapid-set sanded grout 25 lb (ARDEX FL)",
    "source": "ARDEX FL coverage chart, 25 lb bag at 12x12x3/8, 1/8in joint = 358.3 sq ft (density ~107)",
    "type": "grout",
    "unit_label": "bag",
    "unit_lb": 25
  },
  "grout-unsanded": {
    "density": 101,
    "label": "Unsanded grout 25 lb",
    "source": "ARDEX FG-C MICROTEC coverage chart, 25 lb bag (density ~101 from multiple chart cells)",
    "type": "grout",
    "unit_label": "bag",
    "unit_lb": 25
  },
  "leveler-50-deep": {
    "label": "Self-leveler 50 lb, 1/4in-3in (XL LEVEL-1 / Bostik SL-100)",
    "max_in": 3.0,
    "min_in": 0.25,
    "source": "XL Brands LEVEL-1 TDS rev 10.19.23 + Bostik SL-100 TDS 04/29/2025 (both: 1/4in 25 sq ft, 1/2in 12.5; range 1/4in-3in neat; yield at 1/8in extrapolated to 50)",
    "type": "leveler",
    "yield_sqft_at_1_8": 50
  },
  "leveler-deep-50": {
    "label": "Deep-pour self-leveler 50 lb (MAPEI Novoplan DPL)",
    "max_in": 4.0,
    "min_in": 0.25,
    "source": "MAPEI Novoplan DPL TDS (1/4in 24 sq ft; range 1/4in-4in single lift; yield at 1/8in extrapolated to 48)",
    "type": "leveler",
    "yield_sqft_at_1_8": 48
  },
  "leveler-std-50": {
    "label": "Self-leveler 50 lb (MAPEI Novoplan 2 Plus / Easy Plus)",
    "max_in": 1.0,
    "min_in": 0.125,
    "source": "MAPEI Novoplan 2 Plus TDS 2024-04-25 + Novoplan Easy Plus TDS (identical tables: 1/4in 24 sq ft, 1/2in 12, 3/4in 9, 1in 6; yield at 1/8in extrapolated to 48; range 1/8in-1in)",
    "type": "leveler",
    "yield_sqft_at_1_8": 48
  },
  "patch-25": {
    "label": "Patch/skimcoat 25 lb (MAPEI Planipatch-type)",
    "max_in": 0.5,
    "min_in": 0.03125,
    "source": "MAPEI Planipatch TDS 2024-10-11 (25 lb bag: 25-35 sq ft at 1/8in, low end; featheredge-1/2in). Same 25-35 figure published for XL Grey Patch and Parabond M-600.",
    "type": "leveler",
    "yield_sqft_at_1_8": 25
  },
  "patch-40": {
    "label": "Trowelable underlayment 40 lb (ARDEX SD-P)",
    "max_in": 1.0,
    "min_in": 0.03125,
    "source": "ARDEX SD-P / SD-P Rapid TDS (50 sq ft at 1/8in, 25 at 1/4in; featheredge to 1in neat, 3in with aggregate)",
    "type": "leveler",
    "yield_sqft_at_1_8": 50
  },
  "skimcoat-10": {
    "label": "Skimcoat/finish underlayment 10 lb (ARDEX Feather Finish)",
    "max_in": 0.5,
    "min_in": 0.03125,
    "source": "ARDEX Feather Finish TDS 2022-10-07 (33.3 sq ft at 1/8in, 16.7 at 1/4in; true featheredge to 1/2in). Feather Finish XF shares the same figures.",
    "type": "leveler",
    "yield_sqft_at_1_8": 33.3
  },
  "thinset-glass-43": {
    "bag_lb": 43,
    "label": "Glass/mosaic 43 lb (MAPEI Adesilex P10)",
    "notches": {
      "1/4x1/4": 70,
      "1/4x3/8": 50,
      "1/8x3/16 U-notch": 80
    },
    "source": "MAPEI Adesilex P10 TDS 2025-07-30 (43 lb bag: 1/8x3/16 U-notch 80-105, 1/4x1/4 70-85, 1/4x3/8 50-60; low ends)",
    "type": "thinset"
  },
  "thinset-keraflex-44": {
    "bag_lb": 44,
    "label": "Keraflex Plus 44 lb (MAPEI)",
    "notches": {
      "1/2x1/2": 38,
      "1/4x1/4": 75,
      "1/4x3/8": 55,
      "3/4x9/16x3/8 U-notch": 25
    },
    "source": "MAPEI Keraflex Plus TDS 2024-10-03, product codes 1194720USA/1194820USA (1/4x1/4 75-90, 1/4x3/8 55-65, 1/2x1/2 38-45, 3/4 U-notch 25-30; low ends). Bag is 44 lb, not 50 lb as the store name says.",
    "type": "thinset"
  },
  "thinset-lft-40": {
    "bag_lb": 40,
    "label": "LFT 40 lb (ARDEX X 3 Plus)",
    "notches": {
      "1/2x1/2": 45,
      "1/4x1/4": 90,
      "1/4x3/8": 65
    },
    "source": "ARDEX X 3 Plus TDS 2026-09-10 (single values per 40 lb bag: 1/4x1/4 90, 1/4x3/8 65, 1/2x1/2 45)",
    "type": "thinset"
  },
  "thinset-lft-50": {
    "bag_lb": 50,
    "label": "LFT 50 lb (MAPEI Ultraflex LHT)",
    "notches": {
      "1/2x1/2": 40,
      "1/4x1/4": 85,
      "1/4x3/8": 65,
      "3/4x9/16x3/8 U-notch": 35
    },
    "source": "MAPEI Ultraflex LFT TDS 2023-11-14 (1/4x1/4 85-95, 1/4x3/8 65-75, 1/2x1/2 40-50, 3/4x9/16x3/8 U-notch 35-40; low ends)",
    "type": "thinset"
  },
  "thinset-lightweight-30": {
    "bag_lb": 30,
    "label": "Lightweight 30 lb (SGM Multi-Lite MLW)",
    "notches": {
      "1/2x1/2": 40,
      "1/4x1/4": 75,
      "1/4x3/8": 65
    },
    "source": "SGM MLW Multi-Lite product page: 30 lb bag covers the same as 50 lb of traditional mortar (75/65/40)",
    "type": "thinset"
  },
  "thinset-std-50": {
    "bag_lb": 50,
    "label": "Standard 50 lb modified thinset (MAPEI/SGM family minimum)",
    "notches": {
      "1/2x1/2": 40,
      "1/4x1/4": 75,
      "1/4x3/8": 55
    },
    "source": "MAPEI Ultraflex 1, Ultraflex 2, Ker 111, Ultraflex RS TDSs (1/4x1/4 75-90, 1/4x3/8 55-65 sq ft per 50 lb bag, low ends) + SGM 726/727 (1/2x1/2 40)",
    "type": "thinset"
  },
  "thinset-unmod-50": {
    "bag_lb": 50,
    "label": "Unmodified dry-set 50 lb (SGM)",
    "notches": {
      "1/2x1/2": 40,
      "1/4x1/4": 75,
      "1/4x3/8": 65
    },
    "source": "SGM 726/727, 738 product pages and info sheets (75/65/40 sq ft per 50 lb bag)",
    "type": "thinset"
  }
};
      var MODE_DEFAULTS = {'3': 'thinset-std-50', '4': 'grout-sanded', '5': 'leveler-std-50'};
      var override = null;
      try { override = JSON.parse(box.getAttribute('data-calc-override') || 'null'); } catch (e) { override = null; }
      var prof = CALC_PROFILES[MODE_DEFAULTS[String(mode)]] || {};
      if (override && override.profile && CALC_PROFILES[override.profile]) prof = CALC_PROFILES[override.profile];
      if (override) {
        prof = Object.assign({}, prof);
        ['notches', 'density', 'unit_lb', 'unit_label', 'yield_sqft_at_1_8', 'min_in', 'max_in'].forEach(function (k) {
          if (override[k] !== undefined) prof[k] = override[k];
        });
      }
      var overageInput = box.querySelector('[data-zenx-calc-overage]');
      var noteText = (override && override.note) || prof.note || '';
      var noteEl = box.querySelector('[data-zenx-calc-note]');
      if (noteEl && noteText) { noteEl.textContent = noteText; noteEl.classList.remove('d-none'); }
      function setCoverage(units, detail) {
        setText('[data-zenx-calc-units]', String(units));
        setText('[data-zenx-calc-detail]', detail || '');
        if (!isCfp) setText('[data-zenx-calc-total]', money(units * price));
        setQty(units > 0 ? String(Math.max(units, minQty)) : initialQty);
      }
      function overage() { return overageInput ? parseFloat(overageInput.value) || 0 : 0; }
      if (mode === 3) {
        var trowelSel = box.querySelector('[data-zenx-calc-trowel]');
        var NOTCH_ORDER = ['1/8x3/16 U-notch', '1/4x1/4', '1/4x3/8', '1/2x1/2', '3/4x9/16x3/8 U-notch'];
        Object.keys(prof.notches || {}).sort(function (a, b) {
          var ia = NOTCH_ORDER.indexOf(a), ib = NOTCH_ORDER.indexOf(b);
          return (ia === -1 ? 99 : ia) - (ib === -1 ? 99 : ib);
        }).forEach(function (k) {
          var opt = document.createElement('option');
          var sp = k.indexOf(' ');
          var dims = (sp === -1 ? k : k.slice(0, sp)).split('x').join('" × ') + '"';
          opt.value = k;
          opt.text = sp === -1 ? dims : dims + ' ' + k.slice(sp + 1);
          trowelSel.add(opt);
        });
        var update3 = function () {
          var area = parseFloat(areaInput.value) || 0;
          var cov = (prof.notches && prof.notches[trowelSel.value]) || 0;
          var bags = area > 0 && cov > 0 ? Math.ceil(area * (1 + overage() / 100) / cov) : 0;
          setCoverage(bags, cov ? 'about ' + cov + ' sq ft per bag at this notch' : '');
        };
        areaInput.addEventListener('input', update3);
        trowelSel.addEventListener('change', update3);
        if (overageInput) overageInput.addEventListener('change', update3);
        update3();
      } else if (mode === 4) {
        var unitLabelEl = box.querySelector('[data-zenx-calc-unit-label]');
        var update4 = function () {
          var area = parseFloat(areaInput.value) || 0;
          var L = parseFloat(box.querySelector('[data-zenx-calc-tile-l]').value) || 0;
          var W = parseFloat(box.querySelector('[data-zenx-calc-tile-w]').value) || 0;
          var T = parseFloat(box.querySelector('[data-zenx-calc-tile-t]').value) || 0;
          var J = parseFloat(box.querySelector('[data-zenx-calc-joint]').value) || 0;
          var lb = 0, units = 0;
          if (area > 0 && L > 0 && W > 0 && T > 0 && J > 0 && prof.density > 0 && prof.unit_lb > 0) {
            lb = area * ((L + W) / (L * W)) * J * T * 144 * prof.density / 1728;
            units = Math.ceil(lb * (1 + overage() / 100) / prof.unit_lb);
          }
          if (unitLabelEl && prof.unit_label) unitLabelEl.textContent = prof.unit_label + (units === 1 ? '' : 's');
          setCoverage(units, lb ? 'about ' + lb.toFixed(1) + ' lb of grout' : '');
        };
        ['[data-zenx-calc-area]', '[data-zenx-calc-tile-l]', '[data-zenx-calc-tile-w]', '[data-zenx-calc-tile-t]', '[data-zenx-calc-joint]'].forEach(function (sel) {
          var el = box.querySelector(sel);
          if (el) el.addEventListener('input', update4);
        });
        if (overageInput) overageInput.addEventListener('change', update4);
        update4();
      } else {
        var thickInput = box.querySelector('[data-zenx-calc-thick]');
        var rangeEl = box.querySelector('[data-zenx-calc-thick-range]');
        if (rangeEl && prof.min_in && prof.max_in) rangeEl.textContent = 'Pour between ' + prof.min_in + '" and ' + prof.max_in + '" thick.';
        var update5 = function () {
          var area = parseFloat(areaInput.value) || 0;
          var thick = parseFloat(thickInput.value) || 0;
          if (thick > 0) {
            if (prof.min_in && thick < prof.min_in) { thick = prof.min_in; thickInput.value = thick; }
            if (prof.max_in && thick > prof.max_in) { thick = prof.max_in; thickInput.value = thick; }
          }
          var bags = area > 0 && thick > 0 && prof.yield_sqft_at_1_8 > 0
            ? Math.ceil(area * (thick / 0.125) * (1 + overage() / 100) / prof.yield_sqft_at_1_8) : 0;
          setCoverage(bags, prof.yield_sqft_at_1_8 ? 'about ' + prof.yield_sqft_at_1_8 + ' sq ft per bag at 1/8"' : '');
        };
        areaInput.addEventListener('input', update5);
        thickInput.addEventListener('input', update5);
        if (overageInput) overageInput.addEventListener('change', update5);
        update5();
      }
      return;
    }

    function update() {
      var area = parseFloat(areaInput.value) || 0;
      var waste = wasteInput ? parseFloat(wasteInput.value) || 0 : 0;
      if (waste < 0) { waste = 0; wasteInput.value = 0; }
      if (waste > 50) { waste = 50; wasteInput.value = 50; }
      if (area <= 0) {
        setText('[data-zenx-calc-boxes]', '0');
        setText('[data-zenx-calc-coverage-total]', '0.00');
        setText('[data-zenx-calc-underlayment]', '0');
        setText('[data-zenx-calc-yards]', '0');
        setText('[data-zenx-calc-pad]', '0');
        if (!isCfp) setText('[data-zenx-calc-total]', '$0.00');
        setQty(initialQty);
        return;
      }
      var needed = area * (1 + waste / 100);
      var orderQty;
      if (mode === 2) {
        var boxes = Math.ceil(needed / coverage);
        orderQty = boxes * coverage;
        if (orderQty < minQty) {
          boxes = Math.ceil(minQty / coverage);
          orderQty = boxes * coverage;
        }
        setText('[data-zenx-calc-boxes]', String(boxes));
        setText('[data-zenx-calc-underlayment]', String(Math.ceil(orderQty / (parseInt(document.body.getAttribute('data-zenx-underlayment-roll'), 10) || 100))));
      } else {
        orderQty = Math.max(needed, minQty);
        var yards = Math.ceil(orderQty / 9);
        setText('[data-zenx-calc-yards]', String(yards));
        setText('[data-zenx-calc-pad]', String(Math.ceil(yards / 30)));
      }
      orderQty = Math.round(orderQty * 100) / 100;
      setText('[data-zenx-calc-coverage-total]', orderQty.toFixed(2));
      if (!isCfp) setText('[data-zenx-calc-total]', money(orderQty * price));
      setQty(trimQty(orderQty));
    }

    areaInput.addEventListener('input', update);
    if (wasteInput) wasteInput.addEventListener('input', update);
  }
  function init() {
    document.querySelectorAll('[data-zenx-calculator]').forEach(function (box) {
      initBox(box, document.getElementById('zenxQty'));
    });
  }
  window.ZenxCalculator = { init: initBox };
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
