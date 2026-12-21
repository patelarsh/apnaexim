<?php

declare(strict_types=1);

namespace App\Modules\Portal\Services;

use App\Support\AuditLogger;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Isolated Buyer, Supplier, and Freight Forwarder/Service Partner portals + unified Notification & Comms Center.
 */
final readonly class PortalAndCommsService
{
    public function __construct(
        private AuditLogger $audit,
    ) {}

    /**
     * @return array{id: string, token: string}
     */
    public function invitePartner(
        string $tenantId,
        string $partnerId,
        string $portalType,
        string $email,
        string $invitedBy,
    ): array {
        if (! in_array($portalType, ['buyer', 'supplier', 'partner'], true)) {
            throw new DomainException('Invalid portal type.');
        }

        $partner = DB::table('business_partners')->where('tenant_id', $tenantId)->where('id', $partnerId)->first();
        if ($partner === null) {
            throw new DomainException('Partner not found in active organization.');
        }

        $rawToken = Str::random(48);
        $tokenHash = hash('sha256', $rawToken);
        $id = (string) Str::uuid7();

        DB::table('portal_invitations')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'partner_id' => $partnerId,
            'portal_type' => $portalType,
            'email' => strtolower(trim($email)),
            'token_hash' => $tokenHash,
            'status' => 'pending',
            'expires_at' => now('UTC')->addDays(7),
            'invited_by' => $invitedBy,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        $this->sendCommunication(
            tenantId: $tenantId,
            channel: 'email',
            templateKey: "portal.invitation.{$portalType}",
            recipient: strtolower(trim($email)),
            subject: "ApnaExim {$portalType} portal invitation",
            bodyPreview: "You have been invited to the {$portalType} portal for {$partner->company_name}.",
            requiresApproval: false,
            actorUserId: $invitedBy,
        );

        $this->audit->record('portal.invitation.created', 'portal_invitation', $id, tenantId: $tenantId, actorUserId: $invitedBy);

        return ['id' => $id, 'token' => $rawToken];
    }

    public function acceptInvitation(string $rawToken, string $userId): object
    {
        $tokenHash = hash('sha256', $rawToken);
        $inv = DB::table('portal_invitations')
            ->where('token_hash', $tokenHash)
            ->where('status', 'pending')
            ->where('expires_at', '>', now('UTC'))
            ->first();

        if ($inv === null) {
            throw new DomainException('Portal invitation is invalid or expired.');
        }

        DB::transaction(function () use ($inv, $userId): void {
            DB::table('portal_invitations')
                ->where('id', $inv->id)
                ->update([
                    'status' => 'accepted',
                    'accepted_user_id' => $userId,
                    'updated_at' => now('UTC'),
                ]);

            DB::table('portal_accounts')->updateOrInsert(
                [
                    'tenant_id' => $inv->tenant_id,
                    'user_id' => $userId,
                    'portal_type' => $inv->portal_type,
                ],
                [
                    'id' => (string) Str::uuid7(),
                    'partner_id' => $inv->partner_id,
                    'status' => 'active',
                    'updated_at' => now('UTC'),
                    'created_at' => now('UTC'),
                ]
            );
        });

        return $inv;
    }

    /**
     * Buyer portal data: strictly scoped to partner_id. Zero internal costing or supplier data.
     *
     * @return array<string, mixed>
     */
    public function buyerPortalData(string $tenantId, string $partnerId): array
    {
        $quotations = DB::table('quotations')
            ->where('tenant_id', $tenantId)
            ->where('partner_id', $partnerId)
            ->select(['id', 'quotation_number', 'quotation_date', 'valid_until', 'currency_code', 'total_amount', 'status'])
            ->orderByDesc('quotation_date')
            ->limit(25)
            ->get()
            ->all();

        $orders = DB::table('export_orders')
            ->where('tenant_id', $tenantId)
            ->where('partner_id', $partnerId)
            ->select(['id', 'order_number', 'order_date', 'currency_code', 'total_amount', 'status'])
            ->orderByDesc('order_date')
            ->limit(25)
            ->get()
            ->all();

        $invoices = DB::table('commercial_invoices')
            ->where('tenant_id', $tenantId)
            ->where('partner_id', $partnerId)
            ->select(['id', 'invoice_number', 'invoice_date', 'due_date', 'currency_code', 'total_amount', 'status'])
            ->orderByDesc('invoice_date')
            ->limit(25)
            ->get()
            ->all();

        $submissions = DB::table('portal_submissions')
            ->where('tenant_id', $tenantId)
            ->where('partner_id', $partnerId)
            ->where('portal_type', 'buyer')
            ->orderByDesc('created_at')
            ->limit(20)
            ->get()
            ->all();

        return compact('quotations', 'orders', 'invoices', 'submissions');
    }

    /**
     * Supplier portal data: strictly scoped to partner_id. Zero customer pricing or internal margins.
     *
     * @return array<string, mixed>
     */
    public function supplierPortalData(string $tenantId, string $partnerId): array
    {
        $purchaseOrders = DB::table('purchase_orders')
            ->where('tenant_id', $tenantId)
            ->where('supplier_id', $partnerId)
            ->select(['id', 'po_number', 'po_date', 'expected_delivery_date', 'currency_code', 'total_amount', 'status'])
            ->orderByDesc('po_date')
            ->limit(25)
            ->get()
            ->all();

        $grns = DB::table('goods_receipt_notes')
            ->where('tenant_id', $tenantId)
            ->where('supplier_id', $partnerId)
            ->select(['id', 'grn_number', 'received_date', 'status'])
            ->orderByDesc('received_date')
            ->limit(25)
            ->get()
            ->all();

        $submissions = DB::table('portal_submissions')
            ->where('tenant_id', $tenantId)
            ->where('partner_id', $partnerId)
            ->where('portal_type', 'supplier')
            ->orderByDesc('created_at')
            ->limit(20)
            ->get()
            ->all();

        return compact('purchaseOrders', 'grns', 'submissions');
    }

    /**
     * Service partner / freight forwarder portal data: scoped to assigned shipments.
     *
     * @return array<string, mixed>
     */
    public function servicePartnerPortalData(string $tenantId, string $partnerId): array
    {
        $shipments = DB::table('shipments as s')
            ->join('shipment_partner_assignments as spa', function ($join): void {
                $join->on('spa.shipment_id', '=', 's.id')->on('spa.tenant_id', '=', 's.tenant_id');
            })
            ->where('s.tenant_id', $tenantId)
            ->where('spa.partner_id', $partnerId)
            ->select(['s.id', 's.shipment_number', 's.transport_mode', 's.pol_code', 's.pod_code', 's.etd', 's.eta', 's.booking_ref', 's.status', 'spa.service_role'])
            ->orderByDesc('s.created_at')
            ->limit(25)
            ->get()
            ->all();

        $submissions = DB::table('portal_submissions')
            ->where('tenant_id', $tenantId)
            ->where('partner_id', $partnerId)
            ->where('portal_type', 'partner')
            ->orderByDesc('created_at')
            ->limit(20)
            ->get()
            ->all();

        return compact('shipments', 'submissions');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function submitPortalAction(
        string $tenantId,
        string $portalType,
        string $partnerId,
        string $userId,
        string $submissionType,
        ?string $referenceType,
        ?string $referenceId,
        array $payload,
    ): string {
        $id = (string) Str::uuid7();

        DB::table('portal_submissions')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'portal_type' => $portalType,
            'partner_id' => $partnerId,
            'submitted_by_user_id' => $userId,
            'submission_type' => $submissionType,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
            'review_status' => 'pending_review',
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        $this->audit->record('portal.submission.created', 'portal_submission', $id, tenantId: $tenantId, actorUserId: $userId);

        return $id;
    }

    public function reviewSubmission(
        string $tenantId,
        string $submissionId,
        string $decision,
        string $reviewerUserId,
        ?string $notes = null,
    ): void {
        if (! in_array($decision, ['approved', 'rejected'], true)) {
            throw new DomainException('Review decision must be approved or rejected.');
        }

        $sub = DB::table('portal_submissions')
            ->where('tenant_id', $tenantId)
            ->where('id', $submissionId)
            ->first();

        if ($sub === null) {
            throw new DomainException('Portal submission not found.');
        }

        DB::table('portal_submissions')
            ->where('tenant_id', $tenantId)
            ->where('id', $submissionId)
            ->update([
                'review_status' => $decision,
                'reviewed_by' => $reviewerUserId,
                'reviewed_at' => now('UTC'),
                'review_notes' => $notes,
                'updated_at' => now('UTC'),
            ]);

        $this->audit->record("portal.submission.{$decision}", 'portal_submission', $submissionId, tenantId: $tenantId, actorUserId: $reviewerUserId);
    }

    public function sendCommunication(
        string $tenantId,
        string $channel,
        string $templateKey,
        string $recipient,
        ?string $subject,
        string $bodyPreview,
        bool $requiresApproval = false,
        ?string $actorUserId = null,
    ): string {
        $optedOut = DB::table('messaging_consents')
            ->where('tenant_id', $tenantId)
            ->where('channel', $channel)
            ->where('recipient_address', strtolower(trim($recipient)))
            ->where('consent_status', 'opted_out')
            ->exists();

        $id = (string) Str::uuid7();

        if ($optedOut) {
            DB::table('communication_logs')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'channel' => $channel,
                'template_key' => $templateKey,
                'recipient' => $recipient,
                'subject' => $subject,
                'body_preview' => $bodyPreview,
                'status' => 'opted_out',
                'provider' => $channel === 'email' ? 'mailpit' : 'local_disabled_adapter',
                'requires_approval' => $requiresApproval,
                'created_at' => now('UTC'),
                'updated_at' => now('UTC'),
            ]);

            return $id;
        }

        $status = $requiresApproval ? 'pending_approval' : ($channel === 'email' ? 'sent' : 'disabled_unconfigured');

        if (! $requiresApproval && $channel === 'email') {
            Mail::raw($bodyPreview, function ($msg) use ($recipient, $subject): void {
                $msg->to($recipient)->subject($subject ?? 'ApnaExim Notification');
            });
        }

        DB::table('communication_logs')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'channel' => $channel,
            'template_key' => $templateKey,
            'recipient' => $recipient,
            'subject' => $subject,
            'body_preview' => $bodyPreview,
            'status' => $status,
            'provider' => $channel === 'email' ? 'mailpit' : 'local_disabled_adapter',
            'requires_approval' => $requiresApproval,
            'sent_at' => $status === 'sent' ? now('UTC') : null,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        $this->audit->record('communication.logged', 'communication_log', $id, tenantId: $tenantId, actorUserId: $actorUserId);

        return $id;
    }
}
