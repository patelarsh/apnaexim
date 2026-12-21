<?php

declare(strict_types=1);

return [
    'pdf_worker_url' => env('PDF_WORKER_URL', 'http://pdf-worker:3000'),
    'pdf_worker_token' => env('PDF_WORKER_TOKEN', ''),
    'storage_disk' => env('DOCUMENTS_STORAGE_DISK', 's3_private'),
    'share_default_hours' => 72,
];
