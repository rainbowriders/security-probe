<?php

return [
    // Both are given per solution on the scanner's solution page.
    'url' => env('SECURITY_PROBE_URL'),
    'token' => env('SECURITY_PROBE_TOKEN'),

    // Daily send time (server time). Empty spreads projects over 03:00–04:59 based on the token.
    'time' => env('SECURITY_PROBE_TIME'),

    // Count ERROR lines of the last 24 hours in storage/logs, so the scanner notices when an
    // update broke something. log_messages=false sends only the count, no message text.
    'logs' => env('SECURITY_PROBE_LOGS', true),
    'log_messages' => env('SECURITY_PROBE_LOG_MESSAGES', true),
];
