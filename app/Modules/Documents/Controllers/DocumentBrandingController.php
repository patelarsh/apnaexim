<?php

declare(strict_types=1);

namespace App\Modules\Documents\Controllers;

use App\Modules\AccessControl\Services\PermissionChecker;
use App\Modules\Documents\Services\DocumentBrandingService;
use App\Modules\Documents\Services\DocumentEngineService;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class DocumentBrandingController
{
    public function __construct(
        private readonly TenantContext $context,
        private readonly PermissionChecker $permissions,
        private readonly DocumentBrandingService $branding,
        private readonly DocumentEngineService $engine,
        private readonly AuditLogger $audit,
    ) {}

    public function edit(Request $request): Response
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'organization.manage');

        return Inertia::render('Settings/DocumentBranding', [
            'branding' => $this->branding->getForTenant($tenantId),
            'families' => [
                ['key' => 'classic_corporate', 'name' => 'Classic Corporate', 'desc' => 'Formal serif-accented international trade layout with structured borders.'],
                ['key' => 'premium_minimal', 'name' => 'Premium Minimal', 'desc' => 'Clean executive typography with hairline dividers and restrained whitespace.'],
                ['key' => 'international_trade', 'name' => 'International Trade', 'desc' => 'ICC/UN-aligned export-import grid for shipment routing, HS codes, and weights.'],
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'organization.manage');

        $validated = $request->validate([
            'document_template_family' => ['required', Rule::in(DocumentBrandingService::TEMPLATE_FAMILIES)],
            'brand_primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'brand_accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'logo_placement' => ['required', Rule::in(DocumentBrandingService::LOGO_PLACEMENTS)],
            'signatory_name' => ['nullable', 'string', 'max:160'],
            'signatory_designation' => ['nullable', 'string', 'max:120'],
            'default_bank_name' => ['nullable', 'string', 'max:160'],
            'default_bank_account_name' => ['nullable', 'string', 'max:160'],
            'default_bank_account_number' => ['nullable', 'string', 'max:80'],
            'default_bank_ifsc_swift' => ['nullable', 'string', 'max:80'],
            'default_bank_branch' => ['nullable', 'string', 'max:160'],
            'document_header_text' => ['nullable', 'string', 'max:500'],
            'document_footer_text' => ['nullable', 'string', 'max:500'],
            'document_declaration_text' => ['nullable', 'string', 'max:1000'],
            'show_stamp_on_documents' => ['boolean'],
            'show_signature_on_documents' => ['boolean'],
            'logo_file' => ['nullable', 'file', 'max:2048', 'mimes:png,jpg,jpeg,webp,svg'],
            'stamp_file' => ['nullable', 'file', 'max:2048', 'mimes:png,jpg,jpeg,webp,svg'],
            'signature_file' => ['nullable', 'file', 'max:2048', 'mimes:png,jpg,jpeg,webp,svg'],
        ]);

        DB::table('organizations')
            ->where('tenant_id', $tenantId)
            ->update([
                'document_template_family' => $validated['document_template_family'],
                'brand_primary_color' => strtoupper((string) $validated['brand_primary_color']),
                'brand_accent_color' => strtoupper((string) $validated['brand_accent_color']),
                'logo_placement' => $validated['logo_placement'],
                'signatory_name' => $validated['signatory_name'] ?? null,
                'signatory_designation' => $validated['signatory_designation'] ?? null,
                'default_bank_name' => $validated['default_bank_name'] ?? null,
                'default_bank_account_name' => $validated['default_bank_account_name'] ?? null,
                'default_bank_account_number' => $validated['default_bank_account_number'] ?? null,
                'default_bank_ifsc_swift' => $validated['default_bank_ifsc_swift'] ?? null,
                'default_bank_branch' => $validated['default_bank_branch'] ?? null,
                'document_header_text' => $validated['document_header_text'] ?? null,
                'document_footer_text' => $validated['document_footer_text'] ?? null,
                'document_declaration_text' => $validated['document_declaration_text'] ?? null,
                'show_stamp_on_documents' => (bool) ($validated['show_stamp_on_documents'] ?? true),
                'show_signature_on_documents' => (bool) ($validated['show_signature_on_documents'] ?? true),
                'updated_at' => now('UTC'),
            ]);

        foreach (['logo_file' => 'logo', 'stamp_file' => 'stamp', 'signature_file' => 'signature'] as $input => $type) {
            if ($request->hasFile($input) && $request->file($input) !== null) {
                $this->branding->storeBrandingAsset($tenantId, $type, $request->file($input));
            }
        }

        $this->branding->forgetCache($tenantId);
        $this->audit->record('organization.document_branding.updated', 'organization', $tenantId, tenantId: $tenantId, actorUserId: $userId);

        return redirect()->route('settings.document-branding')->with('success', 'Document branding updated.');
    }

    public function reset(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'organization.manage');

        DB::table('organizations')
            ->where('tenant_id', $tenantId)
            ->update([
                'document_template_family' => 'international_trade',
                'brand_primary_color' => '#102B46',
                'brand_accent_color' => '#087F70',
                'logo_placement' => 'left',
                'show_stamp_on_documents' => true,
                'show_signature_on_documents' => true,
                'updated_at' => now('UTC'),
            ]);

        $this->branding->forgetCache($tenantId);
        $this->audit->record('organization.document_branding.reset', 'organization', $tenantId, tenantId: $tenantId, actorUserId: $userId);

        return redirect()->route('settings.document-branding')->with('success', 'Template defaults restored.');
    }

    public function preview(Request $request): HttpResponse
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'organization.manage');

        $family = (string) $request->query('family', '');
        $templateCode = (string) $request->query('template', 'commercial_invoice');
        if (! array_key_exists($templateCode, DocumentEngineService::TEMPLATES)) {
            $templateCode = 'commercial_invoice';
        }

        $brand = $this->branding->getForTenant($tenantId, $family !== '' ? $family : null);

        $primaryColor = (string) $request->query('primary_color', '');
        if (preg_match('/^#[0-9A-Fa-f]{6}$/', $primaryColor) === 1) {
            $brand['primary_color'] = strtoupper($primaryColor);
        }
        $accentColor = (string) $request->query('accent_color', '');
        if (preg_match('/^#[0-9A-Fa-f]{6}$/', $accentColor) === 1) {
            $brand['accent_color'] = strtoupper($accentColor);
        }
        $logoPlacement = (string) $request->query('logo_placement', '');
        if (in_array($logoPlacement, DocumentBrandingService::LOGO_PLACEMENTS, true)) {
            $brand['logo_placement'] = $logoPlacement;
        }
        if ($request->has('signatory_name')) {
            $brand['signatory_name'] = (string) $request->query('signatory_name', '');
        }
        if ($request->has('signatory_designation')) {
            $brand['signatory_designation'] = (string) $request->query('signatory_designation', '');
        }
        if ($request->has('header_text')) {
            $brand['header_text'] = (string) $request->query('header_text', '');
        }
        if ($request->has('footer_text')) {
            $brand['footer_text'] = (string) $request->query('footer_text', '');
        }
        if ($request->has('declaration_text')) {
            $brand['declaration_text'] = (string) $request->query('declaration_text', '');
        }
        if ($request->has('show_stamp')) {
            $brand['show_stamp'] = $request->boolean('show_stamp');
        }
        if ($request->has('show_signature')) {
            $brand['show_signature'] = $request->boolean('show_signature');
        }

        $snapshot = $this->engine->buildSampleSnapshot($templateCode, $brand);
        $html = $this->engine->renderHtml($templateCode, $snapshot, $brand['template_family']);

        return response($html, 200, ['Content-Type' => 'text/html; charset=utf-8']);
    }
}
