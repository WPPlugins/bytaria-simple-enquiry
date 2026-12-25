/* Bytaria Simple Enquiry administration interactions. */
(function () {
  'use strict';
  document.addEventListener('DOMContentLoaded', function () {
    var button = document.getElementById('bse-copy-shortcode');
    var field = document.getElementById('bse-shortcode');
    var feedback = document.getElementById('bse-copy-feedback');
    if (button && field && feedback) {
      button.addEventListener('click', function () {
        function copied() { feedback.textContent = window.bytariaBseAdmin ? window.bytariaBseAdmin.copied : 'Copied'; }
        field.select();
        if (navigator.clipboard && window.isSecureContext) {
          navigator.clipboard.writeText(field.value).then(copied, function () {
            if (document.execCommand('copy')) copied();
          });
        } else if (document.execCommand('copy')) copied();
      });
    }
    var width = document.getElementById('bse-form-width');
    var unit = document.getElementById('bse-form-width-unit');
    if (width && unit) {
      function widthBounds(clamp) {
        width.min = unit.value === '%' ? '10' : '240';
        width.max = unit.value === '%' ? '100' : '1920';
        if (clamp && width.value !== '') {
          width.value = Math.max(Number(width.min), Math.min(Number(width.max), Number(width.value)));
        }
      }
      widthBounds(false);
      unit.addEventListener('change', function () { widthBounds(true); });
    }
    document.querySelectorAll('[data-bytaria-bse-target]').forEach(function (picker) {
      var target = document.getElementById(picker.getAttribute('data-bytaria-bse-target'));
      if (!target) return;
      picker.addEventListener('input', function () { target.value = picker.value; });
      target.addEventListener('input', function () {
        if (/^#[0-9a-f]{6}$/i.test(target.value)) picker.value = target.value;
      });
    });
  });
}());
