<?php

declare(strict_types=1);

namespace App\Modules\Compliance\Controllers;

use App\Modules\Compliance\Services\EximComplianceService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class ComplianceController
{
    public function __construct(
        private readonly TenantContext $context,
        private readonly EximComplianceService $service,
    ) {}

    public function index(Request $request): Response
    {
        $tenantId = $this->context->tenantId();
        $tab = (string) $request->query('tab', 'registrations');

        return Inertia::render('Compliance/Index', [
            'tab' => $tab,
            'registrations' => DB::table('compliance_registrations')->where('tenant_id', $tenantId)->orderBy('registration_type')->get()->all(),
            'rules' => DB::table('regulatory_rules')->where('tenant_id', $tenantId)->orderByDesc('effective_date')->get()->all(),
            'gstRecords' => DB::table('gst_tax_records')->where('tenant_id', $tenantId)->orderByDesc('created_at')->limit(50)->get()->all(),
            'incentives' => DB::table('export_incentive_claims')->where('tenant_id', $tenantId)->orderByDesc('created_at')->limit(50)->get()->all(),
            'calendar' => DB::table('compliance_calendar_items')->where('tenant_id', $tenantId)->orderBy('due_date')->limit(50)->get()->all(),
            'screenings' => DB::table('trade_screening_records')->where('tenant_id', $tenantId)->orderByDesc('created_at')->limit(50)->get()->all(),
        ]);
    }

    public function storeRegistration(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'registration_type' => ['required', 'string', 'max:32'],
            'registration_number' => ['required', 'string', 'max:80'],
            'issuing_authority' => ['nullable', 'string', 'max:160'],
            'issue_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date'],
        ]);

        $this->service->recordRegistration($tenantId, $request->user()?->id, $validated);

        return redirect('/compliance?tab=registrations')->with('success', 'Compliance registration recorded.');
    }

    public function storeRule(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'rule_name' => ['required', 'string', 'max:160'],
            'jurisdiction' => ['required', 'string', 'max:48'],
            'hs_code' => ['nullable', 'string', 'max:20'],
            'activity_type' => ['required', 'in:export,import,both'],
            'effective_date' => ['required', 'date'],
            'official_source_url' => ['nullable', 'url', 'max:255'],
            'source_reference' => ['nullable', 'string', 'max:120'],
        ]);

        $this->service->createRegulatoryRule($tenantId, $request->user()?->id, $validated);

        return redirect('/compliance?tab=rules')->with('success', 'Regulatory rule version recorded.');
    }

    public function storeGst(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'financial_year_label' => ['required', 'string', 'max:16'],
            'lut_number' => ['nullable', 'string', 'max:80'],
            'invoice_type' => ['required', 'in:export_lut,export_igst,purchase_input'],
            'hsn_code' => ['nullable', 'string', 'max:20'],
            'taxable_value' => ['required', 'numeric', 'min:0'],
            'igst_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $this->service->recordGstEntry($tenantId, $request->user()?->id, $validated);

        return redirect('/compliance?tab=gst')->with('success', 'GST / LUT record saved.');
    }

    public function storeIncentive(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'scheme_code' => ['required', 'in:RODTEP,DRAWBACK,GST_REFUND,ADVANCE_AUTH,EPCG'],
            'shipping_bill_ref' => ['nullable', 'string', 'max:80'],
            'hs_code' => ['nullable', 'string', 'max:20'],
            'official_source_ref' => ['nullable', 'string', 'max:160'],
            'estimated_benefit' => ['required', 'numeric', 'min:0'],
        ]);

        $this->service->recordIncentiveClaim($tenantId, $request->user()?->id, $validated);

        return redirect('/compliance?tab=incentives')->with('success', 'Export incentive tracking record saved.');
    }
}
