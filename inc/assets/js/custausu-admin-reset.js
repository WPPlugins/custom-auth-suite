(function () {
  'use strict';

  var cfg = window.CUSTAUSU_ADMIN_RESET || {};

  function initCasReset() {
    var btn  = document.getElementById('custausu-reset-settings-btn');
    var form = document.getElementById('custausu-reset-settings-form');

    if (!btn || !form) return;

    btn.addEventListener('click', function (ev) {
      ev.preventDefault();

      var ok = window.confirm(
        cfg.confirm_text || ''
      );

      if (!ok) return;
      form.submit();
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCasReset);
  } else {
    initCasReset();
  }
})();