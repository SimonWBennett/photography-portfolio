<?php

return [
    'editorial_retention_days' => (int) env('EDITORIAL_AUDIT_RETENTION_DAYS', 90),

    'alerts' => [
        'email' => env('SECURITY_ALERT_EMAIL'),
        'denial_threshold' => (int) env('SECURITY_ALERT_DENIAL_THRESHOLD', 10),
        'denial_window_minutes' => (int) env('SECURITY_ALERT_DENIAL_WINDOW_MINUTES', 15),
        'suspension_threshold' => (int) env('SECURITY_ALERT_SUSPENSION_THRESHOLD', 3),
        'suspension_window_minutes' => (int) env('SECURITY_ALERT_SUSPENSION_WINDOW_MINUTES', 15),
        'suppression_minutes' => (int) env('SECURITY_ALERT_SUPPRESSION_MINUTES', 60),
    ],
];
