<?php

declare(strict_types=1);

namespace App\Modules\Costing\Controllers;

use App\Modules\AccessControl\Services\PermissionChecker;
use App\Modules\Costing\Services\ExportCostingCalculator;
use App\Modules\Logistics\Services\ContainerCalculator;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final readonly class CostingController
{
    public function __construct(
        private TenantContext $context,
        private PermissionChecker $permissions,
        private ExportCostingCalculator $calculator,
        private ContainerCalculator $containerCalc,
        private AuditLogger $audit,
    ) {}

    public function index(Request $request): Response
    {
        $tenantId = $this->context->tenantId();
        $this->permissions->assertOrgPermission($tenantId, (string) $request->user()?->id, 'costing.view');

        $sheets = DB::table('costing_sheets')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->paginate(25);

        return Inertia::render('Costing/Index', [
            'sheets' => $sheets,
            'incoterms' => array_keys(ExportCostingCalculator::SELLER_BUCKETS),
            'currencies' => DB::table('currencies')->orderBy('code')->get(['code', 'name'])->all(),
            'partners' => DB::table('business_partners')->where('tenant_id', $tenantId)->whereNull('deleted_at')->orderBy('company_name')->get(['id', 'company_name'])->all(),
            'products' => DB::table('products')->where('tenant_id', $tenantId)->whereNull('deleted_at')->orderBy('name')->get(['id', 'name', 'sku'])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'costing.create');

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'buyer_id' => ['nullable', 'uuid'],
            'product_id' => ['nullable', 'uuid'],
            'incoterm_code' => ['required', 'string', 'max:10'],
            'named_place' => ['nullable', 'string', 'max:120'],
            'transport_mode' => ['required', 'in:SEA,AIR,ROAD,RAIL,MULTIMODAL,COURIER,INLAND_WATERWAY'],
            'base_currency' => ['required', 'string', 'size:3'],
            'quote_currency' => ['required', 'string', 'size:3'],
            'fx_rate_snapshot' => ['required', 'numeric', 'gt:0'],
            'fx_buffer_percent' => ['required', 'numeric', 'min:0', 'max:50'],
            'quantity_kg' => ['required', 'numeric', 'gt:0'],
            'cartons_count' => ['required', 'numeric', 'gt:0'],
            'units_count' => ['required', 'numeric', 'gt:0'],
            'contingency_percent' => ['required', 'numeric', 'min:0', 'max:50'],
            'margin_percent' => ['required', 'numeric', 'min:0', 'max:99.99'],
            'pricing_mode' => ['required', 'in:margin,markup'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.bucket' => ['required', 'string', 'max:40'],
            'items.*.label' => ['required', 'string', 'max:160'],
            'items.*.amount_base' => ['required', 'numeric', 'min:0'],
        ]);

        /** @var list<array{bucket: string, amount_base: string}> $calcItems */
        $calcItems = array_map(static fn (array $item): array => [
            'bucket' => (string) $item['bucket'],
            'amount_base' => (string) $item['amount_base'],
        ], $validated['items']);

        $result = $this->calculator->calculate(
            incoterm: $validated['incoterm_code'],
            transportMode: $validated['transport_mode'],
            items: $calcItems,
            fxRate: (string) $validated['fx_rate_snapshot'],
            fxBufferPercent: (string) $validated['fx_buffer_percent'],
            contingencyPercent: (string) $validated['contingency_percent'],
            marginPercent: (string) $validated['margin_percent'],
            pricingMode: $validated['pricing_mode'],
            quantityKg: (string) $validated['quantity_kg'],
            cartonsCount: (string) $validated['cartons_count'],
            unitsCount: (string) $validated['units_count'],
        );

        $id = (string) Str::uuid7();
        $number = 'CST-'.now('UTC')->format('Ymd').'-'.strtoupper(Str::random(4));
        $now = now('UTC');

        DB::transaction(function () use ($tenantId, $userId, $id, $number, $validated, $result, $now): void {
            DB::table('costing_sheets')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'costing_number' => $number,
                'revision' => 1,
                'buyer_id' => $validated['buyer_id'] ?? null,
                'product_id' => $validated['product_id'] ?? null,
                'title' => trim($validated['title']),
                'incoterm_code' => $result['incoterm_code'],
                'named_place' => $validated['named_place'] ?? null,
                'transport_mode' => $result['transport_mode'],
                'base_currency' => strtoupper($validated['base_currency']),
                'quote_currency' => strtoupper($validated['quote_currency']),
                'fx_rate_snapshot' => (string) $validated['fx_rate_snapshot'],
                'fx_buffer_percent' => (string) $validated['fx_buffer_percent'],
                'quantity_kg' => (string) $validated['quantity_kg'],
                'cartons_count' => (string) $validated['cartons_count'],
                'units_count' => (string) $validated['units_count'],
                'contingency_percent' => (string) $validated['contingency_percent'],
                'margin_percent' => (string) $validated['margin_percent'],
                'pricing_mode' => $validated['pricing_mode'],
                'total_seller_cost_base' => $result['break_even_base'],
                'selling_price_base' => $result['selling_price_base'],
                'selling_price_quote' => $result['selling_price_quote'],
                'breakdown_snapshot' => json_encode($result, JSON_THROW_ON_ERROR),
                'status' => 'draft',
                'created_by_user_id' => $userId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($validated['items'] as $item) {
                DB::table('costing_items')->insert([
                    'id' => (string) Str::uuid7(),
                    'tenant_id' => $tenantId,
                    'costing_sheet_id' => $id,
                    'cost_bucket' => strtolower($item['bucket']),
                    'label' => trim($item['label']),
                    'responsibility' => 'seller',
                    'amount_base' => (string) $item['amount_base'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });

        $this->audit->record('costing.created', 'costing_sheet', $id, after: ['number' => $number, 'incoterm' => $result['incoterm_code']]);

        return redirect()->route('costing.index')->with('success', "Costing sheet {$number} calculated and saved.");
    }

    public function containerCalculator(Request $request): Response
    {
        $result = null;
        if ($request->query('cartons')) {
            $result = $this->containerCalc->estimate(
                containerType: (string) $request->query('container_type', '20GP'),
                cartonCount: max(1, (int) $request->query('cartons', 1)),
                netPerCartonKg: (string) $request->query('net_kg', '25'),
                tarePerCartonKg: (string) $request->query('tare_kg', '0.25'),
                lengthCm: (string) $request->query('length_cm', '60'),
                widthCm: (string) $request->query('width_cm', '40'),
                heightCm: (string) $request->query('height_cm', '18'),
                cartonsPerPallet: max(0, (int) $request->query('cartons_per_pallet', 40)),
            );
        }

        return Inertia::render('Calculators/Container', [
            'containers' => array_keys(ContainerCalculator::CONTAINERS),
            'result' => $result,
        ]);
    }
}
