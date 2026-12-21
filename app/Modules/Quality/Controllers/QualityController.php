<?php

declare(strict_types=1);

namespace App\Modules\Quality\Controllers;

use App\Modules\Quality\Services\QualityAndProcessingService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

final class QualityController
{
    public function __construct(
        private readonly TenantContext $context,
        private readonly QualityAndProcessingService $service,
    ) {}

    public function index(Request $request): Response
    {
        $tenantId = $this->context->tenantId();
        $tab = (string) $request->query('tab', 'inspections');

        $inspections = DB::table('quality_inspections as qi')
            ->leftJoin('inventory_batches as b', fn ($j) => $j->on('b.id', '=', 'qi.batch_id')->on('b.tenant_id', '=', 'qi.tenant_id'))
            ->leftJoin('products as p', fn ($j) => $j->on('p.id', '=', 'qi.product_id')->on('p.tenant_id', '=', 'qi.tenant_id'))
            ->where('qi.tenant_id', $tenantId)
            ->select(['qi.*', 'b.internal_batch_number', 'p.name as product_name'])
            ->orderByDesc('qi.created_at')
            ->limit(100)
            ->get()
            ->all();

        $processingBatches = DB::table('processing_batches as pb')
            ->leftJoin('inventory_batches as ib', fn ($j) => $j->on('ib.id', '=', 'pb.input_batch_id')->on('ib.tenant_id', '=', 'pb.tenant_id'))
            ->leftJoin('inventory_batches as ob', fn ($j) => $j->on('ob.id', '=', 'pb.output_batch_id')->on('ob.tenant_id', '=', 'pb.tenant_id'))
            ->where('pb.tenant_id', $tenantId)
            ->select(['pb.*', 'ib.internal_batch_number as input_batch_number', 'ob.internal_batch_number as output_batch_number'])
            ->orderByDesc('pb.created_at')
            ->limit(100)
            ->get()
            ->all();

        $batches = DB::table('inventory_batches as b')
            ->leftJoin('products as p', fn ($j) => $j->on('p.id', '=', 'b.product_id')->on('p.tenant_id', '=', 'b.tenant_id'))
            ->where('b.tenant_id', $tenantId)
            ->select(['b.id', 'b.internal_batch_number', 'b.quality_status', 'b.available_qty', 'p.name as product_name'])
            ->orderByDesc('b.created_at')
            ->limit(100)
            ->get()
            ->all();

        $parameters = DB::table('quality_parameters')
            ->where('tenant_id', $tenantId)
            ->orderBy('name')
            ->get()
            ->all();

        return Inertia::render('Quality/Index', [
            'tab' => $tab,
            'inspections' => $inspections,
            'processingBatches' => $processingBatches,
            'batches' => $batches,
            'parameters' => $parameters,
        ]);
    }

    public function storeInspection(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'batch_id' => ['required', 'uuid'],
            'inspection_type' => ['required', 'in:incoming,pre_dispatch,pre_shipment,in_process'],
            'status' => ['required', 'in:pending,approved,conditional,held,quarantined,rejected'],
            'lab_name' => ['nullable', 'string', 'max:160'],
            'is_external_lab' => ['nullable', 'boolean'],
            'coa_reference' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'results' => ['nullable', 'array'],
            'results.*.parameter_name' => ['required', 'string', 'max:120'],
            'results.*.measured_value' => ['nullable', 'numeric'],
            'results.*.unit' => ['nullable', 'string', 'max:32'],
            'results.*.spec_min' => ['nullable', 'numeric'],
            'results.*.spec_max' => ['nullable', 'numeric'],
        ]);

        try {
            $this->service->recordInspection($tenantId, $request->user()?->id, $validated, $validated['results'] ?? []);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['inspection' => $e->getMessage()]);
        }

        return redirect('/quality?tab=inspections')->with('success', 'Quality inspection recorded.');
    }

    public function releaseBatch(Request $request, string $batchId): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'status' => ['required', 'in:approved,conditional,held,quarantined,rejected'],
        ]);

        $this->service->applyBatchQualityStatus($tenantId, $batchId, $validated['status'], $request->user()?->id);

        return back()->with('success', 'Batch quality status updated.');
    }

    public function storeProcessing(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'operation_type' => ['required', 'in:cleaning,sorting,grading,repacking,blending'],
            'input_batch_id' => ['required', 'uuid'],
            'input_qty' => ['required', 'numeric', 'min:0.0001'],
            'output_qty' => ['required', 'numeric', 'min:0'],
            'packaging_material_notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->service->processAndPack($tenantId, $request->user()?->id, $validated);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['processing' => $e->getMessage()]);
        }

        return redirect('/quality?tab=processing')->with('success', 'Processing batch completed and output batch traced.');
    }
}
