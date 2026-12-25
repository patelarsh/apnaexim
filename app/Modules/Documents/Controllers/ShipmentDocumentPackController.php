<?php

declare(strict_types=1);

namespace App\Modules\Documents\Controllers;

use App\Modules\AccessControl\Services\PermissionChecker;
use App\Modules\Documents\Jobs\GenerateDocumentPdfJob;
use App\Modules\Documents\Services\DocumentEngineService;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * One Shipment, Multiple Documents workspace (Expodite competitive benchmark).
 * Shares shipment details once and batch-generates selected PDFs via DocumentEngineService.
 */
final class ShipmentDocumentPackController
{
    /** @var list<string> */
    public const PACK_TEMPLATES = [
        'commercial_invoice',
        'packing_list',
        'combined_invoice_packing',
        'shipping_instructions',
        'shipment_advice',
        'bill_of_exchange',
        'bank_covering_letter',
        'certificate_of_origin',
        'vgm_worksheet',
        'cargo_manifest',
    ];

    public function __construct(
        private readonly TenantContext $context,
        private readonly PermissionChecker $permissions,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request): Response
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'documents.view');

        $shipments = DB::table('shipments')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get([
                'id',
                'shipment_number',
                'export_order_id',
                'transport_mode as shipment_mode',
                'pol_code as port_of_loading',
                'pod_code as port_of_discharge',
                'vessel_name',
                'voyage_number',
                'booking_ref as booking_reference',
                'status',
            ]);

        $orders = DB::table('export_orders')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get(['id', 'order_number', 'partner_id', 'incoterm', 'port_of_loading', 'port_of_discharge', 'status']);

        $generated = DB::table('document_records')
            ->where('tenant_id', $tenantId)
            ->whereIn('source_type', ['shipment', 'export_order'])
            ->orderByDesc('created_at')
            ->limit(40)
            ->get(['id', 'document_number', 'template_code', 'source_type', 'source_id', 'status', 'rendered_at']);

        $templates = [];
        foreach (self::PACK_TEMPLATES as $code) {
            $templates[] = [
                'code' => $code,
                ...DocumentEngineService::TEMPLATES[$code],
            ];
        }

        return Inertia::render('Documents/ShipmentPack', [
            'shipments' => $shipments,
            'orders' => $orders,
            'templates' => $templates,
            'generated' => $generated,
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'documents.create');

        $validated = $request->validate([
            'source_type' => ['required', 'in:shipment,export_order'],
            'source_id' => ['required', 'uuid'],
            'template_codes' => ['required', 'array', 'min:1'],
            'template_codes.*' => ['required', 'string', Rule::in(self::PACK_TEMPLATES)],
            'vessel_name' => ['nullable', 'string', 'max:120'],
            'port_of_loading' => ['nullable', 'string', 'max:120'],
            'port_of_discharge' => ['nullable', 'string', 'max:120'],
            'booking_reference' => ['nullable', 'string', 'max:100'],
        ]);

        $sourceType = (string) $validated['source_type'];
        $sourceId = (string) $validated['source_id'];

        if ($sourceType === 'shipment') {
            $exists = DB::table('shipments')->where('tenant_id', $tenantId)->where('id', $sourceId)->exists();
            abort_if(! $exists, 404, 'Shipment not found.');

            $updates = array_filter([
                'vessel_name' => $validated['vessel_name'] ?? null,
                'pol_code' => $validated['port_of_loading'] ?? null,
                'pod_code' => $validated['port_of_discharge'] ?? null,
                'booking_ref' => $validated['booking_reference'] ?? null,
            ], static fn ($v): bool => is_string($v) && $v !== '');

            if ($updates !== []) {
                $updates['updated_at'] = now('UTC');
                DB::table('shipments')->where('tenant_id', $tenantId)->where('id', $sourceId)->update($updates);
            }
        } else {
            $exists = DB::table('export_orders')->where('tenant_id', $tenantId)->where('id', $sourceId)->exists();
            abort_if(! $exists, 404, 'Export order not found.');
        }

        $count = 0;
        $queuedTemplates = [];
        foreach (array_values(array_unique($validated['template_codes'])) as $code) {
            if (! in_array($code, self::PACK_TEMPLATES, true)) {
                continue;
            }
            GenerateDocumentPdfJob::dispatch($tenantId, $sourceType, $sourceId, (string) $code, $userId);
            $queuedTemplates[] = (string) $code;
            $count++;
        }

        $this->audit->record(
            'document.shipment_pack.queued',
            $sourceType,
            $sourceId,
            after: ['count' => $count, 'templates' => $queuedTemplates],
            tenantId: $tenantId,
            actorUserId: $userId,
        );

        return redirect()->route('documents.shipment-pack')
            ->with('success', "Queued {$count} shipping document(s) for background PDF generation.");
    }
}
