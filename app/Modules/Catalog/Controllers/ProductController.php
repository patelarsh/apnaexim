<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Controllers;

use App\Modules\AccessControl\Services\PermissionChecker;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final readonly class ProductController
{
    public function __construct(
        private TenantContext $context,
        private PermissionChecker $permissions,
        private AuditLogger $audit,
    ) {}

    public function index(Request $request): Response
    {
        $tenantId = $this->context->tenantId();
        $this->permissions->assertOrgPermission($tenantId, (string) $request->user()?->id, 'catalog.view');

        $search = trim((string) $request->query('q', ''));
        $products = DB::table('products')
            ->where('tenant_id', $tenantId)
            ->whereNull('deleted_at')
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('name', 'ilike', "%{$search}%")
                    ->orWhere('sku', 'ilike', "%{$search}%")
                    ->orWhere('hs_code', 'ilike', "%{$search}%");
            }))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('Products/Index', [
            'products' => $products,
            'search' => $search,
            'currencies' => DB::table('currencies')->orderBy('code')->get(['code', 'name'])->all(),
            'uoms' => DB::table('uoms')->whereNull('tenant_id')->orderBy('code')->get(['code', 'name'])->all(),
            'categories' => DB::table('master_records')->where('record_type', 'product_category')->orderBy('name')->get(['code', 'name'])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $this->permissions->assertOrgPermission($tenantId, (string) $request->user()?->id, 'catalog.create');

        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:200'],
            'category_code' => ['nullable', 'string', 'max:48'],
            'hs_code' => ['nullable', 'string', 'max:16'],
            'hsn_code' => ['nullable', 'string', 'max:16'],
            'origin_country_code' => ['required', 'string', 'size:2'],
            'grade' => ['nullable', 'string', 'max:80'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'currency_code' => ['required', 'string', 'size:3'],
            'uom_code' => ['required', 'string', 'max:16'],
            'moq' => ['nullable', 'numeric', 'min:0'],
            'shelf_life_days' => ['nullable', 'integer', 'min:1'],
            'storage_instructions' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $sku = strtoupper(trim($validated['sku']));
        if (DB::table('products')->where('tenant_id', $tenantId)->where('sku', $sku)->exists()) {
            throw ValidationException::withMessages(['sku' => ['A product with this SKU already exists in your organization.']]);
        }

        $id = (string) Str::uuid7();
        $now = now('UTC');

        DB::table('products')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'sku' => $sku,
            'name' => trim($validated['name']),
            'category_code' => $validated['category_code'] ?? null,
            'hs_code' => $validated['hs_code'] ?? null,
            'hsn_code' => $validated['hsn_code'] ?? null,
            'origin_country_code' => strtoupper($validated['origin_country_code']),
            'grade' => $validated['grade'] ?? null,
            'purchase_price' => BigDecimal::of((string) $validated['purchase_price'])->toScale(4, RoundingMode::HalfUp)->__toString(),
            'selling_price' => BigDecimal::of((string) $validated['selling_price'])->toScale(4, RoundingMode::HalfUp)->__toString(),
            'currency_code' => strtoupper($validated['currency_code']),
            'uom_code' => strtoupper($validated['uom_code']),
            'moq' => isset($validated['moq']) ? BigDecimal::of((string) $validated['moq'])->toScale(4, RoundingMode::HalfUp)->__toString() : null,
            'shelf_life_days' => $validated['shelf_life_days'] ?? null,
            'storage_instructions' => $validated['storage_instructions'] ?? null,
            'description' => $validated['description'] ?? null,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->audit->record('product.created', 'product', $id, after: ['sku' => $sku, 'name' => trim($validated['name'])]);

        return redirect()->route('products.show', $id)->with('success', 'Product created.');
    }

    public function show(Request $request, string $id): Response
    {
        $tenantId = $this->context->tenantId();
        $this->permissions->assertOrgPermission($tenantId, (string) $request->user()?->id, 'catalog.view');

        $product = DB::table('products')->where('tenant_id', $tenantId)->where('id', $id)->whereNull('deleted_at')->first();
        if ($product === null) {
            abort(404);
        }

        return Inertia::render('Products/Show', [
            'product' => $product,
            'packagings' => DB::table('product_packagings')->where('tenant_id', $tenantId)->where('product_id', $id)->orderByDesc('is_default')->get()->all(),
            'packaging_types' => DB::table('master_records')->where('record_type', 'packaging_type')->orderBy('name')->get(['code', 'name'])->all(),
        ]);
    }

    public function addPackaging(Request $request, string $id): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $this->permissions->assertOrgPermission($tenantId, (string) $request->user()?->id, 'catalog.edit');

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:120'],
            'packaging_type_code' => ['nullable', 'string', 'max:40'],
            'units_per_pack' => ['required', 'numeric', 'gt:0'],
            'net_weight_kg' => ['required', 'numeric', 'min:0'],
            'tare_weight_kg' => ['required', 'numeric', 'min:0'],
            'length_cm' => ['required', 'numeric', 'min:0'],
            'width_cm' => ['required', 'numeric', 'min:0'],
            'height_cm' => ['required', 'numeric', 'min:0'],
            'packs_per_pallet' => ['nullable', 'integer', 'min:1'],
            'is_default' => ['boolean'],
        ]);

        // Exact decimal arithmetic for gross weight and CBM = (L * W * H) / 1,000,000.
        $net = BigDecimal::of((string) $validated['net_weight_kg'])->toScale(4, RoundingMode::HalfUp);
        $tare = BigDecimal::of((string) $validated['tare_weight_kg'])->toScale(4, RoundingMode::HalfUp);
        $gross = $net->plus($tare)->toScale(4, RoundingMode::HalfUp);
        $l = BigDecimal::of((string) $validated['length_cm']);
        $w = BigDecimal::of((string) $validated['width_cm']);
        $h = BigDecimal::of((string) $validated['height_cm']);
        $cbm = $l->multipliedBy($w)->multipliedBy($h)->dividedBy('1000000', 6, RoundingMode::HalfUp);

        $packId = (string) Str::uuid7();
        DB::table('product_packagings')->insert([
            'id' => $packId,
            'tenant_id' => $tenantId,
            'product_id' => $id,
            'label' => trim($validated['label']),
            'packaging_type_code' => $validated['packaging_type_code'] ?? null,
            'units_per_pack' => BigDecimal::of((string) $validated['units_per_pack'])->toScale(4, RoundingMode::HalfUp)->__toString(),
            'net_weight_kg' => $net->__toString(),
            'tare_weight_kg' => $tare->__toString(),
            'gross_weight_kg' => $gross->__toString(),
            'length_cm' => $l->toScale(2, RoundingMode::HalfUp)->__toString(),
            'width_cm' => $w->toScale(2, RoundingMode::HalfUp)->__toString(),
            'height_cm' => $h->toScale(2, RoundingMode::HalfUp)->__toString(),
            'cbm' => $cbm->__toString(),
            'packs_per_pallet' => $validated['packs_per_pallet'] ?? null,
            'is_default' => (bool) ($validated['is_default'] ?? false),
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return back()->with('success', 'Packaging option added.');
    }
}
