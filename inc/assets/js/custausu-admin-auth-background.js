(function () {
  'use strict';

  function fireChange(input) {
    if (!input) return;
    input.dispatchEvent(new Event('input', { bubbles: true }));
    input.dispatchEvent(new Event('change', { bubbles: true }));
  }

  function updateImage(input, id, url) {
    input.value = id ? String(id) : '0';
    var row = input.closest('.custausu-auth-bg-image');
    var img = row && row.querySelector('.custausu-auth-bg-thumb');
    if (img) {
      if (id && url) {
        img.src = url;
        img.style.display = 'block';
      } else {
        img.removeAttribute('src');
        img.style.display = 'none';
      }
    }
    var route = row && row.closest('.custausu-auth-bg-route');
    if (route) {
      route.classList.toggle('custausu-auth-bg-route--empty', !id);
      var details = route.querySelector('.custausu-auth-bg-route-display');
      if (details) {
        if (id) details.open = true;
        else details.open = false;
      }
    }
    fireChange(input);
  }

  function selectImage(input) {
    var labels = window.CUSTAUSU_AUTH_BACKGROUND || {};
    if (!window.wp || !window.wp.media) {
      window.alert(labels.media_unavailable || '');
      return;
    }
    var frame = window.wp.media({
      title: labels.select_image || '',
      button: { text: labels.select_image || '' },
      library: { type: 'image' },
      multiple: false
    });
    frame.on('select', function () {
      var item = frame.state().get('selection').first();
      var data = item && item.toJSON ? item.toJSON() : null;
      if (!data || !data.id || !data.url) return;
      updateImage(input, data.id, data.url);
    });
    frame.open();
  }

  document.addEventListener('click', function (event) {
    var button = event.target.closest && event.target.closest('[data-action]');
    var section = document.getElementById('custausu-auth-bg-section');
    if (!button || !section || !section.contains(button)) return;
    event.preventDefault();

    var action = button.getAttribute('data-action');
    var target = button.getAttribute('data-target');
    var input = target ? document.getElementById(target) : null;
    if (!input) return;

    if (action === 'choose') selectImage(input);
    if (action === 'clear') updateImage(input, 0, '');
  });
})();
