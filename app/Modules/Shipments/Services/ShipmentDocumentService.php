<?php

declare(strict_types=1);

namespace App\Modules\Shipments\Services;

use App\Support\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class ShipmentDocumentService
{
    /**
     * Canonical Phase 3.4 shipping & customs document definitions.
     * Clearly distinguishes company-generated docs, internal worksheets, external drafts, and official external documents.
     *
     * @var array<string, array{name: string, category: string, modes: list<string>, required: bool}>
     */
    public const CHECKLIST_DEFINITIONS = [
        'shipping_instructions' => [
            'name' => 'Shipping Instructions (SI)',
            'category' => 'company_generated',
            'modes' => ['sea', 'air', 'road', 'rail', 'multimodal'],
            'required' => true,
        ],
        'shipment_advice' => [
            'name' => 'Shipment Advice',
            'category' => 'company_generated',
            'modes' => ['sea', 'air', 'road', 'rail', 'multimodal'],
            'required' => true,
        ],
        'packing_list' => [
            'name' => 'Container-Wise Packing List',
            'category' => 'company_generated',
            'modes' => ['sea', 'air', 'road', 'rail', 'multimodal'],
            'required' => true,
        ],
        'cargo_manifest' => [
            'name' => 'Internal Cargo Manifest',
            'category' => 'internal_worksheet',
            'modes' => ['sea', 'air', 'road', 'rail', 'multimodal'],
            'required' => false,
        ],
        'vgm_worksheet' => [
            'name' => 'SOLAS VGM Preparation Worksheet',
            'category' => 'internal_worksheet',
            'modes' => ['sea', 'multimodal'],
            'required' => true,
        ],
        'document_checklist' => [
            'name' => 'Shipment Document Checklist',
            'category' => 'internal_worksheet',
            'modes' => ['sea', 'air', 'road', 'rail', 'multimodal'],
            'required' => true,
        ],
        'bill_of_lading' => [
            'name' => 'Bill of Lading Draft (For Carrier Review)',
            'category' => 'external_draft',
            'modes' => ['sea', 'multimodal'],
            'required' => true,
        ],
        'air_waybill' => [
            'name' => 'Air Waybill Draft (For Forwarder Review)',
            'category' => 'external_draft',
            'modes' => ['air'],
            'required' => true,
        ],
        'shipping_bill' => [
            'name' => 'Shipping Bill (Customs Record)',
            'category' => 'official_external',
            'modes' => ['sea', 'air', 'road', 'rail', 'multimodal'],
            'required' => true,
        ],
        'let_export_order' => [
            'name' => 'Let Export Order (LEO Reference)',
            'category' => 'official_external',
            'modes' => ['sea', 'air', 'road', 'rail', 'multimodal'],
            'required' => true,
        ],
        'certificate_of_origin' => [
            'name' => 'Certificate of Origin (Chamber / Authority Issued)',
            'category' => 'official_external',
            'modes' => ['sea', 'air', 'road', 'rail', 'multimodal'],
            'required' => true,
        ],
        'insurance_certificate' => [
            'name' => 'Marine / Cargo Insurance Certificate',
            'category' => 'official_external',
            'modes' => ['sea', 'air', 'road', 'rail', 'multimodal'],
            'required' => false,
        ],
        'phytosanitary_certificate' => [
            'name' => 'Phytosanitary Certificate (NPPO Issued)',
            'category' => 'official_external',
            'modes' => ['sea', 'air', 'road', 'rail', 'multimodal'],
            'required' => false,
        ],
        'fumigation_certificate' => [
            'name' => 'Fumigation Certificate',
            'category' => 'official_external',
            'modes' => ['sea', 'multimodal'],
            'required' => false,
        ],
        'inspection_certificate' => [
            'name' => 'Inspection / Lab COA Certificate',
            'category' => 'official_external',
            'modes' => ['sea', 'air', 'road', 'rail', 'multimodal'],
            'required' => false,
        ],
    ];

    /** @var list<string> */
    public const VALID_STATUSES = [
        'pending',
        'draft_prepared',
        'submitted',
        'verified',
        'expired',
        'not_applicable',
    ];

    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function initializeChecklist(string $tenantId, string $shipmentId, string $transportMode): void
    {
        $now = now();
        $rows = [];

        foreach (self::CHECKLIST_DEFINITIONS as $code => $def) {
            if (! in_array($transportMode, $def['modes'], true)) {
                continue;
            }

            $exists = DB::table('shipment_document_checklists')
                ->where('tenant_id', $tenantId)
                ->where('shipment_id', $shipmentId)
                ->where('document_code', $code)
                ->exists();

            if ($exists) {
                continue;
            }

            $rows[] = [
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'shipment_id' => $shipmentId,
                'document_code' => $code,
                'document_name' => $def['name'],
                'document_category' => $def['category'],
                'is_required' => $def['required'],
                'status' => 'pending',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            DB::table('shipment_document_checklists')->insert($rows);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateChecklistItem(
        string $tenantId,
        string $shipmentId,
        string $itemId,
        ?string $userId,
        array $data,
    ): void {
        $item = DB::table('shipment_document_checklists')
            ->where('tenant_id', $tenantId)
            ->where('shipment_id', $shipmentId)
            ->where('id', $itemId)
            ->first();

        if (! $item) {
            throw new InvalidArgumentException('Checklist item not found.');
        }

        $status = (string) ($data['status'] ?? $item->status);
        if (! in_array($status, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException("Invalid checklist status: {$status}");
        }

        $now = now();
        $updates = [
            'status' => $status,
            'reference_number' => $data['reference_number'] ?? $item->reference_number,
            'issuer_name' => $data['issuer_name'] ?? $item->issuer_name,
            'issued_date' => $data['issued_date'] ?? $item->issued_date,
            'expiry_date' => $data['expiry_date'] ?? $item->expiry_date,
            'notes' => $data['notes'] ?? $item->notes,
            'updated_at' => $now,
        ];

        if ($status === 'verified' && $item->verified_at === null) {
            $updates['verified_by'] = $userId;
            $updates['verified_at'] = $now;
        }

        DB::table('shipment_document_checklists')
            ->where('tenant_id', $tenantId)
            ->where('id', $itemId)
            ->update($updates);

        $this->audit->record(
            action: 'shipment.document_checklist_updated',
            resourceType: 'shipment_document_checklist',
            resourceId: $itemId,
            after: [
                'shipment_id' => $shipmentId,
                'document_code' => $item->document_code,
                'status' => $status,
                'reference_number' => $updates['reference_number'],
            ],
            tenantId: $tenantId,
            actorUserId: $userId,
        );
    }

    public function attachFile(
        string $tenantId,
        string $shipmentId,
        string $itemId,
        ?string $userId,
        UploadedFile $file,
    ): void {
        $item = DB::table('shipment_document_checklists')
            ->where('tenant_id', $tenantId)
            ->where('shipment_id', $shipmentId)
            ->where('id', $itemId)
            ->first();

        if (! $item) {
            throw new InvalidArgumentException('Checklist item not found.');
        }

        $allowedMimes = ['application/pdf', 'image/png', 'image/jpeg', 'image/webp'];
        $mime = (string) $file->getMimeType();
        if (! in_array($mime, $allowedMimes, true)) {
            throw new InvalidArgumentException('Only PDF, PNG, JPEG, and WEBP attachments are permitted.');
        }

        $disk = (string) config('documents.storage_disk', 'private');
        $ext = $file->getClientOriginalExtension() ?: 'bin';
        $path = "tenants/{$tenantId}/shipments/{$shipmentId}/{$item->document_code}/".Str::uuid().'.'.$ext;
        $bytes = (string) file_get_contents((string) $file->getRealPath());
        $sha256 = hash('sha256', $bytes);

        Storage::disk($disk)->put($path, $bytes);

        DB::table('shipment_document_checklists')
            ->where('tenant_id', $tenantId)
            ->where('id', $itemId)
            ->update([
                'attachment_disk' => $disk,
                'attachment_path' => $path,
                'attachment_filename' => $file->getClientOriginalName(),
                'attachment_mime' => $mime,
                'attachment_size_bytes' => strlen($bytes),
                'attachment_sha256' => $sha256,
                'updated_at' => now(),
            ]);

        $this->audit->record(
            action: 'shipment.document_attached',
            resourceType: 'shipment_document_checklist',
            resourceId: $itemId,
            after: ['filename' => $file->getClientOriginalName(), 'sha256' => $sha256],
            tenantId: $tenantId,
            actorUserId: $userId,
        );
    }

    public function linkGeneratedDocument(string $tenantId, string $shipmentId, string $templateCode, string $documentRecordId): void
    {
        DB::table('shipment_document_checklists')
            ->where('tenant_id', $tenantId)
            ->where('shipment_id', $shipmentId)
            ->where('document_code', $templateCode)
            ->update([
                'document_record_id' => $documentRecordId,
                'status' => 'draft_prepared',
                'updated_at' => now(),
            ]);
    }
}
