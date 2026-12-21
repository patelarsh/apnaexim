<?php

declare(strict_types=1);

namespace App\Modules\Documents\Jobs;

use App\Modules\Documents\Services\DocumentEngineService;
use App\Support\TenantAwareJob;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

final class GenerateDocumentPdfJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 90];

    public function __construct(
        public readonly string $tenantId,
        public readonly string $sourceType,
        public readonly string $sourceId,
        public readonly string $templateCode,
        public readonly ?string $actorId = null,
    ) {
        $this->onQueue('documents');
    }

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [new TenantAwareJob($this->tenantId, $this->actorId)];
    }

    public function handle(DocumentEngineService $engine): void
    {
        $engine->generateAndStore($this->tenantId, $this->sourceType, $this->sourceId, $this->templateCode, $this->actorId);
    }
}
