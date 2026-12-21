<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Global Eloquent scope enforcing tenant_id filtering alongside PostgreSQL RLS.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new class implements Scope
        {
            public function apply(Builder $builder, Model $model): void
            {
                $context = app(TenantContext::class);

                if ($context->isResolved()) {
                    $builder->where(
                        $model->qualifyColumn('tenant_id'),
                        '=',
                        $context->tenantId(),
                    );
                }
            }
        });

        static::creating(function (Model $model): void {
            $context = app(TenantContext::class);

            if ($context->isResolved() && empty($model->getAttribute('tenant_id'))) {
                $model->setAttribute('tenant_id', $context->tenantId());
            }
        });
    }
}
