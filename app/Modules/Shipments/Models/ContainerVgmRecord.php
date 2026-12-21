<?php

declare(strict_types=1);

namespace App\Modules\Shipments\Models;

use App\Modules\Shared\Traits\TenantScopeTrait;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

/**
 * ContainerVgmRecord model representing Verified Gross Mass preparation.
 *
 * SOLAS VGM (Verified Gross Mass) compliance - required before container stuffing.
 * Records the VGM method used, weight, and authorization.
 *
 * @property uuid $id
 * @property uuid $tenant_id
 * @property uuid $container_id
 * @property varchar $vgm_method (weighed, summed)
 * @property numeric $vgm_weight_kg
 * @property varchar $recorded_by
 * @property date $recorded_on
 * @property Timestamps $created_at / $updated_at
 */
class ContainerVgmRecord extends Model
{
    use TenantScopeTrait;
    use HasUuids;

    protected $table = 'container_vgm_records';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'uuid';

    protected $fillable = [
        'tenant_id',
        'container_id',
        'vgm_method', // 'weighed' or 'summed'
        'vgm_weight_kg',
        'recorded_by',
        'recorded_on',
    ];

    protected $casts = [
        'tenant_id' => 'uuid',
        'container_id' => 'uuid',
        'vgm_method' => 'string',
        'vgm_weight_kg' => 'decimal:4',
        'recorded_on' => 'date',
    ];

    /** @belongsTo Container */
    public function container(): BelongsTo
    {
        return $this->belongsTo(Container::class, 'container_id', 'id');
    }

    /** Get VGM method display */
    public function getVgmMethodDisplay(): string
    {
        $methods = [
            'weighed' => 'Weighed (SOLAS method - entire container weighed)',
            'summed' => 'Summed (Calculated from weight of contents + tare)',
        ];

        return $methods[$this->vgm_method] ?? $this->vgm_method;
    }

    /** Validate VGM method is valid */
    public function isValidVgmMethod(): bool
    {
        return in_array($this->vgm_method, ['weighed', 'summed'], true);
    }

    /** Get VGM status display */
    public function getVgmStatusDisplay(): string
    {
        $statuses = [
            'pending' => 'VGM Not Recorded',
            'recorded' => 'VGM Recorded',
            'verified' => 'VGM Verified',
        ];

        return $statuses[$this->vgm_method ?? 'pending'] ?? 'Unknown';
    }

    /** Validate required fields */
    public function validateRequiredFields(): array
    {
        $errors = [];

        if (empty($this->vgm_method)) {
            $errors['vgm_method'] = 'VGM method is required';
        } elseif (! $this->isValidVgmMethod()) {
            $errors['vgm_method'] = 'Invalid VGM method';
        }

        if (empty($this->vgm_weight_kg) || $this->vgm_weight_kg <= 0) {
            $errors['vgm_weight_kg'] = 'VGM weight must be greater than zero';
        }

        if (empty($this->recorded_by)) {
            $errors['recorded_by'] = 'Recorded by is required';
        }

        if (empty($this->recorded_on)) {
            $errors['recorded_on'] = 'Recorded on date is required';
        }

        return $errors;
    }
}
