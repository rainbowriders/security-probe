<?php

return [
    // Both are given per solution on the scanner's solution page.
    'url' => env('SECURITY_PROBE_URL'),
    'token' => env('SECURITY_PROBE_TOKEN'),

    // Daily send time (server time). Empty spreads projects over 03:00–04:59 based on the token.
    'time' => env('SECURITY_PROBE_TIME'),
];
