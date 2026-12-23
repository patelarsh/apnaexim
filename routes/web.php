<?php

declare(strict_types=1);

use App\Http\Controllers\HealthController;
use App\Modules\AccessControl\Controllers\RoleController;
use App\Modules\AccessControl\Controllers\TeamController;
use App\Modules\AccessControl\Services\PermissionChecker;
use App\Modules\AiAssistance\Controllers\AiAssistantController;
use App\Modules\Automation\Controllers\OperationsAutomationController;
use App\Modules\Billing\Controllers\SubscriptionBillingController;
use App\Modules\Catalog\Controllers\ProductController;
use App\Modules\Commercial\Controllers\CommercialController;
use App\Modules\Commercial\Controllers\ConnectedWorkspaceController;
use App\Modules\Compliance\Controllers\ComplianceController;
use App\Modules\Costing\Controllers\CostingController;
use App\Modules\Crm\Controllers\PartnerController;
use App\Modules\Documents\Controllers\DirectDocumentController;
use App\Modules\Documents\Controllers\DocumentBrandingController;
use App\Modules\Documents\Controllers\DocumentController;
use App\Modules\Documents\Controllers\ShipmentDocumentPackController;
use App\Modules\Finance\Controllers\BankingAndLcController;
use App\Modules\Finance\Controllers\FinanceController;
use App\Modules\Finance\Controllers\ProfitabilityController;
use App\Modules\Identity\Controllers\AuthController;
use App\Modules\Identity\Controllers\SecurityController;
use App\Modules\Integrations\Controllers\IntegrationsController;
use App\Modules\Inventory\Controllers\InventoryController;
use App\Modules\MasterData\Controllers\MasterDataController;
use App\Modules\Platform\Controllers\ExecutiveReportController;
use App\Modules\Platform\Controllers\GlobalSearchController;
use App\Modules\Platform\Controllers\OperationsReportController;
use App\Modules\Platform\Controllers\PublicController;
use App\Modules\Platform\Controllers\SupportAccessController;
use App\Modules\Platform\Controllers\SupportCenterController;
use App\Modules\Portal\Controllers\CommunicationsController;
use App\Modules\Portal\Controllers\PortalController;
use App\Modules\Procurement\Controllers\ProcurementController;
use App\Modules\Quality\Controllers\QualityController;
use App\Modules\Shipments\Http\Controllers\ShipmentController;
use App\Modules\Tenancy\Controllers\BranchController;
use App\Modules\Tenancy\Controllers\OnboardingController;
use App\Modules\Tenancy\Controllers\WorkspaceController;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/health/live', [HealthController::class, 'live'])->name('health.live');

Route::get('/', [PublicController::class, 'home'])->name('public.home');
Route::get('/features/{slug?}', [PublicController::class, 'features'])->name('public.features');
Route::get('/solutions/{slug?}', [PublicController::class, 'solutions'])->name('public.solutions');
Route::get('/pricing', [PublicController::class, 'pricing'])->name('public.pricing');
Route::get('/about', [PublicController::class, 'about'])->name('public.about');
Route::get('/contact', [PublicController::class, 'contact'])->name('public.contact');
Route::post('/contact', [PublicController::class, 'submitInquiry'])->middleware('throttle:10,1')->name('public.contact.store');
Route::get('/resources', [PublicController::class, 'resources'])->name('public.resources');
Route::get('/legal/{slug?}', [PublicController::class, 'legal'])->name('public.legal');
Route::get('/robots.txt', [PublicController::class, 'robots'])->name('public.robots');
Route::get('/sitemap.xml', [PublicController::class, 'sitemap'])->name('public.sitemap');

// Public invitation acceptance (verified via SHA-256 token hash & SECURITY DEFINER lookup).
Route::get('/invitations/{token}', [TeamController::class, 'showAcceptInvitation'])->name('invitations.accept.show');
Route::post('/invitations/{token}', [TeamController::class, 'acceptInvitation'])->name('invitations.accept.store');

// Signed email verification link.
Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');

// Public expiring document share link (SHA-256 token hash + SECURITY DEFINER lookup).
Route::get('/documents/shared/{token}', [DocumentController::class, 'downloadShared'])
    ->middleware('throttle:30,1')
    ->name('documents.shared');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', fn () => Inertia::render('Auth/Login'))->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', fn () => Inertia::render('Auth/Register'))->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
    Route::get('/forgot-password', fn () => Inertia::render('Auth/ForgotPassword'))->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendPasswordResetLink'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

Route::middleware(['auth'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::post('/workspace/switch-tenant', [WorkspaceController::class, 'switchTenant'])->name('workspace.switch-tenant');
    Route::post('/workspace/mode', [GlobalSearchController::class, 'updateWorkspaceMode'])->name('workspace.mode');
    Route::get('/api/search', [GlobalSearchController::class, 'search'])->middleware('throttle:120,1')->name('api.search');
    Route::get('/invoices/create', [DirectDocumentController::class, 'create'])->name('invoices.create');

    Route::get('/mfa/setup', [AuthController::class, 'showMfaSetup'])->name('mfa.setup');
    Route::post('/mfa/setup', [AuthController::class, 'confirmMfaSetup'])->name('mfa.setup.confirm');
    Route::get('/mfa/challenge', [AuthController::class, 'showMfaChallenge'])->name('mfa.challenge');
    Route::post('/mfa/challenge', [AuthController::class, 'verifyMfaChallenge'])->name('mfa.challenge.verify');

    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('/onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');

    Route::prefix('masters')->name('masters.')->group(function (): void {
        Route::get('/', [MasterDataController::class, 'index'])->name('index');
        Route::get('/export', [MasterDataController::class, 'exportCsv'])->name('export');
        Route::post('/exchange-rates', [MasterDataController::class, 'storeExchangeRate'])->name('fx.store');
        Route::post('/hs-codes', [MasterDataController::class, 'storeHsCode'])->name('hs.store');
        Route::post('/records', [MasterDataController::class, 'storeCustomRecord'])->name('records.store');
    });

    Route::prefix('partners')->name('partners.')->group(function (): void {
        Route::get('/', [PartnerController::class, 'index'])->name('index');
        Route::get('/export', [PartnerController::class, 'exportCsv'])->name('export');
        Route::post('/', [PartnerController::class, 'store'])->name('store');
        Route::get('/{id}', [PartnerController::class, 'show'])->name('show');
        Route::post('/{id}/contacts', [PartnerController::class, 'addContact'])->name('contacts.store');
        Route::post('/{id}/addresses', [PartnerController::class, 'addAddress'])->name('addresses.store');
        Route::post('/{id}/activities', [PartnerController::class, 'addActivity'])->name('activities.store');
    });

    Route::prefix('products')->name('products.')->group(function (): void {
        Route::get('/', [ProductController::class, 'index'])->name('index');
        Route::post('/', [ProductController::class, 'store'])->name('store');
        Route::get('/{id}', [ProductController::class, 'show'])->name('show');
        Route::post('/{id}/packagings', [ProductController::class, 'addPackaging'])->name('packagings.store');
    });

    Route::prefix('costing')->name('costing.')->group(function (): void {
        Route::get('/', [CostingController::class, 'index'])->name('index');
        Route::post('/', [CostingController::class, 'store'])->name('store');
    });

    Route::get('/calculators/container', [CostingController::class, 'containerCalculator'])->name('calculators.container');

    Route::prefix('commercial')->name('commercial.')->group(function (): void {
        Route::get('/', [CommercialController::class, 'index'])->name('index');
        Route::post('/inquiries', [CommercialController::class, 'storeInquiry'])->name('inquiries.store');
        Route::post('/quotations', [CommercialController::class, 'storeQuotation'])->name('quotations.store');
        Route::post('/adjustment-notes', [CommercialController::class, 'storeAdjustmentNote'])->name('adjustment-notes.store');
        Route::redirect('/workspace', '/commercial');
        Route::get('/workspace/{type}/{id}', [ConnectedWorkspaceController::class, 'show'])->name('workspace');
        Route::get('/{type}/{id}', [CommercialController::class, 'show'])->name('show');
        Route::post('/{type}/{id}/convert', [CommercialController::class, 'convert'])->name('convert');
    });

    Route::prefix('shipments')->name('shipments.')->group(function (): void {
        Route::get('/', [ShipmentController::class, 'index'])->name('index');
        Route::post('/', [ShipmentController::class, 'store'])->name('store');
        Route::get('/{shipment}', [ShipmentController::class, 'show'])->name('show');
        Route::post('/{shipment}/milestone', [ShipmentController::class, 'milestone'])->name('milestone');
        Route::post('/{shipment}/allocate-container', [ShipmentController::class, 'allocateContainer'])->name('allocate-container');
        Route::post('/{shipment}/record-vgm', [ShipmentController::class, 'recordVgm'])->name('record-vgm');
        Route::post('/{shipment}/expenses', [ShipmentController::class, 'addExpense'])->name('expenses.store');
        Route::post('/{shipment}/documents/generate', [ShipmentController::class, 'generateDocument'])->name('documents.generate');
        Route::post('/{shipment}/checklist/{item}', [ShipmentController::class, 'updateChecklistItem'])->name('checklist.update');
        Route::post('/{shipment}/checklist/{item}/attach', [ShipmentController::class, 'attachChecklistFile'])->name('checklist.attach');
        Route::get('/{shipment}/checklist/{item}/download', [ShipmentController::class, 'downloadChecklistFile'])->name('checklist.download');
    });

    Route::prefix('procurement')->name('procurement.')->group(function (): void {
        Route::get('/', [ProcurementController::class, 'index'])->name('index');
        Route::post('/requisitions', [ProcurementController::class, 'storeRequisition'])->name('requisitions.store');
        Route::post('/purchase-orders', [ProcurementController::class, 'storePurchaseOrder'])->name('po.store');
        Route::post('/purchase-orders/{id}/approve', [ProcurementController::class, 'approvePurchaseOrder'])->name('po.approve');
        Route::post('/grns', [ProcurementController::class, 'storeGrn'])->name('grn.store');
        Route::post('/import-orders', [ProcurementController::class, 'storeImportOrder'])->name('imports.store');
        Route::post('/import-orders/{id}/duties', [ProcurementController::class, 'storeImportDuty'])->name('imports.duties.store');
        Route::post('/landed-cost', [ProcurementController::class, 'storeLandedCost'])->name('landed-cost.store');
    });

    Route::prefix('inventory')->name('inventory.')->group(function (): void {
        Route::get('/', [InventoryController::class, 'index'])->name('index');
        Route::post('/warehouses', [InventoryController::class, 'storeWarehouse'])->name('warehouses.store');
        Route::post('/batches', [InventoryController::class, 'receiveBatch'])->name('batches.store');
        Route::post('/batches/{id}/transfer', [InventoryController::class, 'transferBatch'])->name('batches.transfer');
    });

    Route::prefix('quality')->name('quality.')->group(function (): void {
        Route::get('/', [QualityController::class, 'index'])->name('index');
        Route::post('/inspections', [QualityController::class, 'storeInspection'])->name('inspections.store');
        Route::post('/batches/{batchId}/status', [QualityController::class, 'releaseBatch'])->name('batches.status');
        Route::post('/processing', [QualityController::class, 'storeProcessing'])->name('processing.store');
    });

    Route::prefix('finance')->name('finance.')->group(function (): void {
        Route::get('/', [FinanceController::class, 'index'])->name('index');
        Route::post('/payments', [FinanceController::class, 'storePayment'])->name('payments.store');
        Route::post('/payments/{id}/approve', [FinanceController::class, 'approvePayment'])->name('payments.approve');
        Route::post('/payments/{id}/reverse', [FinanceController::class, 'reversePayment'])->name('payments.reverse');
        Route::get('/banking', [BankingAndLcController::class, 'index'])->name('banking');
        Route::post('/banking/reconcile', [BankingAndLcController::class, 'reconcile'])->name('banking.reconcile');
        Route::post('/banking/lc', [BankingAndLcController::class, 'storeLc'])->name('banking.lc.store');
        Route::post('/banking/fx', [BankingAndLcController::class, 'storeFxRate'])->name('banking.fx.store');
        Route::get('/profitability', [ProfitabilityController::class, 'index'])->name('profitability');
        Route::post('/profitability/realizations', [ProfitabilityController::class, 'storeRealization'])->name('realizations.store');
        Route::post('/profitability/expenses', [ProfitabilityController::class, 'storeExpense'])->name('expenses.store');
    });

    Route::prefix('compliance')->name('compliance.')->group(function (): void {
        Route::get('/', [ComplianceController::class, 'index'])->name('index');
        Route::post('/registrations', [ComplianceController::class, 'storeRegistration'])->name('registrations.store');
        Route::post('/rules', [ComplianceController::class, 'storeRule'])->name('rules.store');
        Route::post('/gst', [ComplianceController::class, 'storeGst'])->name('gst.store');
        Route::post('/incentives', [ComplianceController::class, 'storeIncentive'])->name('incentives.store');
    });

    Route::prefix('reports')->name('reports.')->group(function (): void {
        Route::get('/center', [ExecutiveReportController::class, 'index'])->name('center');
        Route::get('/center/export', [ExecutiveReportController::class, 'exportCsv'])->name('center.export');
    });

    Route::prefix('operations')->name('operations.')->group(function (): void {
        Route::get('/reports', [OperationsReportController::class, 'index'])->name('reports');
        Route::post('/reminders/scan', [OperationsReportController::class, 'scanReminders'])->name('reminders.scan');
        Route::get('/reports/export', [OperationsReportController::class, 'exportCsv'])->name('reports.export');
    });

    Route::prefix('documents')->name('documents.')->group(function (): void {
        Route::get('/', [DocumentController::class, 'index'])->name('index');
        Route::get('/shipment-pack', [ShipmentDocumentPackController::class, 'index'])->name('shipment-pack');
        Route::post('/shipment-pack/generate', [ShipmentDocumentPackController::class, 'generate'])->name('shipment-pack.generate');
        Route::get('/create', [DirectDocumentController::class, 'create'])->name('create');
        Route::post('/direct', [DirectDocumentController::class, 'store'])->name('direct.store');
        Route::post('/quick-partner', [DirectDocumentController::class, 'quickPartner'])->name('quick-partner');
        Route::post('/quick-product', [DirectDocumentController::class, 'quickProduct'])->name('quick-product');
        Route::post('/generate', [DocumentController::class, 'generate'])->name('generate');
        Route::get('/{id}/download', [DocumentController::class, 'download'])->name('download');
        Route::post('/{id}/shares', [DocumentController::class, 'createShare'])->name('shares.store');
        Route::delete('/shares/{shareId}', [DocumentController::class, 'revokeShare'])->name('shares.revoke');
    });

    Route::prefix('portals')->name('portals.')->group(function (): void {
        Route::get('/', [PortalController::class, 'manage'])->name('manage');
        Route::post('/invite', [PortalController::class, 'invite'])->name('invite');
        Route::post('/submissions/{id}/review', [PortalController::class, 'reviewSubmission'])->name('submissions.review');
    });

    Route::prefix('portal')->name('portal.')->group(function (): void {
        Route::get('/invitations/{token}', [PortalController::class, 'acceptInvitation'])->name('accept');
        Route::get('/buyer', [PortalController::class, 'buyer'])->name('buyer');
        Route::get('/supplier', [PortalController::class, 'supplier'])->name('supplier');
        Route::get('/partner', [PortalController::class, 'partner'])->name('partner');
        Route::post('/{portalType}/submit', [PortalController::class, 'submit'])->name('submit');
    });

    Route::prefix('communications')->name('communications.')->group(function (): void {
        Route::get('/', [CommunicationsController::class, 'index'])->name('index');
        Route::post('/email', [CommunicationsController::class, 'sendEmail'])->name('email');
        Route::post('/consent', [CommunicationsController::class, 'recordConsent'])->name('consent');
    });

    Route::prefix('integrations')->name('integrations.')->group(function (): void {
        Route::get('/', [IntegrationsController::class, 'index'])->name('index');
        Route::post('/mappings', [IntegrationsController::class, 'saveMapping'])->name('mappings.save');
        Route::get('/tally/export', [IntegrationsController::class, 'exportTallyXml'])->name('tally.export');
        Route::post('/api-keys', [IntegrationsController::class, 'issueApiKey'])->name('api-keys.issue');
        Route::delete('/api-keys/{id}', [IntegrationsController::class, 'revokeApiKey'])->name('api-keys.revoke');
        Route::post('/webhooks', [IntegrationsController::class, 'registerWebhook'])->name('webhooks.register');
    });

    Route::prefix('automation')->name('automation.')->group(function (): void {
        Route::get('/', [OperationsAutomationController::class, 'index'])->name('index');
        Route::post('/rules', [OperationsAutomationController::class, 'storeRule'])->name('rules.store');
        Route::post('/tasks', [OperationsAutomationController::class, 'storeTask'])->name('tasks.store');
        Route::post('/tasks/{id}/complete', [OperationsAutomationController::class, 'completeTask'])->name('tasks.complete');
    });

    Route::prefix('ai')->name('ai.')->group(function (): void {
        Route::get('/', [AiAssistantController::class, 'index'])->name('index');
        Route::post('/config', [AiAssistantController::class, 'updateConfig'])->name('config');
        Route::post('/suggest', [AiAssistantController::class, 'suggest'])->name('suggest');
        Route::post('/extractions/{id}/review', [AiAssistantController::class, 'reviewExtraction'])->name('extractions.review');
    });

    Route::prefix('support')->name('support.')->group(function (): void {
        Route::get('/', [SupportCenterController::class, 'index'])->name('index');
        Route::post('/', [SupportCenterController::class, 'store'])->name('store');
        Route::post('/{id}/resolve', [SupportCenterController::class, 'resolve'])->name('resolve');
    });

    Route::get('/help', [SupportCenterController::class, 'helpCenter'])->name('help');

    Route::get('/dashboard', function (TenantContext $context, PermissionChecker $permissions, Request $request) {
        $stats = [
            'branches' => 0,
            'members' => 0,
            'audit_events' => 0,
            'pending_approvals' => 0,
            'open_orders' => 0,
            'active_shipments' => 0,
            'pending_payments' => 0,
            'upcoming_deadlines' => 0,
        ];
        $recentAudit = [];
        $recentInvoices = [];

        if ($context->isResolved()) {
            $tenantId = $context->tenantId();
            $userId = (string) $request->user()?->id;
            $perms = $permissions->permissionsForMembership($tenantId, $userId);

            $stats = Cache::remember("tenant:{$tenantId}:dashboard_stats", 15, fn (): array => [
                'branches' => DB::table('branches')->where('tenant_id', $tenantId)->count(),
                'members' => DB::table('memberships')->where('tenant_id', $tenantId)->where('status', 'active')->count(),
                'audit_events' => DB::table('audit_logs')->where('tenant_id', $tenantId)->count(),
                'pending_approvals' => DB::table('approval_requests')->where('tenant_id', $tenantId)->where('status', 'pending')->count(),
                'open_quotations' => DB::table('quotations')->where('tenant_id', $tenantId)->whereNotIn('status', ['cancelled', 'rejected', 'expired', 'converted'])->count(),
                'open_proformas' => DB::table('proforma_invoices')->where('tenant_id', $tenantId)->whereNotIn('status', ['cancelled', 'converted'])->count(),
                'open_orders' => DB::table('export_orders')->where('tenant_id', $tenantId)->whereNotIn('status', ['cancelled', 'closed'])->count(),
                'active_shipments' => DB::table('shipments')->where('tenant_id', $tenantId)->whereNotIn('status', ['closed', 'cancelled'])->count(),
                'pending_payments' => DB::table('finance_payments')->where('tenant_id', $tenantId)->where('status', 'pending_approval')->count(),
                'upcoming_deadlines' => DB::table('compliance_calendar_items')->where('tenant_id', $tenantId)->where('status', 'open')->count(),
            ]);

            if (in_array('organization.manage', $perms, true)) {
                $recentAudit = DB::table('audit_logs')
                    ->where('tenant_id', $tenantId)
                    ->select(['id', 'action', 'resource_type', 'occurred_at'])
                    ->orderByDesc('occurred_at')
                    ->limit(6)
                    ->get()
                    ->all();
            }

            if (in_array('sales.view', $perms, true)) {
                $recentInvoices = DB::table('commercial_invoices')
                    ->where('tenant_id', $tenantId)
                    ->select(['id', 'invoice_number', 'currency_code', 'total_amount', 'status'])
                    ->orderByDesc('created_at')
                    ->limit(6)
                    ->get()
                    ->all();
            }
        }

        return Inertia::render('Dashboard/Index', [
            'stats' => $stats,
            'recent_audit' => $recentAudit,
            'recent_invoices' => $recentInvoices,
        ]);
    })->name('dashboard');

    Route::prefix('settings')->name('settings.')->group(function (): void {
        Route::get('/organization', function (TenantContext $context, PermissionChecker $permissions, Request $request) {
            if ($context->isResolved()) {
                $permissions->assertOrgPermission($context->tenantId(), (string) $request->user()?->id, 'organization.view');
            }

            return Inertia::render('Settings/Organization');
        })->name('organization');
        Route::get('/document-branding', [DocumentBrandingController::class, 'edit'])->name('document-branding');
        Route::post('/document-branding', [DocumentBrandingController::class, 'update'])->name('document-branding.update');
        Route::post('/document-branding/reset', [DocumentBrandingController::class, 'reset'])->name('document-branding.reset');
        Route::get('/document-branding/preview', [DocumentBrandingController::class, 'preview'])->name('document-branding.preview');

        Route::get('/branches', [BranchController::class, 'index'])->name('branches');
        Route::post('/branches', [BranchController::class, 'store'])->name('branches.store');
        Route::post('/branches/{id}/toggle', [BranchController::class, 'toggleActive'])->name('branches.toggle');

        Route::get('/users', [TeamController::class, 'index'])->name('users');
        Route::post('/users/invite', [TeamController::class, 'invite'])->name('users.invite');
        Route::delete('/users/invitations/{id}', [TeamController::class, 'revokeInvitation'])->name('users.invitations.revoke');
        Route::post('/users/members/{id}/toggle', [TeamController::class, 'toggleMemberStatus'])->name('users.members.toggle');

        Route::get('/roles', [RoleController::class, 'index'])->name('roles');
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
        Route::delete('/roles/{id}', [RoleController::class, 'destroy'])->name('roles.destroy');

        Route::get('/billing', [SubscriptionBillingController::class, 'index'])->name('billing');
        Route::post('/billing/profile', [SubscriptionBillingController::class, 'updateProfile'])->name('billing.profile');
        Route::post('/billing/cancel', [SubscriptionBillingController::class, 'cancel'])->name('billing.cancel');
        Route::post('/billing/reactivate', [SubscriptionBillingController::class, 'reactivate'])->name('billing.reactivate');
        Route::post('/billing/change-plan', [SubscriptionBillingController::class, 'changePlan'])->name('billing.change-plan');
        Route::post('/billing/portability', [SubscriptionBillingController::class, 'requestPortability'])->name('billing.portability');

        Route::get('/security', [SecurityController::class, 'index'])->name('security');
        Route::delete('/security/sessions/{id}', [SecurityController::class, 'revokeSession'])->name('security.sessions.revoke');
        Route::post('/security/sessions/revoke-others', [SecurityController::class, 'revokeOtherSessions'])->name('security.sessions.revoke-others');

        Route::get('/support-access', [SupportAccessController::class, 'tenantIndex'])->name('support-access');
        Route::post('/support-access/{id}/approve', [SupportAccessController::class, 'approve'])->name('support-access.approve');
        Route::post('/support-access/{id}/revoke', [SupportAccessController::class, 'revoke'])->name('support-access.revoke');

        Route::get('/audit-logs', function (TenantContext $context, PermissionChecker $permissions, Request $request) {
            $logs = [];
            if ($context->isResolved()) {
                $tenantId = $context->tenantId();
                $permissions->assertOrgPermission($tenantId, (string) $request->user()?->id, 'organization.manage');
                $logs = DB::table('audit_logs')
                    ->where('tenant_id', $tenantId)
                    ->select(['id', 'action', 'resource_type', 'resource_id', 'ip_address', 'occurred_at'])
                    ->orderByDesc('occurred_at')
                    ->limit(100)
                    ->get()
                    ->all();
            }

            return Inertia::render('Settings/AuditLogs', ['logs' => $logs]);
        })->name('audit-logs');
    });
});

// Restricted Platform Administration (requires platform_staff + verified TOTP MFA).
Route::middleware(['auth', 'platform.mfa'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', [SupportAccessController::class, 'adminOverview'])->name('overview');
    Route::get('/organizations', [SupportAccessController::class, 'adminOrganizations'])->name('organizations');
    Route::post('/organizations/{tenantId}/suspend', [SupportAccessController::class, 'suspendOrganization'])->name('organizations.suspend');
    Route::post('/organizations/{tenantId}/reactivate', [SupportAccessController::class, 'reactivateOrganization'])->name('organizations.reactivate');
    Route::get('/subscriptions', [SupportAccessController::class, 'adminSubscriptions'])->name('subscriptions');
    Route::patch('/subscriptions/plans/{id}', [SupportAccessController::class, 'updatePlan'])->name('subscriptions.plans.update');
    Route::get('/audit-logs', [SupportAccessController::class, 'adminAuditLogs'])->name('audit-logs');
    Route::get('/health', [HealthController::class, 'ready'])->name('health');
});
