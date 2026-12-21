<?php

declare(strict_types=1);

namespace App\Modules\Shipments\Services;

use App\Modules\Commercial\Services\CommercialWorkflowService;
use App\Support\AuditLogger;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class ShipmentService
{
    /** @var list<string> */
    public const MILESTONES = [
        'order_confirmed',
        'production_scheduled',
        'goods_ready',
        'quality_inspection_completed',
        'packing_completed',
        'freight_booked',
        'container_allocated',
        'cargo_dispatched',
        'customs_clearance_recorded',
        'cargo_loaded',
        'shipment_departed',
        'shipment_arrived',
        'delivery_completed',
        'shipment_closed',
    ];

    /** @var array<string, list<string>> */
    public const ALLOWED_STATUS_TRANSITIONS = [
        'pending' => ['confirmed', 'in_transit', 'cancelled'],
        'confirmed' => ['in_transit', 'cleared', 'cancelled'],
        'in_transit' => ['cleared', 'delivered'],
        'cleared' => ['delivered', 'closed'],
        'delivered' => ['closed'],
        'closed' => [],
        'cancelled' => [],
    ];

    public function __construct(
        private readonly CommercialWorkflowService $commercial,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Validate ISO 6346 container number check digit (4 letters + 6 digits + 1 check digit).
     */
    public static function validateIso6346(string $containerNumber): bool
    {
        $normalized = strtoupper(trim($containerNumber));
        if (preg_match('/^[A-Z]{3}[UJZ][0-9]{7}$/', $normalized) !== 1) {
            return false;
        }

        $letterMap = [
            'A' => 10, 'B' => 12, 'C' => 13, 'D' => 14, 'E' => 15, 'F' => 16,
            'G' => 17, 'H' => 18, 'I' => 19, 'J' => 20, 'K' => 21, 'L' => 23,
            'M' => 24, 'N' => 25, 'O' => 26, 'P' => 27, 'Q' => 28, 'R' => 29,
            'S' => 30, 'T' => 31, 'U' => 32, 'V' => 34, 'W' => 35, 'X' => 36,
            'Y' => 37, 'Z' => 38,
        ];

        $sum = 0;
        for ($i = 0; $i < 10; $i++) {
            $ch = $normalized[$i];
            $val = ctype_alpha($ch) ? $letterMap[$ch] : (int) $ch;
            $sum += $val * (1 << $i);
        }

        $checkDigit = ($sum % 11) % 10;

        return $checkDigit === (int) $normalized[10];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createShipment(string $tenantId, ?string $userId, array $data): string
    {
        return DB::transaction(function () use ($tenantId, $userId, $data): string {
            $shipmentId = (string) Str::uuid();
            $number = ! empty($data['shipment_number'])
                ? (string) $data['shipment_number']
                : $this->commercial->nextDocNumber($tenantId, 'shipment', 'SHP');

            $now = now();
            DB::table('shipments')->insert([
                'id' => $shipmentId,
                'tenant_id' => $tenantId,
                'export_order_id' => $data['export_order_id'] ?? null,
                'shipment_number' => $number,
                'transport_mode' => (string) ($data['transport_mode'] ?? 'sea'),
                'pol_code' => (string) $data['pol_code'],
                'pod_code' => (string) $data['pod_code'],
                'place_of_receipt' => $data['place_of_receipt'] ?? null,
                'final_destination' => $data['final_destination'] ?? null,
                'vessel_name' => $data['vessel_name'] ?? null,
                'voyage_number' => $data['voyage_number'] ?? null,
                'flight_number' => $data['flight_number'] ?? null,
                'etd' => $data['etd'] ?? null,
                'eta' => $data['eta'] ?? null,
                'booking_ref' => $data['booking_ref'] ?? null,
                'bl_awb_ref' => $data['bl_awb_ref'] ?? null,
                'status' => 'pending',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('shipment_milestones')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'shipment_id' => $shipmentId,
                'milestone' => 'order_confirmed',
                'notes' => 'Shipment initialized and linked to export workflow.',
                'author_user_id' => $userId,
                'milestone_date' => $now->toDateString(),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->audit->record(
                action: 'shipment.created',
                resourceType: 'shipment',
                resourceId: $shipmentId,
                after: ['shipment_number' => $number, 'transport_mode' => $data['transport_mode'] ?? 'sea'],
                tenantId: $tenantId,
                actorUserId: $userId,
            );

            return $shipmentId;
        });
    }

    public function recordMilestone(
        string $tenantId,
        string $shipmentId,
        ?string $userId,
        string $milestone,
        ?string $notes = null,
        ?string $reasonOverride = null,
        ?string $milestoneDate = null,
    ): void {
        if (! in_array($milestone, self::MILESTONES, true)) {
            throw new InvalidArgumentException("Unsupported shipment milestone: {$milestone}");
        }

        DB::transaction(function () use ($tenantId, $shipmentId, $userId, $milestone, $notes, $reasonOverride, $milestoneDate): void {
            $shipment = DB::table('shipments')
                ->where('tenant_id', $tenantId)
                ->where('id', $shipmentId)
                ->lockForUpdate()
                ->first();

            if (! $shipment) {
                throw new InvalidArgumentException('Shipment not found.');
            }

            $existingCount = DB::table('shipment_milestones')
                ->where('tenant_id', $tenantId)
                ->where('shipment_id', $shipmentId)
                ->count();

            $targetIdx = array_search($milestone, self::MILESTONES, true);
            $latestMilestone = DB::table('shipment_milestones')
                ->where('tenant_id', $tenantId)
                ->where('shipment_id', $shipmentId)
                ->orderByDesc('created_at')
                ->value('milestone');

            $currentIdx = $latestMilestone ? array_search($latestMilestone, self::MILESTONES, true) : -1;
            $isSequential = $existingCount === 0 || ($targetIdx !== false && $currentIdx !== false && $targetIdx === $currentIdx + 1);

            if (! $isSequential && trim((string) $reasonOverride) === '') {
                throw new InvalidArgumentException('Out-of-sequence milestone transition requires a mandatory reason override.');
            }

            $now = now();
            DB::table('shipment_milestones')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'shipment_id' => $shipmentId,
                'milestone' => $milestone,
                'notes' => $notes,
                'author_user_id' => $userId,
                'reason_override' => $reasonOverride ? trim($reasonOverride) : null,
                'milestone_date' => $milestoneDate ?? $now->toDateString(),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $statusMap = [
                'freight_booked' => 'confirmed',
                'shipment_departed' => 'in_transit',
                'customs_clearance_recorded' => 'cleared',
                'delivery_completed' => 'delivered',
                'shipment_closed' => 'closed',
            ];

            $updates = [];
            if (isset($statusMap[$milestone])) {
                $updates['status'] = $statusMap[$milestone];
            }
            if ($milestone === 'shipment_departed') {
                $updates['actual_departure'] = $milestoneDate ?? $now->toDateString();
            } elseif ($milestone === 'shipment_arrived') {
                $updates['actual_arrival'] = $milestoneDate ?? $now->toDateString();
            }
            if ($updates !== []) {
                $updates['updated_at'] = $now;
                DB::table('shipments')->where('tenant_id', $tenantId)->where('id', $shipmentId)->update($updates);
            }

            $this->audit->record(
                action: 'shipment.milestone_recorded',
                resourceType: 'shipment',
                resourceId: $shipmentId,
                after: ['milestone' => $milestone, 'reason_override' => $reasonOverride],
                tenantId: $tenantId,
                actorUserId: $userId,
            );
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function allocateContainer(string $tenantId, string $shipmentId, ?string $userId, array $data): string
    {
        $containerNumber = strtoupper(trim((string) $data['container_number']));
        if (! self::validateIso6346($containerNumber)) {
            throw new InvalidArgumentException("Invalid ISO 6346 container number or check digit: {$containerNumber}");
        }

        $maxPayload = BigDecimal::of((string) ($data['max_payload_kg'] ?? '0'));
        $cargoWeight = BigDecimal::of((string) ($data['cargo_weight_kg'] ?? '0'));
        $overridePayload = (bool) ($data['override_payload'] ?? false);

        if ($maxPayload->isPositive() && $cargoWeight->isGreaterThan($maxPayload) && ! $overridePayload) {
            throw new InvalidArgumentException('Cargo weight exceeds container max payload limit. Provide an authorized override reason to proceed.');
        }

        if ($overridePayload && trim((string) ($data['override_reason'] ?? '')) === '') {
            throw new InvalidArgumentException('Payload override requires a documented reason.');
        }

        $containerId = (string) Str::uuid();
        $now = now();

        DB::table('containers')->insert([
            'id' => $containerId,
            'tenant_id' => $tenantId,
            'shipment_id' => $shipmentId,
            'container_number' => $containerNumber,
            'seal_number' => $data['seal_number'] ?? null,
            'container_type' => (string) $data['container_type'],
            'container_size' => (string) $data['container_size'],
            'tare_weight_kg' => BigDecimal::of((string) ($data['tare_weight_kg'] ?? '0'))->toScale(4, RoundingMode::HalfUp)->__toString(),
            'max_gross_weight_kg' => BigDecimal::of((string) ($data['max_gross_weight_kg'] ?? '0'))->toScale(4, RoundingMode::HalfUp)->__toString(),
            'max_payload_kg' => $maxPayload->toScale(4, RoundingMode::HalfUp)->__toString(),
            'cargo_weight_kg' => $cargoWeight->toScale(4, RoundingMode::HalfUp)->__toString(),
            'cbm' => BigDecimal::of((string) ($data['cbm'] ?? '0'))->toScale(4, RoundingMode::HalfUp)->__toString(),
            'stuffing_location' => $data['stuffing_location'] ?? null,
            'stuffing_date' => $data['stuffing_date'] ?? null,
            'is_allocated' => true,
            'is_stuffed' => ! empty($data['stuffing_date']),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->audit->record(
            action: 'shipment.container_allocated',
            resourceType: 'container',
            resourceId: $containerId,
            after: [
                'shipment_id' => $shipmentId,
                'container_number' => $containerNumber,
                'override_payload' => $overridePayload,
                'override_reason' => $data['override_reason'] ?? null,
            ],
            tenantId: $tenantId,
            actorUserId: $userId,
        );

        return $containerId;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordVgm(string $tenantId, string $shipmentId, string $containerId, ?string $userId, array $data): string
    {
        $container = DB::table('containers')
            ->where('tenant_id', $tenantId)
            ->where('shipment_id', $shipmentId)
            ->where('id', $containerId)
            ->first();

        if (! $container) {
            throw new InvalidArgumentException('Container not found for this shipment.');
        }

        $vgmWeight = BigDecimal::of((string) $data['vgm_weight_kg'])->toScale(4, RoundingMode::HalfUp);
        $vgmId = (string) Str::uuid();
        $now = now();

        DB::transaction(function () use ($tenantId, $containerId, $vgmId, $vgmWeight, $data, $now, $userId): void {
            DB::table('container_vgm_records')->insert([
                'id' => $vgmId,
                'tenant_id' => $tenantId,
                'container_id' => $containerId,
                'vgm_method' => (string) ($data['vgm_method'] ?? 'weighed'),
                'vgm_weight_kg' => $vgmWeight->__toString(),
                'recorded_by' => (string) $data['recorded_by'],
                'recorded_on' => (string) $data['recorded_on'],
                'notes' => $data['notes'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('containers')
                ->where('tenant_id', $tenantId)
                ->where('id', $containerId)
                ->update([
                    'verified_gross_mass_kg' => $vgmWeight->__toString(),
                    'updated_at' => $now,
                ]);

            $this->audit->record(
                action: 'container.vgm_recorded',
                resourceType: 'container',
                resourceId: $containerId,
                after: ['vgm_weight_kg' => $vgmWeight->__toString(), 'method' => $data['vgm_method'] ?? 'weighed'],
                tenantId: $tenantId,
                actorUserId: $userId,
            );
        });

        return $vgmId;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addFreightExpense(string $tenantId, string $shipmentId, ?string $userId, array $data): string
    {
        $id = (string) Str::uuid();
        $now = now();

        DB::table('freight_expenses')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'shipment_id' => $shipmentId,
            'container_id' => $data['container_id'] ?? null,
            'expense_type' => (string) $data['expense_type'],
            'estimated_amount' => BigDecimal::of((string) ($data['estimated_amount'] ?? '0'))->toScale(4, RoundingMode::HalfUp)->__toString(),
            'expense_amount' => BigDecimal::of((string) ($data['expense_amount'] ?? '0'))->toScale(4, RoundingMode::HalfUp)->__toString(),
            'expense_currency' => strtoupper((string) ($data['expense_currency'] ?? 'USD')),
            'allocation_method' => (string) ($data['allocation_method'] ?? 'shipment'),
            'notes' => $data['notes'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->audit->record(
            action: 'shipment.freight_expense_added',
            resourceType: 'shipment',
            resourceId: $shipmentId,
            after: ['expense_type' => $data['expense_type'], 'expense_amount' => $data['expense_amount'] ?? '0'],
            tenantId: $tenantId,
            actorUserId: $userId,
        );

        return $id;
    }
}
