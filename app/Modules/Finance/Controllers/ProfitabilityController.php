<?php

declare(strict_types=1);

namespace App\Modules\Finance\Controllers;

use App\Modules\Finance\Services\RealizationAndProfitabilityService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

final class ProfitabilityController
{
    public function __construct(
        private readonly TenantContext $context,
        private readonly RealizationAndProfitabilityService $service,
    ) {}

    public function index(Request $request): Response
    {
        $tenantId = $this->context->tenantId();
        $tab = (string) $request->query('tab', 'profitability');

        $orders = DB::table('export_orders')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('order_date')
            ->limit(25)
            ->get(['id', 'order_number', 'status'])
            ->all();

        $orderProfitability = [];
        foreach ($orders as $o) {
            $orderProfitability[] = $this->service->computeOrderProfitability($tenantId, (string) $o->id);
        }

        $realizations = DB::table('export_realizations as er')
            ->leftJoin('commercial_invoices as ci', fn ($j) => $j->on('ci.id', '=', 'er.export_invoice_id')->on('ci.tenant_id', '=', 'er.tenant_id'))
            ->where('er.tenant_id', $tenantId)
            ->select(['er.*', 'ci.invoice_number'])
            ->orderBy('er.expected_realization_date')
            ->limit(50)
            ->get()
            ->all();

        $expenses = DB::table('operational_expenses')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('expense_date')
            ->limit(50)
            ->get()
            ->all();

        $invoices = DB::table('commercial_invoices')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('invoice_date')
            ->get(['id', 'invoice_number', 'currency_code', 'total_amount'])
            ->all();

        return Inertia::render('Finance/Profitability', [
            'tab' => $tab,
            'orderProfitability' => $orderProfitability,
            'cashFlow' => $this->service->computeCashFlowForecast($tenantId),
            'realizations' => $realizations,
            'expenses' => $expenses,
            'invoices' => $invoices,
            'orders' => $orders,
        ]);
    }

    public function storeRealization(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'export_invoice_id' => ['required', 'uuid'],
            'shipping_bill_ref' => ['nullable', 'string', 'max:80'],
            'expected_realization_date' => ['required', 'date'],
            'realized_amount' => ['nullable', 'numeric', 'min:0'],
            'bank_charges_deducted' => ['nullable', 'numeric', 'min:0'],
            'firc_fira_ref' => ['nullable', 'string', 'max:100'],
            'ebrc_ref' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $this->service->recordExportRealization($tenantId, $request->user()?->id, $validated);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['realization' => $e->getMessage()]);
        }

        return redirect('/finance/profitability?tab=realization')->with('success', 'Export realization record saved.');
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'expense_category' => ['required', 'string', 'max:48'],
            'expense_date' => ['required', 'date'],
            'export_order_id' => ['nullable', 'uuid'],
            'currency_code' => ['required', 'string', 'size:3'],
            'exchange_rate_to_base' => ['required', 'numeric', 'min:0.000001'],
            'actual_amount' => ['required', 'numeric', 'min:0.01'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->service->recordExpense($tenantId, $request->user()?->id, $validated);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['expense' => $e->getMessage()]);
        }

        return redirect('/finance/profitability?tab=expenses')->with('success', 'Operational expense recorded.');
    }
}
