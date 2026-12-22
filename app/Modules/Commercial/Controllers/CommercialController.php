<?php

declare(strict_types=1);

namespace App\Modules\Commercial\Controllers;

use App\Modules\AccessControl\Services\PermissionChecker;
use App\Modules\Commercial\Services\CommercialWorkflowService;
use App\Modules\Commercial\Support\CommercialMath;
use App\Support\TenantContext;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final class CommercialController
{
    public function __construct(
        private readonly TenantContext $context,
        private readonly CommercialWorkflowService $workflow,
        private readonly PermissionChecker $permissions,
    ) {}

    public function index(Request $request): Response
    {
        $tenantId = $this->context->tenantId();
        $this->permissions->assertOrgPermission($tenantId, (string) $request->user()?->id, 'sales.view');
        $tab = (string) $request->query('tab', 'quotations');

        $counts = [
            'inquiries' => DB::table('inquiries')->where('tenant_id', $tenantId)->count(),
            'quotations' => DB::table('quotations')->where('tenant_id', $tenantId)->count(),
            'proforma_invoices' => DB::table('proforma_invoices')->where('tenant_id', $tenantId)->count(),
            'sales_contracts' => DB::table('sales_contracts')->where('tenant_id', $tenantId)->count(),
            'export_orders' => DB::table('export_orders')->where('tenant_id', $tenantId)->count(),
            'commercial_invoices' => DB::table('commercial_invoices')->where('tenant_id', $tenantId)->count(),
            'packing_lists' => DB::table('packing_lists')->where('tenant_id', $tenantId)->count(),
            'adjustment_notes' => DB::table('adjustment_notes')->where('tenant_id', $tenantId)->count(),
        ];

        $partners = DB::table('business_partners')
            ->where('tenant_id', $tenantId)
            ->orderBy('company_name')
            ->get(['id', 'company_name', 'country_code', 'preferred_currency'])
            ->all();

        $products = DB::table('products')
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'sku', 'name', 'hs_code', 'uom_code', 'selling_price', 'currency_code'])
            ->all();

        $costings = DB::table('costing_sheets')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->limit(25)
            ->get(['id', 'costing_number', 'title', 'incoterm_code', 'quote_currency', 'selling_price_quote'])
            ->all();

        $rows = match ($tab) {
            'inquiries' => DB::table('inquiries as t')
                ->join('business_partners as p', fn ($j) => $j->on('p.id', '=', 't.partner_id')->on('p.tenant_id', '=', 't.tenant_id'))
                ->where('t.tenant_id', $tenantId)
                ->select(['t.id', 't.inquiry_number as number', 'p.company_name as partner', 't.inquiry_date as doc_date', 't.incoterm', 't.currency_code', 't.status'])
                ->orderByDesc('t.created_at')
                ->limit(100)
                ->get()
                ->all(),
            'proforma_invoices' => DB::table('proforma_invoices as t')
                ->join('business_partners as p', fn ($j) => $j->on('p.id', '=', 't.partner_id')->on('p.tenant_id', '=', 't.tenant_id'))
                ->where('t.tenant_id', $tenantId)
                ->select(['t.id', 't.pi_number as number', 'p.company_name as partner', 't.pi_date as doc_date', 't.incoterm', 't.currency_code', 't.total_amount', 't.status', 't.is_finalized'])
                ->orderByDesc('t.created_at')
                ->limit(100)
                ->get()
                ->all(),
            'sales_contracts' => DB::table('sales_contracts as t')
                ->join('business_partners as p', fn ($j) => $j->on('p.id', '=', 't.partner_id')->on('p.tenant_id', '=', 't.tenant_id'))
                ->where('t.tenant_id', $tenantId)
                ->select(['t.id', 't.contract_number as number', 'p.company_name as partner', 't.contract_date as doc_date', 't.incoterm', 't.currency_code', 't.total_amount', 't.status', 't.is_finalized'])
                ->orderByDesc('t.created_at')
                ->limit(100)
                ->get()
                ->all(),
            'export_orders' => DB::table('export_orders as t')
                ->join('business_partners as p', fn ($j) => $j->on('p.id', '=', 't.partner_id')->on('p.tenant_id', '=', 't.tenant_id'))
                ->where('t.tenant_id', $tenantId)
                ->select(['t.id', 't.order_number as number', 'p.company_name as partner', 't.order_date as doc_date', 't.incoterm', 't.currency_code', 't.total_amount', 't.invoiced_amount', 't.status'])
                ->orderByDesc('t.created_at')
                ->limit(100)
                ->get()
                ->all(),
            'commercial_invoices' => DB::table('commercial_invoices as t')
                ->join('business_partners as p', fn ($j) => $j->on('p.id', '=', 't.partner_id')->on('p.tenant_id', '=', 't.tenant_id'))
                ->where('t.tenant_id', $tenantId)
                ->select(['t.id', 't.invoice_number as number', 't.invoice_type', 'p.company_name as partner', 't.invoice_date as doc_date', 't.incoterm', 't.currency_code', 't.total_amount', 't.status', 't.is_finalized'])
                ->orderByDesc('t.created_at')
                ->limit(100)
                ->get()
                ->all(),
            'packing_lists' => DB::table('packing_lists as t')
                ->join('business_partners as p', fn ($j) => $j->on('p.id', '=', 't.partner_id')->on('p.tenant_id', '=', 't.tenant_id'))
                ->where('t.tenant_id', $tenantId)
                ->select(['t.id', 't.packing_list_number as number', 'p.company_name as partner', 't.packing_date as doc_date', 't.total_packages', 't.total_gross_weight_kg', 't.status', 't.is_finalized'])
                ->orderByDesc('t.created_at')
                ->limit(100)
                ->get()
                ->all(),
            'adjustment_notes' => DB::table('adjustment_notes as t')
                ->join('business_partners as p', fn ($j) => $j->on('p.id', '=', 't.partner_id')->on('p.tenant_id', '=', 't.tenant_id'))
                ->where('t.tenant_id', $tenantId)
                ->select(['t.id', 't.note_number as number', 't.note_type', 'p.company_name as partner', 't.note_date as doc_date', 't.currency_code', 't.total_amount', 't.status'])
                ->orderByDesc('t.created_at')
                ->limit(100)
                ->get()
                ->all(),
            default => DB::table('quotations as t')
                ->join('business_partners as p', fn ($j) => $j->on('p.id', '=', 't.partner_id')->on('p.tenant_id', '=', 't.tenant_id'))
                ->where('t.tenant_id', $tenantId)
                ->select(['t.id', 't.quotation_number as number', 'p.company_name as partner', 't.quotation_date as doc_date', 't.incoterm', 't.currency_code', 't.total_amount', 't.status'])
                ->orderByDesc('t.created_at')
                ->limit(100)
                ->get()
                ->all(),
        };

        return Inertia::render('Commercial/Index', [
            'tab' => $tab,
            'counts' => $counts,
            'rows' => $rows,
            'partners' => $partners,
            'products' => $products,
            'costings' => $costings,
        ]);
    }

    public function storeInquiry(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'partner_id' => ['required', 'uuid'],
            'inquiry_date' => ['required', 'date'],
            'currency_code' => ['required', 'string', 'size:3'],
            'incoterm' => ['nullable', 'string', 'max:10'],
            'named_place' => ['nullable', 'string', 'max:160'],
            'port_of_loading' => ['nullable', 'string', 'max:120'],
            'port_of_discharge' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'description' => ['required', 'string', 'max:500'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'uom_code' => ['required', 'string', 'max:16'],
        ]);

        // Ensure partner belongs to tenant.
        $exists = DB::table('business_partners')->where('tenant_id', $tenantId)->where('id', $validated['partner_id'])->exists();
        abort_unless($exists, 404);

        $id = (string) Str::uuid7();
        $number = $this->workflow->nextDocNumber($tenantId, 'inquiry', 'INQ-');
        $now = now('UTC');

        DB::table('inquiries')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'inquiry_number' => $number,
            'partner_id' => $validated['partner_id'],
            'inquiry_date' => $validated['inquiry_date'],
            'currency_code' => strtoupper($validated['currency_code']),
            'incoterm' => $validated['incoterm'] ? strtoupper($validated['incoterm']) : null,
            'named_place' => $validated['named_place'] ?? null,
            'port_of_loading' => $validated['port_of_loading'] ?? null,
            'port_of_discharge' => $validated['port_of_discharge'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'status' => 'open',
            'created_by' => auth()->id(),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('inquiry_items')->insert([
            'id' => (string) Str::uuid7(),
            'tenant_id' => $tenantId,
            'inquiry_id' => $id,
            'description' => $validated['description'],
            'quantity' => (string) $validated['quantity'],
            'uom_code' => strtoupper($validated['uom_code']),
            'sort_order' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->workflow->logActivity($tenantId, 'inquiry', $id, 'created', "Inquiry {$number} logged.", (string) auth()->id());

        return redirect()->route('commercial.index', ['tab' => 'inquiries'])->with('success', "Inquiry {$number} created.");
    }

    public function storeQuotation(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'partner_id' => ['required', 'uuid'],
            'quotation_date' => ['required', 'date'],
            'valid_until' => ['nullable', 'date'],
            'currency_code' => ['required', 'string', 'size:3'],
            'incoterm' => ['required', 'string', 'max:10'],
            'named_place' => ['nullable', 'string', 'max:160'],
            'shipment_mode' => ['nullable', 'string', 'max:24'],
            'payment_terms' => ['nullable', 'string', 'max:160'],
            'port_of_loading' => ['nullable', 'string', 'max:120'],
            'port_of_discharge' => ['nullable', 'string', 'max:120'],
            'final_destination' => ['nullable', 'string', 'max:160'],
            'country_of_destination' => ['nullable', 'string', 'max:80'],
            'customer_notes' => ['nullable', 'string', 'max:1000'],
            'terms_and_conditions' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'uuid'],
            'items.*.description' => ['required', 'string', 'max:500'],
            'items.*.hs_code' => ['nullable', 'string', 'max:20'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.uom_code' => ['required', 'string', 'max:16'],
            'items.*.unit_price' => ['required', 'numeric', 'gte:0'],
            'items.*.discount_percent' => ['nullable', 'numeric', 'gte:0', 'lte:100'],
            'items.*.tax_percent' => ['nullable', 'numeric', 'gte:0', 'lte:100'],
            'items.*.package_count' => ['nullable', 'integer', 'gte:1'],
            'items.*.packaging_type' => ['nullable', 'string', 'max:80'],
            'items.*.net_weight_kg' => ['nullable', 'numeric', 'gte:0'],
            'items.*.gross_weight_kg' => ['nullable', 'numeric', 'gte:0'],
        ]);

        $id = $this->workflow->createQuotation(
            $tenantId,
            auth()->id() !== null ? (string) auth()->id() : null,
            $validated,
            $validated['items'],
        );

        return redirect()->route('commercial.show', ['type' => 'quotations', 'id' => $id])
            ->with('success', 'Quotation created.');
    }

    public function show(Request $request, string $type, string $id): Response
    {
        $tenantId = $this->context->tenantId();
        $this->permissions->assertOrgPermission($tenantId, (string) $request->user()?->id, 'sales.view');
        abort_if(! Str::isUuid($id), 404);
        $map = [
            'inquiries' => ['table' => 'inquiries', 'items' => 'inquiry_items', 'fk' => 'inquiry_id', 'entity' => 'inquiry'],
            'quotations' => ['table' => 'quotations', 'items' => 'quotation_items', 'fk' => 'quotation_id', 'entity' => 'quotation'],
            'proforma_invoices' => ['table' => 'proforma_invoices', 'items' => 'proforma_invoice_items', 'fk' => 'proforma_invoice_id', 'entity' => 'proforma_invoice'],
            'sales_contracts' => ['table' => 'sales_contracts', 'items' => 'sales_contract_items', 'fk' => 'sales_contract_id', 'entity' => 'sales_contract'],
            'export_orders' => ['table' => 'export_orders', 'items' => 'export_order_items', 'fk' => 'export_order_id', 'entity' => 'export_order'],
            'commercial_invoices' => ['table' => 'commercial_invoices', 'items' => 'commercial_invoice_items', 'fk' => 'commercial_invoice_id', 'entity' => 'commercial_invoice'],
            'packing_lists' => ['table' => 'packing_lists', 'items' => 'packing_list_items', 'fk' => 'packing_list_id', 'entity' => 'packing_list'],
        ];

        abort_unless(array_key_exists($type, $map), 404);
        $meta = $map[$type];

        $record = DB::table($meta['table'])->where('tenant_id', $tenantId)->where('id', $id)->first();
        abort_if($record === null, 404);

        $items = DB::table($meta['items'])->where('tenant_id', $tenantId)->where($meta['fk'], $id)->orderBy('sort_order')->get()->all();
        $activities = DB::table('commercial_activities')
            ->where('tenant_id', $tenantId)
            ->where('entity_type', $meta['entity'])
            ->where('entity_id', $id)
            ->orderByDesc('occurred_at')
            ->get()
            ->all();

        $documents = DB::table('document_records')
            ->where('tenant_id', $tenantId)
            ->where('source_type', $meta['entity'])
            ->where('source_id', $id)
            ->orderByDesc('created_at')
            ->get()
            ->all();

        $amountInWords = isset($record->total_amount, $record->currency_code)
            ? CommercialMath::amountInWords((string) $record->total_amount, (string) $record->currency_code)
            : null;

        return Inertia::render('Commercial/Show', [
            'type' => $type,
            'record' => $record,
            'items' => $items,
            'activities' => $activities,
            'documents' => $documents,
            'amount_in_words' => $amountInWords,
        ]);
    }

    public function convert(Request $request, string $type, string $id): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $actorId = auth()->id() !== null ? (string) auth()->id() : null;
        $this->permissions->assertOrgPermission($tenantId, (string) $actorId, 'sales.create');
        abort_if(! Str::isUuid($id), 404);
        $action = (string) $request->input('action');

        if ($type === 'quotations' && $action === 'to_pi') {
            $newId = $this->workflow->convertQuotationToPi($tenantId, $id, $actorId);

            return redirect()->route('commercial.show', ['type' => 'proforma_invoices', 'id' => $newId])->with('success', 'Proforma invoice generated.');
        }

        if ($type === 'proforma_invoices' && $action === 'to_contract') {
            $newId = $this->workflow->createSalesContractFromPi($tenantId, $id, $actorId);

            return redirect()->route('commercial.show', ['type' => 'sales_contracts', 'id' => $newId])->with('success', 'Sales contract generated.');
        }

        if ($type === 'proforma_invoices' && $action === 'to_order') {
            $newId = $this->workflow->convertPiToExportOrder($tenantId, $id, $actorId, $request->string('buyer_po_reference')->toString() ?: null);

            return redirect()->route('commercial.show', ['type' => 'export_orders', 'id' => $newId])->with('success', 'Export order confirmed.');
        }

        if ($type === 'export_orders' && $action === 'to_invoice') {
            $invType = (string) $request->input('invoice_type', 'commercial_invoice');
            if (! in_array($invType, ['commercial_invoice', 'export_invoice', 'tax_invoice', 'delivery_challan'], true)) {
                $invType = 'commercial_invoice';
            }

            /** @var array<string, string>|null $qtyMap */
            $qtyMap = is_array($request->input('item_quantities')) ? $request->input('item_quantities') : null;
            $newId = $this->workflow->convertOrderToInvoice($tenantId, $id, $actorId, $invType, $qtyMap);

            return redirect()->route('commercial.show', ['type' => 'commercial_invoices', 'id' => $newId])->with('success', 'Invoice generated.');
        }

        if ($type === 'commercial_invoices' && $action === 'to_packing_list') {
            $newId = $this->workflow->generatePackingListFromInvoice($tenantId, $id, $actorId);

            return redirect()->route('commercial.show', ['type' => 'packing_lists', 'id' => $newId])->with('success', 'Packing list generated.');
        }

        if ($type === 'commercial_invoices' && $action === 'finalize') {
            $this->workflow->finalizeInvoice($tenantId, $id, $actorId);

            return back()->with('success', 'Invoice finalized and locked against edits.');
        }

        if ($type === 'packing_lists' && $action === 'finalize') {
            $this->workflow->finalizePackingList($tenantId, $id, $actorId);

            return back()->with('success', 'Packing list finalized and locked against edits.');
        }

        abort(422, 'Unsupported workflow action.');
    }

    public function storeAdjustmentNote(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'note_type' => ['required', 'in:debit_note,credit_note'],
            'partner_id' => ['required', 'uuid'],
            'commercial_invoice_id' => ['nullable', 'uuid'],
            'currency_code' => ['required', 'string', 'size:3'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'tax_amount' => ['nullable', 'numeric', 'gte:0'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $amt = BigDecimal::of((string) $validated['amount'])->toScale(4, RoundingMode::HalfUp);
        $tax = BigDecimal::of((string) ($validated['tax_amount'] ?? '0'))->toScale(4, RoundingMode::HalfUp);
        $total = $amt->plus($tax)->toScale(4, RoundingMode::HalfUp);
        $prefix = $validated['note_type'] === 'debit_note' ? 'DN-' : 'CN-';
        $number = $this->workflow->nextDocNumber($tenantId, $validated['note_type'], $prefix);
        $id = (string) Str::uuid7();
        $now = now('UTC');

        DB::table('adjustment_notes')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'note_type' => $validated['note_type'],
            'note_number' => $number,
            'commercial_invoice_id' => $validated['commercial_invoice_id'] ?? null,
            'partner_id' => $validated['partner_id'],
            'note_date' => $now->toDateString(),
            'currency_code' => strtoupper($validated['currency_code']),
            'amount' => (string) $amt,
            'tax_amount' => (string) $tax,
            'total_amount' => (string) $total,
            'reason' => $validated['reason'],
            'status' => 'finalized',
            'is_finalized' => true,
            'finalized_at' => $now,
            'exporter_snapshot' => json_encode($this->workflow->exporterSnapshot($tenantId), JSON_THROW_ON_ERROR),
            'buyer_snapshot' => json_encode($this->workflow->partnerSnapshot($tenantId, $validated['partner_id']), JSON_THROW_ON_ERROR),
            'created_by' => auth()->id(),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return redirect()->route('commercial.index', ['tab' => 'adjustment_notes'])->with('success', "Note {$number} issued.");
    }
}
