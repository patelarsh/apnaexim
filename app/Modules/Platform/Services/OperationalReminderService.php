<?php

declare(strict_types=1);

namespace App\Modules\Platform\Services;

use App\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

final class OperationalReminderService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Scan tenant operational tables for actionable reminders and record deduplicated in-app notifications.
     *
     * @return array<string, int>
     */
    public function scanAndNotify(string $tenantId, ?string $recipientUserId = null, ?string $recipientEmail = null): array
    {
        $today = now('UTC')->toDateString();
        $in30Days = now('UTC')->addDays(30)->toDateString();
        $created = ['delayed_shipments' => 0, 'expiring_batches' => 0, 'pending_po_approvals' => 0, 'missing_docs' => 0];

        $delayed = DB::table('shipments')
            ->where('tenant_id', $tenantId)
            ->whereNotNull('etd')
            ->where('etd', '<', $today)
            ->whereIn('status', ['pending', 'confirmed'])
            ->get(['id', 'shipment_number', 'etd']);

        foreach ($delayed as $s) {
            if ($this->recordOnce($tenantId, $recipientUserId, "shipment_delay:{$s->id}:{$today}", 'Delayed Shipment Alert', "Shipment {$s->shipment_number} passed ETD ({$s->etd}) without departure.", "/shipments/{$s->id}")) {
                $created['delayed_shipments']++;
            }
        }

        $expiring = DB::table('inventory_batches')
            ->where('tenant_id', $tenantId)
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<=', $in30Days)
            ->where('available_qty', '>', 0)
            ->get(['id', 'internal_batch_number', 'expiry_date']);

        foreach ($expiring as $b) {
            if ($this->recordOnce($tenantId, $recipientUserId, "batch_expiry:{$b->id}:{$today}", 'Expiring Inventory Batch', "Batch {$b->internal_batch_number} expires on {$b->expiry_date}.", '/inventory?tab=batches')) {
                $created['expiring_batches']++;
            }
        }

        $pendingPos = DB::table('purchase_orders')
            ->where('tenant_id', $tenantId)
            ->where('status', 'pending_approval')
            ->get(['id', 'po_number']);

        foreach ($pendingPos as $po) {
            if ($this->recordOnce($tenantId, $recipientUserId, "po_approval:{$po->id}:{$today}", 'Purchase Order Pending Approval', "Purchase Order {$po->po_number} is awaiting maker-checker approval.", '/procurement?tab=purchase_orders')) {
                $created['pending_po_approvals']++;
            }
        }

        $missingDocs = DB::table('shipment_document_checklists')
            ->where('tenant_id', $tenantId)
            ->where('is_required', true)
            ->where('status', 'pending')
            ->get(['id', 'shipment_id', 'document_name']);

        foreach ($missingDocs as $doc) {
            if ($this->recordOnce($tenantId, $recipientUserId, "missing_doc:{$doc->id}:{$today}", 'Missing Required Shipment Document', "{$doc->document_name} is still pending.", "/shipments/{$doc->shipment_id}")) {
                $created['missing_docs']++;
            }
        }

        $total = array_sum($created);
        if ($total > 0 && $recipientEmail !== null && $recipientEmail !== '') {
            Mail::raw(
                "ApnaExim Operational Digest ({$today}): {$created['delayed_shipments']} delayed shipments, {$created['expiring_batches']} expiring batches, {$created['pending_po_approvals']} pending PO approvals, {$created['missing_docs']} missing required documents.",
                static function ($msg) use ($recipientEmail): void {
                    $msg->to($recipientEmail)->subject('ApnaExim Operational Reminders');
                },
            );
        }

        $this->audit->record('operations.reminders_scanned', 'tenant', $tenantId, after: $created, tenantId: $tenantId, actorUserId: $recipientUserId);

        return $created;
    }

    private function recordOnce(
        string $tenantId,
        ?string $userId,
        string $dedupKey,
        string $title,
        string $body,
        string $actionUrl,
    ): bool {
        $exists = DB::table('notifications')
            ->where('tenant_id', $tenantId)
            ->where('category', 'ops_reminder')
            ->where('title', $title)
            ->where('action_url', $actionUrl)
            ->whereDate('created_at', now('UTC')->toDateString())
            ->exists();

        if ($exists) {
            return false;
        }

        $now = now('UTC');
        DB::table('notifications')->insert([
            'id' => (string) Str::uuid7(),
            'tenant_id' => $tenantId,
            'notifiable_id' => $userId ?? $tenantId,
            'category' => 'ops_reminder',
            'title' => $title,
            'body' => $body,
            'action_url' => $actionUrl,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return true;
    }
}
