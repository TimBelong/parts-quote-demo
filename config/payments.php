<?php

return [
    // Общий с платёжным провайдером секрет для подписи callback. Пустое значение отклоняет все запросы.
    'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET'),
];
