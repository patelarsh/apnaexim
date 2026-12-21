<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class, static fn () => new TenantContext);
    }

    public function boot(): void
    {
        // Strict Eloquent checks in local/testing to catch N+1 and mass-assignment bugs early.
        if (! $this->app->isProduction()) {
            Model::shouldBeStrict();
        }
    }
}
