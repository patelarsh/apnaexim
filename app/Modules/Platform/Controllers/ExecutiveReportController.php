<?php

declare(strict_types=1);

namespace App\Modules\Platform\Controllers;

use App\Modules\Finance\Services\OperationalFinanceService;
use App\Modules\Finance\Services\RealizationAndProfitabilityService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class ExecutiveReportController
{
    public function __construct(
        private readonly TenantContext $context,
        private readonly OperationalFinanceService $finance,
        private readonly RealizationAndProfitabilityService $profitability,
    ) {}

    public function index(Request $request): Response
    {
        $tenantId = $this->context->tenantId();
        $view = (string) $request->query('view', 'md');
        $from = trim((string) $request->query('from', ''));
        $to = trim((string) $request->query('to', ''));
        $currency = strtoupper(trim((string) $request->query('currency', '')));

        $eoQuery = DB::table('export_orders')->where('tenant_id', $tenantId);
        $ciQuery = DB::table('commercial_invoices')->where('tenant_id', $tenantId);
        if ($from !== '') {
            $eoQuery->where('order_date', '>=', $from);
            $ciQuery->where('invoice_date', '>=', $from);
        }
        if ($to !== '') {
            $eoQuery->where('order_date', '<=', $to);
            $ciQuery->where('invoice_date', '<=', $to);
        }
        if ($currency !== '') {
            $eoQuery->where('currency_code', $currency);
            $ciQuery->where('currency_code', $currency);
        }

        $arAging = $this->finance->computeAgingBuckets($tenantId, 'commercial_invoice');
        $apAging = $this->finance->computeAgingBuckets($tenantId, 'supplier_invoice');
        $cashFlow = $this->profitability->computeCashFlowForecast($tenantId);

        $mdSummary = [
            'export_order_value' => (string) $eoQuery->sum('total_amount'),
            'import_order_count' => DB::table('import_orders')->where('tenant_id', $tenantId)->count(),
            'sales_invoice_value' => (string) $ciQuery->sum('total_amount'),
            'procurement_expenditure' => (string) DB::table('purchase_orders')->where('tenant_id', $tenantId)->sum('total_amount'),
            'outstanding_receivables' => $arAging['total'],
            'outstanding_payables' => $apAging['total'],
            'projected_cash_flow' => $cashFlow['net_projected_cash_flow'],
            'open_compliance_deadlines' => DB::table('compliance_calendar_items')->where('tenant_id', $tenantId)->where('status', 'open')->count(),
        ];

        $financeSummary = [
            'pending_payment_approvals' => DB::table('finance_payments')->where('tenant_id', $tenantId)->where('status', 'pending_approval')->count(),
            'unmatched_bank_transactions' => DB::table('bank_transactions')->where('tenant_id', $tenantId)->where('reconciliation_status', 'unmatched')->count(),
            'open_export_realizations' => DB::table('export_realizations')->where('tenant_id', $tenantId)->whereIn('status', ['pending', 'partial', 'overdue'])->count(),
            'active_lcs' => DB::table('letters_of_credit')->where('tenant_id', $tenantId)->where('status', 'active')->count(),
        ];

        $complianceSummary = [
            'total_registrations' => DB::table('compliance_registrations')->where('tenant_id', $tenantId)->count(),
            'expiring_registrations_30d' => DB::table('compliance_registrations')->where('tenant_id', $tenantId)->whereNotNull('expiry_date')->where('expiry_date', '<=', now('UTC')->addDays(30)->toDateString())->count(),
            'pending_screenings' => DB::table('trade_screening_records')->where('tenant_id', $tenantId)->where('verification_status', 'unverified')->count(),
            'open_incentive_claims' => DB::table('export_incentive_claims')->where('tenant_id', $tenantId)->whereIn('status', ['review', 'claimed'])->count(),
        ];

        $currencyExposure = DB::table('commercial_invoices')
            ->where('tenant_id', $tenantId)
            ->selectRaw('currency_code, COUNT(*) as invoice_count, SUM(total_amount) as total_amount')
            ->groupBy('currency_code')
            ->get()
            ->all();

        $countryExport = DB::table('export_orders')
            ->where('tenant_id', $tenantId)
            ->selectRaw('COALESCE(country_of_destination, \'Unspecified\') as country, COUNT(*) as order_count, SUM(total_amount) as total_amount')
            ->groupBy('country_of_destination')
            ->orderByDesc('total_amount')
            ->limit(15)
            ->get()
            ->all();

        return Inertia::render('Reports/Center', [
            'view' => $view,
            'filters' => ['from' => $from, 'to' => $to, 'currency' => $currency],
            'mdSummary' => $mdSummary,
            'financeSummary' => $financeSummary,
            'complianceSummary' => $complianceSummary,
            'arAging' => $arAging,
            'apAging' => $apAging,
            'currencyExposure' => $currencyExposure,
            'countryExport' => $countryExport,
        ]);
    }

    public function exportCsv(Request $request): HttpResponse
    {
        $tenantId = $this->context->tenantId();
        $report = (string) $request->query('report', 'ar_outstanding');

        $sanitize = static function (mixed $val): string {
            $str = (string) ($val ?? '');
            if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                $str = "'".$str;
            }

            return '"'.str_replace('"', '""', $str).'"';
        };

        if ($report === 'compliance_status') {
            $rows = DB::table('compliance_registrations')
                ->where('tenant_id', $tenantId)
                ->get(['registration_type', 'registration_number', 'issuing_authority', 'expiry_date', 'verification_status']);
            $csv = "Type,Number,Authority,Expiry,Status\n";
            foreach ($rows as $r) {
                $csv .= implode(',', [$sanitize($r->registration_type), $sanitize($r->registration_number), $sanitize($r->issuing_authority), $sanitize($r->expiry_date), $sanitize($r->verification_status)])."\n";
            }
            $filename = 'apnaexim-compliance-status.csv';
        } else {
            $rows = DB::table('commercial_invoices as ci')
                ->leftJoin('business_partners as bp', fn ($j) => $j->on('bp.id', '=', 'ci.partner_id')->on('bp.tenant_id', '=', 'ci.tenant_id'))
                ->where('ci.tenant_id', $tenantId)
                ->get(['ci.invoice_number', 'bp.company_name', 'ci.invoice_date', 'ci.currency_code', 'ci.total_amount', 'ci.status']);
            $csv = "Invoice Number,Customer,Date,Currency,Total Amount,Status\n";
            foreach ($rows as $r) {
                $csv .= implode(',', [$sanitize($r->invoice_number), $sanitize($r->company_name), $sanitize($r->invoice_date), $sanitize($r->currency_code), $sanitize($r->total_amount), $sanitize($r->status)])."\n";
            }
            $filename = 'apnaexim-ar-report.csv';
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
