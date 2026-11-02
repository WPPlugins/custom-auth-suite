(function () {
  'use strict';

  var cfg = window.CUSTAUSU_ADMIN_SAVE_STATE || {};

  function serializeForm(form) {
    if (!form) return '[]';

    if (window.tinymce && typeof window.tinymce.triggerSave === 'function') {
      window.tinymce.triggerSave();
    }

    var fd = new FormData(form);
    return JSON.stringify(Array.from(fd.entries()));
  }

  // Protected Paths — compact page dropdown with removable selections.
  // The IDs remain ordinary form inputs, so the existing FormData/dirty-state
  // contract and the sanitizer's per-language _present marker stay unchanged.
  function initProtectedPathPagePickers() {
    var fields = document.querySelectorAll('.custausu-protected-paths__language');
    Array.prototype.forEach.call(fields, function (field) {
      var picker = field.querySelector('[data-role="protected-page-picker"]');
      var search = field.querySelector('[data-role="protected-page-search"]');
      var selectedWrap = field.querySelector('[data-role="protected-page-selected"]');
      if (!picker || !selectedWrap) return;
      var lang = field.getAttribute('data-lang') || '';
      var inputName = 'custausu_global_settings[protected_page_ids][' + lang + '][ids][]';
      var optionMaster = Array.prototype.slice.call(picker.options).map(function (opt) {
        return { value: opt.value, label: opt.textContent || '' };
      });
      var removeLabel = (picker.getAttribute('data-copy-label') || 'Remove');

      function chosenValues() {
        var found = Object.create(null);
        Array.prototype.forEach.call(selectedWrap.querySelectorAll('input[type="hidden"]'), function (hidden) {
          if (hidden.name === inputName) found[hidden.value] = true;
        });
        return found;
      }
      function rebuildOptions() {
        var chosen = chosenValues();
        var term = search ? search.value.toLocaleLowerCase().trim() : '';
        while (picker.firstChild) picker.removeChild(picker.firstChild);
        optionMaster.forEach(function (row) {
          if (row.value && (chosen[row.value] || (term && row.label.toLocaleLowerCase().indexOf(term) === -1))) return;
          var opt = document.createElement('option');
          opt.value = row.value;
          opt.textContent = row.label;
          picker.appendChild(opt);
        });
        picker.value = '';
      }
      function reportChange() {
        // Dispatch after updating hidden inputs, before floating state snapshot.
        field.dispatchEvent(new Event('change', { bubbles: true }));
      }
      picker.addEventListener('change', function () {
        var value = picker.value;
        if (!value || chosenValues()[value]) return;
        var label = picker.options[picker.selectedIndex]
          ? picker.options[picker.selectedIndex].textContent : value;
        var chip = document.createElement('span');
        chip.className = 'custausu-protected-paths__selected-item';
        chip.style.cssText = 'display:inline-flex;align-items:center;gap:8px;margin:0 8px 8px 0;padding:5px 8px;border:1px solid #c3c4c7;border-radius:4px;background:#f6f7f7';
        var title = document.createElement('span');
        title.className = 'custausu-protected-paths__selected-title';
        title.textContent = label;
        var remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'button-link-delete';
        remove.setAttribute('data-role', 'remove-protected-page');
        remove.setAttribute('aria-label', removeLabel + ' ' + label);
        remove.textContent = removeLabel;
        var hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = inputName;
        hidden.value = value;
        chip.appendChild(title);
        chip.appendChild(remove);
        chip.appendChild(hidden);
        // Keep deterministic form field order to restore clean state when a
        // newly-added selection is removed again (even after filtering).
        var order = optionMaster.map(function (o) { return o.value; });
        var inserted = false;
        Array.prototype.some.call(selectedWrap.querySelectorAll('.custausu-protected-paths__selected-item'), function (other) {
          var inp = other.querySelector('input[type="hidden"]');
          if (inp && order.indexOf(inp.value) > order.indexOf(value)) {
            selectedWrap.insertBefore(chip, other);
            inserted = true;
            return true;
          }
          return false;
        });
        if (!inserted) selectedWrap.appendChild(chip);
        rebuildOptions();
        reportChange();
      });
      selectedWrap.addEventListener('click', function (event) {
        var remove = event.target && event.target.closest
          ? event.target.closest('[data-role="remove-protected-page"]') : null;
        if (!remove || !selectedWrap.contains(remove)) return;
        event.preventDefault();
        var chip = remove.closest('.custausu-protected-paths__selected-item');
        if (!chip) return;
        chip.parentNode.removeChild(chip);
        rebuildOptions();
        reportChange();
      });
      if (search) search.addEventListener('input', rebuildOptions);
      rebuildOptions();
    });
  }

  // Legacy prefixes: enqueue only the explicitly clicked rule for removal.
  // The existing Options API sanitizer processes this request on Save settings;
  // browsing away does NOT change any protected-path rule in the database.
  function initProtectedLegacyPrefixRemoval() {
    var section = document.getElementById('custausu-section-protected-paths');
    if (!section) return;
    var list = section.querySelector('[data-role="protected-legacy-prefixes"]');
    var pending = section.querySelector('[data-role="protected-legacy-removal-inputs"]');
    var count = section.querySelector('[data-role="protected-legacy-count"]');
    var note = section.querySelector('[data-role="protected-legacy-pending-save"]');
    if (!list || !pending || !count) return;
    list.addEventListener('click', function (event) {
      var remove = event.target && event.target.closest
        ? event.target.closest('[data-role="remove-protected-legacy-path"]') : null;
      if (!remove || !list.contains(remove)) return;
      event.preventDefault();
      var item = remove.closest('.custausu-protected-paths__legacy-item');
      var code = item && item.querySelector('code');
      if (!code) return;
      var raw = code.textContent || '';
      if (!raw) return;
      var marker = document.createElement('input');
      marker.type = 'hidden';
      marker.name = 'custausu_global_settings[protected_paths_remove][]';
      marker.value = raw;
      pending.appendChild(marker);
      item.parentNode.removeChild(item);
      count.textContent = String(list.querySelectorAll('.custausu-protected-paths__legacy-item').length);
      if (note) note.hidden = false;
      // Reuses the existing dirty-state listener and floating Save button.
      section.dispatchEvent(new Event('change', { bubbles: true }));
    });
  }

  function initFloatingSave() {
    var floatWrap = document.getElementById('custausu-save-settings-float');
    if (!floatWrap) return;

    var floatBtn = floatWrap.querySelector('.custausu-save-settings-btn--floating');
    var realBtn = document.querySelector('form[action="options.php"] .custausu-save-settings-btn:not(.custausu-save-settings-btn--floating)');
    var form = realBtn ? realBtn.closest('form') : null;

    if (!floatBtn || !realBtn || !form) return;

    var cleanLabel = cfg.clean_label || '';
    var dirtyLabel = cfg.dirty_label || '';

    var initialState = serializeForm(form);
    var hasUserIntent = false;
    var dirtyWatchTimer = null;
    var firstSavableAnchor = null;
    var floatingSyncQueued = false;

    function setDirtyState(isDirty) {
      [realBtn, floatBtn].forEach(function (btn) {
        if (!btn) return;
        btn.classList.toggle('is-dirty', !!isDirty);
        btn.disabled = !isDirty;
        btn.textContent = isDirty ? dirtyLabel : cleanLabel;
      });
    }

    function markUserIntent() {
      if (hasUserIntent) return;
      // Retain the last settled snapshot *before* the first user edit.
      hasUserIntent = true;
    }

    function syncDirtyState() {
      var currentState = serializeForm(form);
      if (!hasUserIntent) {
        // WP editors/selectors may finish initializing after window.load.
        // Such automatic changes are the clean baseline, not user edits.
        initialState = currentState;
        setDirtyState(false);
        return;
      }
      setDirtyState(currentState !== initialState);
    }

    function findFirstSavableAnchor() {
      if (firstSavableAnchor && document.body.contains(firstSavableAnchor)) {
        return firstSavableAnchor;
      }

      firstSavableAnchor = document.getElementById('custausu-section-polylang') ||
        document.querySelector('[id*="polylang" i]') ||
        document.querySelector('.custausu-settings-page form input, .custausu-settings-page form select, .custausu-settings-page form textarea');

      return firstSavableAnchor;
    }

    function requestFloatingSaveSync() {
      if (floatingSyncQueued) return;

      floatingSyncQueued = true;

      window.requestAnimationFrame(function () {
        floatingSyncQueued = false;
        syncFloatingSave();
      });
    }

    function syncFloatingSave() {
      var realRect = realBtn.getBoundingClientRect();

      /*
       * CAS communications and privacy now contains persisted opt-ins and is
       * the first real savable settings area. Keep the existing lookup as a
       * compatibility fallback when that section is not rendered.
       */
      var communicationsSavable = document.getElementById('custausu-section-custausu-communications');
      var firstSavable = communicationsSavable || findFirstSavableAnchor();
      var firstRect = firstSavable ? firstSavable.getBoundingClientRect() : null;

      /*
       * Floating save appears only after the first real editable settings area.
       * Wizard / Doctor / Health Check stay free from the mobile floating button.
       */
      var hasReachedSavableSettings = firstRect ? firstRect.top <= window.innerHeight * 0.50 : true;

      /*
       * Hide again when the original bottom save button is visible/reachable.
       * Also keep it hidden once the user has scrolled past the settings form:
       * below the original Save settings button there are immediate-action tools
       * such as export/import/log/reset, not options.php settings to save.
       */
      var originalSaveIsVisible = realRect.top < window.innerHeight && realRect.bottom > 0;
      var hasPassedOriginalSave = realRect.bottom < 0;

      var shouldShowFloat = hasReachedSavableSettings && !originalSaveIsVisible && !hasPassedOriginalSave;
      floatWrap.classList.toggle('is-visible', shouldShowFloat);
    }

    function startDirtyWatch() {
      if (dirtyWatchTimer) return;

      dirtyWatchTimer = window.setInterval(function () {
        if (document.hidden) return;
        syncDirtyState();
      }, 700);
    }

    function stopDirtyWatch() {
      if (!dirtyWatchTimer) return;
      window.clearInterval(dirtyWatchTimer);
      dirtyWatchTimer = null;
    }

    floatBtn.addEventListener('click', function (ev) {
      ev.preventDefault();
      if (floatBtn.disabled) return;

      if (typeof form.requestSubmit === 'function') {
        form.requestSubmit();
      } else {
        realBtn.click();
      }
    });

    form.addEventListener('submit', function () {
      stopDirtyWatch();
      setDirtyState(false);
      floatWrap.classList.remove('is-visible');
    });

    // Capture actual user intent before native controls update FormData.
    // Synthetic initialization events from WP or other plugins do not dirty a form.
    form.addEventListener('pointerdown', function (ev) {
      if (!ev.isTrusted) return;
      var control = ev.target && ev.target.closest
        ? ev.target.closest('input,select,textarea,button,.wp-picker-container') : null;
      if (control) markUserIntent();
    }, true);
    form.addEventListener('keydown', function (ev) {
      if (!ev.isTrusted || ev.key === 'Tab' || ev.key === 'Shift' || ev.key === 'Control' || ev.key === 'Alt' || ev.key === 'Meta') return;
      if (ev.target && ev.target.matches && ev.target.matches('input,select,textarea,button')) markUserIntent();
    }, true);
    form.addEventListener('beforeinput', function (ev) {
      if (ev.isTrusted) markUserIntent();
    }, true);
    form.addEventListener('click', function (ev) {
      if (!ev.isTrusted || !ev.target || !ev.target.closest) return;
      if (ev.target.closest('[data-action],.custausu-insert-var,[data-role="remove-protected-page"],[data-role="remove-protected-legacy-path"]')) {
        markUserIntent();
      }
    }, true);

    document.addEventListener('input', function (ev) {
      if (!form.contains(ev.target)) return;
      if (ev.isTrusted) markUserIntent();
      syncDirtyState();
    });
    document.addEventListener('change', function (ev) {
      if (!form.contains(ev.target)) return;
      if (ev.isTrusted) markUserIntent();
      syncDirtyState();
    });

    document.addEventListener('click', function (ev) {
      var btn = ev.target && ev.target.closest
        ? ev.target.closest('.custausu-insert-var, .quicktags-toolbar input, .quicktags-toolbar button')
        : null;

      if (!btn) return;
      if (!form.contains(btn)) return;

      [0, 120, 300, 600].forEach(function (delay) {
        setTimeout(function () {
          syncDirtyState();
        }, delay);
      });
    });

    if (window.jQuery) {
      window.jQuery(document).on('change input', '.custausu-color', function () {
        syncDirtyState();
      });
    }

    document.addEventListener('tinymce-editor-init', function (e) {
      var ed = e.detail && e.detail.editor;
      if (!ed) return;

      ed.on('keydown mousedown', markUserIntent);
      ed.on('Change KeyUp SetContent Undo Redo', syncDirtyState);
    });

    window.addEventListener('scroll', requestFloatingSaveSync, { passive: true });
    window.addEventListener('resize', requestFloatingSaveSync);

    window.addEventListener('load', function () {
      if (!hasUserIntent) initialState = serializeForm(form);
      syncFloatingSave();
      syncDirtyState();
      startDirtyWatch();
    });

    syncFloatingSave();
    syncDirtyState();
    startDirtyWatch();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { initProtectedPathPagePickers(); initProtectedLegacyPrefixRemoval(); initFloatingSave(); });
  } else {
    initProtectedPathPagePickers();
    initProtectedLegacyPrefixRemoval();
    initFloatingSave();
  }
})();