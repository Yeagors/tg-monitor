# Деплой tg-monitor в публичный доступ

## Архитектура прод-развёртывания

```
                       ┌─────────────── VPS (Ubuntu, Linux) ───────────────┐
   Интернет            │                                                    │
   (HTTPS) ──► Cloudflare Tunnel ──► nginx/php-fpm ──► Laravel (web-кабинет) │
                       │                                  ▲                  │
   Telegram ◄──────────┼── php artisan tg:listen (userbot, MadelineProto)   │
   (MTProto)           │   php artisan queue:work (матчинг + рассылка)       │
                       │                                  │                  │
   Anthropic API ◄─────┼──────────────────────────────────┘                 │
                       └────────────────────────────────────────────────────┘
```

- **Cloudflare Tunnel** даёт публичный HTTPS-домен без открытия портов и без засветки
  IP сервера. На него вешаем: web-кабинет, вебхук T-Bank, вебхук бота.
- **MadelineProto-слушатель** и **очередь** крутятся демонами под Supervisor.

## Где разворачивать

**Рекомендация: российский VPS** (Telegram/MTProto стабильно работает из РФ, а
Cloudflare Tunnel решает публичный вход). Один нюанс — **Anthropic API из РФ может
быть недоступен напрямую**. Варианты:

1. Пустить исходящие запросы к Claude через прокси/egress вне РФ и указать его в
   `ANTHROPIC_BASE_URL` (у тебя уже есть Cloudflare-инфраструктура под это).
2. Либо держать сам сервис на не-РФ VPS (EU) — тогда Claude работает напрямую, а
   Telegram-userbot всё равно работает; Cloudflare Tunnel так же даёт чистый HTTPS.

## Пошагово

### 1. Пакеты на сервере

```bash
sudo apt update
sudo apt install -y php8.3 php8.3-{cli,fpm,mbstring,xml,curl,sqlite3,bcmath,gd,intl,zip} \
                    composer nginx supervisor git
# для MadelineProto полезны: php8.3-{ffi,gmp}
```

### 2. Код и зависимости

```bash
git clone <твой-репозиторий> /var/www/tg-monitor
cd /var/www/tg-monitor
composer install --no-dev --optimize-autoloader
npm ci && npm run build
cp .env.example .env
php artisan key:generate
```

### 3. БД

Для прода лучше **MySQL/MariaDB** (одновременно пишут web + очередь + слушатель).
SQLite тоже заведётся, но при конкурентной записи будут блокировки.

```bash
# .env: DB_CONNECTION=mysql, DB_DATABASE=..., DB_USERNAME=..., DB_PASSWORD=...
php artisan migrate --force --seed
```

### 4. .env (боевые значения)

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<твой-cloudflare-домен>

ANTHROPIC_API_KEY=sk-ant-...
ANTHROPIC_BASE_URL=https://api.anthropic.com   # или прокси-egress из РФ

TELEGRAM_API_ID=...
TELEGRAM_API_HASH=...
TELEGRAM_LISTENER_PHONE=+7...
TELEGRAM_BOT_TOKEN=...
TELEGRAM_BOT_USERNAME=...

PAYMENTS_GATEWAY=tbank
TBANK_TERMINAL_KEY=...
TBANK_PASSWORD=...
TBANK_API_URL=https://securepay.tinkoff.ru/v2/

QUEUE_CONNECTION=database   # или redis
```

### 5. Cloudflare Tunnel

```bash
# домен уже проксируется на локальный http://127.0.0.1:8080 (nginx/php-fpm)
cloudflared tunnel run <твой-туннель>
```

Публичный URL туннеля — это `APP_URL`. На него завязаны:
- web-кабинет: `https://<домен>/`
- вебхук T-Bank: `https://<домен>/billing/webhook/tbank`
- вебхук бота: `https://<домен>/telegram/webhook`

### 6. Первый логин userbot (интерактивно, один раз)

```bash
php artisan tg:listen
# ввести код из Telegram; сессия сохранится в storage/app/telegram/
```

После этого слушателя переводим под Supervisor.

### 7. Supervisor (демоны)

`/etc/supervisor/conf.d/tg-monitor.conf`:

```ini
[program:tg-monitor-queue]
command=php /var/www/tg-monitor/artisan queue:work --sleep=1 --tries=3 --max-time=3600
autostart=true
autorestart=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/tg-monitor/storage/logs/queue.log

[program:tg-monitor-listener]
command=php /var/www/tg-monitor/artisan tg:listen
autostart=true
autorestart=true
user=www-data
numprocs=1
startsecs=10
redirect_stderr=true
stdout_logfile=/var/www/tg-monitor/storage/logs/listener.log
```

```bash
sudo supervisorctl reread && sudo supervisorctl update && sudo supervisorctl start all
```

### 8. Регистрация вебхука бота

```bash
curl "https://api.telegram.org/bot<BOT_TOKEN>/setWebhook?url=https://<домен>/telegram/webhook"
```

### 9. Аккаунт-слушатель вступает в каналы

Userbot должен состоять в каналах, которые слушает. Вступить в каналы из сидера
(`CarResaleChannelsSeeder`), затем сверить/проставить их `@username` и включить
`is_active`. `tg_id` резолвится автоматически при вступлении.

## Чеклист «взлетело»

- [ ] `https://<домен>/login` открывается
- [ ] вебхук бота установлен (`getWebhookInfo` без ошибок)
- [ ] `tg:demo-post` даёт матч с реальным ключом Claude
- [ ] тестовая оплата (fake) активирует подписку; на бою — `PAYMENTS_GATEWAY=tbank`
- [ ] слушатель в Supervisor в статусе RUNNING, ловит посты
