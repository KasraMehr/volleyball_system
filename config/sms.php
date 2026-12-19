<?php

return [
    'default' => env('SMS_PROVIDER', 'sandbox'),
    'enabled' => (bool) env('SMS_ENABLED', true) && (env('APP_ENV') !== 'production' || env('SMS_PROVIDER', 'sandbox') !== 'sandbox'),
    'log_channel' => env('SMS_LOG_CHANNEL', 'stack'),
];
