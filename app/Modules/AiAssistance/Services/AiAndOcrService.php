<?php

declare(strict_types=1);

namespace App\Modules\AiAssistance\Services;

use App\Modules\Billing\Services\UsageMeteringService;
use App\Support\AuditLogger;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Optional Human-in-the-Loop AI & Intelligent Document Processing (ADR-010).
 * Disabled by default; enforces prompt-injection guards, PII redaction, and mandatory human review.
 */
final readonly class AiAndOcrService
{
    public const INJECTION_PATTERNS = [
        'ignore previous instructions',
        'ignore all instructions',
        'system prompt',
        'execute sql',
        'drop table',
        'bypass approval',
    ];

    public function __construct(
        private UsageMeteringService $usage,
        private AuditLogger $audit,
    ) {}

    public function assertSafePrompt(string $input): void
    {
        $lower = strtolower($input);
        foreach (self::INJECTION_PATTERNS as $pattern) {
            if (str_contains($lower, $pattern)) {
                throw new DomainException("Prompt rejected by AI security guard (detected untrusted instruction pattern: {$pattern}).");
            }
        }
    }

    public function redactSensitiveFields(string $text): string
    {
        // Redact email addresses, 15-char GSTINs, and 10+ digit account/phone numbers before external dispatch.
        $text = (string) preg_replace('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', '[REDACTED_EMAIL]', $text);
        $text = (string) preg_replace('/\b[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]\b/', '[REDACTED_GSTIN]', $text);

        return (string) preg_replace('/\b\d{10,18}\b/', '[REDACTED_NUMBER]', $text);
    }

    /**
     * Draft a human-reviewed suggestion; never autonomously posts finance, releases QC, or submits filings.
     *
     * @return array{suggestion: string, ai_generated: true, requires_human_review: true, pii_redacted: true}
     */
    public function draftAssistantSuggestion(string $tenantId, string $userId, string $actionType, string $prompt): array
    {
        $config = DB::table('ai_configurations')->where('tenant_id', $tenantId)->first();
        if ($config === null || ! $config->is_enabled || ! $config->data_sharing_consent) {
            throw new DomainException('AI assistance is disabled for this organization until enabled with explicit data-sharing consent.');
        }

        try {
            $this->assertSafePrompt($prompt);
        } catch (DomainException $e) {
            DB::table('ai_audit_logs')->insert([
                'id' => (string) Str::uuid7(),
                'tenant_id' => $tenantId,
                'user_id' => $userId,
                'action_type' => $actionType,
                'provider' => (string) $config->provider,
                'pii_redacted' => true,
                'prompt_chars' => strlen($prompt),
                'status' => 'blocked_security',
                'created_at' => now('UTC'),
                'updated_at' => now('UTC'),
            ]);
            throw $e;
        }

        $redacted = $this->redactSensitiveFields($prompt);
        $this->usage->recordUsage($tenantId, 'ai.requests', 1, enforceHardLimit: false);

        DB::table('ai_audit_logs')->insert([
            'id' => (string) Str::uuid7(),
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'action_type' => $actionType,
            'provider' => (string) $config->provider,
            'pii_redacted' => true,
            'prompt_chars' => strlen($redacted),
            'status' => 'completed',
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        // Local deterministic draft when no external API key is configured (zero fabricated facts).
        $suggestion = "[AI Draft — Requires Human Review]\n"
            ."Action: {$actionType}\n"
            ."Sanitized context: {$redacted}\n"
            .'Note: Verify all HS codes, prices, and compliance references against authoritative records before sending or finalizing.';

        return [
            'suggestion' => $suggestion,
            'ai_generated' => true,
            'requires_human_review' => true,
            'pii_redacted' => true,
        ];
    }

    /**
     * Extract structured fields from a document into pending_review queue (never auto-posts to finance).
     *
     * @param  array<string, mixed>  $extractedFields
     * @param  array<string, float>  $confidenceScores
     */
    public function recordDocumentExtraction(
        string $tenantId,
        string $sourceType,
        string $fileName,
        string $rawTextContent,
        array $extractedFields,
        array $confidenceScores,
        string $userId,
    ): string {
        $sha256 = hash('sha256', $fileName.'|'.$rawTextContent);
        $duplicate = DB::table('document_extractions')
            ->where('tenant_id', $tenantId)
            ->where('file_sha256', $sha256)
            ->exists();

        if ($duplicate) {
            throw new DomainException('Duplicate document extraction prevented (identical file hash already queued).');
        }

        $id = (string) Str::uuid7();
        DB::table('document_extractions')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'source_document_type' => $sourceType,
            'file_name' => $fileName,
            'file_sha256' => $sha256,
            'extraction_source' => 'local_fixture_ocr',
            'extracted_fields' => json_encode($extractedFields, JSON_THROW_ON_ERROR),
            'confidence_scores' => json_encode($confidenceScores, JSON_THROW_ON_ERROR),
            'review_status' => 'pending_review',
            'uploaded_by' => $userId,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        $this->audit->record('ocr.extraction.queued', 'document_extraction', $id, tenantId: $tenantId, actorUserId: $userId);

        return $id;
    }

    public function reviewExtraction(string $tenantId, string $extractionId, string $decision, string $reviewerUserId): void
    {
        if (! in_array($decision, ['approved', 'rejected'], true)) {
            throw new DomainException('Decision must be approved or rejected.');
        }

        DB::table('document_extractions')
            ->where('tenant_id', $tenantId)
            ->where('id', $extractionId)
            ->update([
                'review_status' => $decision,
                'reviewed_by' => $reviewerUserId,
                'reviewed_at' => now('UTC'),
                'updated_at' => now('UTC'),
            ]);

        $this->audit->record("ocr.extraction.{$decision}", 'document_extraction', $extractionId, tenantId: $tenantId, actorUserId: $reviewerUserId);
    }
}
