<?php

declare(strict_types=1);

namespace App\Modules\Shipments\Models;

use App\Modules\Shared\Traits\TenantScopeTrait;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

/**
 * FreightExpense model tracking logistics expenses per shipment/container.
 *
 * Integrates with the export costing engine and supports cost allocation
 * by shipment, container, weight, volume, or value.
 *
 * @property uuid $id
 * @property uuid $tenant_id
 * @property uuid $shipment_id
 * @property uuid $container_id
 * @property varchar $expense_type (freight, fuel_surcharge, port_handling, terminal_handling,
 *                                 customs_clearance, insurance, detention_demurrage, inland_transportation,
 *                                 additional_logistics)
 * @property numeric $expense_amount
 * @property varchar $expense_currency
 * @property uuid $reference_id (linked shipment, container, or invoice ID)
 * @property varchar $reference_type
 * @property text $notes
 * @property Timestamps $created_at / $updated_at
 */
class FreightExpense extends Model
{
    use TenantScopeTrait;
    use HasUuids;

    protected $table = 'freight_expenses';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'uuid';

    protected $fillable = [
        'tenant_id',
        'shipment_id',
        'container_id',
        'expense_type',
        'expense_amount',
        'expense_currency',
        'reference_id',
        'reference_type',
        'notes',
    ];

    protected $casts = [
        'tenant_id' => 'uuid',
        'shipment_id' => 'uuid',
        'container_id' => 'uuid',
        'expense_amount' => 'decimal:4',
        'expense_currency' => 'string',
    ];

    /** Get expense type display */
    public function getExpenseTypeDisplay(): string
    {
        $types = [
            'freight' => 'Freight',
            'fuel_surcharge' => 'Fuel Surcharge',
            'port_handling' => 'Port Handling Charges',
            'terminal_handling' => 'Terminal Handling Charges',
            'customs_clearance' => 'Customs Clearance Expenses',
            'insurance' => 'Insurance Expenses',
            'detention_demurrage' => 'Detention and Demurrage Charges',
            'inland_transportation' => 'Inland Transportation',
            'additional_logistics' => 'Additional Logistics Charges',
        ];

        return $types[$this->expense_type] ?? $this->expense_type;
    }

    /** Get currency display */
    public function getAmountDisplay(): string
    {
        return number_format($this->expense_amount, 2).' '.$this->expense_currency;
    }

    /** Check if this expense is linked to a shipment */
    public function isLinkedToShipment(): bool
    {
        return ! empty($this->shipment_id) && $this->reference_type === 'shipment';
    }

    /** Check if this expense is linked to a container */
    public function isLinkedToContainer(): bool
    {
        return ! empty($this->container_id) && $this->reference_type === 'container';
    }

    /** Validate required fields */
    public function validateRequiredFields(): array
    {
        $errors = [];

        if (empty($this->expense_type)) {
            $errors['expense_type'] = 'Expense type is required';
        } else {
            $validTypes = [
                'freight', 'fuel_surcharge', 'port_handling', 'terminal_handling',
                'customs_clearance', 'insurance', 'detention_demurrage',
                'inland_transportation', 'additional_logistics',
            ];
            if (! in_array($this->expense_type, $validTypes, true)) {
                $errors['expense_type'] = 'Invalid expense type';
            }
        }

        if (empty($this->expense_amount) || $this->expense_amount < 0) {
            $errors['expense_amount'] = 'Expense amount must not be negative';
        }

        if (empty($this->expense_currency)) {
            $errors['expense_currency'] = 'Expense currency is required';
        }

        return $errors;
    }
}
