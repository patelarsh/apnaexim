<?php

declare(strict_types=1);

namespace App\Modules\Portal\Controllers;

use App\Modules\Portal\Services\PortalAndCommsService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final readonly class CommunicationsController
{
    public function __construct(
        private TenantContext $context,
        private PortalAndCommsService $comms,
    ) {}

    public function index(): Response
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) auth()->id();

        $notifications = DB::table('notifications')
            ->where('tenant_id', $tenantId)
            ->where('notifiable_id', $userId)
            ->orderByDesc('created_at')
            ->limit(30)
            ->get()
            ->all();

        $logs = DB::table('communication_logs')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->limit(30)
            ->get()
            ->all();

        $consents = DB::table('messaging_consents')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('recorded_at')
            ->limit(30)
            ->get()
            ->all();

        return Inertia::render('Communications/Index', [
            'notifications' => $notifications,
            'logs' => $logs,
            'consents' => $consents,
        ]);
    }

    public function sendEmail(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'recipient' => ['required', 'email', 'max:160'],
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:2000'],
            'template_key' => ['nullable', 'string', 'max:80'],
            'requires_approval' => ['boolean'],
        ]);

        $this->comms->sendCommunication(
            tenantId: $tenantId,
            channel: 'email',
            templateKey: $validated['template_key'] ?? 'custom.business_email',
            recipient: $validated['recipient'],
            subject: $validated['subject'],
            bodyPreview: $validated['body'],
            requiresApproval: (bool) ($validated['requires_approval'] ?? false),
            actorUserId: (string) auth()->id(),
        );

        return back()->with('success', 'Communication processed.');
    }

    public function recordConsent(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'channel' => ['required', 'in:email,whatsapp,sms'],
            'recipient_address' => ['required', 'string', 'max:160'],
            'consent_status' => ['required', 'in:opted_in,opted_out'],
        ]);

        DB::table('messaging_consents')->updateOrInsert(
            [
                'tenant_id' => $tenantId,
                'channel' => $validated['channel'],
                'recipient_address' => strtolower(trim($validated['recipient_address'])),
            ],
            [
                'id' => (string) Str::uuid7(),
                'consent_status' => $validated['consent_status'],
                'recorded_at' => now('UTC'),
                'updated_at' => now('UTC'),
                'created_at' => now('UTC'),
            ]
        );

        return back()->with('success', 'Messaging consent updated.');
    }
}
