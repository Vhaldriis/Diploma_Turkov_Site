// Управление карточками в режиме редактирования: добавление, удаление, перемещение
(function () {
  const API = '/api/cards.php';

  // Конфигурация селекторов для каждого типа списка
  const LIST_CONFIG = {
    services: {
      container: '.services-grid',
      card: '.service-card',
      addBtnLabel: '+ Добавить услугу',
    },
    projects: {
      container: '.projects-grid',
      card: '.project-card',
      addBtnLabel: '+ Добавить проект',
    },
    tech: {
      container: '.tech-grid',
      card: '.tech-card',
      addBtnLabel: '+ Добавить технологию',
    },
    stats: {
      container: '.stats',
      card: '.stat-card',
      addBtnLabel: '+ Добавить показатель',
    },
  };

  function getCsrfToken() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
  }

  function apiCall(action, list, extra = {}) {
    var csrf = getCsrfToken();
    return fetch(API, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': csrf
      },
      credentials: 'same-origin',
      body: JSON.stringify({ action, list, ...extra }),
    }).then(function (res) {
      return res.json().then(function (data) {
        if (!res.ok) {
          throw new Error(data.error || 'Ошибка ' + res.status);
        }
        return data;
      });
    });
  }

  function createCardControls(card, list, index) {
    const controls = document.createElement('div');
    controls.className = 'card-controls';
    controls.innerHTML = `
      <button type="button" class="card-btn card-btn-up" title="Вверх" data-action="up">↑</button>
      <button type="button" class="card-btn card-btn-down" title="Вниз" data-action="down">↓</button>
      <button type="button" class="card-btn card-btn-delete" title="Удалить" data-action="delete">✕</button>
    `;
    controls.dataset.list = list;
    controls.dataset.index = index;

    controls.addEventListener('click', function (e) {
      const btn = e.target.closest('.card-btn');
      if (!btn) return;
      const action = btn.dataset.action;
      handleCardAction(list, index, action);
    });

    return controls;
  }

  function handleCardAction(list, index, action) {
    if (action === 'delete') {
      if (!confirm('Удалить эту карточку?')) return;
      apiCall('remove', list, { index })
        .then(function () { location.reload(); })
        .catch(function (err) { alert('Ошибка: ' + err.message); });
    } else if (action === 'up' || action === 'down') {
      apiCall('move', list, { index, direction: action })
        .then(function () { location.reload(); })
        .catch(function (err) { alert('Ошибка: ' + err.message); });
    }
  }

  function addCardControlsToList(list) {
    const config = LIST_CONFIG[list];
    if (!config) return;

    const container = document.querySelector(config.container);
    if (!container) return;

    const cards = container.querySelectorAll(config.card);
    cards.forEach(function (card, i) {
      // Делаем карточку relative для позиционирования кнопок
      card.style.position = 'relative';
      const controls = createCardControls(card, list, i);
      card.appendChild(controls);
    });

    // Кнопка добавления после списка
    const addBtn = document.createElement('button');
    addBtn.type = 'button';
    addBtn.className = 'card-add-btn btn btn-ghost btn-small';
    addBtn.textContent = config.addBtnLabel;
    addBtn.addEventListener('click', function () {
      apiCall('append', list)
        .then(function () { location.reload(); })
        .catch(function (err) { alert('Ошибка: ' + err.message); });
    });
    container.parentNode.insertBefore(addBtn, container.nextSibling);
  }

  // Инициализация для всех списков на странице
  Object.keys(LIST_CONFIG).forEach(addCardControlsToList);
})();