<?php

declare(strict_types=1);

namespace App\Modules\Documents\Controllers;

use App\Modules\Documents\Services\DocumentEngineService;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

final class DocumentController
{
    public function __construct(
        private readonly TenantContext $context,
        private readonly DocumentEngineService $engine,
        private readonly AuditLogger $audit,
    ) {}

    public function index(): Response
    {
        $tenantId = $this->context->tenantId();

        $documents = DB::table('document_records')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->limit(100)
            ->get()
            ->all();

        $shares = DB::table('document_shares as s')
            ->join('document_records as r', fn ($j) => $j->on('r.id', '=', 's.document_record_id')->on('r.tenant_id', '=', 's.tenant_id'))
            ->where('s.tenant_id', $tenantId)
            ->select(['s.id', 'r.document_number', 'r.template_code', 's.recipient_label', 's.expires_at', 's.revoked_at', 's.access_count'])
            ->orderByDesc('s.created_at')
            ->limit(50)
            ->get()
            ->all();

        return Inertia::render('Documents/Index', [
            'documents' => $documents,
            'shares' => $shares,
            'templates' => DocumentEngineService::TEMPLATES,
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'source_type' => ['required', 'string', 'max:48'],
            'source_id' => ['required', 'uuid'],
            'template_code' => ['required', 'string', 'max:64'],
        ]);

        $actorId = auth()->id() !== null ? (string) auth()->id() : null;
        $recordId = $this->engine->generateAndStore(
            $tenantId,
            $validated['source_type'],
            $validated['source_id'],
            $validated['template_code'],
            $actorId,
        );

        return back()->with('success', "PDF generated (ref: {$recordId}).");
    }

    public function download(string $id): HttpResponse
    {
        $tenantId = $this->context->tenantId();
        $record = DB::table('document_records')
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->first();

        abort_if($record === null || $record->object_key === null || $record->status !== 'ready', 404);

        $disk = (string) ($record->storage_disk ?? config('documents.storage_disk', 's3_private'));
        $binary = Storage::disk($disk)->get((string) $record->object_key);

        $this->audit->record(
            action: 'document.downloaded',
            resourceType: 'document_record',
            resourceId: $id,
            after: ['document_number' => $record->document_number],
            tenantId: $tenantId,
            actorUserId: auth()->id() !== null ? (string) auth()->id() : null,
        );

        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $record->template_code.'_'.(string) $record->document_number).'.pdf';

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$safeName}\"",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function createShare(Request $request, string $id): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'recipient_label' => ['required', 'string', 'max:160'],
            'hours' => ['nullable', 'integer', 'min:1', 'max:720'],
        ]);

        $share = $this->engine->createShareLink(
            $tenantId,
            $id,
            $validated['recipient_label'],
            (int) ($validated['hours'] ?? 72),
            auth()->id() !== null ? (string) auth()->id() : null,
        );

        return back()->with('success', "Share link created (expires {$share['expires_at']}): {$share['url']}");
    }

    public function revokeShare(string $shareId): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $updated = DB::table('document_shares')
            ->where('tenant_id', $tenantId)
            ->where('id', $shareId)
            ->update(['revoked_at' => now('UTC'), 'updated_at' => now('UTC')]);

        abort_if($updated === 0, 404);

        return back()->with('success', 'Share link revoked.');
    }

    public function downloadShared(string $token): HttpResponse
    {
        $tokenHash = hash('sha256', $token);
        $rows = DB::select('SELECT * FROM public.fn_resolve_document_share(?)', [$tokenHash]);
        $row = $rows[0] ?? null;

        abort_if($row === null, 404);
        abort_if($row->revoked_at !== null, 410, 'This share link has been revoked.');
        abort_if(now('UTC')->greaterThan($row->expires_at), 410, 'This share link has expired.');

        $disk = (string) ($row->storage_disk ?? config('documents.storage_disk', 's3_private'));
        $binary = Storage::disk($disk)->get((string) $row->object_key);

        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $row->template_code.'_'.(string) $row->document_number).'.pdf';

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$safeName}\"",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
