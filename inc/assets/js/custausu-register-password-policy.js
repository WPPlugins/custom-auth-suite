(function () {
  'use strict';

  function start() {
    var form = document.querySelector('.register-container form');
    if (!form) return;
    var password = form.querySelector('input[name="password"]');
    var confirm = form.querySelector('input[name="password2"]');
    var username = form.querySelector('input[name="username"]');
    var email = form.querySelector('input[name="email"]');
    var output = document.getElementById('custausu-reg-password-strength');
    var bar = document.getElementById('custausu-reg-password-bar');
    var weakConfirm = form.querySelector('input[name="confirm_weak_password"]');
    if (!password || !confirm || !output) return;

    var messages = window.custausuRegisterPasswordPolicy || {};
    var minimum = Number(messages.minimum);
    if (minimum !== 8 && minimum !== 15) minimum = 8;

    function weakAcknowledgementNeeded() {
      if (!weakConfirm || !password.value) return false;
      var length = Array.from(password.value).length;
      if (length < minimum) return true;
      // Mirror a strict subset of obvious passwords rejected by CAS PHP.
      // PHP remains authoritative for all other patterns and bypasses.
      if (!/^[\x00-\x7f]*$/.test(password.value)) return false;
      var normalized = password.value.toLowerCase().replace(/[^a-z0-9]/g, '');
      return /^(?:password|passw0rd|admin|administrator|welcome|benvenuto|letmein|iloveyou|qwerty|azerty)[0-9]*$/.test(normalized)
        || /^[0-9]+$/.test(password.value);
    }
    function syncWeakConfirmation() {
      if (!weakConfirm) return;
      var needed = weakAcknowledgementNeeded();
      weakConfirm.required = needed;
      weakConfirm.setCustomValidity(needed && !weakConfirm.checked
        ? (messages.weakAckRequired || 'Confirm the use of a weak password.') : '');
    }

    function render() {
      syncWeakConfirmation();
      // The meter is an aid only. Never decide if submission is permitted in JS.
      if (!password.value) {
        output.textContent = '';
        if (bar) bar.value = 0;
        return;
      }
      var meter = window.wp && window.wp.passwordStrength;
      var feedback = window.pwsL10n || {};
      if (!meter || typeof meter.meter !== 'function') {
        output.textContent = messages.checking || 'Checking password strength…';
        return;
      }
      var hints = [];
      if (username && username.value) hints.push(username.value);
      if (email && email.value) hints.push(email.value);
      var value = meter.meter(password.value, hints, confirm.value);
      var names = {
        0: feedback.short || 'Very weak',
        1: feedback.short || 'Very weak',
        2: feedback.bad || 'Weak',
        3: feedback.good || 'Medium',
        4: feedback.strong || 'Strong',
        5: feedback.mismatch || 'Mismatch'
      };
      if (bar) bar.value = value >= 0 && value <= 4 ? value : 0;
      var label = Object.prototype.hasOwnProperty.call(names, value)
        ? names[value]
        : (messages.unknown || 'Strength not available');
      output.textContent = (messages.strengthLabel || 'Password strength') + ': ' + label;
    }
    [password, confirm, username, email].forEach(function (field) {
      if (field) field.addEventListener('input', render);
    });
    if (weakConfirm) {
      weakConfirm.addEventListener('change', syncWeakConfirmation);
      form.addEventListener('submit', function (event) {
        syncWeakConfirmation();
        if (!weakConfirm.checkValidity()) {
          event.preventDefault();
          weakConfirm.reportValidity();
        }
      });
    }
    document.addEventListener('zxcvbnLoaded', render);
    render();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
}());
