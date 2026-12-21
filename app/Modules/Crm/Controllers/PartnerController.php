<?php

declare(strict_types=1);

namespace App\Modules\Crm\Controllers;

use App\Modules\AccessControl\Services\PermissionChecker;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class PartnerController
{
    /** @var list<string> */
    public const ROLE_CODES = [
        'lead', 'prospect', 'buyer', 'customer', 'supplier', 'manufacturer',
        'consignee', 'notify_party', 'agent', 'forwarder', 'customs_broker',
        'transporter', 'inspection_agency', 'bank',
    ];

    public function __construct(
        private TenantContext $context,
        private PermissionChecker $permissions,
        private AuditLogger $audit,
    ) {}

    public function index(Request $request): Response
    {
        $tenantId = $this->context->tenantId();
        $this->permissions->assertOrgPermission($tenantId, (string) $request->user()?->id, 'crm.view');

        $search = trim((string) $request->query('q', ''));
        $roleFilter = trim((string) $request->query('role', ''));

        $partners = DB::table('business_partners')
            ->where('tenant_id', $tenantId)
            ->whereNull('deleted_at')
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('company_name', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%")
                    ->orWhere('tax_id', 'ilike', "%{$search}%");
            }))
            ->when($roleFilter !== '', fn ($q) => $q->whereExists(function ($sub) use ($roleFilter, $tenantId): void {
                $sub->select(DB::raw(1))
                    ->from('partner_roles')
                    ->whereColumn('partner_roles.partner_id', 'business_partners.id')
                    ->where('partner_roles.tenant_id', $tenantId)
                    ->where('partner_roles.role_code', $roleFilter);
            }))
            ->orderBy('company_name')
            ->paginate(25)
            ->withQueryString();

        $partnerIds = collect($partners->items())->pluck('id')->all();
        $rolesMap = DB::table('partner_roles')
            ->where('tenant_id', $tenantId)
            ->whereIn('partner_id', $partnerIds)
            ->get()
            ->groupBy('partner_id')
            ->map(static fn ($g): array => $g->pluck('role_code')->all());

        $rows = [];
        foreach ($partners->items() as $item) {
            /** @var object $p */
            $p = $item;
            $rows[] = [
                'id' => (string) $p->id,
                'company_name' => (string) $p->company_name,
                'legal_name' => $p->legal_name,
                'country_code' => (string) $p->country_code,
                'email' => $p->email,
                'phone' => $p->phone,
                'preferred_currency' => (string) $p->preferred_currency,
                'lead_status' => (string) $p->lead_status,
                'is_active' => (bool) $p->is_active,
                'roles' => $rolesMap[(string) $p->id] ?? [],
            ];
        }

        return Inertia::render('Partners/Index', [
            'partners' => [
                'data' => $rows,
                'current_page' => $partners->currentPage(),
                'last_page' => $partners->lastPage(),
                'per_page' => $partners->perPage(),
                'total' => $partners->total(),
                'next_page_url' => $partners->nextPageUrl(),
                'prev_page_url' => $partners->previousPageUrl(),
            ],
            'search' => $search,
            'role_filter' => $roleFilter,
            'available_roles' => self::ROLE_CODES,
            'countries' => DB::table('countries')->orderBy('name')->get(['code', 'name'])->all(),
            'currencies' => DB::table('currencies')->orderBy('code')->get(['code', 'name'])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $this->permissions->assertOrgPermission($tenantId, (string) $request->user()?->id, 'crm.create');

        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:200'],
            'legal_name' => ['nullable', 'string', 'max:200'],
            'country_code' => ['required', 'string', 'size:2'],
            'email' => ['nullable', 'email', 'max:200'],
            'phone' => ['nullable', 'string', 'max:40'],
            'website' => ['nullable', 'url', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:60'],
            'registration_number' => ['nullable', 'string', 'max:80'],
            'preferred_currency' => ['required', 'string', 'size:3'],
            'payment_terms' => ['nullable', 'string', 'max:80'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'lead_status' => ['required', 'in:lead,prospect,active,inactive'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['in:'.implode(',', self::ROLE_CODES)],
            'bank_details' => ['nullable', 'string', 'max:1000'],
            'internal_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $id = (string) Str::uuid7();
        $now = now('UTC');
        $bankPlain = isset($validated['bank_details']) && trim($validated['bank_details']) !== '' ? trim($validated['bank_details']) : null;

        DB::transaction(function () use ($tenantId, $id, $validated, $bankPlain, $now): void {
            DB::table('business_partners')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'company_name' => trim($validated['company_name']),
                'legal_name' => $validated['legal_name'] ?? null,
                'country_code' => strtoupper($validated['country_code']),
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'website' => $validated['website'] ?? null,
                'tax_id' => $validated['tax_id'] ?? null,
                'registration_number' => $validated['registration_number'] ?? null,
                'preferred_currency' => strtoupper($validated['preferred_currency']),
                'payment_terms' => $validated['payment_terms'] ?? null,
                'credit_limit' => $validated['credit_limit'] ?? null,
                'lead_status' => $validated['lead_status'],
                'bank_details_encrypted' => $bankPlain !== null ? Crypt::encryptString($bankPlain) : null,
                'bank_last4' => $bankPlain !== null ? substr($bankPlain, -4) : null,
                'internal_notes' => $validated['internal_notes'] ?? null,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach (array_unique($validated['roles']) as $roleCode) {
                DB::table('partner_roles')->insert([
                    'tenant_id' => $tenantId,
                    'partner_id' => $id,
                    'role_code' => $roleCode,
                ]);
            }
        });

        $this->audit->record('partner.created', 'business_partner', $id, after: [
            'company_name' => trim($validated['company_name']),
            'roles' => array_values(array_unique($validated['roles'])),
        ]);

        return redirect()->route('partners.show', $id)->with('success', 'Business partner created.');
    }

    public function show(Request $request, string $id): Response
    {
        $tenantId = $this->context->tenantId();
        $this->permissions->assertOrgPermission($tenantId, (string) $request->user()?->id, 'crm.view');

        $partner = DB::table('business_partners')
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->whereNull('deleted_at')
            ->first();
        if ($partner === null) {
            abort(404);
        }

        // Mask bank details unless actor holds finance.manage / crm.manage.
        $partnerData = (array) $partner;
        unset($partnerData['bank_details_encrypted']);

        return Inertia::render('Partners/Show', [
            'partner' => $partnerData,
            'roles' => DB::table('partner_roles')->where('tenant_id', $tenantId)->where('partner_id', $id)->pluck('role_code')->all(),
            'contacts' => DB::table('partner_contacts')->where('tenant_id', $tenantId)->where('partner_id', $id)->orderByDesc('is_primary')->get()->all(),
            'addresses' => DB::table('partner_addresses')->where('tenant_id', $tenantId)->where('partner_id', $id)->orderByDesc('is_default')->get()->all(),
            'activities' => DB::table('partner_activities')->where('tenant_id', $tenantId)->where('partner_id', $id)->orderByDesc('created_at')->get()->all(),
            'countries' => DB::table('countries')->orderBy('name')->get(['code', 'name'])->all(),
        ]);
    }

    public function addContact(Request $request, string $id): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $this->permissions->assertOrgPermission($tenantId, (string) $request->user()?->id, 'crm.edit');

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:160'],
            'designation' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:200'],
            'phone' => ['nullable', 'string', 'max:40'],
            'is_primary' => ['boolean'],
        ]);

        DB::table('partner_contacts')->insert([
            'id' => (string) Str::uuid7(),
            'tenant_id' => $tenantId,
            'partner_id' => $id,
            'full_name' => trim($validated['full_name']),
            'designation' => $validated['designation'] ?? null,
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'is_primary' => (bool) ($validated['is_primary'] ?? false),
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return back()->with('success', 'Contact added.');
    }

    public function addAddress(Request $request, string $id): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $this->permissions->assertOrgPermission($tenantId, (string) $request->user()?->id, 'crm.edit');

        $validated = $request->validate([
            'address_type' => ['required', 'in:billing,shipping,registered,factory'],
            'address_line' => ['required', 'string', 'max:600'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:24'],
            'country_code' => ['required', 'string', 'size:2'],
            'is_default' => ['boolean'],
        ]);

        DB::table('partner_addresses')->insert([
            'id' => (string) Str::uuid7(),
            'tenant_id' => $tenantId,
            'partner_id' => $id,
            'address_type' => $validated['address_type'],
            'address_line' => trim($validated['address_line']),
            'city' => $validated['city'] ?? null,
            'state' => $validated['state'] ?? null,
            'postal_code' => $validated['postal_code'] ?? null,
            'country_code' => strtoupper($validated['country_code']),
            'is_default' => (bool) ($validated['is_default'] ?? false),
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return back()->with('success', 'Address added.');
    }

    public function addActivity(Request $request, string $id): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'crm.edit');

        $validated = $request->validate([
            'activity_type' => ['required', 'in:note,call,email,meeting,follow_up'],
            'summary' => ['required', 'string', 'max:1500'],
            'follow_up_on' => ['nullable', 'date'],
        ]);

        DB::table('partner_activities')->insert([
            'id' => (string) Str::uuid7(),
            'tenant_id' => $tenantId,
            'partner_id' => $id,
            'actor_user_id' => $userId,
            'activity_type' => $validated['activity_type'],
            'summary' => trim($validated['summary']),
            'follow_up_on' => $validated['follow_up_on'] ?? null,
            'is_completed' => false,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return back()->with('success', 'Activity logged.');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $tenantId = $this->context->tenantId();
        $this->permissions->assertOrgPermission($tenantId, (string) $request->user()?->id, 'crm.export');

        return response()->streamDownload(function () use ($tenantId): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fputcsv($out, ['company_name', 'legal_name', 'country_code', 'email', 'phone', 'tax_id', 'currency', 'lead_status']);
            foreach (DB::table('business_partners')->where('tenant_id', $tenantId)->whereNull('deleted_at')->orderBy('company_name')->cursor() as $p) {
                fputcsv($out, [$p->company_name, $p->legal_name, $p->country_code, $p->email, $p->phone, $p->tax_id, $p->preferred_currency, $p->lead_status]);
            }
            fclose($out);
        }, 'apnaexim-partners.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
