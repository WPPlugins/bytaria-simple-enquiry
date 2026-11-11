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
    document.querySelectorAll('[data-bytaria-bse-target]').forEach(function (picker) {
      picker.addEventListener('input', function () {
        var target = document.getElementById(picker.getAttribute('data-bytaria-bse-target'));
        if (target) target.value = picker.value;
      });
    });
  });
}());
