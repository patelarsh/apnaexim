<?php

declare(strict_types=1);

namespace App\Modules\Shipments\Models;

use App\Modules\Shared\Traits\TenantScopeTrait;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

/**
 * FreightContract model representing a freight contract/agreement with a carrier.
 *
 * Tracks negotiated rates, terms, and contract status for ongoing shipments.
 *
 * @property uuid $id
 * @property uuid $tenant_id
 * @property uuid $carrier_id
 * @property varchar $carrier_name
 * @property varchar $contract_number
 * @property varchar $contract_type (master_contract, trip_contract, ad_hoc)
 * @property numeric $negotiated_rate
 * @property varchar $negotiated_currency
 * @property date $effective_from
 * @property date $effective_to
 * @property text $terms_conditions
 * @property varchar $status (active, expired, terminated)
 * @property Timestamps $created_at / $updated_at
 */
class FreightContract extends Model
{
    use TenantScopeTrait;
    use HasUuids;

    protected $table = 'freight_contracts';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'uuid';

    protected $fillable = [
        'tenant_id',
        'carrier_id',
        'carrier_name',
        'contract_number',
        'contract_type',
        'negotiated_rate',
        'negotiated_currency',
        'effective_from',
        'effective_to',
        'terms_conditions',
        'status',
    ];

    protected $casts = [
        'tenant_id' => 'uuid',
        'carrier_id' => 'uuid',
        'negotiated_rate' => 'decimal:4',
        'effective_from' => 'date',
        'effective_to' => 'date',
    ];

    /** Get contract type display */
    public function getContractTypeDisplay(): string
    {
        $types = [
            'master_contract' => 'Master Contract',
            'trip_contract' => 'Trip Contract',
            'ad_hoc' => 'Ad Hoc',
        ];

        return $types[$this->contract_type] ?? $this->contract_type;
    }

    /** Get status display */
    public function getStatusDisplay(): string
    {
        $statuses = [
            'active' => 'Active',
            'expired' => 'Expired',
            'terminated' => 'Terminated',
        ];

        return $statuses[$this->status ?? 'active'] ?? 'Unknown';
    }

    /** Check if contract is currently active */
    public function isCurrentlyActive(): bool
    {
        $now = now();

        return $this->status === 'active'
            && (empty($this->effective_to) || $now->gte($this->effective_from))
            && (empty($this->effective_to) || $now->lte($this->effective_to));
    }

    /** Validate required fields */
    public function validateRequiredFields(): array
    {
        $errors = [];

        if (empty($this->carrier_name)) {
            $errors['carrier_name'] = 'Carrier name is required';
        }

        if (empty($this->contract_number)) {
            $errors['contract_number'] = 'Contract number is required';
        }

        if (empty($this->contract_type)) {
            $errors['contract_type'] = 'Contract type is required';
        }

        if (empty($this->negotiated_rate) || $this->negotiated_rate < 0) {
            $errors['negotiated_rate'] = 'Negotiated rate must not be negative';
        }

        if (empty($this->negotiated_currency)) {
            $errors['negotiated_currency'] = 'Negotiated currency is required';
        }

        if (empty($this->effective_from)) {
            $errors['effective_from'] = 'Effective from date is required';
        }

        return $errors;
    }
}
