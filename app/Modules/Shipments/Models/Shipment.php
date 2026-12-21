<?php

declare(strict_types=1);

namespace App\Modules\Shipments\Models;

use App\Modules\ExportOrders\Models\ExportOrder;
use App\Modules\Shared\Traits\TenantScopeTrait;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Shipment model representing an export shipment.
 *
 * @property uuid $id
 * @property uuid $tenant_id
 * @property uuid|null $export_order_id
 * @property string $shipment_number
 * @property string $transport_mode
 * @property string $pol_code
 * @property string $pod_code
 * @property string $vessel_name
 * @property string $voyage_number
 * @property string $flight_number
 * @property date|null $etd
 * @property date|null $eta
 * @property date|null $actual_departure
 * @property date|null $actual_arrival
 * @property string $booking_ref
 * @property string $bl_awb_ref
 * @property string $status
 * @property Timestamps $created_at / $updated_at
 */
class Shipment extends Model
{
    use TenantScopeTrait;
    use HasUuids;

    protected $table = 'shipments';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'uuid';

    protected $fillable = [
        'tenant_id',
        'export_order_id',
        'shipment_number',
        'transport_mode',
        'pol_code',
        'pod_code',
        'place_of_receipt',
        'final_destination',
        'vessel_name',
        'voyage_number',
        'flight_number',
        'etd',
        'eta',
        'actual_departure',
        'actual_arrival',
        'booking_ref',
        'bl_awb_ref',
        'status',
    ];

    protected $casts = [
        'tenant_id' => 'uuid',
        'export_order_id' => 'uuid',
        'etd' => 'date',
        'eta' => 'date',
        'actual_departure' => 'date',
        'actual_arrival' => 'date',
    ];

    /** @var array<int, string> */
    protected $dates = [
        'etd',
        'eta',
        'actual_departure',
        'actual_arrival',
    ];

    // Relationships

    /** @belongsTo ExportOrder */
    public function exportOrder(): BelongsTo
    {
        return $this->belongsTo(ExportOrder::class, 'export_order_id', 'id');
    }

    /** @belongsTo Tenant (optional - NULL = master/global data) */
    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'id');
    }

    /** @hasMany ShipmentItem */
    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class, 'shipment_id', 'id');
    }

    /** @hasMany ShipmentMilestone */
    public function milestones(): HasMany
    {
        return $this->hasMany(ShipmentMilestone::class, 'shipment_id', 'id');
    }

    /** @hasMany Container */
    public function containers(): HasMany
    {
        return $this->hasMany(Container::class, 'shipment_id', 'id');
    }

    /** Get transport mode display label */
    public function getTransportModeDisplay(): string
    {
        $modes = [
            'sea' => 'Sea',
            'air' => 'Air',
            'road' => 'Road',
            'rail' => 'Rail',
            'multimodal' => 'Multimodal',
        ];

        return $modes[$this->transport_mode] ?? $this->transport_mode;
    }

    /** Get status display label */
    public function getStatusDisplay(): string
    {
        $statuses = [
            'pending' => 'Pending',
            'confirmed' => 'Confirmed',
            'in_transit' => 'In Transit',
            'cleared' => 'Customs Cleared',
            'delivered' => 'Delivered',
            'closed' => 'Closed',
        ];

        return $statuses[$this->status] ?? $this->status;
    }

    /** Validate transport mode is one of the allowed values */
    public function validateTransportMode(): bool
    {
        return in_array($this->transport_mode, ['sea', 'air', 'road', 'rail', 'multimodal'], true);
    }

    /** Validate required fields for shipment creation */
    public function validateRequiredFields(): array
    {
        $errors = [];

        if (empty($this->shipment_number)) {
            $errors['shipment_number'] = 'Shipment number is required';
        }

        if (! $this->validateTransportMode()) {
            $errors['transport_mode'] = 'Invalid transport mode';
        }

        if (empty($this->pol_code)) {
            $errors['pol_code'] = 'Port of Loading is required';
        }

        if (empty($this->status)) {
            $errors['status'] = 'Status is required';
        }

        return $errors;
    }
}
