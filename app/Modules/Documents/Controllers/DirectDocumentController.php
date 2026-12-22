<?php

declare(strict_types=1);

namespace App\Modules\Documents\Controllers;

use App\Modules\AccessControl\Services\PermissionChecker;
use App\Modules\Commercial\Services\CommercialWorkflowService;
use App\Modules\Documents\Services\DocumentEngineService;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Direct, single-screen document creation (Invoice, Quotation, Proforma, Packing List)
 * without forcing Inquiry -> Costing -> Order prerequisites.
 */
final readonly class DirectDocumentController
{
    public function __construct(
        private TenantContext $context,
        private PermissionChecker $permissions,
        private CommercialWorkflowService $commercial,
        private DocumentEngineService $documents,
        private AuditLogger $audit,
    ) {}

    public function create(Request $request): Response
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'sales.view');

        $docType = (string) $request->query('type', 'commercial_invoice');
        if (! in_array($docType, ['commercial_invoice', 'quotation', 'proforma_invoice', 'packing_list'], true)) {
            $docType = 'commercial_invoice';
        }

        $partners = DB::table('business_partners')
            ->where('tenant_id', $tenantId)
            ->orderBy('company_name')
            ->limit(200)
            ->get(['id', 'company_name', 'country_code', 'preferred_currency', 'payment_terms'])
            ->all();

        $products = DB::table('products')
            ->where('tenant_id', $tenantId)
            ->orderBy('name')
            ->limit(200)
            ->get(['id', 'sku', 'name', 'hs_code', 'uom_code', 'selling_price', 'currency_code', 'description'])
            ->all();

        $organization = DB::table('organizations')
            ->where('tenant_id', $tenantId)
            ->first(['legal_name', 'trade_name', 'gstin', 'iec', 'default_currency', 'default_incoterm', 'default_payment_terms', 'registered_address']);

        $currencies = DB::table('currencies')
            ->where('is_active', true)
            ->orderBy('code')
            ->pluck('code')
            ->all();

        return Inertia::render('Documents/Create', [
            'docType' => $docType,
            'partners' => $partners,
            'products' => $products,
            'organization' => $organization,
            'currencies' => $currencies !== [] ? $currencies : ['USD', 'INR', 'EUR', 'GBP', 'AED'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'sales.create');

        $validated = $request->validate([
            'doc_type' => ['required', 'in:commercial_invoice,quotation,proforma_invoice,packing_list'],
            'partner_id' => ['required', 'uuid'],
            'doc_date' => ['required', 'date'],
            'currency_code' => ['required', 'string', 'size:3'],
            'incoterm' => ['nullable', 'string', 'max:16'],
            'port_of_loading' => ['nullable', 'string', 'max:120'],
            'port_of_discharge' => ['nullable', 'string', 'max:120'],
            'payment_terms' => ['nullable', 'string', 'max:200'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'additional_charges' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'action_mode' => ['required', 'in:save_draft,finalize_pdf'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'uuid'],
            'items.*.product_name' => ['required', 'string', 'max:200'],
            'items.*.hs_code' => ['nullable', 'string', 'max:20'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.uom_code' => ['required', 'string', 'max:16'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $partner = DB::table('business_partners')
            ->where('tenant_id', $tenantId)
            ->where('id', $validated['partner_id'])
            ->first(['id', 'company_name', 'legal_name', 'country_code', 'email', 'phone', 'tax_id']);
        abort_if($partner === null, 404, 'Customer not found.');

        $productIds = array_values(array_unique(array_filter(array_column($validated['items'], 'product_id'))));
        if ($productIds !== []) {
            $validCount = DB::table('products')->where('tenant_id', $tenantId)->whereIn('id', $productIds)->count();
            abort_if($validCount !== count($productIds), 422, 'One or more selected products do not belong to this organization.');
        }

        $org = DB::table('organizations')->where('tenant_id', $tenantId)->first();
        $exporterSnapshot = json_encode($org ? [
            'legal_name' => $org->legal_name,
            'trade_name' => $org->trade_name,
            'registered_address' => $org->registered_address,
            'gstin' => $org->gstin,
            'iec' => $org->iec,
            'pan' => $org->pan,
            'contact_email' => $org->contact_email,
            'contact_phone' => $org->contact_phone,
        ] : ['legal_name' => 'Issuing Organization'], JSON_THROW_ON_ERROR);
        $buyerSnapshot = json_encode([
            'company_name' => $partner->company_name,
            'legal_name' => $partner->legal_name,
            'country_code' => $partner->country_code,
            'contact_email' => $partner->email,
            'contact_phone' => $partner->phone,
            'tax_id' => $partner->tax_id,
        ], JSON_THROW_ON_ERROR);

        $subtotal = BigDecimal::zero();
        $parsedItems = [];
        foreach ($validated['items'] as $idx => $item) {
            $qty = BigDecimal::of((string) $item['quantity'])->toScale(4, RoundingMode::HalfUp);
            $rate = BigDecimal::of((string) $item['unit_price'])->toScale(4, RoundingMode::HalfUp);
            $lineTotal = $qty->multipliedBy($rate)->toScale(4, RoundingMode::HalfUp);
            $subtotal = $subtotal->plus($lineTotal);
            $parsedItems[] = [
                'sort_order' => $idx + 1,
                'product_id' => $item['product_id'] ?? null,
                'description' => $item['product_name'],
                'hs_code' => $item['hs_code'] ?? null,
                'quantity' => $qty->__toString(),
                'uom_code' => strtoupper((string) $item['uom_code']),
                'unit_price' => $rate->__toString(),
                'line_subtotal' => $lineTotal->__toString(),
                'line_total' => $lineTotal->__toString(),
            ];
        }

        $discount = BigDecimal::of((string) ($validated['discount_amount'] ?? '0'))->toScale(4, RoundingMode::HalfUp);
        $charges = BigDecimal::of((string) ($validated['additional_charges'] ?? '0'))->toScale(4, RoundingMode::HalfUp);
        $total = $subtotal->minus($discount)->plus($charges)->toScale(4, RoundingMode::HalfUp);
        if ($total->isNegative()) {
            $total = BigDecimal::zero()->toScale(4, RoundingMode::HalfUp);
        }

        $currency = strtoupper((string) $validated['currency_code']);
        $finalize = $validated['action_mode'] === 'finalize_pdf';
        $docType = (string) $validated['doc_type'];
        $now = now('UTC');

        $recordId = DB::transaction(function () use (
            $tenantId,
            $userId,
            $docType,
            $validated,
            $parsedItems,
            $subtotal,
            $discount,
            $charges,
            $total,
            $currency,
            $finalize,
            $exporterSnapshot,
            $buyerSnapshot,
            $now,
        ): string {
            $id = (string) Str::uuid7();

            if ($docType === 'quotation') {
                $num = $this->commercial->nextDocNumber($tenantId, 'quotation', 'QT');
                DB::table('quotations')->insert([
                    'id' => $id,
                    'tenant_id' => $tenantId,
                    'quotation_number' => $num,
                    'partner_id' => $validated['partner_id'],
                    'quotation_date' => $validated['doc_date'],
                    'currency_code' => $currency,
                    'incoterm' => $validated['incoterm'] ?? 'FOB',
                    'port_of_loading' => $validated['port_of_loading'] ?? null,
                    'port_of_discharge' => $validated['port_of_discharge'] ?? null,
                    'payment_terms' => $validated['payment_terms'] ?? null,
                    'subtotal' => $subtotal->__toString(),
                    'discount_amount' => $discount->__toString(),
                    'additional_charges' => $charges->__toString(),
                    'total_amount' => $total->__toString(),
                    'status' => $finalize ? 'sent' : 'draft',
                    'exporter_snapshot' => $exporterSnapshot,
                    'buyer_snapshot' => $buyerSnapshot,
                    'customer_notes' => $validated['notes'] ?? null,
                    'created_by' => $userId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table('quotation_items')->insert(array_map(static fn (array $pi): array => [
                    'id' => (string) Str::uuid7(),
                    'tenant_id' => $tenantId,
                    'quotation_id' => $id,
                    ...$pi,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $parsedItems));
            } elseif ($docType === 'proforma_invoice') {
                $num = $this->commercial->nextDocNumber($tenantId, 'proforma_invoice', 'PI');
                DB::table('proforma_invoices')->insert([
                    'id' => $id,
                    'tenant_id' => $tenantId,
                    'pi_number' => $num,
                    'partner_id' => $validated['partner_id'],
                    'pi_date' => $validated['doc_date'],
                    'currency_code' => $currency,
                    'incoterm' => $validated['incoterm'] ?? 'FOB',
                    'port_of_loading' => $validated['port_of_loading'] ?? null,
                    'port_of_discharge' => $validated['port_of_discharge'] ?? null,
                    'payment_terms' => $validated['payment_terms'] ?? null,
                    'subtotal' => $subtotal->__toString(),
                    'discount_amount' => $discount->__toString(),
                    'additional_charges' => $charges->__toString(),
                    'total_amount' => $total->__toString(),
                    'status' => $finalize ? 'finalized' : 'draft',
                    'is_finalized' => $finalize,
                    'exporter_snapshot' => $exporterSnapshot,
                    'buyer_snapshot' => $buyerSnapshot,
                    'created_by' => $userId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table('proforma_invoice_items')->insert(array_map(static fn (array $pi): array => [
                    'id' => (string) Str::uuid7(),
                    'tenant_id' => $tenantId,
                    'proforma_invoice_id' => $id,
                    ...$pi,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $parsedItems));
            } elseif ($docType === 'packing_list') {
                $num = $this->commercial->nextDocNumber($tenantId, 'packing_list', 'PL');
                DB::table('packing_lists')->insert([
                    'id' => $id,
                    'tenant_id' => $tenantId,
                    'packing_list_number' => $num,
                    'partner_id' => $validated['partner_id'],
                    'packing_date' => $validated['doc_date'],
                    'port_of_loading' => $validated['port_of_loading'] ?? null,
                    'port_of_discharge' => $validated['port_of_discharge'] ?? null,
                    'total_packages' => count($parsedItems),
                    'status' => $finalize ? 'finalized' : 'draft',
                    'is_finalized' => $finalize,
                    'exporter_snapshot' => $exporterSnapshot,
                    'buyer_snapshot' => $buyerSnapshot,
                    'created_by' => $userId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table('packing_list_items')->insert(array_map(static fn (array $pi): array => [
                    'id' => (string) Str::uuid7(),
                    'tenant_id' => $tenantId,
                    'packing_list_id' => $id,
                    'sort_order' => $pi['sort_order'],
                    'product_id' => $pi['product_id'],
                    'description' => $pi['description'],
                    'hs_code' => $pi['hs_code'],
                    'quantity' => $pi['quantity'],
                    'uom_code' => $pi['uom_code'],
                    'package_count' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $parsedItems));
            } else {
                $num = $this->commercial->nextDocNumber($tenantId, 'commercial_invoice', 'CI');
                DB::table('commercial_invoices')->insert([
                    'id' => $id,
                    'tenant_id' => $tenantId,
                    'invoice_number' => $num,
                    'partner_id' => $validated['partner_id'],
                    'invoice_date' => $validated['doc_date'],
                    'currency_code' => $currency,
                    'incoterm' => $validated['incoterm'] ?? 'FOB',
                    'port_of_loading' => $validated['port_of_loading'] ?? null,
                    'port_of_discharge' => $validated['port_of_discharge'] ?? null,
                    'payment_terms' => $validated['payment_terms'] ?? null,
                    'subtotal' => $subtotal->__toString(),
                    'discount_amount' => $discount->__toString(),
                    'additional_charges' => $charges->__toString(),
                    'total_amount' => $total->__toString(),
                    'status' => $finalize ? 'finalized' : 'draft',
                    'is_finalized' => $finalize,
                    'exporter_snapshot' => $exporterSnapshot,
                    'buyer_snapshot' => $buyerSnapshot,
                    'created_by' => $userId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table('commercial_invoice_items')->insert(array_map(static fn (array $pi): array => [
                    'id' => (string) Str::uuid7(),
                    'tenant_id' => $tenantId,
                    'commercial_invoice_id' => $id,
                    ...$pi,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $parsedItems));
            }

            return $id;
        });

        if ($finalize) {
            $this->documents->generateAndStore($tenantId, $docType, $recordId, $docType, $userId);
        }

        $this->audit->record('document.direct_created', $docType, $recordId, tenantId: $tenantId, actorUserId: $userId);

        $routeType = match ($docType) {
            'quotation' => 'quotations',
            'proforma_invoice' => 'proforma_invoices',
            'packing_list' => 'packing_lists',
            default => 'commercial_invoices',
        };

        return redirect()->route('commercial.show', ['type' => $routeType, 'id' => $recordId])
            ->with('success', $finalize ? 'Document finalized and PDF generated.' : 'Draft saved.');
    }

    public function quickPartner(Request $request): JsonResponse
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'crm.create');

        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:160'],
            'country_code' => ['required', 'string', 'size:2'],
            'preferred_currency' => ['required', 'string', 'size:3'],
        ]);

        $id = (string) Str::uuid7();
        $now = now('UTC');
        DB::table('business_partners')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'company_name' => $validated['company_name'],
            'country_code' => strtoupper($validated['country_code']),
            'preferred_currency' => strtoupper($validated['preferred_currency']),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return response()->json(['id' => $id, 'company_name' => $validated['company_name'], 'country_code' => strtoupper($validated['country_code']), 'preferred_currency' => strtoupper($validated['preferred_currency'])], 201);
    }

    public function quickProduct(Request $request): JsonResponse
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'catalog.create');

        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:200'],
            'hs_code' => ['nullable', 'string', 'max:20'],
            'uom_code' => ['required', 'string', 'max:16'],
            'selling_price' => ['required', 'numeric', 'min:0'],
        ]);

        $sku = strtoupper((string) $validated['sku']);
        if (DB::table('products')->where('tenant_id', $tenantId)->where('sku', $sku)->exists()) {
            return response()->json(['message' => 'A product with this SKU already exists.'], 422);
        }

        $id = (string) Str::uuid7();
        $now = now('UTC');
        DB::table('products')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'sku' => $sku,
            'name' => $validated['name'],
            'hs_code' => $validated['hs_code'] ?? null,
            'uom_code' => strtoupper($validated['uom_code']),
            'selling_price' => BigDecimal::of((string) $validated['selling_price'])->toScale(4, RoundingMode::HalfUp)->__toString(),
            'currency_code' => 'USD',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return response()->json(['id' => $id, 'sku' => strtoupper($validated['sku']), 'name' => $validated['name'], 'hs_code' => $validated['hs_code'] ?? '', 'uom_code' => strtoupper($validated['uom_code']), 'selling_price' => $validated['selling_price']], 201);
    }
}
