(function () {
  'use strict';

  var ROOT = '#custausu-section-auth-customizer';
  var ROW = '.custausu-auth-color-row';
  var PANEL = '.custausu-auth-alpha-control';

  function refreshPreview(panel) {
    if (!panel) return;
    var row = panel.closest(ROW);
    var picker = row && row.querySelector('.custausu-color');
    var fill = panel.querySelector('.custausu-auth-alpha-preview-fill');
    var range = panel.querySelector('input[type="range"]');
    if (!picker || !fill || !range) return;
    var color = String(picker.value || picker.getAttribute('data-default-color') || '').trim();
    if (/^#[0-9a-fA-F]{3}$/.test(color)) {
      color = '#' + color[1] + color[1] + color[2] + color[2] + color[3] + color[3];
    }
    if (!/^#[0-9a-fA-F]{6}$/.test(color)) color = '#ffffff';
    var h = color.slice(1);
    var opacity = Math.max(0, Math.min(100, Number(range.value) || 0)) / 100;
    fill.style.backgroundColor = 'rgba(' + parseInt(h.slice(0, 2), 16) + ',' +
      parseInt(h.slice(2, 4), 16) + ',' + parseInt(h.slice(4, 6), 16) + ',' + opacity + ')';
  }

  function refreshOutput(input) {
    if (!input || !input.matches || !input.matches(PANEL + ' input[type="range"]')) return;
    var panel = input.closest(PANEL);
    if (!panel) return;
    var output = panel.querySelector('output');
    if (output) output.textContent = String(input.value) + '%';
    refreshPreview(panel);

    // Mirror only actual user changes into the stationary serialized field.
    // No value/name-bearing element is ever moved inside the form.
    var row = panel.closest(ROW);
    var saved = row ? row.querySelector('.custausu-auth-alpha-value') : null;
    if (saved && saved.value !== input.value) {
      saved.value = input.value;
      saved.dispatchEvent(new Event('input', { bubbles: true }));
      saved.dispatchEvent(new Event('change', { bubbles: true }));
    }
  }

  // wpColorPicker creates .wp-picker-holder within .wp-picker-container.
  // Mount the CAS alpha control AFTER Iris, within the public WordPress holder.
  // Moving the input never changes its name, value, or enclosing settings form.
  function attachToWordPressPicker(row) {
    if (!row) return false;
    var input = row.querySelector('.custausu-color');
    var panel = row.querySelector(PANEL);
    if (!input || !panel) return false;
    var picker = input.closest('.wp-picker-container');
    var holder = picker ? picker.querySelector('.wp-picker-holder') : null;
    if (!holder) {
      refreshPreview(panel);
      return false;
    }
    if (panel.parentElement !== holder) holder.appendChild(panel);
    panel.classList.add('custausu-auth-alpha-control--embedded');
    refreshPreview(panel);
    return true;
  }

  function mountAll() {
    var root = document.querySelector(ROOT);
    if (!root) return;
    root.querySelectorAll(ROW).forEach(attachToWordPressPicker);
  }

  document.addEventListener('input', function (event) {
    refreshOutput(event.target);
    if (event.target.matches && event.target.matches('.custausu-auth-color')) {
      var row = event.target.closest(ROW);
      if (row) refreshPreview(row.querySelector(PANEL));
    }
  });
  document.addEventListener('change', function (event) {
    if (event.target.matches && event.target.matches('.custausu-auth-color')) {
      var row = event.target.closest(ROW);
      if (row) refreshPreview(row.querySelector(PANEL));
    }
  });

  // WordPress initializes its color picker on load. This callback is queued
  // after its initialization listeners, without polling or modifying Iris.
  window.addEventListener('load', function () {
    window.setTimeout(mountAll, 0);
  });

  // Fallback for a color picker initialized after the normal page load.
  document.addEventListener('click', function (event) {
    var target = event.target;
    var root = document.querySelector(ROOT);
    if (!root || !target || !target.closest || !root.contains(target)) return;
    if (target.closest('.wp-color-result, .wp-picker-container')) {
      window.setTimeout(mountAll, 0);
    }
  });
})();
