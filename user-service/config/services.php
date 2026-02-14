<?php

return [
    'loyalty_service' => [
        'url' => env('SERVICES_LOYALTY_SERVICE_URL', 'http://localhost:8003'),
    ],
    'notification_service' => [
        'url' => env('SERVICES_NOTIFICATION_SERVICE_URL', 'http://localhost:8004'),
    ],
    'analytics_service' => [
        'url' => env('SERVICES_ANALYTICS_SERVICE_URL', 'http://localhost:8005'),
    ],
];