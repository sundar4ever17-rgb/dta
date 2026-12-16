<?php

return [
    'enabled' => env('NAVIGATOR_ENABLED', true),
    'idempotency_ttl' => 7 * 24 * 60 * 60,
];
