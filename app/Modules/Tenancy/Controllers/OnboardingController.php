<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Controllers;

use App\Support\AuditLogger;
use App\Support\IndianIdentifierValidator;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final readonly class OnboardingController
{
    public function __construct(
        private TenantContext $context,
        private AuditLogger $audit,
    ) {}

    public function show(): Response
    {
        $organization = null;

        if ($this->context->isResolved()) {
            $organization = DB::table('organizations')
                ->where('tenant_id', $this->context->tenantId())
                ->first();
        }

        return Inertia::render('Onboarding/Wizard', [
            'organization' => $organization,
            'verification_notice' => 'Indian identifiers (GSTIN, IEC, PAN, CIN/LLPIN, AD code) are checked for format only. ApnaExim does not claim official government verification.',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'legal_name' => ['required', 'string', 'max:200'],
            'trade_name' => ['nullable', 'string', 'max:200'],
            'organization_type' => ['nullable', 'string', 'max:64'],
            'registered_address' => ['nullable', 'string', 'max:1000'],
            'country_code' => ['required', 'string', 'size:2'],
            'state' => ['nullable', 'string', 'max:100'],
            'contact_email' => ['nullable', 'email', 'max:200'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'gstin' => ['nullable', 'string', 'max:15'],
            'iec' => ['nullable', 'string', 'max:10'],
            'pan' => ['nullable', 'string', 'max:10'],
            'cin_llpin' => ['nullable', 'string', 'max:21'],
            'ad_code' => ['nullable', 'string', 'max:20'],
            'lut_number' => ['nullable', 'string', 'max:60'],
            'rcmc_number' => ['nullable', 'string', 'max:80'],
            'default_currency' => ['required', 'string', 'size:3'],
            'timezone' => ['required', 'string', 'max:64'],
            'default_incoterm' => ['nullable', 'string', 'max:10'],
            'default_payment_terms' => ['nullable', 'string', 'max:80'],
            'financial_year_label' => ['required', 'string', 'max:20'],
        ]);

        $errors = [];
        if (! empty($validated['gstin']) && ! IndianIdentifierValidator::isValidGstin($validated['gstin'])) {
            $errors['gstin'][] = 'GSTIN format is invalid (expected 15-character alphanumeric format).';
        }
        if (! empty($validated['iec']) && ! IndianIdentifierValidator::isValidIec($validated['iec'])) {
            $errors['iec'][] = 'IEC format is invalid (expected 10-character PAN or 10-digit legacy format).';
        }
        if (! empty($validated['pan']) && ! IndianIdentifierValidator::isValidPan($validated['pan'])) {
            $errors['pan'][] = 'PAN format is invalid (expected format AAAAA9999A).';
        }
        if (! empty($validated['ad_code']) && ! IndianIdentifierValidator::isValidAdCode($validated['ad_code'])) {
            $errors['ad_code'][] = 'AD code format is invalid (expected 7 to 14 alphanumeric characters).';
        }
        if (! empty($validated['cin_llpin'])) {
            $val = $validated['cin_llpin'];
            if (! IndianIdentifierValidator::isValidCin($val) && ! IndianIdentifierValidator::isValidLlpin($val)) {
                $errors['cin_llpin'][] = 'Enter a valid 21-character CIN or LLPIN (e.g. AAA-1234).';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $tenantId = $this->context->tenantId();
        $now = now('UTC');

        DB::transaction(function () use ($tenantId, $validated, $now): void {
            $existing = DB::table('organizations')->where('tenant_id', $tenantId)->first();
            $orgId = $existing !== null ? (string) $existing->id : (string) Str::uuid7();

            $payload = [
                'legal_name' => $validated['legal_name'],
                'trade_name' => $validated['trade_name'] ?? null,
                'organization_type' => $validated['organization_type'] ?? null,
                'registered_address' => $validated['registered_address'] ?? null,
                'country_code' => strtoupper($validated['country_code']),
                'state' => $validated['state'] ?? null,
                'contact_email' => $validated['contact_email'] ?? null,
                'contact_phone' => $validated['contact_phone'] ?? null,
                'gstin' => ! empty($validated['gstin']) ? strtoupper($validated['gstin']) : null,
                'iec' => ! empty($validated['iec']) ? strtoupper($validated['iec']) : null,
                'pan' => ! empty($validated['pan']) ? strtoupper($validated['pan']) : null,
                'cin_llpin' => ! empty($validated['cin_llpin']) ? strtoupper($validated['cin_llpin']) : null,
                'ad_code' => ! empty($validated['ad_code']) ? strtoupper($validated['ad_code']) : null,
                'lut_number' => $validated['lut_number'] ?? null,
                'rcmc_number' => $validated['rcmc_number'] ?? null,
                'default_currency' => strtoupper($validated['default_currency']),
                'timezone' => $validated['timezone'],
                'default_incoterm' => $validated['default_incoterm'] ?? null,
                'default_payment_terms' => $validated['default_payment_terms'] ?? null,
                'updated_at' => $now,
            ];

            if ($existing === null) {
                DB::table('organizations')->insert([
                    'id' => $orgId,
                    'tenant_id' => $tenantId,
                    ...$payload,
                    'created_at' => $now,
                ]);
            } else {
                DB::table('organizations')->where('id', $orgId)->where('tenant_id', $tenantId)->update($payload);
            }

            if (! DB::table('branches')->where('tenant_id', $tenantId)->exists()) {
                DB::table('branches')->insert([
                    'id' => (string) Str::uuid7(),
                    'tenant_id' => $tenantId,
                    'organization_id' => $orgId,
                    'code' => 'HO',
                    'name' => 'Head Office',
                    'address' => $validated['registered_address'] ?? null,
                    'state' => $validated['state'] ?? null,
                    'gstin' => ! empty($validated['gstin']) ? strtoupper($validated['gstin']) : null,
                    'is_head_office' => true,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            if (! DB::table('financial_years')->where('tenant_id', $tenantId)->exists()) {
                DB::table('financial_years')->insert([
                    'id' => (string) Str::uuid7(),
                    'tenant_id' => $tenantId,
                    'label' => $validated['financial_year_label'],
                    'starts_on' => now('UTC')->month >= 4
                        ? now('UTC')->startOfYear()->addMonths(3)->toDateString()
                        : now('UTC')->subYear()->startOfYear()->addMonths(3)->toDateString(),
                    'ends_on' => now('UTC')->month >= 4
                        ? now('UTC')->addYear()->startOfYear()->addMonths(3)->subDay()->toDateString()
                        : now('UTC')->startOfYear()->addMonths(3)->subDay()->toDateString(),
                    'is_current' => true,
                    'is_closed' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            DB::table('tenants')->where('id', $tenantId)->update([
                'onboarded_at' => $now,
                'updated_at' => $now,
            ]);

            $this->audit->record(
                action: 'organization.onboarded',
                resourceType: 'organization',
                resourceId: $orgId,
                after: ['legal_name' => $validated['legal_name'], 'country_code' => strtoupper($validated['country_code'])],
            );
        });

        return redirect()->route('dashboard')->with('success', 'Organization profile saved.');
    }
}
