<?php

declare(strict_types=1);

namespace App\Modules\Finance\Controllers;

use App\Modules\Finance\Services\BankingAndLcService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

final class BankingAndLcController
{
    public function __construct(
        private readonly TenantContext $context,
        private readonly BankingAndLcService $service,
    ) {}

    public function index(Request $request): Response
    {
        $tenantId = $this->context->tenantId();
        $tab = (string) $request->query('tab', 'reconciliation');

        $bankAccounts = DB::table('org_bank_accounts')
            ->where('tenant_id', $tenantId)
            ->orderBy('bank_name')
            ->get(['id', 'bank_name', 'currency_code', 'account_last4'])
            ->all();

        $bankTransactions = DB::table('bank_transactions as bt')
            ->leftJoin('org_bank_accounts as ba', fn ($j) => $j->on('ba.id', '=', 'bt.bank_account_id')->on('ba.tenant_id', '=', 'bt.tenant_id'))
            ->where('bt.tenant_id', $tenantId)
            ->select(['bt.*', 'ba.bank_name', 'ba.account_last4'])
            ->orderByDesc('bt.transaction_date')
            ->limit(100)
            ->get()
            ->all();

        $payments = DB::table('finance_payments')
            ->where('tenant_id', $tenantId)
            ->where('is_posted', true)
            ->orderByDesc('payment_date')
            ->limit(50)
            ->get(['id', 'payment_number', 'direction', 'currency_code', 'amount', 'is_bank_verified'])
            ->all();

        $lcs = DB::table('letters_of_credit')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->all();

        $fxRates = DB::table('fx_rate_snapshots')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('effective_date')
            ->limit(50)
            ->get()
            ->all();

        return Inertia::render('Finance/BankingAndLc', [
            'tab' => $tab,
            'bankAccounts' => $bankAccounts,
            'bankTransactions' => $bankTransactions,
            'payments' => $payments,
            'lcs' => $lcs,
            'fxRates' => $fxRates,
        ]);
    }

    public function storeLc(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'lc_number' => ['required', 'string', 'max:64'],
            'lc_type' => ['required', 'in:export_received,import_issued'],
            'issuing_bank' => ['required', 'string', 'max:160'],
            'currency_code' => ['required', 'string', 'size:3'],
            'lc_amount' => ['required', 'numeric', 'min:0.01'],
            'issue_date' => ['required', 'date'],
            'expiry_date' => ['required', 'date'],
            'tolerance_percent' => ['nullable', 'numeric', 'min:0', 'max:25'],
        ]);

        $this->service->createLc($tenantId, $request->user()?->id, $validated);

        return redirect('/finance/banking?tab=lc')->with('success', 'Letter of Credit recorded.');
    }

    public function storeFxRate(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'from_currency' => ['required', 'string', 'size:3'],
            'to_currency' => ['required', 'string', 'size:3'],
            'rate' => ['required', 'numeric', 'min:0.000001'],
            'rate_type' => ['required', 'in:official,manual_override'],
            'source_label' => ['required', 'string', 'max:120'],
            'effective_date' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $this->service->recordFxRate($tenantId, $request->user()?->id, $validated);

        return redirect('/finance/banking?tab=fx')->with('success', 'FX rate snapshot recorded.');
    }

    public function reconcile(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'bank_transaction_id' => ['required', 'uuid'],
            'payment_id' => ['required', 'uuid'],
        ]);

        try {
            $this->service->matchAndApproveReconciliation($tenantId, $validated['bank_transaction_id'], $validated['payment_id'], (string) $request->user()?->id);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['reconcile' => $e->getMessage()]);
        }

        return back()->with('success', 'Bank transaction reconciled and payment verified.');
    }
}
