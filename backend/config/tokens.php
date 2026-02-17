<?php

return [
    'access_expiry_minutes' => (int) env('ACCESS_TOKEN_EXPIRY_MINUTES', 60),
    'refresh_expiry_days' => (int) env('REFRESH_TOKEN_EXPIRY_DAYS', 14),
    'access_token_name' => 'access',
    'refresh_token_name' => 'refresh',
];
