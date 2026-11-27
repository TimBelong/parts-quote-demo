# Parts Quote Demo

Демонстрационный проект на Laravel 12 и Vue 3: заявка на судовые запчасти с расчётом стоимости, короткой ссылкой на черновик и приёмом оплаты через callback. Каталог и данные вымышленные.

## Что внутри

1. Форма на Vue пересчитывает стоимость на сервере (с задержкой и отменой устаревших запросов).
2. Черновик получает короткую ссылку `/q/{code}` и действует 7 дней.
3. Платёжный провайдер присылает подписанный callback, обработка идёт в очереди.
4. Открытая страница черновика сама узнаёт об оплате (опрос раз в 5 секунд).

## Запуск

Нужны Docker, Node.js 20.19+ (или 22.12+) и Composer (локально или образ `composer:2`).

```bash
cp .env.example .env
docker run --rm -v "$PWD":/app -w /app composer:2 install
docker run --rm -v "$PWD":/app -w /app php:8.4-cli php artisan key:generate
touch database/database.sqlite
npm ci
npm run build
docker compose up -d --wait
```

Приложение: http://localhost:8000

Имитация оплаты (код берётся из короткой ссылки):

```bash
docker compose exec app php artisan demo:pay КОД
```

Остановка: `docker compose down`.

## Тесты

```bash
docker compose run --rm --no-deps app php artisan test
```

## API

| Метод | Адрес | Назначение |
|---|---|---|
| GET | `/api/parts` | Каталог |
| POST | `/api/quotes/calculate` | Расчёт без сохранения |
| POST | `/api/quotes` | Создать черновик |
| GET | `/api/quotes/{code}` | Черновик по коду (404, 410) |
| POST | `/api/payments/callback` | Callback об оплате, заголовок `X-Signature` |

Подпись: HMAC-SHA256 от сырого тела запроса с секретом `PAYMENT_WEBHOOK_SECRET`.

## Решения

| Задача | Решение | Где смотреть |
|---|---|---|
| Клиент не должен влиять на цену | Принимаются только id и количество, цены из базы | `app/Services/QuoteCalculator.php` |
| Нет ошибок округления | Деньги в целых центах | миграция, `QuoteCalculator` |
| Цена в отправленной ссылке не меняется | Снимок позиций в черновике | `app/Services/QuoteService.php` |
| Поддельный callback | HMAC и `hash_equals`, пустой секрет отклоняет всё | `app/Http/Middleware/VerifyPaymentSignature.php` |
| Повторный callback | Уникальный `event_id`, отметка `processed_at` | `app/Http/Controllers/Api/PaymentCallbackController.php` |
| Параллельные воркеры | Транзакция и `lockForUpdate` | `app/Jobs/ProcessPaymentEvent.php` |
| Неверная сумма, двойная оплата | Событие сохраняется с результатом и пишется в лог | `app/Jobs/ProcessPaymentEvent.php` |

## Упрощения

- Нет пользователей и прав: ссылка работает у всех, кто её знает.
- SQLite и `artisan serve` только для локального запуска. SQLite не поддерживает блокировки строк, в проде нужен MySQL или PostgreSQL. Параллельная обработка тестами не покрыта.
- Нет интерфейса для разбора платежей с расхождениями.
- Callback не проверяет время отправки; от повторов защищает `event_id`.
