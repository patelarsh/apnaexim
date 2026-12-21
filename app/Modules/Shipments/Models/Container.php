<?php

declare(strict_types=1);

namespace App\Modules\Shipments\Models;

use App\Modules\Shared\Traits\TenantScopeTrait;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Container model representing a shipping container.
 *
 * ISO 6346 compliant container identification.
 *
 * @property uuid $id
 * @property uuid $tenant_id
 * @property uuid $shipment_id
 * @property string $container_number
 * @property string $seal_number
 * @property string $container_type (FE, HC, OT, RF)
 * @property string $container_size (20, 40, 40HQ)
 * @property numeric $tare_weight_kg
 * @property numeric $max_gross_weight_kg
 * @property numeric $max_payload_kg
 * @property numeric $verified_gross_mass_kg
 * @property numeric $cargo_weight_kg
 * @property numeric $cbm
 * @property string $stuffing_location
 * @property date|null $stuffing_date
 * @property text $loading_photographs
 * @property text $loading_checklist
 * @property text $container_movement_history
 * @property bool $is_allocated
 * @property bool $is_stuffed
 * @property Timestamps $created_at / $updated_at
 */
class Container extends Model
{
    use TenantScopeTrait;
    use HasUuids;

    protected $table = 'containers';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'uuid';

    protected $fillable = [
        'tenant_id',
        'shipment_id',
        'container_number',
        'seal_number',
        'container_type',
        'container_size',
        'tare_weight_kg',
        'max_gross_weight_kg',
        'max_payload_kg',
        'verified_gross_mass_kg',
        'cargo_weight_kg',
        'cbm',
        'stuffing_location',
        'stuffing_date',
        'loading_photographs',
        'loading_checklist',
        'container_movement_history',
        'is_allocated',
        'is_stuffed',
    ];

    protected $casts = [
        'tenant_id' => 'uuid',
        'shipment_id' => 'uuid',
        'tare_weight_kg' => 'decimal:4',
        'max_gross_weight_kg' => 'decimal:4',
        'max_payload_kg' => 'decimal:4',
        'verified_gross_mass_kg' => 'decimal:4',
        'cargo_weight_kg' => 'decimal:4',
        'cbm' => 'decimal:4',
        'stuffing_date' => 'date',
        'is_allocated' => 'boolean',
        'is_stuffed' => 'boolean',
    ];

    /** @belongsTo Shipment */
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class, 'shipment_id', 'id');
    }

    /** @belongsTo Tenant */
    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'id');
    }

    /** Get ISO 6346 check digit validation */
    public function validateIso6346CheckDigit(): bool
    {
        // ISO 6346: The check digit is the last character of the 4-letter + 7-number format
        // Container format: ABCU1234567 where A,B,C are letters, U is mandatory, 1234567 is 7 digits
        // Check digit calculation: sum of (letter_value * weight) for each position, mod 11

        $containerNumber = $this->container_number;

        if (strlen($containerNumber) !== 7) {
            return false;
        }

        // Extract the check digit (last character)
        $checkDigitChar = $containerNumber[6];
        if (! is_numeric($checkDigitChar)) {
            return false;
        }
        $checkDigit = (int) $checkDigitChar;

        // Extract the base (first 6 characters)
        $base = substr($containerNumber, 0, 6);

        // Letter values: A=10, B=12, C=13, D=14, E=15, F=16, G=17, H=18, I=19, J=20, K=21,
        // L=23, M=24, N=25, P=26, Q=27, R=28, S=29, T=30, U=31, V=32, W=34, X=35, Y=36, Z=37
        $letterValues = [
            'A' => 10, 'B' => 12, 'C' => 13, 'D' => 14, 'E' => 15, 'F' => 16,
            'G' => 17, 'H' => 18, 'I' => 19, 'J' => 20, 'K' => 21, 'L' => 23,
            'M' => 24, 'N' => 25, 'P' => 26, 'Q' => 27, 'R' => 28, 'S' => 29,
            'T' => 30, 'U' => 31, 'V' => 32, 'W' => 34, 'X' => 35, 'Y' => 36, 'Z' => 37,
        ];

        $sum = 0;
        for ($i = 0; $i < 6; $i++) {
            $char = $base[$i];
            if (isset($letterValues[$char])) {
                $sum += $letterValues[$char] * (8 - $i); // weights 8,7,6,5,4,3
            } else {
                // If not a valid letter, treat as 0 (will likely fail check digit)
                return false;
            }
        }

        $calculatedCheckDigit = $sum % 11;

        return $calculatedCheckDigit === $checkDigit;
    }

    /** Get container type display label */
    public function getContainerTypeDisplay(): string
    {
        $types = [
            'FE' => 'Standard Dry',
            'HC' => 'High Cube',
            'OT' => 'Open Top',
            'RF' => 'Refrigerated',
            'FL' => 'Flat Rack',
            'BG' => 'Bulk Carrier',
        ];

        return $types[$this->container_type] ?? $this->container_type;
    }

    /** Get container size display label */
    public function getContainerSizeDisplay(): string
    {
        $sizes = [
            '20' => '20 ft',
            '40' => '40 ft',
            '40HQ' => '40 ft High Cube',
        ];

        return $sizes[$this->container_size] ?? $this->container_size;
    }

    /** Calculate payload utilization percentage */
    public function getPayloadUtilizationPercent(): ?float
    {
        if ($this->max_payload_kg == 0) {
            return null;
        }

        $utilization = ($this->cargo_weight_kg / $this->max_payload_kg) * 100;

        return min(100, max(0, $utilization)); // Clamp 0-100
    }

    /** Check if weight exceeds maximum gross */
    public function exceedsMaxGrossWeight(): bool
    {
        return ($this->cargo_weight_kg + $this->tare_weight_kg) > $this->max_gross_weight_kg;
    }

    /** Check if allocation exceeds payload limit */
    public function exceedsPayloadLimit(): bool
    {
        return $this->cargo_weight_kg > $this->max_payload_kg;
    }

    /** Get display status */
    public function getStatusDisplay(): string
    {
        $statuses = [
            'not_allocated' => 'Not Allocated',
            'allocated' => 'Allocated',
            'stuffed' => 'Stuffed',
            'shipped' => 'Shipped',
            'returned' => 'Returned',
        ];

        return $statuses[$this->status ?? 'not_allocated'] ?? 'Unknown';
    }

    /** Validate required fields */
    public function validateRequiredFields(): array
    {
        $errors = [];

        if (empty($this->container_number)) {
            $errors['container_number'] = 'Container number is required';
        }

        if (empty($this->container_type)) {
            $errors['container_type'] = 'Container type is required';
        }

        if (empty($this->container_size)) {
            $errors['container_size'] = 'Container size is required';
        }

        if (empty($this->tare_weight_kg)) {
            $errors['tare_weight_kg'] = 'Tare weight is required';
        }

        if (empty($this->max_gross_weight_kg)) {
            $errors['max_gross_weight_kg'] = 'Max gross weight is required';
        }

        if (empty($this->max_payload_kg)) {
            $errors['max_payload_kg'] = 'Max payload is required';
        }

        return $errors;
    }
}
