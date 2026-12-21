<?php

declare(strict_types=1);

return [
    'defaults' => [
        // Tuned conservatively for the 12 GB RAM Oracle Cloud single-server budget (~1.5 GB jobs + PDF).
        'supervisor-core' => [
            'connection' => 'redis',
            'queue' => ['critical', 'notifications', 'default'],
            'balance' => 'auto',
            'autoScalingStrategy' => 'time',
            'maxProcesses' => 4,
            'minProcesses' => 1,
            'maxTime' => 0,
            'maxJobs' => 500,
            'memory' => 192,
            'tries' => 3,
            'timeout' => 90,
            'nice' => 0,
        ],
        'supervisor-documents' => [
            'connection' => 'redis',
            'queue' => ['documents'],
            'balance' => 'simple',
            'maxProcesses' => 2,
            'minProcesses' => 1,
            'memory' => 256,
            'tries' => 3,
            'timeout' => 45,
        ],
        'supervisor-imports' => [
            'connection' => 'redis',
            'queue' => ['imports'],
            'balance' => 'simple',
            'maxProcesses' => 1,
            'minProcesses' => 1,
            'memory' => 256,
            'tries' => 2,
            'timeout' => 300,
        ],
    ],
    'environments' => [
        'production' => [
            'supervisor-core' => ['maxProcesses' => 4],
            'supervisor-documents' => ['maxProcesses' => 2],
            'supervisor-imports' => ['maxProcesses' => 1],
        ],
        'local' => [
            'supervisor-core' => ['maxProcesses' => 2],
            'supervisor-documents' => ['maxProcesses' => 1],
            'supervisor-imports' => ['maxProcesses' => 1],
        ],
    ],
];
