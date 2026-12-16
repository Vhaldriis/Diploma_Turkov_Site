// Инлайн-редактирование: клик по [data-edit-path] → поле ввода → сохранение
(function () {
  function getCsrfToken() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
  }

  document.querySelectorAll('[data-edit-path]').forEach(function (el) {
    el.addEventListener('click', function () {
      if (el.dataset.editing) return;
      el.dataset.editing = '1';

      var multiline = el.dataset.multiline === '1';
      var current = el.textContent;
      var input = document.createElement(multiline ? 'textarea' : 'input');
      input.className = multiline ? 'edit-textarea' : 'edit-input';
      input.value = current;
      if (multiline) input.rows = Math.max(2, current.split('\n').length);

      el.replaceWith(input);
      input.focus();

      var done = false;

      function save() {
        if (done) return;
        done = true;
        var value = input.value;
        if (value === current) {
          cancel();
          return;
        }
        var csrf = getCsrfToken();
        fetch('api/content.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrf
          },
          body: JSON.stringify({ path: el.dataset.editPath, value: value })
        })
          .then(function (res) { return res.ok ? res.json() : res.json().then(function (b) { throw new Error(b.error || 'Ошибка'); }); })
          .then(function () { location.reload(); })
          .catch(function (err) {
            alert('Не удалось сохранить: ' + err.message);
            cancel();
          });
      }

      function cancel() {
        delete el.dataset.editing;
        input.replaceWith(el);
      }

      input.addEventListener('blur', save);
      input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !multiline) { e.preventDefault(); save(); }
        if (e.key === 'Escape') { done = true; cancel(); }
      });
    });
  });
})();
