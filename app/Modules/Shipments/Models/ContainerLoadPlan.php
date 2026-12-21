<?php

declare(strict_types=1);

namespace App\Modules\Shipments\Models;

use App\Modules\Catalog\Models\Product;
use App\Modules\Shared\Traits\TenantScopeTrait;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

/**
 * ContainerLoadPlan model representing product allocation within a container.
 *
 * Supports carton and pallet position tracking, weight and volume allocation,
 * and ensures total container capacity is not exceeded.
 *
 * @property uuid $id
 * @property uuid $tenant_id
 * @property uuid $container_id
 * @property uuid|null $product_id
 * @property numeric $quantity_in_container
 * @property numeric $cbm_in_container
 * @property numeric $weight_kg_in_container
 * @property string|null $position_row
 * @property string|null $position_tier
 * @property string|null $position_side
 * @property text|null $packing_instructions
 * @property Timestamps $created_at / $updated_at
 */
class ContainerLoadPlan extends Model
{
    use TenantScopeTrait;
    use HasUuids;

    protected $table = 'container_load_plans';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'uuid';

    protected $fillable = [
        'tenant_id',
        'container_id',
        'product_id',
        'quantity_in_container',
        'cbm_in_container',
        'weight_kg_in_container',
        'position_row',
        'position_tier',
        'position_side',
        'packing_instructions',
    ];

    protected $casts = [
        'tenant_id' => 'uuid',
        'container_id' => 'uuid',
        'product_id' => 'uuid',
        'quantity_in_container' => 'decimal:4',
        'cbm_in_container' => 'decimal:4',
        'weight_kg_in_container' => 'decimal:4',
    ];

    /** @belongsTo Container */
    public function container(): BelongsTo
    {
        return $this->belongsTo(Container::class, 'container_id', 'id');
    }

    /** @belongsTo Product (optional) */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'id');
    }

    /** Get position display */
    public function getPositionDisplay(): string
    {
        $parts = [];

        if (! empty($this->position_row)) {
            $parts[] = 'Row: '.$this->position_row;
        }
        if (! empty($this->position_tier)) {
            $parts[] = 'Tier: '.$this->position_tier;
        }
        if (! empty($this->position_side)) {
            $parts[] = 'Side: '.$this->position_side;
        }

        return empty($parts) ? 'Unassigned' : implode(', ', $parts);
    }

    /** Validate that allocated weight does not exceed container max payload */
    public function validateWeightLimit(float $maxPayloadKg): bool
    {
        $currentWeight = $this->weight_kg_in_container ?? 0;

        return $currentWeight <= $maxPayloadKg;
    }

    /** Validate that allocated CBM does not exceed container CBM */
    public function validateVolumeLimit(float $maxCbm): bool
    {
        $currentCbm = $this->cbm_in_container ?? 0;

        return $currentCbm <= $maxCbm;
    }

    /** Get efficiency ratio: (weight_cbm_ratio * 100) */
    public function getEfficiencyRatio(): ?float
    {
        $maxPayload = $this->container?->max_payload_kg ?? 0;
        $maxCbm = $this->container?->cbm ?? 0;

        if ($maxPayload == 0 || $maxCbm == 0) {
            return null;
        }

        $weightRatio = (($this->weight_kg_in_container ?? 0) / $maxPayload) * 100;
        $volumeRatio = (($this->cbm_in_container ?? 0) / $maxCbm) * 100;

        return min(100, max($weightRatio, $volumeRatio));
    }

    /** Validate required fields */
    public function validateRequiredFields(): array
    {
        $errors = [];

        if (empty($this->quantity_in_container) || $this->quantity_in_container <= 0) {
            $errors['quantity_in_container'] = 'Quantity must be greater than zero';
        }

        if (empty($this->cbm_in_container) || $this->cbm_in_container < 0) {
            $errors['cbm_in_container'] = 'CBM must not be negative';
        }

        if (empty($this->weight_kg_in_container) || $this->weight_kg_in_container < 0) {
            $errors['weight_kg_in_container'] = 'Weight must not be negative';
        }

        return $errors;
    }
}
