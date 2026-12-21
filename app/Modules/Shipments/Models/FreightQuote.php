<?php

declare(strict_types=1);

namespace App\Modules\Shipments\Models;

use App\Modules\Shared\Traits\TenantScopeTrait;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

/**
 * FreightQuote model representing a freight quotation from a carrier.
 *
 * Supports quotation comparison and tracking across multiple carriers.
 *
 * @property uuid $id
 * @property uuid $tenant_id
 * @property uuid $shipment_id
 * @property uuid $carrier_id
 * @property varchar $carrier_name
 * @property varchar $transport_mode
 * @property numeric $quoted_freight_rate
 * @property varchar $quoted_currency
 * @property date $valid_until
 * @property varchar $quotation_type (fcl, lcl, air, road, rail)
 * @property text $notes
 * @property Timestamps $created_at / $updated_at
 */
class FreightQuote extends Model
{
    use TenantScopeTrait;
    use HasUuids;

    protected $table = 'freight_quotes';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'uuid';

    protected $fillable = [
        'tenant_id',
        'shipment_id',
        'carrier_id',
        'carrier_name',
        'transport_mode',
        'quoted_freight_rate',
        'quoted_currency',
        'valid_until',
        'quotation_type',
        'notes',
    ];

    protected $casts = [
        'tenant_id' => 'uuid',
        'shipment_id' => 'uuid',
        'carrier_id' => 'uuid',
        'quoted_freight_rate' => 'decimal:4',
        'valid_until' => 'date',
    ];

    /** @belongsTo Shipment */
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class, 'shipment_id', 'id');
    }

    /** Get quoted rate display */
    public function getQuotedRateDisplay(): string
    {
        return number_format($this->quoted_freight_rate, 2).' '.$this->quoted_currency;
    }

    /** Validate quotation is still valid */
    public function isQuotationValid(): bool
    {
        if (empty($this->valid_until)) {
            return true; // No expiry = always valid
        }

        return now()->lte($this->valid_until);
    }

    /** Get quotation type display */
    public function getQuotationTypeDisplay(): string
    {
        $types = [
            'fcl' => 'FCL (Full Container Load)',
            'lcl' => 'LCL (Less than Container Load)',
            'air' => 'Air Freight',
            'road' => 'Road Freight',
            'rail' => 'Rail Freight',
            'multimodal' => 'Multimodal',
        ];

        return $types[$this->quotation_type] ?? $this->quotation_type;
    }

    /** Validate required fields */
    public function validateRequiredFields(): array
    {
        $errors = [];

        if (empty($this->carrier_name)) {
            $errors['carrier_name'] = 'Carrier name is required';
        }

        if (empty($this->transport_mode)) {
            $errors['transport_mode'] = 'Transport mode is required';
        } elseif (! in_array($this->transport_mode, ['sea', 'air', 'road', 'rail', 'multimodal'], true)) {
            $errors['transport_mode'] = 'Invalid transport mode';
        }

        if (empty($this->quoted_freight_rate) || $this->quoted_freight_rate < 0) {
            $errors['quoted_freight_rate'] = 'Quoted freight rate must not be negative';
        }

        if (empty($this->quoted_currency)) {
            $errors['quoted_currency'] = 'Quoted currency is required';
        }

        if (empty($this->quotation_type)) {
            $errors['quotation_type'] = 'Quotation type is required';
        }

        return $errors;
    }
}
