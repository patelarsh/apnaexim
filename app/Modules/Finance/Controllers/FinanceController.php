<?php

declare(strict_types=1);

namespace App\Modules\Finance\Controllers;

use App\Modules\Finance\Services\OperationalFinanceService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

final class FinanceController
{
    public function __construct(
        private readonly TenantContext $context,
        private readonly OperationalFinanceService $finance,
    ) {}

    public function index(Request $request): Response
    {
        $tenantId = $this->context->tenantId();
        $tab = (string) $request->query('tab', 'receivables');

        $payments = DB::table('finance_payments as fp')
            ->leftJoin('business_partners as bp', fn ($j) => $j->on('bp.id', '=', 'fp.partner_id')->on('bp.tenant_id', '=', 'fp.tenant_id'))
            ->where('fp.tenant_id', $tenantId)
            ->select(['fp.*', 'bp.company_name as partner_name'])
            ->orderByDesc('fp.created_at')
            ->limit(100)
            ->get()
            ->all();

        $commercialInvoices = DB::table('commercial_invoices as ci')
            ->leftJoin('business_partners as bp', fn ($j) => $j->on('bp.id', '=', 'ci.partner_id')->on('bp.tenant_id', '=', 'ci.tenant_id'))
            ->where('ci.tenant_id', $tenantId)
            ->select(['ci.id', 'ci.invoice_number', 'ci.invoice_date', 'ci.currency_code', 'ci.total_amount', 'ci.status', 'bp.company_name as partner_name'])
            ->orderByDesc('ci.invoice_date')
            ->limit(50)
            ->get()
            ->all();

        $supplierInvoices = DB::table('supplier_invoices as si')
            ->leftJoin('business_partners as bp', fn ($j) => $j->on('bp.id', '=', 'si.supplier_id')->on('bp.tenant_id', '=', 'si.tenant_id'))
            ->where('si.tenant_id', $tenantId)
            ->select(['si.id', 'si.invoice_number', 'si.invoice_date', 'si.due_date', 'si.currency_code', 'si.total_amount', 'si.status', 'bp.company_name as partner_name'])
            ->orderByDesc('si.invoice_date')
            ->limit(50)
            ->get()
            ->all();

        $partners = DB::table('business_partners')
            ->where('tenant_id', $tenantId)
            ->orderBy('company_name')
            ->get(['id', 'company_name', 'preferred_currency'])
            ->all();

        return Inertia::render('Finance/Index', [
            'tab' => $tab,
            'payments' => $payments,
            'commercialInvoices' => $commercialInvoices,
            'supplierInvoices' => $supplierInvoices,
            'partners' => $partners,
            'arAging' => $this->finance->computeAgingBuckets($tenantId, 'commercial_invoice'),
            'apAging' => $this->finance->computeAgingBuckets($tenantId, 'supplier_invoice'),
        ]);
    }

    public function storePayment(Request $request): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate([
            'direction' => ['required', 'in:inbound_receipt,outbound_payment'],
            'payment_type' => ['required', 'in:advance,invoice_settlement,refund,on_account'],
            'partner_id' => ['required', 'uuid'],
            'payment_method' => ['required', 'string', 'max:32'],
            'payment_date' => ['required', 'date'],
            'currency_code' => ['required', 'string', 'size:3'],
            'exchange_rate_to_base' => ['required', 'numeric', 'min:0.000001'],
            'amount' => ['required', 'numeric', 'min:0.0001'],
            'bank_charges' => ['nullable', 'numeric', 'min:0'],
            'charge_instruction' => ['nullable', 'in:OUR,SHA,BEN'],
            'bank_reference' => ['nullable', 'string', 'max:120'],
            'swift_reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->finance->recordPayment($tenantId, $request->user()?->id, $validated);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }

        return back()->with('success', 'Payment recorded and queued for maker-checker approval.');
    }

    public function approvePayment(Request $request, string $id): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        try {
            $this->finance->approveAndPostPayment($tenantId, $id, (string) $request->user()?->id);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        return back()->with('success', 'Payment approved and posted.');
    }

    public function reversePayment(Request $request, string $id): RedirectResponse
    {
        $tenantId = $this->context->tenantId();
        $validated = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        try {
            $this->finance->reversePayment($tenantId, $id, (string) $request->user()?->id, $validated['reason']);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        return back()->with('success', 'Payment reversed via offsetting entry.');
    }
}
