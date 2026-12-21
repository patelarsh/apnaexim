<?php

declare(strict_types=1);

namespace App\Modules\AiAssistance\Controllers;

use App\Modules\AccessControl\Services\PermissionChecker;
use App\Modules\AiAssistance\Services\AiAndOcrService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final readonly class AiAssistantController
{
    public function __construct(
        private TenantContext $context,
        private PermissionChecker $permissions,
        private AiAndOcrService $ai,
    ) {}

    public function index(Request $request): Response
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'organization.view');

        return Inertia::render('Ai/Index', [
            'config' => DB::table('ai_configurations')->where('tenant_id', $tenantId)->first(),
            'extractions' => DB::table('document_extractions')->where('tenant_id', $tenantId)->orderByDesc('created_at')->limit(20)->get()->all(),
            'auditLogs' => DB::table('ai_audit_logs')->where('tenant_id', $tenantId)->orderByDesc('created_at')->limit(20)->get()->all(),
        ]);
    }

    public function updateConfig(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'organization.manage');

        $validated = $request->validate([
            'is_enabled' => ['required', 'boolean'],
            'provider' => ['required', 'in:disabled,openai,gemini,anthropic'],
            'data_sharing_consent' => ['required', 'boolean'],
        ]);

        DB::table('ai_configurations')->updateOrInsert(
            ['tenant_id' => $tenantId],
            [
                'id' => (string) Str::uuid7(),
                'is_enabled' => $validated['is_enabled'],
                'provider' => $validated['provider'],
                'data_sharing_consent' => $validated['data_sharing_consent'],
                'updated_at' => now('UTC'),
                'created_at' => now('UTC'),
            ]
        );

        return back()->with('success', 'AI configuration updated.');
    }

    public function suggest(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $validated = $request->validate([
            'action_type' => ['required', 'string', 'max:48'],
            'prompt' => ['required', 'string', 'max:2000'],
        ]);

        $res = $this->ai->draftAssistantSuggestion($tenantId, $userId, $validated['action_type'], $validated['prompt']);

        return back()->with('ai_suggestion', $res['suggestion']);
    }

    public function reviewExtraction(Request $request, string $id): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'organization.manage');

        $validated = $request->validate(['decision' => ['required', 'in:approved,rejected']]);
        $this->ai->reviewExtraction($tenantId, $id, $validated['decision'], $userId);

        return back()->with('success', 'Document extraction reviewed.');
    }
}
