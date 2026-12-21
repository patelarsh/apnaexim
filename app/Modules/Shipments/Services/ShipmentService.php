<?php

declare(strict_types=1);

namespace App\Modules\Shipments\Services;

use App\Modules\Identity\Models\User;
use App\Modules\Shipments\Models\Container;
use App\Modules\Shipments\Models\ContainerLoadPlan;
use App\Modules\Shipments\Models\Shipment;
use App\Modules\Shipments\Models\ShipmentItem;
use App\Modules\Shipments\Models\ShipmentMilestone;
use Exception;

/**
 * ShipmentService handles the business logic for export shipment management.
 *
 * Features:
 * - Valid workflow milestone transitions
 * - FCL/LCL shipment type determination
 * - Container allocation with payload limits
 * - Freight mode handling (sea, air, road, rail, multimodal)
 * - Integration with export orders
 * - Milestone authorisation with mandatory reasons for exceptions
 * - VGM (Verified Gross Mass) recording per SOLAS requirements
 * - Container detention and demurrage tracking
 */
class ShipmentService
{
    /** @var Shipment */
    protected $shipment;

    /** @var Container[] */
    protected $containers = [];

    /** @var ShipmentMilestone[] */
    protected $milestones = [];

    public function __construct(Shipment $shipment)
    {
        $this->shipment = $shipment;
    }

    /**
     * Initialize shipment with required data
     * - Sets status to pending
     * - Validates required fields
     * - Creates initial milestone: order_confirmed
     */
    public function initializeShipment(array $data, ?User $user = null): array
    {
        $errors = $this->shipment->validateRequiredFields();

        if (! empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Set shipment number if not provided
        if (empty($data['shipment_number'])) {
            $data['shipment_number'] = $this->generateShipmentNumber();
        }

        // Set transport mode
        $data['transport_mode'] = $data['transport_mode'] ?? 'sea';

        if (! $this->shipment->validateTransportMode()) {
            return ['success' => false, 'errors' => ['transport_mode' => 'Invalid transport mode']];
        }

        // Set initial status
        $this->shipment->status = 'pending';
        $this->shipment->tenant_id = $data['tenant_id'] ?? null;
        $this->shipment->export_order_id = $data['export_order_id'] ?? null;
        $this->shipment->pol_code = $data['pol_code'] ?? '';
        $this->shipment->pod_code = $data['pod_code'] ?? '';
        $this->shipment->vessel_name = $data['vessel_name'] ?? '';
        $this->shipment->voyage_number = $data['voyage_number'] ?? '';
        $this->shipment->flight_number = $data['flight_number'] ?? '';
        $this->shipment->etd = $data['etd'] ?? null;
        $this->shipment->eta = $data['eta'] ?? null;
        $this->shipment->booking_ref = $data['booking_ref'] ?? '';
        $this->shipment->bl_awb_ref = $data['bl_awb_ref'] ?? '';
        $this->shipment->status = 'pending';

        // Save shipment
        $this->shipment->save();

        // Create initial milestone: order_confirmed
        if ($user) {
            $this->createMilestone('order_confirmed', 'Shipment order confirmed', $user);
        }

        return [
            'success' => true,
            'shipment' => $this->shipment,
            'milestone' => $this->shipment->milestones->first(),
        ];
    }

    /**
     * Create a shipment milestone with valid transition check
     *
     * @param  string  $milestone  milestone name
     * @param  string  $notes  milestone notes
     * @param  User|null  $user  authoring user
     * @param  string|null  $reason_override  mandatory for exceptions
     * @return ShipmentMilestone|array created milestone or error
     */
    public function createMilestone(string $milestone, string $notes, ?User $user = null, ?string $reason_override = null): mixed
    {
        // Check valid transition from current state
        $currentStatus = $this->shipment->status;

        $validNext = $this->getValidNextMilestones($currentStatus);

        if (! in_array($milestone, $validNext, true) && $milestone !== 'order_confirmed') {
            // If not the first milestone and not a valid transition
            if ($currentStatus === 'pending' && $milestone === 'order_confirmed') {
                // Allow order_confirmed from pending
            } else {
                return [
                    'success' => false,
                    'error' => "Invalid milestone transition from {$currentStatus} to {$milestone}",
                    'valid_next' => array_map(fn ($m) => $m->getMilestoneDisplay(), $validNext),
                ];
            }
        }

        // If this is an exception (non-sequential transition), require reason_override
        if (! in_array($milestone, $validNext, true) && $milestone !== 'order_confirmed') {
            if (empty($reason_override)) {
                return [
                    'success' => false,
                    'error' => "Authorized exception required for transition from {$currentStatus} to {$milestone}",
                    'mandatory_reason' => true,
                ];
            }
        }

        $milestone = new ShipmentMilestone;
        $milestone->tenant_id = $this->shipment->tenant_id;
        $milestone->shipment_id = $this->shipment->id;
        $milestone->milestone = $milestone;
        $milestone->notes = $notes;
        $milestone->author_user_id = $user?->id;
        $milestone->reason_override = $reason_override;
        $milestone->milestone_date = now();

        $milestone->save();

        // Update shipment status based on milestone
        $this->updateShipmentStatusFromMilestone($milestone);

        // Store for reference
        $this->milestones[] = $milestone;

        return [
            'success' => true,
            'milestone' => $milestone,
        ];
    }

    /**
     * Get valid next milestones from current shipment status
     */
    protected function getValidNextMilestones(string $currentStatus): array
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
            'delivery_closed' => [],
        ];

        return $transitions[$currentStatus] ?? [];
    }

    /**
     * Update shipment status based on the latest milestone
     */
    protected function updateShipmentStatusFromMilestone(ShipmentMilestone $milestone): void
    {
        $statusMap = [
            'order_confirmed' => 'confirmed',
            'production_scheduled' => 'confirmed',
            'goods_ready' => 'confirmed',
            'quality_inspected' => 'in_transit',
            'packing_completed' => 'in_transit',
            'freight_booked' => 'in_transit',
            'container_allocated' => 'in_transit',
            'cargo_dispatched' => 'in_transit',
            'customs_cleared' => 'cleared',
            'cargo_loaded' => 'cleared',
            'shipment_departed' => 'in_transit',
            'shipment_arrived' => 'delivered',
            'delivery_closed' => 'closed',
        ];

        if (array_key_exists($milestone->milestone, $statusMap)) {
            $this->shipment->status = $statusMap[$milestone->milestone];
            $this->shipment->save();
        }
    }

    /**
     * Add a shipment item (product line)
     *
     * @param  array  $data  item data
     * @param  User|null  $user  creating user
     * @return array|ShipmentItem
     */
    public function addItem(array $data, ?User $user = null): mixed
    {
        $errors = $this->shipment->items()?->validateRequiredFields() ?? [];

        // But we need a ShipmentItem instance...
        // Let's create it directly
        $item = new ShipmentItem;
        $item->tenant_id = $this->shipment->tenant_id;
        $item->shipment_id = $this->shipment->id;
        $item->product_sku = $data['product_sku'] ?? '';
        $item->product_name = $data['product_name'] ?? '';
        $item->quantity = $data['quantity'] ?? 0;
        $item->unit_weight_kg = $data['unit_weight_kg'] ?? 0;
        $item->unit_volume_cbm = $data['unit_volume_cbm'] ?? 0;
        $item->package_type = $data['package_type'] ?? null;
        $item->units_per_package = $data['units_per_package'] ?? null;
        $item->number_of_packages = $data['number_of_packages'] ?? 1;
        $item->incoterm_code = $data['incoterm_code'] ?? null;

        $errors = $item->validateRequiredFields();

        if (! empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Calculate totals
        $item->total_weight_kg = $item->unit_weight_kg * $item->quantity;
        $item->total_volume_cbm = $item->unit_volume_cbm * $item->quantity;

        $item->save();

        return ['success' => true, 'item' => $item];
    }

    /**
     * Allocate a container to the shipment
     *
     * @param  array  $containerData  container data
     * @param  User|null  $user  allocating user
     * @return array
     */
    public function allocateContainer(array $containerData, ?User $user = null): mixed
    {
        // Validate payload does not exceed max unless authorized exception
        $cargoWeight = $containerData['cargo_weight_kg'] ?? 0;
        $maxPayload = $containerData['max_payload_kg'] ?? 0;

        // Check payload limit
        if ($cargoWeight > $maxPayload) {
            // Check if we have an authorized exception
            if (empty($containerData['authorized_exception_reason'])) {
                return [
                    'success' => false,
                    'error' => "Payload exceeds maximum. Cargo: {$cargoWeight}kg, Max: {$maxPayload}kg",
                    'require_exception' => true,
                    'exception_reason' => 'authorized_exception_reason',
                ];
            }
        }

        $container = new Container;
        $container->tenant_id = $this->shipment->tenant_id;
        $container->shipment_id = $this->shipment->id;
        $container->container_number = $containerData['container_number'] ?? '';
        $container->seal_number = $containerData['seal_number'] ?? '';
        $container->container_type = $containerData['container_type'] ?? 'FE';
        $container->container_size = $containerData['container_size'] ?? '40';
        $container->tare_weight_kg = $containerData['tare_weight_kg'] ?? 0;
        $container->max_gross_weight_kg = $containerData['max_gross_weight_kg'] ?? 0;
        $container->max_payload_kg = $maxPayload;
        $container->verified_gross_mass_kg = $containerData['verified_gross_mass_kg'] ?? null;
        $container->cargo_weight_kg = $cargoWeight;
        $container->cbm = $containerData['cbm'] ?? 0;
        $container->stuffing_location = $containerData['stuffing_location'] ?? '';
        $container->stuffing_date = $containerData['stuffing_date'] ?? null;
        $container->is_allocated = true;
        $container->is_stuffed = false;

        // Validate ISO 6346 check digit if container number provided
        if (! empty($container->container_number) && ! $container->validateIso6346CheckDigit()) {
            return [
                'success' => false,
                'error' => 'Invalid ISO 6346 container number check digit',
            ];
        }

        $container->save();

        // Create load plan entries based on shipment items
        $this->createLoadPlans($container);

        $this->containers[] = $container;

        return ['success' => true, 'container' => $container];
    }

    /**
     * Record VGM (Verified Gross Mass) for a container per SOLAS requirements.
     *
     * @param  array  $vgmData  VGM data including method and weight
     * @param  User|null  $user  recording user
     * @return array|mixed Created VGM record or error
     */
    public function recordVgm(array $vgmData, ?User $user = null): mixed
    {
        // Validate container exists and belongs to this shipment
        $containerId = $vgmData['container_id'] ?? null;
        if (empty($containerId)) {
            return ['success' => false, 'error' => 'Container ID is required'];
        }

        // Check container belongs to this shipment
        $container = Container::where('id', $containerId)
            ->where('shipment_id', $this->shipment->id)
            ->first();

        if (! $container) {
            return ['success' => false, 'error' => 'Container does not belong to this shipment'];
        }

        $vgmMethod = $vgmData['vgm_method'] ?? '';

        // Validate method
        $validMethods = ['weighed', 'summed'];
        if (! in_array($vgmMethod, $validMethods, true)) {
            return [
                'success' => false,
                'error' => 'Invalid VGM method. Must be one of: '.implode(', ', $validMethods),
            ];
        }

        // Validate weight
        $vgmWeight = $vgmData['vgm_weight_kg'] ?? 0;
        if (empty($vgmWeight) || $vgmWeight <= 0) {
            return ['success' => false, 'error' => 'VGM weight must be greater than zero'];
        }

        // Check weight does not exceed max gross
        $currentTotal = $container->cargo_weight_kg + $container->tare_weight_kg;
        if ($vgmWeight > $container->max_gross_weight_kg) {
            return [
                'success' => false,
                'error' => "VGM weight ({$vgmWeight}kg) exceeds max gross weight ({$container->max_gross_weight_kg}kg)",
            ];
        }

        // Create VGM record
        $vgmRecord = new ContainerVgmRecord;
        $vgmRecord->tenant_id = $this->shipment->tenant_id;
        $vgmRecord->container_id = $containerId;
        $vgmRecord->vgm_method = $vgmMethod;
        $vgmRecord->vgm_weight_kg = $vgmWeight;
        $vgmRecord->recorded_by = $user?->id ?? 'system';
        $vgmRecord->recorded_on = now();

        if (! $vgmRecord->validateRequiredFields()) {
            return ['success' => false, 'errors' => $vgmRecord->validateRequiredFields()];
        }

        $vgmRecord->save();

        // Update container with VGM
        $container->verified_gross_mass_kg = $vgmWeight;
        $container->save();

        return [
            'success' => true,
            'vgm_record' => $vgmRecord,
            'message' => 'VGM recorded successfully for SOLAS compliance',
        ];
    }

    /**
     * Create detention and demurrage record for a container.
     *
     * @param  array  $detentionData  detention/demurrage data
     * @param  User|null  $user  creating record
     * @return array|mixed Created record or error
     */
    public function createDetentionDemurrageRecord(array $detentionData, ?User $user = null): mixed
    {
        // Validate container exists and belongs to this shipment
        $containerId = $detentionData['container_id'] ?? null;
        if (empty($containerId)) {
            return ['success' => false, 'error' => 'Container ID is required'];
        }

        $container = Container::where('id', $containerId)
            ->where('shipment_id', $this->shipment->id)
            ->first();

        if (! $container) {
            return ['success' => false, 'error' => 'Container does not belong to this shipment'];
        }

        $arrivalDate = $detentionData['arrival_date'] ?? null;
        if (empty($arrivalDate)) {
            return ['success' => false, 'error' => 'Arrival date is required'];
        }

        $freeDays = $detentionData['free_days_allotted'] ?? 0;
        $dailyRate = $detentionData['daily_rate'] ?? 0;

        // Calculate charge dates
        $chargeStartDate = $arrivalDate;
        // Free time expiry = arrival + free days
        $freeTimeExpiryDate = clone $arrivalDate;
        $freeTimeExpiryDate->addDays((int) $freeDays);

        // Determine chargeable days based on gate out
        $gateOutDate = $detentionData['gate_out_date'] ?? null;
        $chargeableDays = 0;
        if ($gateOutDate) {
            // Calculate days from free_time_expiry to gate_out
            $daysDiff = $gateOutDate->diff($freeTimeExpiryDate)->days;
            $chargeableDays = max(0, $daysDiff);
        } elseif ($this->isFreeTimeExpired()) {
            // If free time already expired, all days since expiry are chargeable
            $chargeableDays = max(0, now()->diff($freeTimeExpiryDate)->days);
        }

        $totalCharges = $chargeableDays * $dailyRate;

        $record = new ContainerDetentionDemurrage;
        $record->tenant_id = $this->shipment->tenant_id;
        $record->container_id = $containerId;
        $record->arrival_date = $arrivalDate;
        $record->free_time_expiry_date = $freeTimeExpiryDate;
        $record->charge_start_date = $chargeStartDate;
        $record->free_days_allotted = $freeDays;
        $record->chargeable_days = $chargeableDays;
        $record->daily_rate = $dailyRate;
        $record->total_charges = $totalCharges;
        $record->payment_status = 'unpaid';

        if (! $record->validateRequiredFields()) {
            return ['success' => false, 'errors' => $record->validateRequiredFields()];
        }

        $record->save();

        return [
            'success' => true,
            'record' => $record,
            'message' => 'Detention/demurrage record created successfully',
            'free_time_expired' => $record->isFreeTimeExpired(),
            'chargeable_days' => $chargeableDays,
            'total_charges' => $totalCharges,
        ];
    }

    /**
     * Update detention/demurrage record with gate out date
     * and recalculate charges.
     */
    public function updateDetentionDemurrageGateOut(string $recordId, string $gateOutDate): mixed
    {
        $record = ContainerDetentionDemurrage::where('id', $recordId)
            ->where('tenant_id', $this->shipment->tenant_id)
            ->first();

        if (! $record) {
            return ['success' => false, 'error' => 'Detention/demurrage record not found'];
        }

        $record->gate_out_date = $gateOutDate;
        $record->save();

        // Recalculate chargeable days
        $freeExpiry = $record->free_time_expiry_date;
        $arrival = $record->arrival_date;

        if ($freeExpiry && $arrival) {
            $daysDiff = $gateOutDate->diff($freeExpiry)->days;
            $record->chargeable_days = max(0, $daysDiff);

            // Recalculate total charges
            $record->total_charges = $record->chargeable_days * $record->daily_rate;
            $record->save();
        }

        return ['success' => true, 'record' => $record];
    }

    /**
     * Create container load plans from shipment items
     */
    protected function createLoadPlans(Container $container): void
    {
        // Get all items for this shipment
        $items = $this->shipment->items();

        foreach ($items as $item) {
            $loadPlan = new ContainerLoadPlan;
            $loadPlan->tenant_id = $container->tenant_id;
            $loadPlan->container_id = $container->id;
            $loadPlan->product_id = $item->product_id;
            $loadPlan->quantity_in_container = $item->quantity;
            $loadPlan->cbm_in_container = $item->total_volume_cbm;
            $loadPlan->weight_kg_in_container = $item->total_weight_kg;

            // Position can be assigned later
            $loadPlan->position_row = null;
            $loadPlan->position_tier = null;
            $loadPlan->position_side = null;

            // Basic packing instruction
            $loadPlan->packing_instructions = "Handle with care - {$item->product_name}";

            $loadPlan->save();
        }
    }

    /**
     * Update milestone with authorized exception reason
     *
     * @return array
     */
    public function updateMilestoneException(string $milestoneName, string $reason): mixed
    {
        if (empty($reason)) {
            return ['success' => false, 'error' => 'Reason is mandatory for authorized exceptions'];
        }

        // Find the latest milestone of this type
        $milestone = ShipmentMilestone::where('shipment_id', $this->shipment->id)
            ->where('milestone', $milestoneName)
            ->latest('milestone_date')
            ->first();

        if (! $milestone) {
            return ['success' => false, 'error' => "Milestone {$milestoneName} not found"];
        }

        $milestone->reason_override = $reason;
        $milestone->save();

        return ['success' => true, 'milestone' => $milestone];
    }

    /**
     * Generate unique shipment number
     * Format: SHIP-YYYYMMDD-XXXX
     */
    protected function generateShipmentNumber(): string
    {
        $datePart = now()->format('Ymd');
        $prefix = "SHIP-{$datePart}-";

        // Check for existing shipment numbers with this prefix
        $count = Shipment::where('shipment_number', 'like', "{$prefix}%")
            ->count();

        return "{$prefix}".str_pad($count + 1, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Get shipment summary with all related data
     */
    public function getSummary(): array
    {
        $totalWeight = 0;
        $totalVolume = 0;

        foreach ($this->shipment->items as $item) {
            $totalWeight += (float) $item->total_weight_kg;
            $totalVolume += (float) $item->total_volume_cbm;
        }

        $containerCount = count($this->containers);

        $latestMilestone = $this->shipment->milestones()
            ->latest('milestone_date')
            ->first();

        $currentStatus = $latestMilestone?->getMilestoneDisplay() ?? 'pending';

        return [
            'shipment_number' => $this->shipment->shipment_number,
            'transport_mode' => $this->shipment->getTransportModeDisplay(),
            'status' => $currentStatus,
            'export_order_id' => $this->shipment->export_order_id,
            'pol_code' => $this->shipment->pol_code,
            'pod_code' => $this->shipment->pod_code,
            'vessel_name' => $this->shipment->vessel_name,
            'voyage_number' => $this->shipment->voyage_number,
            'flight_number' => $this->shipment->flight_number,
            'etd' => $this->shipment->etd?->format('Y-m-d'),
            'eta' => $this->shipment->eta?->format('Y-m-d'),
            'total_items' => $this->shipment->items->count(),
            'total_weight_kg' => number_format($totalWeight, 2),
            'total_volume_cbm' => number_format($totalVolume, 4),
            'container_count' => $containerCount,
            'milestone_count' => count($this->milestones),
            'current_status' => $currentStatus,
        ];
    }

    /**
     * Check if shipment can transition to a new milestone
     *
     * @return array|bool true if valid, or error array
     */
    public function canTransitionTo(string $newMilestone): mixed
    {
        $currentStatus = $this->shipment->status;
        $validNext = $this->getValidNextMilestones($currentStatus);

        if (in_array($newMilestone, $validNext, true)) {
            return true;
        }

        // Check if it's an authorized exception
        $exceptionMilestones = [
            'customs_cleared', // could be early with reason
            'cargo_loaded',    // could be early with reason
        ];

        if (in_array($newMilestone, $exceptionMilestones, true)) {
            return [
                'requires_exception' => true,
                'message' => "Transition to {$newMilestone} requires authorized exception reason",
            ];
        }

        return [
            'success' => false,
            'error' => "Cannot transition from {$currentStatus} to {$newMilestone}",
            'valid_next' => array_map(fn ($m) => $m->getMilestoneDisplay(), $validNext),
        ];
    }
}
