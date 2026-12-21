<?php

declare(strict_types=1);

namespace App\Modules\Shipments\Http\Controllers;

use App\Modules\Documents\Services\DocumentEngineService;
use App\Modules\Shipments\Services\ShipmentDocumentService;
use App\Modules\Shipments\Services\ShipmentService;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

final class ShipmentController
{
    public function __construct(
        private readonly TenantContext $context,
        private readonly ShipmentService $shipments,
        private readonly ShipmentDocumentService $shipmentDocs,
        private readonly DocumentEngineService $docEngine,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request): Response
    {
        $tenantId = $this->context->tenantId();
        $status = trim((string) $request->query('status', ''));
        $mode = trim((string) $request->query('transport_mode', ''));
        $search = trim((string) $request->query('q', ''));

        $query = DB::table('shipments as s')
            ->leftJoin('export_orders as eo', fn ($j) => $j->on('eo.id', '=', 's.export_order_id')->on('eo.tenant_id', '=', 's.tenant_id'))
            ->where('s.tenant_id', $tenantId)
            ->select([
                's.id',
                's.shipment_number',
                's.transport_mode',
                's.pol_code',
                's.pod_code',
                's.vessel_name',
                's.etd',
                's.eta',
                's.booking_ref',
                's.bl_awb_ref',
                's.status',
                's.created_at',
                'eo.order_number as export_order_number',
            ]);

        if ($status !== '') {
            $query->where('s.status', $status);
        }
        if ($mode !== '') {
            $query->where('s.transport_mode', $mode);
        }
        if ($search !== '') {
            $query->where(function ($sub) use ($search): void {
                $sub->where('s.shipment_number', 'ilike', "%{$search}%")
                    ->orWhere('s.pol_code', 'ilike', "%{$search}%")
                    ->orWhere('s.pod_code', 'ilike', "%{$search}%")
                    ->orWhere('s.booking_ref', 'ilike', "%{$search}%")
                    ->orWhere('s.bl_awb_ref', 'ilike', "%{$search}%");
            });
        }

        $rows = $query->orderByDesc('s.created_at')->limit(100)->get()->all();

        $exportOrders = DB::table('export_orders')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('order_date')
            ->limit(50)
            ->get(['id', 'order_number', 'port_of_loading', 'port_of_discharge', 'shipment_mode'])
            ->all();

        return Inertia::render('Shipments/Index', [
            'shipments' => $rows,
            'exportOrders' => $exportOrders,
            'filters' => [
                'status' => $status,
                'transport_mode' => $mode,
                'q' => $search,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'export_order_id' => ['nullable', 'uuid'],
            'shipment_number' => ['nullable', 'string', 'max:64'],
            'transport_mode' => ['required', 'in:sea,air,road,rail,multimodal'],
            'pol_code' => ['required', 'string', 'max:48'],
            'pod_code' => ['required', 'string', 'max:48'],
            'place_of_receipt' => ['nullable', 'string', 'max:120'],
            'final_destination' => ['nullable', 'string', 'max:200'],
            'vessel_name' => ['nullable', 'string', 'max:120'],
            'voyage_number' => ['nullable', 'string', 'max:32'],
            'flight_number' => ['nullable', 'string', 'max:32'],
            'etd' => ['nullable', 'date'],
            'eta' => ['nullable', 'date'],
            'booking_ref' => ['nullable', 'string', 'max:64'],
            'bl_awb_ref' => ['nullable', 'string', 'max:64'],
        ]);

        if (! empty($validated['export_order_id'])) {
            $orderExists = DB::table('export_orders')
                ->where('tenant_id', $tenantId)
                ->where('id', $validated['export_order_id'])
                ->exists();
            if (! $orderExists) {
                return back()->withErrors(['export_order_id' => 'Export order not found in this workspace.']);
            }
        }

        $shipmentId = $this->shipments->createShipment($tenantId, $request->user()?->id, $validated);
        $this->shipmentDocs->initializeChecklist($tenantId, $shipmentId, (string) $validated['transport_mode']);

        return redirect()->route('shipments.show', $shipmentId)->with('success', 'Shipment created and document checklist initialized.');
    }

    public function show(string $shipment): Response
    {
        $tenantId = $this->context->tenantId();

        $record = DB::table('shipments as s')
            ->leftJoin('export_orders as eo', fn ($j) => $j->on('eo.id', '=', 's.export_order_id')->on('eo.tenant_id', '=', 's.tenant_id'))
            ->where('s.tenant_id', $tenantId)
            ->where('s.id', $shipment)
            ->select(['s.*', 'eo.order_number as export_order_number'])
            ->first();

        if (! $record) {
            abort(404);
        }

        // Ensure checklist exists for shipments created prior to Phase 3.4
        $this->shipmentDocs->initializeChecklist($tenantId, $shipment, (string) $record->transport_mode);

        $milestones = DB::table('shipment_milestones')
            ->where('tenant_id', $tenantId)
            ->where('shipment_id', $shipment)
            ->orderByDesc('created_at')
            ->get()
            ->all();

        $containers = DB::table('containers')
            ->where('tenant_id', $tenantId)
            ->where('shipment_id', $shipment)
            ->orderBy('created_at')
            ->get()
            ->all();

        $freightQuotes = DB::table('freight_quotes')
            ->where('tenant_id', $tenantId)
            ->where('shipment_id', $shipment)
            ->orderBy('quoted_freight_rate')
            ->get()
            ->all();

        $freightExpenses = DB::table('freight_expenses')
            ->where('tenant_id', $tenantId)
            ->where('shipment_id', $shipment)
            ->orderByDesc('created_at')
            ->get()
            ->all();

        $checklist = DB::table('shipment_document_checklists')
            ->where('tenant_id', $tenantId)
            ->where('shipment_id', $shipment)
            ->orderBy('document_category')
            ->orderBy('document_name')
            ->get()
            ->all();

        $documents = DB::table('document_records')
            ->where('tenant_id', $tenantId)
            ->where('source_type', 'shipment')
            ->where('source_id', $shipment)
            ->orderByDesc('created_at')
            ->get()
            ->all();

        $estTotal = BigDecimal::zero();
        $actTotal = BigDecimal::zero();
        foreach ($freightExpenses as $exp) {
            $estTotal = $estTotal->plus(BigDecimal::of((string) ($exp->estimated_amount ?? '0')));
            $actTotal = $actTotal->plus(BigDecimal::of((string) ($exp->expense_amount ?? '0')));
        }

        return Inertia::render('Shipments/Show', [
            'shipment' => $record,
            'milestones' => $milestones,
            'availableMilestones' => ShipmentService::MILESTONES,
            'containers' => $containers,
            'freightQuotes' => $freightQuotes,
            'freightExpenses' => $freightExpenses,
            'freightTotals' => [
                'estimated' => $estTotal->toScale(4, RoundingMode::HalfUp)->__toString(),
                'actual' => $actTotal->toScale(4, RoundingMode::HalfUp)->__toString(),
            ],
            'checklist' => $checklist,
            'documents' => $documents,
            'shippingTemplates' => array_keys(ShipmentDocumentService::CHECKLIST_DEFINITIONS),
        ]);
    }

    public function milestone(Request $request, string $shipment): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'milestone' => ['required', 'string', 'max:48'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'reason_override' => ['nullable', 'string', 'max:255'],
            'milestone_date' => ['nullable', 'date'],
        ]);

        try {
            $this->shipments->recordMilestone(
                $tenantId,
                $shipment,
                $request->user()?->id,
                $validated['milestone'],
                $validated['notes'] ?? null,
                $validated['reason_override'] ?? null,
                $validated['milestone_date'] ?? null,
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['milestone' => $e->getMessage()]);
        }

        return back()->with('success', 'Shipment milestone recorded.');
    }

    public function allocateContainer(Request $request, string $shipment): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'container_number' => ['required', 'string', 'max:24'],
            'seal_number' => ['nullable', 'string', 'max:32'],
            'container_type' => ['required', 'string', 'max:16'],
            'container_size' => ['required', 'in:20,40,40HQ'],
            'tare_weight_kg' => ['required', 'numeric', 'min:0'],
            'max_gross_weight_kg' => ['required', 'numeric', 'min:0'],
            'max_payload_kg' => ['required', 'numeric', 'min:0'],
            'cargo_weight_kg' => ['required', 'numeric', 'min:0'],
            'cbm' => ['required', 'numeric', 'min:0'],
            'stuffing_location' => ['nullable', 'string', 'max:200'],
            'stuffing_date' => ['nullable', 'date'],
            'override_payload' => ['nullable', 'boolean'],
            'override_reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->shipments->allocateContainer($tenantId, $shipment, $request->user()?->id, $validated);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['container_number' => $e->getMessage()]);
        }

        return back()->with('success', 'Container allocated to shipment.');
    }

    public function recordVgm(Request $request, string $shipment): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'container_id' => ['required', 'uuid'],
            'vgm_method' => ['required', 'in:weighed,summed'],
            'vgm_weight_kg' => ['required', 'numeric', 'min:0.01'],
            'recorded_by' => ['required', 'string', 'max:160'],
            'recorded_on' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->shipments->recordVgm($tenantId, $shipment, $validated['container_id'], $request->user()?->id, $validated);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['vgm_weight_kg' => $e->getMessage()]);
        }

        return back()->with('success', 'SOLAS VGM record saved.');
    }

    public function addExpense(Request $request, string $shipment): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'expense_type' => ['required', 'string', 'max:48'],
            'estimated_amount' => ['nullable', 'numeric', 'min:0'],
            'expense_amount' => ['required', 'numeric', 'min:0'],
            'expense_currency' => ['required', 'string', 'size:3'],
            'allocation_method' => ['required', 'in:shipment,container,weight,volume,value'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->shipments->addFreightExpense($tenantId, $shipment, $request->user()?->id, $validated);

        return back()->with('success', 'Freight expense recorded.');
    }

    public function generateDocument(Request $request, string $shipment): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'template_code' => ['required', 'string', 'max:64'],
        ]);

        try {
            $docId = $this->docEngine->generateAndStore(
                tenantId: $tenantId,
                sourceType: 'shipment',
                sourceId: $shipment,
                templateCode: $validated['template_code'],
                actorId: $request->user()?->id,
            );

            $this->shipmentDocs->linkGeneratedDocument($tenantId, $shipment, $validated['template_code'], $docId);
        } catch (\Throwable $e) {
            return back()->withErrors(['template_code' => $e->getMessage()]);
        }

        return back()->with('success', 'Shipping document PDF generated and linked to checklist.');
    }

    public function updateChecklistItem(Request $request, string $shipment, string $item): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'status' => ['required', 'string', 'max:32'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'issuer_name' => ['nullable', 'string', 'max:160'],
            'issued_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->shipmentDocs->updateChecklistItem($tenantId, $shipment, $item, $request->user()?->id, $validated);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', 'Document checklist item updated.');
    }

    public function attachChecklistFile(Request $request, string $shipment, string $item): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,png,jpg,jpeg,webp'],
        ]);

        try {
            $this->shipmentDocs->attachFile($tenantId, $shipment, $item, $request->user()?->id, $validated['file']);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return back()->with('success', 'Private document attachment uploaded.');
    }

    public function downloadChecklistFile(Request $request, string $shipment, string $item): HttpResponse
    {
        $tenantId = $this->context->tenantId();
        $record = DB::table('shipment_document_checklists')
            ->where('tenant_id', $tenantId)
            ->where('shipment_id', $shipment)
            ->where('id', $item)
            ->first();

        if (! $record || ! $record->attachment_path || ! $record->attachment_disk) {
            abort(404);
        }

        $disk = Storage::disk((string) $record->attachment_disk);
        if (! $disk->exists((string) $record->attachment_path)) {
            abort(404);
        }

        $this->audit->record(
            action: 'shipment.document_attachment_downloaded',
            resourceType: 'shipment_document_checklist',
            resourceId: $item,
            after: ['filename' => $record->attachment_filename],
            tenantId: $tenantId,
            actorUserId: $request->user()?->id,
        );

        return response((string) $disk->get((string) $record->attachment_path), 200, [
            'Content-Type' => (string) ($record->attachment_mime ?: 'application/octet-stream'),
            'Content-Disposition' => 'attachment; filename="'.addslashes((string) $record->attachment_filename).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
