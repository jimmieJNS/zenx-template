/* JNS box-step quantity (2026-12-10): mode-2 flooring sells by the whole
   box. Product page qty already carries step=coverage and the calculator
   sets boxes*coverage; cart qty carries data-box-step. This script:
   - snaps typed quantities UP to whole boxes on change (product, quick
     view, cart), respecting the order minimum;
   - reverse-syncs the flooring calculator readouts (boxes / coverage)
     when the quantity is edited by hand.
   Server-side enforcement: auto.jns_box_step.php observer. */
(function () {
  'use strict';
  function stepFor(input) {
    if (!input) return 0;
    var step = parseFloat(input.getAttribute('data-box-step'));
    if (step > 1) return step;
    // Product / quick-view qty: native step is the box coverage.
    if (input.id === 'jnsQty' || input.classList.contains('jns-qv-qty')) {
      step = parseFloat(input.getAttribute('step'));
      if (step > 1) return step;
    }
    return 0;
  }
  function minFor(input, step) {
    var min = parseFloat(input.getAttribute('data-box-min'));
    if (!(min > 0)) min = parseFloat(input.getAttribute('min'));
    return min > 0 ? min : step;
  }
  function fmt(v) { return String(Math.round(v * 100) / 100); }
  function snap(input) {
    var step = stepFor(input);
    if (!step) return;
    var qty = parseFloat(input.value);
    if (!(qty > 0)) return; // let core validation handle empty/zero (cart delete)
    var boxes = Math.max(1, Math.ceil(qty / step - 1e-9));
    boxes = Math.max(boxes, Math.ceil(minFor(input, step) / step - 1e-9));
    var snapped = Math.round(boxes * step * 100) / 100;
    if (Math.abs(snapped - qty) > 0.001) {
      input.value = fmt(snapped);
      input.dispatchEvent(new Event('input', { bubbles: true }));
    }
    syncCalculator(input, boxes, snapped);
  }
  function syncCalculator(input, boxes, total) {
    var form = input.closest('form');
    var scope = form || document;
    var calc = scope.querySelector('[data-jns-calculator][data-calc-mode="2"]');
    if (!calc) return;
    var boxesEl = calc.querySelector('[data-jns-calc-boxes]');
    if (boxesEl) boxesEl.textContent = String(boxes);
    calc.querySelectorAll('[data-jns-calc-coverage-total]').forEach(function (el) {
      el.textContent = total.toFixed(2);
    });
    var under = calc.querySelector('[data-jns-calc-underlayment]');
    if (under) under.textContent = String(Math.ceil(total / 100));
  }
  document.addEventListener('change', function (e) {
    var input = e.target;
    if (input && input.matches && input.matches('input[name="cart_quantity"], input[name="cart_quantity[]"]')) {
      snap(input);
    }
  });
})();
