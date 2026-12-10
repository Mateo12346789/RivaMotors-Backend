<?php
// Only what differs from Laravel's default log settings: the API communication log
// (one JSON line per API request, see app/Http/Middleware/CommunicationLog.php), kept for 14 days.
return [
    'channels' => [
        'communication' => [
            'driver' => 'daily',
            'path' => storage_path('logs/communication.log'),
            'level' => 'info',
            'days' => 14,
            'formatter' => \Monolog\Formatter\JsonFormatter::class,
        ],
    ],
];
