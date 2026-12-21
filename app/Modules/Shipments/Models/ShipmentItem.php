<?php

declare(strict_types=1);

namespace App\Modules\Shipments\Models;

use App\Modules\Catalog\Models\Product;
use App\Modules\Shared\Traits\TenantScopeTrait;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ShipmentItem model representing a product line within a shipment.
 *
 * @property uuid $id
 * @property uuid $tenant_id
 * @property uuid $shipment_id
 * @property uuid|null $product_id
 * @property string $product_sku
 * @property string $product_name
 * @property numeric $quantity
 * @property numeric $unit_weight_kg
 * @property numeric $total_weight_kg
 * @property numeric $unit_volume_cbm
 * @property numeric $total_volume_cbm
 * @property string|null $package_type
 * @property numeric|null $units_per_package
 * @property numeric $number_of_packages
 * @property string|null $incoterm_code
 * @property Timestamps $created_at / $updated_at
 */
class ShipmentItem extends Model
{
    use TenantScopeTrait;
    use HasUuids;

    protected $table = 'shipment_items';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'uuid';

    protected $fillable = [
        'tenant_id',
        'shipment_id',
        'product_id',
        'product_sku',
        'product_name',
        'quantity',
        'unit_weight_kg',
        'total_weight_kg',
        'unit_volume_cbm',
        'total_volume_cbm',
        'package_type',
        'units_per_package',
        'number_of_packages',
        'incoterm_code',
    ];

    protected $casts = [
        'tenant_id' => 'uuid',
        'shipment_id' => 'uuid',
        'product_id' => 'uuid',
        'quantity' => 'decimal:4',
        'unit_weight_kg' => 'decimal:4',
        'total_weight_kg' => 'decimal:4',
        'unit_volume_cbm' => 'decimal:4',
        'total_volume_cbm' => 'decimal:4',
        'units_per_package' => 'decimal:4',
        'number_of_packages' => 'decimal:4',
    ];

    /** @belongsTo Shipment */
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class, 'shipment_id', 'id');
    }

    /** @belongsTo Product (optional) */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'id');
    }

    /** Calculate total weight */
    public function calculateTotalWeight(): decimal
    {
        return $this->unit_weight_kg * $this->quantity;
    }

    /** Calculate total volume */
    public function calculateTotalVolume(): decimal
    {
        return $this->unit_volume_cbm * $this->quantity;
    }

    /** Validate required fields */
    public function validateRequiredFields(): array
    {
        $errors = [];

        if (empty($this->product_sku)) {
            $errors['product_sku'] = 'Product SKU is required';
        }

        if (empty($this->quantity) || $this->quantity <= 0) {
            $errors['quantity'] = 'Quantity must be greater than zero';
        }

        if (empty($this->unit_weight_kg)) {
            $errors['unit_weight_kg'] = 'Unit weight is required';
        }

        if (empty($this->unit_volume_cbm)) {
            $errors['unit_volume_cbm'] = 'Unit volume is required';
        }

        return $errors;
    }
}
