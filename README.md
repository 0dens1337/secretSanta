# Тайный Санта

Telegram Mini App для нескольких независимых жеребьёвок: любой пользователь Telegram может вступить в открытый розыгрыш, указать своё имя и необязательное пожелание и после дедлайна увидеть только своего получателя. При регистрации имя предложено из Telegram, но его можно изменить; пока регистрация открыта, имя и пожелание можно отредактировать. Filament-панель показывает розыгрыши, участников, состояние жеребьёвки и доставки уведомлений.

## Настройка

Требуются PHP 8.3+, Composer, Node.js, доступная СУБД и публичный HTTPS-адрес для Telegram. Скопируйте `.env.example` в `.env`, задайте `APP_URL` (HTTPS), настройки базы, `APP_KEY` (`php artisan key:generate`), `QUEUE_CONNECTION=database` и секрет `TELEGRAPH_WEBHOOK_SECRET` (случайная строка, **не** сохраняйте реальный токен в репозитории). Затем:

```bash
composer install
php artisan migrate
npm install
npm run build
php artisan telegraph:new-bot
php artisan telegraph:set-webhook
php artisan make:filament-user
php artisan santa:grant-admin admin@example.com
```

Команда `telegraph:new-bot` запросит токен, созданный через @BotFather. Используйте **одного** бота для приложения; токен хранится в защищённой базе Telegraph, а не в исходниках. Перед `telegraph:set-webhook` заполните `TELEGRAPH_WEBHOOK_SECRET`; наше middleware сверяет заголовок `X-Telegram-Bot-Api-Secret-Token`, а при пустом секрете отклоняет webhook. В @BotFather настройте кнопку меню Mini App на публичный адрес `APP_URL` (`/`), отправьте боту `/start` перед участием (Telegram запрещает боту первым писать пользователю). Уведомление от бота приходит после жеребьёвки; имя и пожелание получателя доступны только внутри подписанного Mini App.

В production постоянно запускайте `php artisan schedule:work` (или cron `* * * * * php artisan schedule:run`) и `php artisan queue:work --tries=5`. Без scheduler дедлайны не закрываются автоматически, без queue не отправляются сообщения. Ошибки отправки повторяются очередью; планировщик также подбирает ожидающие уведомления. Статус `insufficient` обозначает розыгрыш с 0–1 участником: получатель не назначается. Админ создаётся отдельно от Telegram-пользователей: обычный аккаунт не имеет доступа к `/admin`, пока ему не выдана роль командой выше. Никогда не открывайте `santa:grant-admin` через HTTP.

Запуск локальных тестов: `php artisan test --compact tests/Feature/SecretSantaTest.php`.
