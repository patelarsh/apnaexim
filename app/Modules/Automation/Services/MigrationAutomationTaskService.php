<?php

declare(strict_types=1);

namespace App\Modules\Automation\Services;

use App\Modules\Billing\Services\UsageMeteringService;
use App\Support\AuditLogger;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Bulk Migration Center, Loop-Guarded Rule Automation Engine, and Team Tasks.
 */
final readonly class MigrationAutomationTaskService
{
    public const ALLOWED_ACTIONS = ['notify_role', 'create_task', 'generate_draft_doc', 'flag_review'];

    public function __construct(
        private UsageMeteringService $usage,
        private AuditLogger $audit,
    ) {}

    /**
     * Validate & record a bulk import job (never executes spreadsheet formulas/macros).
     *
     * @param  list<array<string, mixed>>  $rows
     * @return array{id: string, status: string, valid_rows: int, error_rows: int}
     */
    public function processBulkImport(
        string $tenantId,
        string $entityType,
        string $fileName,
        array $rows,
        bool $dryRun,
        string $userId,
        ?string $idempotencyKey = null,
    ): array {
        $key = $idempotencyKey ?? hash('sha256', $entityType.':'.$fileName.':'.json_encode($rows));
        $errors = [];
        $validCount = 0;

        foreach ($rows as $idx => $row) {
            foreach ($row as $col => $val) {
                $str = (string) ($val ?? '');
                if ($str !== '' && in_array($str[0], ['=', '+', '@'], true)) {
                    $errors[] = "Row {$idx} ({$col}): spreadsheet formula prefix rejected.";

                    continue 2;
                }
            }
            $validCount++;
        }

        $requiresApproval = in_array($entityType, ['opening_inventory', 'opening_ar', 'opening_ap'], true);
        $status = $dryRun ? 'previewed' : ($requiresApproval ? 'pending_approval' : 'completed');

        $id = (string) Str::uuid7();
        DB::table('import_jobs')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'entity_type' => $entityType,
            'file_name' => $fileName,
            'idempotency_key' => $key,
            'dry_run' => $dryRun,
            'total_rows' => count($rows),
            'valid_rows' => $validCount,
            'error_rows' => count($errors),
            'status' => $status,
            'error_report' => json_encode($errors, JSON_THROW_ON_ERROR),
            'created_by' => $userId,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        $this->audit->record('migration.import.processed', 'import_job', $id, tenantId: $tenantId, actorUserId: $userId);

        return ['id' => $id, 'status' => $status, 'valid_rows' => $validCount, 'error_rows' => count($errors)];
    }

    /**
     * Execute an automation rule safely with loop/duplicate guard and zero arbitrary code execution.
     */
    public function evaluateAndRunRule(
        string $tenantId,
        string $ruleId,
        string $eventId,
        bool $dryRun = false,
        ?string $actorUserId = null,
    ): string {
        $rule = DB::table('automation_rules')
            ->where('tenant_id', $tenantId)
            ->where('id', $ruleId)
            ->where('is_enabled', true)
            ->first();

        if ($rule === null) {
            throw new DomainException('Automation rule not found or disabled.');
        }

        if (! in_array($rule->action_type, self::ALLOWED_ACTIONS, true)) {
            throw new DomainException('Unsupported automation action type.');
        }

        $recentCount = DB::table('automation_executions')
            ->where('tenant_id', $tenantId)
            ->where('rule_id', $ruleId)
            ->where('created_at', '>=', now('UTC')->subHour())
            ->count();

        if ($recentCount >= (int) $rule->max_executions_per_hour) {
            throw new DomainException('Automation hourly rate limit reached (loop guard).');
        }

        $execId = (string) Str::uuid7();
        $inserted = DB::table('automation_executions')->insertOrIgnore([
            'id' => $execId,
            'tenant_id' => $tenantId,
            'rule_id' => $ruleId,
            'event_id' => $eventId,
            'status' => $dryRun ? 'dry_run' : 'executed',
            'result_summary' => $dryRun ? 'Dry-run preview only.' : "Executed {$rule->action_type} safely.",
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        if ($inserted === 0) {
            throw new DomainException('Duplicate automation execution prevented for event '.$eventId);
        }

        if (! $dryRun) {
            $this->usage->recordUsage($tenantId, 'automation.executions', 1, enforceHardLimit: false);
            if ($rule->action_type === 'create_task') {
                $this->createTask(
                    tenantId: $tenantId,
                    title: "Auto: {$rule->name}",
                    description: "Triggered by event {$eventId}",
                    priority: 'medium',
                    userId: $actorUserId ?? (string) $rule->created_by,
                );
            }
        }

        return $execId;
    }

    public function createTask(
        string $tenantId,
        string $title,
        ?string $description,
        string $priority,
        string $userId,
        ?string $assignedTo = null,
        ?string $dueDate = null,
    ): string {
        $id = (string) Str::uuid7();
        DB::table('operational_tasks')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'title' => $title,
            'description' => $description,
            'assigned_to_user_id' => $assignedTo,
            'due_date' => $dueDate,
            'priority' => $priority,
            'status' => 'open',
            'created_by' => $userId,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        $this->audit->record('task.created', 'operational_task', $id, tenantId: $tenantId, actorUserId: $userId);

        return $id;
    }
}
