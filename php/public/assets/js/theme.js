// Переключатель темы оформления (светлая / тёмная).
// - При первом визите тема берётся из prefers-color-scheme.
// - Выбор пользователя сохраняется в localStorage (ключ 'theme').
// - Без сохранённого выбора следует за сменой системной темы.
// - data-theme на <html> устанавливается инлайн-скриптом в <head> —
//   этот скрипт только синхронизирует иконку и обрабатывает клик.
(function () {
  var STORAGE_KEY = 'theme';
  var html = document.documentElement;
  var toggles = [].slice.call(document.querySelectorAll('[data-theme-toggle]'));

  function getSystemTheme() {
    return window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
  }

  function readStoredTheme() {
    try {
      var stored = localStorage.getItem(STORAGE_KEY);
    } catch (e) {
      return null;
    }
    return stored === 'light' || stored === 'dark' ? stored : null;
  }

  function applyTheme(theme) {
    html.setAttribute('data-theme', theme);
    toggles.forEach(function (button) {
      button.setAttribute('aria-checked', theme === 'light');
    });
  }

  function init() {
    var stored = readStoredTheme();
    if (stored) {
      applyTheme(stored);
    } else {
      var media = window.matchMedia('(prefers-color-scheme: light)');
      applyTheme(getSystemTheme());
      media.addEventListener('change', function (event) {
        if (!readStoredTheme()) {
          applyTheme(event.matches ? 'light' : 'dark');
        }
      });
    }
  }

  function toggleTheme() {
    var current = html.getAttribute('data-theme') || getSystemTheme();
    var next = current === 'light' ? 'dark' : 'light';
    try {
      localStorage.setItem(STORAGE_KEY, next);
    } catch (e) {
      // localStorage недоступен — тема будет только в текущей сессии
    }
    applyTheme(next);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }

  toggles.forEach(function (button) {
    button.addEventListener('click', toggleTheme);
  });
})();
