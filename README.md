# tg-monitor

Умный монитор Telegram-каналов: слушает каналы, прогоняет новые объявления через
Claude под персональные фильтры пользователя и присылает совпадения в Telegram.
Веб-кабинет на Laravel + Livewire, подписки (Free/Premium) с оплатой картой/СБП
(T-Bank) и через Telegram Stars.

## Стек

- Laravel 13 + Breeze + Blade + Livewire + TailwindCSS
- Claude (Anthropic Messages API) — матчинг объявлений
- MadelineProto (userbot) — слушатель каналов
- Telegram Bot API — рассылка и Stars
- SQLite (по умолчанию), очередь `database`

## Быстрый старт

```bash
composer install
npm install && npm run build
cp .env.example .env   # если ещё нет
php artisan key:generate
php artisan migrate --seed
```

Прописать в `.env`:

```
ANTHROPIC_API_KEY=sk-ant-...          # матчинг (обязательно)
TELEGRAM_BOT_TOKEN=...                # рассылка + Stars (@BotFather)
TELEGRAM_BOT_USERNAME=...             # для deep-link привязки аккаунта
TELEGRAM_API_ID=...                   # слушатель (my.telegram.org)
TELEGRAM_API_HASH=...
TELEGRAM_LISTENER_PHONE=+7...
PAYMENTS_GATEWAY=fake                 # fake | tbank
TBANK_TERMINAL_KEY=...                # при PAYMENTS_GATEWAY=tbank
TBANK_PASSWORD=...
```

## Как гонять

```bash
# Веб-кабинет
php artisan serve
# демо-логин: demo@tg-monitor.test / password

# Очередь (матчинг + рассылка)
php artisan queue:work

# Прогнать пост через конвейер без слушателя
php artisan tg:demo-post --channel="Продажа авто МСК" \
  --text="Продам Toyota Camry 2019, 1.85 млн, Москва, без ДТП"

# Слушатель каналов (userbot). Лучше в Linux/WSL, под Supervisor:
composer require danog/madelineproto
php artisan tg:listen
```

## Архитектура конвейера

```
tg:listen (MadelineProto)
  └─ PostIngestor: дедуп → MatchPostJob
       └─ KeywordPrefilter (дешёвый отсев) → ClaudeMatcher (да/нет + причина)
            └─ MatchResult → NotifyMatchJob → TelegramNotifier → пользователю
```

## Оплаты

Слой шлюзов (`app/Services/Payments`) абстрагирован интерфейсом `PaymentGateway`:
`fake` (симулятор), `tbank` (СБП QR), `stars` (Telegram Stars). Подтверждение
активирует подписку через `SubscriptionService` (идемпотентно). Вебхуки:
`/billing/webhook/tbank` (T-Bank) и `/telegram/webhook` (бот: `/start`-привязка и
`successful_payment` для Stars).

## Тесты

```bash
php artisan test
```
