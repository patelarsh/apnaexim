<?php

declare(strict_types=1);

return [
    'driver' => env('HASH_DRIVER', 'argon2id'),
    'argon' => [
        'memory' => (int) env('ARGON2_MEMORY', 65536),
        'threads' => (int) env('ARGON2_THREADS', 1),
        'time' => (int) env('ARGON2_TIME', 4),
        'verify' => true,
    ],
];
