<?php

declare(strict_types=1);

namespace App\Modules\Platform\Controllers;

use App\Modules\AccessControl\Services\PermissionChecker;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final readonly class GlobalSearchController
{
    /** @var list<array{title: string, category: string, href: string, keywords: string, perm: ?string}> */
    private const FEATURE_CATALOG = [
        ['title' => 'Create Commercial Invoice', 'category' => 'Quick Action', 'href' => '/documents/create?type=commercial_invoice', 'keywords' => 'invoice bill commercial sales create new tax', 'perm' => 'sales.create'],
        ['title' => 'Create Quotation', 'category' => 'Quick Action', 'href' => '/documents/create?type=quotation', 'keywords' => 'quote quotation offer estimate price create', 'perm' => 'sales.create'],
        ['title' => 'Create Proforma Invoice', 'category' => 'Quick Action', 'href' => '/documents/create?type=proforma_invoice', 'keywords' => 'proforma pi invoice advance create', 'perm' => 'sales.create'],
        ['title' => 'Create Packing List', 'category' => 'Quick Action', 'href' => '/documents/create?type=packing_list', 'keywords' => 'packing list carton weight cbm create', 'perm' => 'documents.create'],
        ['title' => 'Create Export Shipment', 'category' => 'Quick Action', 'href' => '/shipments', 'keywords' => 'shipment container vessel bl awb freight create', 'perm' => 'shipments.view'],
        ['title' => 'Record Payment / Receipt', 'category' => 'Quick Action', 'href' => '/finance', 'keywords' => 'payment receipt money bank settle ar ap', 'perm' => 'finance.view'],
        ['title' => 'Add Customer / Supplier', 'category' => 'Quick Action', 'href' => '/partners', 'keywords' => 'customer buyer supplier vendor contact crm add', 'perm' => 'crm.view'],
        ['title' => 'Add Product / SKU', 'category' => 'Quick Action', 'href' => '/products', 'keywords' => 'product item sku hs code spice commodity add', 'perm' => 'catalog.view'],
        ['title' => 'Home Dashboard', 'category' => 'Navigation', 'href' => '/dashboard', 'keywords' => 'home dashboard overview', 'perm' => null],
        ['title' => 'Sales & Export Orders', 'category' => 'Navigation', 'href' => '/commercial', 'keywords' => 'sales orders contracts quotations inquiries', 'perm' => 'sales.view'],
        ['title' => 'Documents Workspace (41 Templates)', 'category' => 'Navigation', 'href' => '/documents', 'keywords' => 'documents pdf templates certificates', 'perm' => 'documents.view'],
        ['title' => 'Export Costing (Incoterms 2020)', 'category' => 'More Tools', 'href' => '/costing', 'keywords' => 'costing margin fob cif incoterms calculator', 'perm' => 'costing.view'],
        ['title' => 'Purchases & Import Orders', 'category' => 'Navigation', 'href' => '/procurement', 'keywords' => 'purchase po grn import duty landed cost', 'perm' => 'purchasing.view'],
        ['title' => 'Inventory & Warehouses', 'category' => 'Navigation', 'href' => '/inventory', 'keywords' => 'inventory stock warehouse batch lot', 'perm' => 'inventory.view'],
        ['title' => 'Quality & COA', 'category' => 'More Tools', 'href' => '/quality', 'keywords' => 'quality coa inspection lab quarantine', 'perm' => 'quality.view'],
        ['title' => 'Indian EXIM Compliance', 'category' => 'More Tools', 'href' => '/compliance', 'keywords' => 'compliance iec gstin lut cres rodtep', 'perm' => 'compliance.view'],
        ['title' => 'Reports & Analytics', 'category' => 'Navigation', 'href' => '/reports/center', 'keywords' => 'reports analytics aging cash flow export csv', 'perm' => 'reports.view'],
        ['title' => 'Organization Settings', 'category' => 'Settings', 'href' => '/settings/organization', 'keywords' => 'settings company profile bank branches users roles billing', 'perm' => null],
        ['title' => 'Help Center & Support', 'category' => 'Help', 'href' => '/help', 'keywords' => 'help guide support ticket documentation', 'perm' => null],
    ];

    public function __construct(
        private TenantContext $context,
        private PermissionChecker $permissions,
    ) {}

    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $tenantId = $this->context->isResolved() ? $this->context->tenantId() : null;
        $userId = (string) $request->user()?->id;

        $perms = ($tenantId !== null && $userId !== '')
            ? $this->permissions->permissionsForMembership($tenantId, $userId)
            : [];

        // 1. Features & Actions matching query (or top actions when empty)
        $features = [];
        foreach (self::FEATURE_CATALOG as $item) {
            if ($item['perm'] !== null && ! in_array($item['perm'], $perms, true)) {
                continue;
            }
            if ($q === '' || stripos($item['title'].' '.$item['keywords'], $q) !== false) {
                $features[] = [
                    'type' => 'feature',
                    'category' => $item['category'],
                    'title' => $item['title'],
                    'subtitle' => $item['category'],
                    'href' => $item['href'],
                ];
            }
            if (count($features) >= 6) {
                break;
            }
        }

        $records = [];
        if ($tenantId !== null && strlen($q) >= 2) {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);
            $like = "%{$escaped}%";
            $op = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';

            if (in_array('crm.view', $perms, true)) {
                foreach (DB::table('business_partners')->where('tenant_id', $tenantId)->where('company_name', $op, $like)->limit(4)->get(['id', 'company_name', 'country_code']) as $r) {
                    $records[] = ['type' => 'record', 'category' => 'Contact', 'title' => $r->company_name, 'subtitle' => "Country: {$r->country_code}", 'href' => "/partners/{$r->id}"];
                }
            }

            if (count($records) < 12 && in_array('catalog.view', $perms, true)) {
                foreach (DB::table('products')->where('tenant_id', $tenantId)->where(fn ($w) => $w->where('name', $op, $like)->orWhere('sku', $op, $like))->limit(4)->get(['id', 'name', 'sku']) as $r) {
                    $records[] = ['type' => 'record', 'category' => 'Product', 'title' => $r->name, 'subtitle' => "SKU: {$r->sku}", 'href' => "/products/{$r->id}"];
                }
            }

            if (count($records) < 12 && in_array('sales.view', $perms, true)) {
                foreach (DB::table('commercial_invoices')->where('tenant_id', $tenantId)->where('invoice_number', $op, $like)->limit(4)->get(['id', 'invoice_number', 'currency_code', 'total_amount']) as $r) {
                    $records[] = ['type' => 'record', 'category' => 'Invoice', 'title' => $r->invoice_number, 'subtitle' => "{$r->currency_code} {$r->total_amount}", 'href' => "/commercial/commercial_invoices/{$r->id}"];
                }
                foreach (DB::table('quotations')->where('tenant_id', $tenantId)->where('quotation_number', $op, $like)->limit(3)->get(['id', 'quotation_number', 'currency_code', 'total_amount']) as $r) {
                    $records[] = ['type' => 'record', 'category' => 'Quotation', 'title' => $r->quotation_number, 'subtitle' => "{$r->currency_code} {$r->total_amount}", 'href' => "/commercial/quotations/{$r->id}"];
                }
                foreach (DB::table('export_orders')->where('tenant_id', $tenantId)->where('order_number', $op, $like)->limit(3)->get(['id', 'order_number', 'currency_code', 'total_amount']) as $r) {
                    $records[] = ['type' => 'record', 'category' => 'Export Order', 'title' => $r->order_number, 'subtitle' => "{$r->currency_code} {$r->total_amount}", 'href' => "/commercial/export_orders/{$r->id}"];
                }
            }

            if (count($records) < 12 && in_array('shipments.view', $perms, true)) {
                foreach (DB::table('shipments')->where('tenant_id', $tenantId)->where('shipment_number', $op, $like)->limit(3)->get(['id', 'shipment_number', 'pol_code', 'pod_code']) as $r) {
                    $records[] = ['type' => 'record', 'category' => 'Shipment', 'title' => $r->shipment_number, 'subtitle' => "{$r->pol_code} -> {$r->pod_code}", 'href' => "/shipments/{$r->id}"];
                }
            }

            if (count($records) < 12 && in_array('finance.view', $perms, true)) {
                foreach (DB::table('finance_payments')->where('tenant_id', $tenantId)->where('payment_number', $op, $like)->limit(3)->get(['id', 'payment_number', 'currency_code', 'amount']) as $r) {
                    $records[] = ['type' => 'record', 'category' => 'Payment', 'title' => $r->payment_number, 'subtitle' => "{$r->currency_code} {$r->amount}", 'href' => '/finance'];
                }
            }
        }

        return response()->json([
            'features' => $features,
            'records' => array_slice($records, 0, 12),
        ]);
    }

    public function updateWorkspaceMode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'workspace_mode' => ['required', 'in:essential,business,enterprise'],
        ]);

        $user = $request->user();
        if ($user !== null) {
            DB::table('users')->where('id', $user->id)->update([
                'workspace_mode' => $validated['workspace_mode'],
                'updated_at' => now('UTC'),
            ]);
            Cache::forget("inertia:user_tenants:{$user->id}");
        }

        return back();
    }
}
