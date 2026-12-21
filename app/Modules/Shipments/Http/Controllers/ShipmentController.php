<?php

declare(strict_types=1);

namespace App\Modules\Shipments\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ExportOrders\Models\ExportOrder;
use App\Modules\Shipments\Models\Container;
use App\Modules\Shipments\Models\Shipment;
use App\Modules\Shipments\Services\ShipmentService;
use Illuminate\Http\Request;
use Inertia\Response;

class ShipmentController extends Controller
{
    /** @var ShipmentService */
    protected $service;

    public function __construct(ShipmentService $service)
    {
        $this->service = $service;
    }

    /**
     * Display shipment listing (index).
     * Tenant-scoped - shows shipments for current tenant only.
     */
    public function index(Request $request): Response
    {
        $tenantId = $request->user()->current_tenant_id ?? null;

        $query = Shipment::with(['exportOrder', 'milestones', 'containers'])
            ->where(fn ($query) => $query->whereNull('tenant_id') || $query->where('tenant_id', $tenantId));

        // Filters
        $status = $request->query('status');
        if ($status) {
            $query->where('status', $status);
        }

        $transportMode = $request->query('transport_mode');
        if ($transportMode) {
            $query->where('transport_mode', $transportMode);
        }

        $shipments = $query->orderBy('created_at', 'desc')->paginate(20);

        return Inertia::render('Shipments/Index', [
            'shipments' => $shipments->map(function ($shipment) {
                return $this->service->getSummary();
            })->with('i', ($request->input('page', 1) - 1) * $shipments->perPage()),
            'filters' => [
                'status' => $status,
                'transport_mode' => $transportMode,
            ],
            'can' => [
                'create' => $request->user()->canCreateShipment(),
            ],
        ]);
    }

    /**
     * Show shipment creation form.
     */
    public function create(Request $request): Response
    {
        $exportOrders = ExportOrder::where(fn ($q) => $q->whereNull('tenant_id') || $q->where('tenant_id', $request->user()->current_tenant_id ?? null)
        )->get(['id', 'order_number', 'status']);

        return Inertia::render('Shipments/Create', [
            'exportOrders' => $exportOrders->pluck('order_number', 'id')->toArray(),
            'transportModes' => ['sea', 'air', 'road', 'rail', 'multimodal'],
            'filenames' => [],
        ]);
    }

    /**
     * Store a new shipment.
     */
    public function store(Request $request): Response
    {
        $data = $request->validate([
            'export_order_id' => 'nullable|uuid|exists:export_orders,id',
            'tenant_id' => 'nullable|uuid',
            'shipment_number' => 'required|string|max:64',
            'transport_mode' => 'required|in:sea,air,road,rail,multimodal',
            'pol_code' => 'required|string|max:48',
            'pod_code' => 'required|string|max:48',
            'vessel_name' => 'nullable|string|max:120',
            'voyage_number' => 'nullable|string|max:32',
            'flight_number' => 'nullable|string|max:32',
            'etd' => 'nullable|date',
            'eta' => 'nullable|date',
            'booking_ref' => 'nullable|string|max:64',
            'bl_awb_ref' => 'nullable|string|max:64',
            'status' => 'required|string|max:32',
        ]);

        $user = $request->user();

        $result = $this->service->initializeShipment($data, $user);

        if ($result['success']) {
            return redirect()
                ->route('shipments.show', $result['shipment']->id)
                ->with('status', 'Shipment created successfully.');
        }

        return back()
            ->withErrors($result['errors'])
            ->withInput()
            ->with('status', 'Failed to create shipment.');
    }

    /**
     * Show shipment details.
     */
    public function show(Request $request, Shipment $shipment): Response
    {
        // Verify tenant access
        $tenantId = $request->user()->current_tenant_id ?? null;
        if ($tenantId && $shipment->tenant_id && $shipment->tenant_id != $tenantId) {
            abort(403, 'Unauthorized access to this shipment.');
        }

        $summary = $this->service->getSummary();

        // Get milestones
        $milestones = $shipment->milestones()
            ->with('author')
            ->latest('milestone_date')
            ->get()
            ->map(function ($m) {
                return [
                    'id' => $m->id,
                    'milestone' => $m->milestone,
                    'display' => $m->getMilestoneDisplay(),
                    'notes' => $m->notes,
                    'date' => $m->milestone_date?->format('Y-m-d'),
                    'author' => $m->author?->name,
                    'reason_override' => $m->reason_override,
                ];
            })
            ->toArray();

        // Get containers
        $containers = $shipment->containers()
            ->with(['loadPlans' => function ($q) {
                $q->with('product');
            }])
            ->get()
            ->map(function ($c) {
                return [
                    'id' => $c->id,
                    'container_number' => $c->container_number,
                    'seal_number' => $c->seal_number,
                    'type' => $c->getContainerTypeDisplay(),
                    'size' => $c->getContainerSizeDisplay(),
                    'status' => $c->is_allocated ? 'Allocated' : 'Not Allocated',
                    'is_stuffed' => $c->is_stuffed,
                    'cargo_weight_kg' => $c->cargo_weight_kg,
                    'cbm' => $c->cbm,
                    'payload_utilization' => $c->getPayloadUtilizationPercent(),
                    'exceeds_gross' => $c->exceedsMaxGrossWeight(),
                ];
            })
            ->toArray();

        // Get items
        $items = $shipment->items()
            ->with('product')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'product_sku' => $item->product_sku,
                    'product_name' => $item->product_name,
                    'quantity' => $item->quantity,
                    'unit_weight_kg' => $item->unit_weight_kg,
                    'total_weight_kg' => $item->total_weight_kg,
                    'unit_volume_cbm' => $item->unit_volume_cbm,
                    'total_volume_cbm' => $item->total_volume_cbm,
                    'package_type' => $item->package_type,
                    'incoterm_code' => $item->incoterm_code,
                ];
            })
            ->toArray();

        return Inertia::render('Shipments/Show', [
            'shipment' => [
                'id' => $shipment->id,
                'shipment_number' => $shipment->shipment_number,
                'transport_mode' => $shipment->getTransportModeDisplay(),
                'status' => $shipment->status,
                'pol_code' => $shipment->pol_code,
                'pod_code' => $shipment->pod_code,
                'vessel_name' => $shipment->vessel_name,
                'voyage_number' => $shipment->voyage_number,
                'flight_number' => $shipment->flight_number,
                'etd' => $shipment->etd?->format('Y-m-d'),
                'eta' => $shipment->eta?->format('Y-m-d'),
                'booking_ref' => $shipment->booking_ref,
                'bl_awb_ref' => $shipment->bl_awb_ref,
            ],
            'summary' => $summary,
            'milestones' => $milestones,
            'containers' => $containers,
            'items' => $items,
            'canEdit' => $request->user()->canEditShipment($shipment),
            'canDelete' => $request->user()->canDeleteShipment($shipment),
        ]);
    }

    /**
     * Show shipment editing form.
     */
    public function edit(Request $request, Shipment $shipment): Response
    {
        $this->authorize('edit', $shipment);

        $exportOrders = ExportOrder::where(fn ($q) => $q->whereNull('tenant_id') || $q->where('tenant_id', $request->user()->current_tenant_id ?? null)
        )->get(['id', 'order_number', 'status']);

        return Inertia::render('Shipments/Edit', [
            'shipment' => [
                'id' => $shipment->id,
                'shipment_number' => $shipment->shipment_number,
                'transport_mode' => $shipment->transport_mode,
                'pol_code' => $shipment->pol_code,
                'pod_code' => $shipment->pod_code,
                'vessel_name' => $shipment->vessel_name,
                'voyage_number' => $shipment->voyage_number,
                'flight_number' => $shipment->flight_number,
                'etd' => $shipment->etd?->format('Y-m-d'),
                'eta' => $shipment->eta?->format('Y-m-d'),
                'booking_ref' => $shipment->booking_ref,
                'bl_awb_ref' => $shipment->bl_awb_ref,
                'status' => $shipment->status,
            ],
            'exportOrders' => $exportOrders->pluck('order_number', 'id')->toArray(),
            'transportModes' => ['sea', 'air', 'road', 'rail', 'multimodal'],
        ]);
    }

    /**
     * Update shipment details.
     */
    public function update(Request $request, Shipment $shipment): Response
    {
        $this->authorize('edit', $shipment);

        $data = $request->validate([
            'export_order_id' => 'nullable|uuid|exists:export_orders,id',
            'transport_mode' => 'sometimes|required|in:sea,air,road,rail,multimodal',
            'pol_code' => 'sometimes|required|string|max:48',
            'pod_code' => 'sometimes|required|string|max:48',
            'vessel_name' => 'nullable|string|max:120',
            'voyage_number' => 'nullable|string|max:32',
            'flight_number' => 'nullable|string|max:32',
            'etd' => 'nullable|date',
            'eta' => 'nullable|date',
            'booking_ref' => 'nullable|string|max:64',
            'bl_awb_ref' => 'nullable|string|max:64',
            'status' => 'sometimes|required|string|max:32',
        ]);

        $user = $request->user();

        // Update shipment fields
        if (array_key_exists('transport_mode', $data)) {
            if (! $this->service->shipment->validateTransportMode()) {
                return back()
                    ->withErrors(['transport_mode' => 'Invalid transport mode'])
                    ->withInput();
            }
            $shipment->transport_mode = $data['transport_mode'];
        }

        if (array_key_exists('pol_code', $data)) {
            $shipment->pol_code = $data['pol_code'];
        }
        if (array_key_exists('pod_code', $data)) {
            $shipment->pod_code = $data['pod_code'];
        }
        if (array_key_exists('vessel_name', $data)) {
            $shipment->vessel_name = $data['vessel_name'];
        }
        if (array_key_exists('voyage_number', $data)) {
            $shipment->voyage_number = $data['voyage_number'];
        }
        if (array_key_exists('flight_number', $data)) {
            $shipment->flight_number = $data['flight_number'];
        }
        if (array_key_exists('etd', $data)) {
            $shipment->etd = $data['etd'];
        }
        if (array_key_exists('eta', $data)) {
            $shipment->eta = $data['eta'];
        }
        if (array_key_exists('booking_ref', $data)) {
            $shipment->booking_ref = $data['booking_ref'];
        }
        if (array_key_exists('bl_awb_ref', $data)) {
            $shipment->bl_awb_ref = $data['bl_awb_ref'];
        }
        if (array_key_exists('status', $data)) {
            $shipment->status = $data['status'];
        }

        $shipment->save();

        // Create milestone for the update
        if ($user) {
            $this->service->createMilestone(
                'production_scheduled', // generic update milestone
                "Shipment updated by {$user->name}",
                $user
            );
        }

        return redirect()
            ->route('shipments.show', $shipment->id)
            ->with('status', 'Shipment updated successfully.');
    }

    /**
     * Create shipment milestone.
     */
    public function milestone(Request $request, Shipment $shipment): Response
    {
        $this->authorize('edit', $shipment);

        $data = $request->validate([
            'milestone' => 'required|string',
            'notes' => 'nullable|string',
            'reason_override' => 'nullable|string', // mandatory for exceptions
        ]);

        $user = $request->user();

        $result = $this->service->createMilestone(
            $data['milestone'],
            $data['notes'],
            $user,
            $data['reason_override'] ?? null
        );

        if (is_array($result) && isset($result['error'])) {
            return back()
                ->withErrors($result)
                ->withInput();
        }

        return back()
            ->with('status', 'Milestone updated successfully.')
            ->with('milestone', $result['milestone']->getMilestoneDisplay());
    }

    /**
     * Allocate container to shipment.
     */
    public function allocateContainer(Request $request, Shipment $shipment): Response
    {
        $this->authorize('edit', $shipment);

        $data = $request->validate([
            'container_number' => 'required|string|max:24',
            'seal_number' => 'nullable|string|max:32',
            'container_type' => 'required|string|in:FE,HC,OT,RF,FL,BG',
            'container_size' => 'required|string|in:20,40,40HQ',
            'tare_weight_kg' => 'required|numeric|min:0',
            'max_gross_weight_kg' => 'required|numeric|min:0',
            'max_payload_kg' => 'required|numeric|min:0',
            'verified_gross_mass_kg' => 'nullable|numeric',
            'cargo_weight_kg' => 'required|numeric|min:0',
            'cbm' => 'required|numeric|min:0',
            'stuffing_location' => 'nullable|string|max:200',
            'stuffing_date' => 'nullable|date',
        ]);

        $user = $request->user();

        $result = $this->service->allocateContainer($data, $user);

        if (is_array($result) && isset($result['error'])) {
            return back()
                ->withErrors($result)
                ->withInput();
        }

        return back()
            ->with('status', 'Container allocated successfully.')
            ->with('container', $result['container']->container_number);
    }

    /**
     * Add shipment item.
     */
    public function item(Request $request, Shipment $shipment): Response
    {
        $this->authorize('edit', $shipment);

        $data = $request->validate([
            'product_sku' => 'required|string|max:64',
            'product_name' => 'required|string|max:200',
            'quantity' => 'required|numeric|min:0.01',
            'unit_weight_kg' => 'required|numeric|min:0',
            'unit_volume_cbm' => 'required|numeric|min:0',
            'package_type' => 'nullable|string|max:32',
            'units_per_package' => 'nullable|numeric',
            'number_of_packages' => 'nullable|numeric|min:1',
            'incoterm_code' => 'nullable|string|max:16',
        ]);

        $user = $request->user();

        $result = $this->service->addItem($data, $user);

        if (is_array($result) && isset($result['error'])) {
            return back()
                ->withErrors($result)
                ->withInput();
        }

        return back()
            ->with('status', 'Item added successfully.');
    }

    /**
     * Check if shipment can transition to new milestone.
     */
    public function canTransition(Request $request, Shipment $shipment): Response
    {
        $this->authorize('view', $shipment);

        $data = $request->validate([
            'new_milestone' => 'required|string',
        ]);

        $result = $this->service->canTransitionTo($data['new_milestone']);

        if ($result === true) {
            return ['success' => true, 'message' => 'Valid transition'];
        }

        return ['success' => false, 'error' => $result['error'], 'requires_exception' => $result ?? false];
    }
}
