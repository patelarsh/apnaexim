<?php

declare(strict_types=1);

namespace App\Modules\Shipments\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Shared\Traits\TenantScopeTrait;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ShipmentMilestone model representing a milestone in the shipment workflow.
 *
 * Valid milestones: order_confirmed, production_scheduled, goods_ready,
 * quality_inspected, packing_completed, freight_booked, container_allocated,
 * cargo_dispatched, customs_cleared, cargo_loaded, shipment_departed,
 * shipment_arrived, delivery_closed
 *
 * @property uuid $id
 * @property uuid $tenant_id
 * @property uuid $shipment_id
 * @property string $milestone
 * @property text $notes
 * @property uuid|null $author_user_id
 * @property string|null $reason_override
 * @property date|null $milestone_date
 * @property Timestamps $created_at / $updated_at
 */
class ShipmentMilestone extends Model
{
    use TenantScopeTrait;
    use HasUuids;

    protected $table = 'shipment_milestones';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'uuid';

    protected $fillable = [
        'tenant_id',
        'shipment_id',
        'milestone',
        'notes',
        'author_user_id',
        'reason_override',
        'milestone_date',
    ];

    protected $casts = [
        'tenant_id' => 'uuid',
        'shipment_id' => 'uuid',
        'author_user_id' => 'uuid',
        'milestone_date' => 'date',
    ];

    /** @belongsTo Shipment */
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class, 'shipment_id', 'id');
    }

    /** @belongsTo User (author) */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id', 'id');
    }

    /** Valid milestone names */
    protected const VALID_MILESTONES = [
        'order_confirmed',
        'production_scheduled',
        'goods_ready',
        'quality_inspected',
        'packing_completed',
        'freight_booked',
        'container_allocated',
        'cargo_dispatched',
        'customs_cleared',
        'cargo_loaded',
        'shipment_departed',
        'shipment_arrived',
        'delivery_closed',
    ];

    /** Check if milestone name is valid */
    public function isValidMilestone(string $milestone): bool
    {
        return in_array($milestone, self::VALID_MILESTONES, true);
    }

    /** Valid workflow transitions map */
    /**
     * Valid transitions:
     * - pending -> order_confirmed
     * - order_confirmed -> production_scheduled
     * - production_scheduled -> goods_ready
     * - goods_ready -> quality_inspected
     * - quality_inspected -> packing_completed
     * - packing_completed -> freight_booked
     * - freight_booked -> container_allocated
     * - container_allocated -> cargo_dispatched
     * - cargo_dispatched -> customs_cleared
     * - customs_cleared -> cargo_loaded
     * - cargo_loaded -> shipment_departed
     * - shipment_departed -> shipment_arrived
     * - shipment_arrived -> delivery_closed
     */

    /** Get valid next milestones from current state */
    public function getValidNextMilestones(string $currentMilestone): array
    {
        $transitions = [
            'pending' => ['order_confirmed'],
            'order_confirmed' => ['production_scheduled'],
            'production_scheduled' => ['goods_ready'],
            'goods_ready' => ['quality_inspected'],
            'quality_inspected' => ['packing_completed'],
            'packing_completed' => ['freight_booked'],
            'freight_booked' => ['container_allocated'],
            'container_allocated' => ['cargo_dispatched'],
            'cargo_dispatched' => ['customs_cleared'],
            'customs_cleared' => ['cargo_loaded'],
            'cargo_loaded' => ['shipment_departed'],
            'shipment_departed' => ['shipment_arrived'],
            'shipment_arrived' => ['delivery_closed'],
            'delivery_closed' => [], // terminal state
        ];

        return $transitions[$currentMilestone] ?? [];
    }

    /** Check if transition from current to next is valid */
    public function isValidTransition(string $from, string $to): bool
    {
        $validNext = $this->getValidNextMilestones($from);

        return in_array($to, $validNext, true);
    }

    /** Get display label for milestone */
    public function getMilestoneDisplay(): string
    {
        $labels = [
            'order_confirmed' => 'Order Confirmed',
            'production_scheduled' => 'Production Scheduled',
            'goods_ready' => 'Goods Ready',
            'quality_inspected' => 'Quality Inspected',
            'packing_completed' => 'Packing Completed',
            'freight_booked' => 'Freight Booked',
            'container_allocated' => 'Container Allocated',
            'cargo_dispatched' => 'Cargo Dispatched',
            'customs_cleared' => 'Customs Cleared',
            'cargo_loaded' => 'Cargo Loaded',
            'shipment_departed' => 'Shipment Departed',
            'shipment_arrived' => 'Shipment Arrived',
            'delivery_closed' => 'Delivery Completed',
        ];

        return $labels[$this->milestone] ?? ucfirst(str_replace('_', ' ', $this->milestone));
    }

    /** Validate required fields */
    public function validateRequiredFields(): array
    {
        $errors = [];

        if (empty($this->milestone)) {
            $errors['milestone'] = 'Milestone is required';
        } elseif (! $this->isValidMilestone($this->milestone)) {
            $errors['milestone'] = 'Invalid milestone';
        }

        if (! $this->isValidMilestone($this->milestone)) {
            $errors['milestone'] = 'Invalid milestone';
        }

        return $errors;
    }
}
