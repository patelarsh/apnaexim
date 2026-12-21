<?php

declare(strict_types=1);

namespace App\Modules\Platform\Controllers;

use App\Support\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final readonly class SupportCenterController
{
    public function __construct(
        private TenantContext $context,
        private AuditLogger $audit,
    ) {}

    public function index(): Response
    {
        $tenantId = $this->context->tenantId();
        $tickets = DB::table('support_tickets')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->limit(30)
            ->get()
            ->all();

        return Inertia::render('Support/Index', ['tickets' => $tickets]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) auth()->id();
        $validated = $request->validate([
            'category' => ['required', 'in:billing,technical,compliance,documents,integrations'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'subject' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:2000'],
        ]);

        $id = (string) Str::uuid7();
        $number = 'SUP-'.strtoupper(substr(str_replace('-', '', $id), 0, 8));

        DB::table('support_tickets')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'ticket_number' => $number,
            'category' => $validated['category'],
            'priority' => $validated['priority'],
            'subject' => $validated['subject'],
            'description' => $validated['description'],
            'status' => 'open',
            'created_by' => $userId,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        $this->audit->record('support.ticket.created', 'support_ticket', $id, tenantId: $tenantId, actorUserId: $userId);

        return back()->with('success', "Support ticket {$number} created.");
    }

    public function resolve(Request $request, string $id): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate(['resolution_notes' => ['required', 'string', 'max:1000']]);

        DB::table('support_tickets')
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->update([
                'status' => 'resolved',
                'resolution_notes' => $validated['resolution_notes'],
                'resolved_at' => now('UTC'),
                'updated_at' => now('UTC'),
            ]);

        return back()->with('success', 'Support ticket resolved.');
    }

    public function helpCenter(): Response
    {
        $articles = [
            ['category' => 'Getting Started', 'title' => 'Organization setup, branches, and onboarding checklist', 'summary' => 'Configure legal name, IEC/GSTIN, head office branch, and fiscal year in Settings > Organization.'],
            ['category' => 'Master Data & CRM', 'title' => 'Managing HS codes, currencies, and multi-role business partners', 'summary' => 'Separate platform-managed datasets from tenant custom records under Masters and Partners.'],
            ['category' => 'Export Costing & Sales', 'title' => 'Incoterms 2020 costing, quotations, and 41 commercial PDF templates', 'summary' => 'Convert inquiries to costings, quotations, proforma invoices, export orders, and immutable Chromium PDFs.'],
            ['category' => 'Shipments & Inventory', 'title' => 'ISO 6346 containers, VGM worksheets, FEFO batches, and QC holds', 'summary' => 'Track shipments, landed costs, immutable stock movements, and batch-to-supplier traceability.'],
            ['category' => 'Finance & Compliance', 'title' => 'AR/AP maker-checker, FX gain/loss, e-BRC realization, and Indian EXIM rules', 'summary' => 'Manage multi-currency receipts, 3-way PO/GRN/invoice matching, LC tolerances, and effective-dated compliance rules.'],
            ['category' => 'Portals & Integrations', 'title' => 'Buyer/Supplier portals, Tally XML exports, API v1, and optional AI', 'summary' => 'Invite partners safely, export Tally vouchers without duplicates, and keep AI human-reviewed.'],
        ];

        return Inertia::render('Help/Index', ['articles' => $articles]);
    }
}
