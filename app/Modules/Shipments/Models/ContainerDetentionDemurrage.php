<?php

declare(strict_types=1);

namespace App\Modules\Shipments\Models;

use App\Modules\Shared\Traits\TenantScopeTrait;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

/**
 * ContainerDetentionDemurrage model tracking detention and demurrage charges.
 *
 * Tracks free time expiration, charges accrued, and payment status for container
 * usage at ports and terminals.
 *
 * @property uuid $id
 * @property uuid $tenant_id
 * @property uuid $container_id
 * @property date $arrival_date
 * @property date $gate_out_date|null
 * @property date $free_time_expiry_date
 * @property date $charge_start_date
 * @property numeric $free_days_allotted
 * @property numeric $chargeable_days
 * @property numeric $daily_rate
 * @property numeric $total_charges
 * @property varchar $payment_status (unpaid, partial, paid)
 * @property text $notes
 * @property Timestamps $created_at / $updated_at
 */
class ContainerDetentionDemurrage extends Model
{
    use TenantScopeTrait;
    use HasUuids;

    protected $table = 'container_detention_demurrage';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'uuid';

    protected $fillable = [
        'tenant_id',
        'container_id',
        'arrival_date',
        'gate_out_date',
        'free_time_expiry_date',
        'charge_start_date',
        'free_days_allotted',
        'chargeable_days',
        'daily_rate',
        'total_charges',
        'payment_status',
        'notes',
    ];

    protected $casts = [
        'tenant_id' => 'uuid',
        'container_id' => 'uuid',
        'arrival_date' => 'date',
        'gate_out_date' => 'date',
        'free_time_expiry_date' => 'date',
        'charge_start_date' => 'date',
        'free_days_allotted' => 'decimal:2',
        'chargeable_days' => 'decimal:2',
        'daily_rate' => 'decimal:4',
        'total_charges' => 'decimal:4',
        'payment_status' => 'string',
    ];

    /** @belongsTo Container */
    public function container(): BelongsTo
    {
        return $this->belongsTo(Container::class, 'container_id', 'id');
    }

    /** Get free time status display */
    public function getFreeTimeStatusDisplay(): string
    {
        $now = now()->toDateString();
        $freeExpiry = $this->free_time_expiry_date?->toDateString();
        $gateOut = $this->gate_out_date?->toDateString();

        if ($gateOut) {
            return "Gate out: {$gateOut}";
        }

        if ($freeExpiry) {
            if ($now > $freeExpiry) {
                return "Free time expired: {$freeExpiry} ({$this->chargeable_days} chargeable days)";
            }

            return "Free time valid until: {$freeExpiry}";
        }

        return 'Free time not set';
    }

    /** Calculate if free time has expired */
    public function isFreeTimeExpired(): bool
    {
        if (! $this->free_time_expiry_date) {
            return false;
        }

        return now()->gt($this->free_time_expiry_date);
    }

    /** Get charge status display */
    public function getPaymentStatusDisplay(): string
    {
        $statuses = [
            'unpaid' => 'Unpaid',
            'partial' => 'Partial',
            'paid' => 'Paid',
        ];

        return $statuses[$this->payment_status ?? 'unpaid'] ?? 'Unknown';
    }

    /** Validate required fields */
    public function validateRequiredFields(): array
    {
        $errors = [];

        if (empty($this->arrival_date)) {
            $errors['arrival_date'] = 'Arrival date is required';
        }

        if (empty($this->free_days_allotted) || $this->free_days_allotted < 0) {
            $errors['free_days_allotted'] = 'Free days allotted must not be negative';
        }

        if (empty($this->daily_rate) || $this->daily_rate < 0) {
            $errors['daily_rate'] = 'Daily rate must not be negative';
        }

        if (empty($this->total_charges)) {
            $errors['total_charges'] = 'Total charges must be set';
        }

        return $errors;
    }
}
