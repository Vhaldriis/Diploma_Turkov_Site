# Развёртывание сайта (инструкция)

Два сценария: локальный запуск на Windows и production на Linux-сервере.

## Требования к окружению

- PHP 8.1+ (в коде используются `str_starts_with`, `never` — требует 8.1, — `JSON_THROW_ON_ERROR`, `random_bytes`)
- Расширения PHP: `session`, `json`; `php/php.ini` подключает `curl` и `openssl`
- Для production: Apache с `mod_php`/PHP-FPM или Nginx + PHP-FPM
- ОС: Windows, Linux или macOS — код платформонезависим (пути через `__DIR__` и `/`, нормализация слэшей)

## Сценарий A. Локальный запуск (встроенный сервер PHP)

### Windows — `start-php.bat`

1. Установите PHP 8.1 и добавьте `php.exe` в `PATH`. Или укажите полный путь к `php.exe` в `start-php.bat` (в шаблоне уже есть путь к пакету из winget).
2. Запустите `start-php.bat`.
   - Скрипт проверяет, свободен ли порт 8080, и поднимает встроенный сервер:
     `php -S localhost:8080 -t php/public -c php/php.ini`
   - Логи сервера пишутся в `logs/php-server.log`.
3. Откройте http://localhost:8080/
4. Админка: http://localhost:8080/admin/
   - Логин: `admin`
   - Пароль: смотрите в консоли при первом запуске (строки `=== ИНИЦИАЛИЗАЦИЯ АДМИНА ===`) или задайте заранее переменной окружения `ADMIN_DEFAULT_PASSWORD`.
5. Остановка: закройте окно скрипта или выполните `taskkill /F /IM php.exe`.

> Если порт 8080 занят — сервер не запустится, скрипт выведет предупреждение. Смените порт в `start-php.bat` (`set "PORT=..."`) или освободите порт.

### Linux / macOS — `start-php.sh`

1. Установите PHP 8.1 и добавьте `php` в `PATH` (например, `sudo apt install php8.1 php8.1-fpm php8.1-json php8.1-session php8.1-curl php8.1-openssl` на Debian/Ubuntu).
2. Сделайте скрипт исполняемым (достаточно один раз):

   ```bash
   chmod +x start-php.sh
   ```

3. Запустите `./start-php.sh`.
   - Скрипт проверит наличие PHP и свободный порт 8080, создаст `logs/` при необходимости и поднимет сервер:
     `php -S 127.0.0.1:8080 -t php/public -c php/php.ini`
   - Логи сервера пишутся в `logs/php-server.log`.
4. Откройте http://127.0.0.1:8080/
5. Админка: http://127.0.0.1:8080/admin/ (пароль — как в пункте 4 для Windows).
6. Остановка: `Ctrl+C` в окне скрипта или `kill <PID>` (PID выводится при запуске), либо `pkill -f 'php -S 127.0.0.1:8080'`.

> Если порт 8080 занят — скрипт выведет предупреждение и завершится. Смените `PORT` в `start-php.sh` или освободите порт.

### Ручной запуск (любая ОС)

```bash
php -S 127.0.0.1:8080 -t php/public -c php/php.ini
```

Запускайте из корня проекта; директорию `logs/` создайте заранее, если пишете вывод сервера в файл (`> logs/php-server.log 2>&1 &`).

## Сценарий B. Production на Linux-сервере

### 1. Установка PHP

Пример для Debian/Ubuntu:

```bash
sudo apt update
sudo apt install php8.x php8.x-fpm php8.x-json php8.x-session php8.x-curl php8.x-openssl
```

Для Nginx+PHP-FPM нужен `php-fpm`; для Apache с `mod_php` — `libapache2-mod-php8.x`.

### 2. Копирование файлов

Скопируйте содержимое репозитория на сервер, например в `/var/www/site`:

```
/var/www/site/
├── php/          # приложение
├── data/         # копия контента в корне (не используется сервером)
├── start-php.bat # не нужен на Linux
└── ...
```

### 3. Document root

Укажите веб-серверу `php/public` как корень сайта (document root). Только эта директория должна быть доступна из интернета.

### 4. Права на `php/data/` (важно)

Директория `php/data/` лежит **вне** document root (`php/public`), поэтому прямые HTTP-запросы к `content.json`, `admins.json` и `throttle/` невозможны при правильной конфигурации веб-сервера. Файлы `.htaccess` (`Require all denied`) в `php/data` и `php/src` добавляют защиту для Apache, но полагаться только на них не стоит — document root должен указывать на `php/public`.

PHP-процессу (пользователь `www-data`) нужен **доступ на запись** в `php/data/`:

```bash
sudo chown -R www-data:www-data /var/www/site/php/data
sudo chmod 750 /var/www/site/php/data
sudo chmod 640 /var/www/site/php/data/content.json \
              /var/www/site/php/data/admins.json
```

Директория `php/data/throttle/` создаётся автоматически при первом неудачном входе; права на неё — `700` (владелец — пользователь веб-сервера):

```bash
sudo chmod 700 /var/www/site/php/data/throttle
```

> **SELinux (RHEL/CentOS и аналоги):** если SELinux в режиме enforcing, веб-серверу нужен контекст для записи в `php/data/`:
> `sudo chcon -Rt httpd_sys_rw_content_t /var/www/site/php/data` (или соответствующее правило для вашего 정책). Без этого PHP не сможет записывать `content.json`, `admins.json` и файлы в `throttle/`, даже при верных `chown`/`chmod`.

На Linux файловая система регистрозависима: имена файлов и путей в `include`/`require` должны совпадать по регистру точно (например, `php/src/bootstrap.php`, а не `Bootstrap.php`). Не переименовывайте файлы после развёртывания.

### 5. Первый запуск и пароль администратора

При первом запросе, когда `php/data/admins.json` отсутствует, создаётся администратор `admin`:

- задайте пароль заранее переменной окружения `ADMIN_DEFAULT_PASSWORD` (передавайте через окружение PHP-FPM/Apache или системный сервис);
- если переменная не задана — сгенерируется случайный пароль и запишется в лог PHP-сервера (строки `=== ИНИЦИАЛИЗАЦИЯ АДМИНА ===`).

После первого входа обязательно смените пароль в разделе админки «Администраторы».

### 6. HTTPS и прокси

- При HTTPS куки сессии становятся `Secure` автоматически (`is_https()` проверяет `HTTPS` и `X-Forwarded-Proto`).
- Если за сервером стоит Nginx или Cloudflare, укажите доверенные прокси в переменной `TRUSTED_PROXY` (список IP/CIDR через запятую, например `10.0.0.0/8,172.16.0.0/12`). Иначе `client_ip()` будет вернуть IP прокси, а throttle и определение HTTPS — работать некорректно.

Пример проброса в Nginx:

```nginx
proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
proxy_set_header X-Forwarded-Proto $scheme;
```

### 7. Примеры конфигов

#### Nginx + PHP-FPM

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name example.com;
    root /var/www/site/php/public;
    index index.php;

    # Доступ к рабочим данным из веба запрещён (вне document root, но на всякий случай)
    location ~ /(php/data|php/src) {
        deny all;
    }

    location / {
        try_files $uri $uri/ =404;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.x-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

#### Apache

```apache
<VirtualHost *:80>
    ServerName example.com
    DocumentRoot /var/www/site/php/public

    <Directory /var/www/site/php/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    # .htaccess в php/data и php/src уже содержит Require all denied
</VirtualHost>
```

Активируйте модули (`a2enmod rewrite proxy_fcgi setenvif` при использовании PHP-FPM) и перезагрузите веб-сервер.

## Checklist после установки

- [ ] Сайт открывается по адресу сайта (document root = `php/public`)
- [ ] `https://example.com/php/data/content.json` возвращает 403/404 (рабочие данные недоступны из веба)
- [ ] Вход в админку `/admin/` под `admin` с паролем из лога или `ADMIN_DEFAULT_PASSWORD`
- [ ] После входа пароль изменён в разделе «Администраторы»
- [ ] Запрос к `api/content.php` без режима редактирования возвращает 401 (`Нет доступа`); 403 (`Недействительный CSRF-токен`) — только при активном режиме редактирования с отсутствующим или неверным токеном
- [ ] Несколько неудачных попыток входа приводят к блокировке на 10 минут (throttle)
- [ ] За `TRUSTED_PROXY` (если за прокси) — IP клиента определяется корректно

## Обновление

1. Замените файлы приложения (`php/`, корневые файлы) новыми версиями.
2. **Не трогайте** `php/data/` — там находятся `content.json`, `admins.json` и `throttle/` с рабочими данными.
3. При необходимости примените новые переменные окружения (`ADMIN_DEFAULT_PASSWORD`, `TRUSTED_PROXY`) и перезапустите PHP/веб-сервер.

## Устранение неполадок

| Проблема | probable причина и действие |
|---|---|
| Нет прав на запись в `php/data/` | Выдайте пользователю веб-сервера (`www-data`) владение/права на запись в `php/data/` |
| 403 на запросах к API | Отсутствует или неверный CSRF-токен (`X-CSRF-Token` или поле `csrf`); проверьте, что вы вошли в режим редактирования |
| Пароль админа не виден | Посмотрите лог PHP (`logs/php-server.log` при `start-php.bat`; иначе error log PHP-FPM/веб-сервера), строки `=== ИНИЦИАЛИЗАЦИЯ АДМИНА ===`. Если задан `ADMIN_DEFAULT_PASSWORD`, пароль не генерируется |
| Порт 8080 занят (Windows) | Скрипт не запустит сервер — смените порт в `start-php.bat` или завершите занятый процесс (`taskkill /F /IM php.exe`) |
| Не определяется IP клиента за прокси | Укажите `TRUSTED_PROXY` со списком доверенных прокси и передавайте `X-Forwarded-For` / `X-Forwarded-Proto` |
