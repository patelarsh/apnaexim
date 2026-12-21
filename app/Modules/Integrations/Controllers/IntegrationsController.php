<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Controllers;

use App\Modules\AccessControl\Services\PermissionChecker;
use App\Modules\Integrations\Services\IntegrationHubService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final readonly class IntegrationsController
{
    public function __construct(
        private TenantContext $context,
        private PermissionChecker $permissions,
        private IntegrationHubService $hub,
    ) {}

    public function index(Request $request): Response
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'organization.view');

        $connections = DB::table('integration_connections')->where('tenant_id', $tenantId)->get()->all();
        $mappings = DB::table('accounting_mappings')->where('tenant_id', $tenantId)->get()->all();
        $exports = DB::table('accounting_exports')->where('tenant_id', $tenantId)->orderByDesc('created_at')->limit(20)->get()->all();
        $credentials = DB::table('api_credentials')->where('tenant_id', $tenantId)->select(['id', 'name', 'key_prefix', 'scopes', 'expires_at', 'revoked_at', 'last_used_at'])->orderByDesc('created_at')->get()->all();
        $webhooks = DB::table('webhook_endpoints')->where('tenant_id', $tenantId)->select(['id', 'url', 'events', 'is_active', 'revoked_at'])->orderByDesc('created_at')->get()->all();
        $invoices = DB::table('commercial_invoices')->where('tenant_id', $tenantId)->select(['id', 'invoice_number', 'total_amount', 'currency_code'])->orderByDesc('invoice_date')->limit(20)->get()->all();

        return Inertia::render('Integrations/Index', [
            'connections' => $connections,
            'mappings' => $mappings,
            'exports' => $exports,
            'credentials' => $credentials,
            'webhooks' => $webhooks,
            'invoices' => $invoices,
        ]);
    }

    public function saveMapping(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'organization.manage');

        $validated = $request->validate([
            'provider' => ['required', 'in:tally,zoho_books,generic'],
            'apnaexim_account_key' => ['required', 'string', 'max:80'],
            'external_ledger_name' => ['required', 'string', 'max:120'],
            'external_tax_code' => ['nullable', 'string', 'max:64'],
        ]);

        DB::table('accounting_mappings')->updateOrInsert(
            [
                'tenant_id' => $tenantId,
                'provider' => $validated['provider'],
                'apnaexim_account_key' => $validated['apnaexim_account_key'],
            ],
            [
                'id' => (string) Str::uuid7(),
                'external_ledger_name' => $validated['external_ledger_name'],
                'external_tax_code' => $validated['external_tax_code'] ?? null,
                'updated_at' => now('UTC'),
                'created_at' => now('UTC'),
            ]
        );

        return back()->with('success', 'Accounting ledger mapping saved.');
    }

    public function exportTallyXml(Request $request): HttpResponse
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'organization.manage');

        $validated = $request->validate(['invoice_id' => ['required', 'uuid']]);
        $xml = $this->hub->exportInvoiceToTallyXml($tenantId, $validated['invoice_id'], $userId);

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="tally-voucher-export.xml"',
        ]);
    }

    public function issueApiKey(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'organization.manage');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'scopes' => ['required', 'array', 'min:1'],
        ]);

        $issued = $this->hub->issueApiCredential($tenantId, $validated['name'], $validated['scopes'], $userId);

        return back()->with('api_token_once', $issued['raw_token']);
    }

    public function revokeApiKey(Request $request, string $id): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'organization.manage');

        DB::table('api_credentials')->where('tenant_id', $tenantId)->where('id', $id)->update(['revoked_at' => now('UTC'), 'updated_at' => now('UTC')]);

        return back()->with('success', 'API credential revoked.');
    }

    public function registerWebhook(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'organization.manage');

        $validated = $request->validate([
            'url' => ['required', 'url', 'max:500'],
            'events' => ['required', 'array', 'min:1'],
        ]);

        $this->hub->registerWebhookEndpoint($tenantId, $validated['url'], $validated['events'], $userId);

        return back()->with('success', 'Outbound webhook registered.');
    }
}
