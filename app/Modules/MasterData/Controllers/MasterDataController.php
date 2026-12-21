<?php

declare(strict_types=1);

namespace App\Modules\MasterData\Controllers;

use App\Modules\AccessControl\Services\PermissionChecker;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class MasterDataController
{
    /** @var list<string> */
    private const MASTER_TYPES = [
        'incoterm', 'container_type', 'packaging_type', 'payment_term', 'shipment_mode',
        'document_type', 'tax_category', 'bank_charge_category', 'expense_category',
        'product_category', 'industry_classification',
    ];

    public function __construct(
        private TenantContext $context,
        private PermissionChecker $permissions,
        private AuditLogger $audit,
    ) {}

    public function index(Request $request): Response
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'masters.view');

        $tab = (string) $request->query('tab', 'locations');
        $search = trim((string) $request->query('q', ''));
        $perPage = 25;

        $rows = match ($tab) {
            'countries' => DB::table('countries')
                ->when($search !== '', fn ($q) => $q->where('name', 'ilike', "%{$search}%")->orWhere('code', 'ilike', "%{$search}%"))
                ->orderBy('name')->paginate($perPage)->withQueryString(),
            'currencies' => DB::table('currencies')
                ->when($search !== '', fn ($q) => $q->where('name', 'ilike', "%{$search}%")->orWhere('code', 'ilike', "%{$search}%"))
                ->orderBy('code')->paginate($perPage)->withQueryString(),
            'exchange_rates' => DB::table('exchange_rates')
                ->when($search !== '', fn ($q) => $q->where('base_currency', 'ilike', "%{$search}%")->orWhere('quote_currency', 'ilike', "%{$search}%"))
                ->orderByDesc('effective_date')->paginate($perPage)->withQueryString(),
            'hs_codes' => DB::table('hs_codes')
                ->when($search !== '', fn ($q) => $q->where('code', 'ilike', "%{$search}%")->orWhere('description', 'ilike', "%{$search}%"))
                ->orderBy('scheme')->orderBy('code')->paginate($perPage)->withQueryString(),
            'uoms' => DB::table('uoms')
                ->when($search !== '', fn ($q) => $q->where('code', 'ilike', "%{$search}%")->orWhere('name', 'ilike', "%{$search}%"))
                ->orderBy('category')->orderBy('code')->paginate($perPage)->withQueryString(),
            'records' => DB::table('master_records')
                ->when($request->query('type'), fn ($q, $type) => $q->where('record_type', (string) $type))
                ->when($search !== '', fn ($q) => $q->where('name', 'ilike', "%{$search}%")->orWhere('code', 'ilike', "%{$search}%"))
                ->orderBy('record_type')->orderBy('code')->paginate($perPage)->withQueryString(),
            default => DB::table('locations')
                ->when($request->query('type'), fn ($q, $type) => $q->where('location_type', (string) $type))
                ->when($search !== '', fn ($q) => $q->where('name', 'ilike', "%{$search}%")->orWhere('code', 'ilike', "%{$search}%"))
                ->orderBy('location_type')->orderBy('name')->paginate($perPage)->withQueryString(),
        };

        return Inertia::render('Masters/Index', [
            'tab' => $tab,
            'search' => $search,
            'type_filter' => (string) $request->query('type', ''),
            'rows' => $rows,
            'master_types' => self::MASTER_TYPES,
            'countries' => DB::table('countries')->orderBy('name')->get(['code', 'name'])->all(),
            'currencies' => DB::table('currencies')->orderBy('code')->get(['code', 'name', 'symbol'])->all(),
        ]);
    }

    public function storeExchangeRate(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $this->permissions->assertOrgPermission($tenantId, (string) $request->user()?->id, 'masters.create');

        $validated = $request->validate([
            'base_currency' => ['required', 'string', 'size:3', 'exists:currencies,code'],
            'quote_currency' => ['required', 'string', 'size:3', 'exists:currencies,code', 'different:base_currency'],
            'rate' => ['required', 'numeric', 'gt:0'],
            'effective_date' => ['required', 'date'],
            'source_reference' => ['required', 'string', 'max:160'],
        ]);

        $id = (string) Str::uuid7();
        $now = now('UTC');

        DB::table('exchange_rates')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'base_currency' => strtoupper($validated['base_currency']),
            'quote_currency' => strtoupper($validated['quote_currency']),
            'rate' => number_format((float) $validated['rate'], 6, '.', ''),
            'effective_date' => $validated['effective_date'],
            'source_reference' => trim($validated['source_reference']),
            'is_verified' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->audit->record('master.fx_rate_created', 'exchange_rate', $id, after: $validated);

        return redirect()->route('masters.index', ['tab' => 'exchange_rates'])->with('success', 'Exchange rate recorded.');
    }

    public function storeHsCode(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $this->permissions->assertOrgPermission($tenantId, (string) $request->user()?->id, 'masters.create');

        $validated = $request->validate([
            'scheme' => ['required', 'in:HS,ITC-HS,HSN'],
            'code' => ['required', 'string', 'max:16'],
            'description' => ['required', 'string', 'max:500'],
            'source_reference' => ['required', 'string', 'max:160'],
            'effective_from' => ['nullable', 'date'],
        ]);

        $code = preg_replace('/\s+/', '', strtoupper($validated['code'])) ?? '';
        $dup = DB::table('hs_codes')
            ->where('tenant_id', $tenantId)
            ->where('scheme', $validated['scheme'])
            ->where('code', $code)
            ->exists();
        if ($dup) {
            throw ValidationException::withMessages(['code' => ['Duplicate HS/HSN code for this scheme in your organization.']]);
        }

        $id = (string) Str::uuid7();
        $now = now('UTC');
        DB::table('hs_codes')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'scheme' => $validated['scheme'],
            'code' => $code,
            'chapter' => substr($code, 0, 2),
            'description' => trim($validated['description']),
            'is_active' => true,
            'source_reference' => trim($validated['source_reference']),
            'dataset_version' => 'tenant-custom',
            'effective_from' => $validated['effective_from'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->audit->record('master.hs_code_created', 'hs_code', $id, after: ['scheme' => $validated['scheme'], 'code' => $code]);

        return redirect()->route('masters.index', ['tab' => 'hs_codes'])->with('success', 'HS/HSN code added.');
    }

    public function storeCustomRecord(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $this->permissions->assertOrgPermission($tenantId, (string) $request->user()?->id, 'masters.create');

        $validated = $request->validate([
            'record_type' => ['required', 'in:'.implode(',', self::MASTER_TYPES)],
            'code' => ['required', 'string', 'max:48'],
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:500'],
            'source_reference' => ['nullable', 'string', 'max:160'],
        ]);

        $code = strtoupper(trim($validated['code']));
        $dup = DB::table('master_records')
            ->where('tenant_id', $tenantId)
            ->where('record_type', $validated['record_type'])
            ->where('code', $code)
            ->exists();
        if ($dup) {
            throw ValidationException::withMessages(['code' => ['Duplicate code for this master type in your organization.']]);
        }

        $id = (string) Str::uuid7();
        $now = now('UTC');
        DB::table('master_records')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'record_type' => $validated['record_type'],
            'code' => $code,
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => true,
            'source_reference' => $validated['source_reference'] ?? 'tenant_custom',
            'dataset_version' => 'tenant-custom',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->audit->record('master.record_created', 'master_record', $id, after: ['type' => $validated['record_type'], 'code' => $code]);

        return redirect()->route('masters.index', ['tab' => 'records', 'type' => $validated['record_type']])
            ->with('success', 'Custom master record added.');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $tenantId = $this->context->tenantId();
        $this->permissions->assertOrgPermission($tenantId, (string) $request->user()?->id, 'masters.export');

        $tab = (string) $request->query('tab', 'locations');

        return response()->streamDownload(function () use ($tab): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            if ($tab === 'hs_codes') {
                fputcsv($out, ['scheme', 'code', 'description', 'source_reference', 'dataset_version', 'scope']);
                foreach (DB::table('hs_codes')->orderBy('code')->cursor() as $r) {
                    fputcsv($out, [$r->scheme, $r->code, $r->description, $r->source_reference, $r->dataset_version, $r->tenant_id ? 'tenant' : 'global']);
                }
            } elseif ($tab === 'exchange_rates') {
                fputcsv($out, ['base_currency', 'quote_currency', 'rate', 'effective_date', 'source_reference', 'scope']);
                foreach (DB::table('exchange_rates')->orderByDesc('effective_date')->cursor() as $r) {
                    fputcsv($out, [$r->base_currency, $r->quote_currency, $r->rate, $r->effective_date, $r->source_reference, $r->tenant_id ? 'tenant' : 'global']);
                }
            } else {
                fputcsv($out, ['type', 'country_code', 'un_locode', 'code', 'name', 'source_reference', 'scope']);
                foreach (DB::table('locations')->orderBy('location_type')->orderBy('code')->cursor() as $r) {
                    fputcsv($out, [$r->location_type, $r->country_code, $r->un_locode, $r->code, $r->name, $r->source_reference, $r->tenant_id ? 'tenant' : 'global']);
                }
            }

            fclose($out);
        }, "apnaexim-masters-{$tab}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
