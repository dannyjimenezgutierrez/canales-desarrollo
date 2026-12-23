<?php

return [
    'mail_host' => env('EXCHANGE_RATE_MAIL_HOST'),
    'mail_port' => env('EXCHANGE_RATE_MAIL_PORT', 587),
    'mail_encryption' => env('EXCHANGE_RATE_MAIL_ENCRYPTION', 'tls'),
    'mail_username' => env('EXCHANGE_RATE_MAIL_USERNAME'),
    'mail_password' => env('EXCHANGE_RATE_MAIL_PASSWORD'),
    'mail_from_address' => env('EXCHANGE_RATE_MAIL_FROM'),
    'mail_from_name' => env(
        'EXCHANGE_RATE_MAIL_FROM_NAME',
        'Compass Bank & Trust Corporation'
    ),
    'mail_to' => env('EXCHANGE_RATE_MAIL_TO'),
];
