<?php

declare(strict_types=1);

namespace App\Modules\Automation\Controllers;

use App\Modules\AccessControl\Services\PermissionChecker;
use App\Modules\Automation\Services\MigrationAutomationTaskService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final readonly class OperationsAutomationController
{
    public function __construct(
        private TenantContext $context,
        private PermissionChecker $permissions,
        private MigrationAutomationTaskService $service,
    ) {}

    public function index(Request $request): Response
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'organization.view');

        return Inertia::render('Automation/Index', [
            'imports' => DB::table('import_jobs')->where('tenant_id', $tenantId)->orderByDesc('created_at')->limit(20)->get()->all(),
            'rules' => DB::table('automation_rules')->where('tenant_id', $tenantId)->orderByDesc('created_at')->limit(20)->get()->all(),
            'executions' => DB::table('automation_executions')->where('tenant_id', $tenantId)->orderByDesc('created_at')->limit(20)->get()->all(),
            'tasks' => DB::table('operational_tasks')->where('tenant_id', $tenantId)->orderByDesc('created_at')->limit(30)->get()->all(),
        ]);
    }

    public function storeRule(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;
        $this->permissions->assertOrgPermission($tenantId, $userId, 'organization.manage');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'trigger_event' => ['required', 'string', 'max:80'],
            'action_type' => ['required', 'in:notify_role,create_task,generate_draft_doc,flag_review'],
        ]);

        DB::table('automation_rules')->insert([
            'id' => (string) Str::uuid7(),
            'tenant_id' => $tenantId,
            'name' => $validated['name'],
            'trigger_event' => $validated['trigger_event'],
            'action_type' => $validated['action_type'],
            'is_enabled' => true,
            'created_by' => $userId,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        return back()->with('success', 'Automation rule created.');
    }

    public function storeTask(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $userId = (string) $request->user()?->id;

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'due_date' => ['nullable', 'date'],
        ]);

        $this->service->createTask($tenantId, $validated['title'], null, $validated['priority'], $userId, $userId, $validated['due_date'] ?? null);

        return back()->with('success', 'Task created.');
    }

    public function completeTask(string $id): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        DB::table('operational_tasks')->where('tenant_id', $tenantId)->where('id', $id)->update(['status' => 'completed', 'updated_at' => now('UTC')]);

        return back()->with('success', 'Task completed.');
    }
}
