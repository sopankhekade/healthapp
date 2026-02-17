<?php

return [
    'length' => (int) env('OTP_LENGTH', 6),
    'expiry_minutes' => (int) env('OTP_EXPIRY_MINUTES', 10),
    'max_attempts' => (int) env('OTP_MAX_VERIFY_ATTEMPTS', 5),
    'rate_limit_per_minute' => (int) env('OTP_RATE_LIMIT_PER_MINUTE', 3),
    'throttle_decay_minutes' => (int) env('OTP_THROTTLE_DECAY_MINUTES', 15),
];
