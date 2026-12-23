<?php

declare(strict_types=1);

namespace App\Modules\Documents\Services;

use App\Modules\Commercial\Support\CommercialMath;
use App\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

final class DocumentEngineService
{
    /** @var array<string, array{name: string, category: string, issuer: string, heading: string, subtitle: string}> */
    public const TEMPLATES = [
        'quotation' => ['name' => 'Quotation', 'category' => 'commercial', 'issuer' => 'exporter_issued', 'heading' => 'EXPORT QUOTATION', 'subtitle' => 'Commercial offer subject to acceptance and validity'],
        'proforma_invoice' => ['name' => 'Proforma Invoice', 'category' => 'commercial', 'issuer' => 'exporter_issued', 'heading' => 'PROFORMA INVOICE', 'subtitle' => 'Preliminary invoice for buyer confirmation / bank / LC opening'],
        'commercial_invoice' => ['name' => 'Commercial Invoice', 'category' => 'commercial', 'issuer' => 'exporter_issued', 'heading' => 'COMMERCIAL INVOICE', 'subtitle' => 'Exporter-issued commercial invoice for customs and settlement'],
        'export_invoice' => ['name' => 'Export Invoice', 'category' => 'commercial', 'issuer' => 'exporter_issued', 'heading' => 'EXPORT TAX INVOICE', 'subtitle' => 'Supply meant for export under LUT / IGST as applicable'],
        'packing_list' => ['name' => 'Packing List', 'category' => 'commercial', 'issuer' => 'exporter_issued', 'heading' => 'PACKING LIST', 'subtitle' => 'Itemized package, net/gross weight, and shipping mark schedule'],
        'combined_invoice_packing' => ['name' => 'Combined Invoice & Packing List', 'category' => 'commercial', 'issuer' => 'exporter_issued', 'heading' => 'COMMERCIAL INVOICE & PACKING LIST', 'subtitle' => 'Combined exporter-issued invoice and packing schedule'],
        'sales_contract' => ['name' => 'Sales Contract', 'category' => 'commercial', 'issuer' => 'exporter_issued', 'heading' => 'INTERNATIONAL SALES CONTRACT', 'subtitle' => 'Binding commercial terms subject to authorized execution'],
        'purchase_order' => ['name' => 'Purchase Order', 'category' => 'commercial', 'issuer' => 'exporter_issued', 'heading' => 'PURCHASE ORDER', 'subtitle' => 'Supplier order confirmation and delivery instructions'],
        'shipping_instructions' => ['name' => 'Shipping Instructions', 'category' => 'shipping', 'issuer' => 'draft_application', 'heading' => 'SHIPPING INSTRUCTIONS (DRAFT)', 'subtitle' => 'Exporter instruction draft for freight forwarder / carrier BL preparation. Not a carrier-issued Bill of Lading.'],
        'shipment_advice' => ['name' => 'Shipment Advice', 'category' => 'shipping', 'issuer' => 'exporter_issued', 'heading' => 'SHIPMENT ADVICE', 'subtitle' => 'Exporter notification of dispatch and shipment particulars'],
        'bill_of_exchange' => ['name' => 'Bill of Exchange', 'category' => 'banking', 'issuer' => 'exporter_issued', 'heading' => 'BILL OF EXCHANGE', 'subtitle' => 'Negotiable draft prepared by drawer for banking submission'],
        'bank_covering_letter' => ['name' => 'Bank Covering Letter', 'category' => 'banking', 'issuer' => 'draft_application', 'heading' => 'BANK DOCUMENT COVERING LETTER', 'subtitle' => 'Submission letter for authorized dealer bank collection / negotiation'],
        'delivery_challan' => ['name' => 'Delivery Challan', 'category' => 'commercial', 'issuer' => 'exporter_issued', 'heading' => 'DELIVERY CHALLAN', 'subtitle' => 'Goods movement note for dispatch / factory-to-port transfer'],
        'debit_note' => ['name' => 'Debit Note', 'category' => 'adjustment', 'issuer' => 'exporter_issued', 'heading' => 'DEBIT NOTE', 'subtitle' => 'Controlled adjustment increasing receivable balance'],
        'credit_note' => ['name' => 'Credit Note', 'category' => 'adjustment', 'issuer' => 'exporter_issued', 'heading' => 'CREDIT NOTE', 'subtitle' => 'Controlled adjustment decreasing receivable balance'],
        /* Phase 3.4 Shipping & Customs Documentation */
        'bill_of_lading' => ['name' => 'Bill of Lading (Draft)', 'category' => 'shipping', 'issuer' => 'draft_application', 'heading' => 'BILL OF LADING — DRAFT FOR CARRIER REVIEW', 'subtitle' => 'Internal draft prepared by exporter for carrier/forwarder BL verification. Not a carrier-issued Bill of Lading.'],
        'air_waybill' => ['name' => 'Air Waybill (Draft)', 'category' => 'shipping', 'issuer' => 'draft_application', 'heading' => 'AIR WAYBILL — DRAFT FOR FORWARDER REVIEW', 'subtitle' => 'Internal draft prepared by exporter for air forwarder verification. Not a carrier-issued Air Waybill.'],
        'shipping_bill' => ['name' => 'Shipping Bill (Draft Worksheet)', 'category' => 'customs', 'issuer' => 'draft_application', 'heading' => 'SHIPPING BILL — PREPARATION WORKSHEET', 'subtitle' => 'Internal customs preparation worksheet for CHA/ICEGATE filing. Not an official customs-issued Shipping Bill.'],
        'bill_of_entry' => ['name' => 'Bill of Entry (Draft Worksheet)', 'category' => 'customs', 'issuer' => 'draft_application', 'heading' => 'BILL OF ENTRY — PREPARATION WORKSHEET', 'subtitle' => 'Internal import customs preparation worksheet. Not an official customs-issued Bill of Entry.'],
        'certificate_of_origin' => ['name' => 'Certificate of Origin (Application Draft)', 'category' => 'customs', 'issuer' => 'draft_application', 'heading' => 'CERTIFICATE OF ORIGIN — APPLICATION DRAFT', 'subtitle' => 'Exporter application draft for Chamber of Commerce / authority issuance. Not an officially issued Certificate of Origin.'],
        'phytosanitary_certificate' => ['name' => 'Phytosanitary Certificate (Application Draft)', 'category' => 'customs', 'issuer' => 'draft_application', 'heading' => 'PHYTOSANITARY CERTIFICATE — APPLICATION DRAFT', 'subtitle' => 'Exporter application draft for NPPO inspection. Not an officially issued Phytosanitary Certificate.'],
        'fumigation_certificate' => ['name' => 'Fumigation Certificate (Request Draft)', 'category' => 'customs', 'issuer' => 'draft_application', 'heading' => 'FUMIGATION CERTIFICATE — TREATMENT REQUEST DRAFT', 'subtitle' => 'Internal treatment request draft. Official certificate must be issued by an accredited fumigation agency.'],
        'insurance_certificate' => ['name' => 'Insurance Declaration (Draft)', 'category' => 'shipping', 'issuer' => 'draft_application', 'heading' => 'MARINE INSURANCE DECLARATION — DRAFT', 'subtitle' => 'Exporter cargo declaration draft for insurer policy issuance. Not an insurer-issued policy certificate.'],
        'inspection_certificate' => ['name' => 'Inspection Certificate (Draft)', 'category' => 'quality', 'issuer' => 'draft_application', 'heading' => 'INSPECTION REQUEST / DRAFT WORKSHEET', 'subtitle' => 'Internal pre-shipment inspection worksheet. Official inspection/lab results must come from an authorized agency.'],
        'document_checklist' => ['name' => 'Document Checklist', 'category' => 'shipping', 'issuer' => 'draft_application', 'heading' => 'SHIPMENT DOCUMENT CHECKLIST', 'subtitle' => 'Per-shipment required documents tracking. Distinguishes collected vs pending items.'],
        'vgm_worksheet' => ['name' => 'VGM Worksheet', 'category' => 'shipping', 'issuer' => 'draft_application', 'heading' => 'VGM PREPARATION WORKSHEET', 'subtitle' => 'SOLAS Verified Gross Mass internal worksheet. Not a carrier-issued VGM certificate.'],
        'cargo_manifest' => ['name' => 'Internal Cargo Manifest', 'category' => 'shipping', 'issuer' => 'draft_application', 'heading' => 'INTERNAL CARGO MANIFEST', 'subtitle' => 'Internal consolidation and container cargo summary for operations & forwarder coordination.'],
        /* Phase 4.22 Financial & Compliance Document Templates */
        'payment_receipt' => ['name' => 'Payment Receipt', 'category' => 'finance', 'issuer' => 'exporter_issued', 'heading' => 'PAYMENT RECEIPT', 'subtitle' => 'Operational acknowledgement of customer payment receipt.'],
        'customer_statement' => ['name' => 'Customer Statement', 'category' => 'finance', 'issuer' => 'exporter_issued', 'heading' => 'CUSTOMER ACCOUNT STATEMENT', 'subtitle' => 'Open commercial invoices, allocations, and outstanding receivable schedule.'],
        'supplier_statement' => ['name' => 'Supplier Statement', 'category' => 'finance', 'issuer' => 'exporter_issued', 'heading' => 'SUPPLIER ACCOUNT STATEMENT', 'subtitle' => 'Supplier invoices, payments, and outstanding payable schedule.'],
        'payment_advice' => ['name' => 'Payment Advice', 'category' => 'finance', 'issuer' => 'exporter_issued', 'heading' => 'PAYMENT ADVICE', 'subtitle' => 'Supplier remittance advice detailing settled invoices and deductions.'],
        'remittance_advice' => ['name' => 'Remittance Advice', 'category' => 'finance', 'issuer' => 'exporter_issued', 'heading' => 'FOREIGN REMITTANCE ADVICE', 'subtitle' => 'International payment reference schedule for bank / beneficiary coordination.'],
        'outstanding_confirmation' => ['name' => 'Outstanding Balance Confirmation', 'category' => 'finance', 'issuer' => 'draft_application', 'heading' => 'BALANCE CONFIRMATION REQUEST', 'subtitle' => 'Periodic receivable/payable balance confirmation worksheet.'],
        'export_realization_worksheet' => ['name' => 'Export Realization Worksheet', 'category' => 'compliance', 'issuer' => 'draft_application', 'heading' => 'EXPORT REALIZATION WORKSHEET (FIRC / e-BRC)', 'subtitle' => 'Internal tracking worksheet for export proceeds realization. Not an official e-BRC.'],
        'lc_discrepancy_worksheet' => ['name' => 'LC Discrepancy Review Worksheet', 'category' => 'banking', 'issuer' => 'draft_application', 'heading' => 'LC DOCUMENT & DISCREPANCY WORKSHEET', 'subtitle' => 'Internal UCP 600 pre-presentation review aid requiring authorized human verification.'],
        'expense_approval_voucher' => ['name' => 'Expense Approval Voucher', 'category' => 'finance', 'issuer' => 'exporter_issued', 'heading' => 'OPERATIONAL EXPENSE VOUCHER', 'subtitle' => 'Internal expense authorization and cost allocation record.'],
        'bank_reconciliation_statement' => ['name' => 'Bank Reconciliation Statement', 'category' => 'finance', 'issuer' => 'draft_application', 'heading' => 'BANK RECONCILIATION STATEMENT', 'subtitle' => 'Operational bank statement matching and unmatched item schedule.'],
        'profitability_statement' => ['name' => 'Order / Shipment Profitability Statement', 'category' => 'finance', 'issuer' => 'draft_application', 'heading' => 'OPERATIONAL PROFITABILITY STATEMENT', 'subtitle' => 'Internal operational contribution estimate. Distinct from statutory accounting profit.'],
        'compliance_review_report' => ['name' => 'Compliance Review Report', 'category' => 'compliance', 'issuer' => 'draft_application', 'heading' => 'EXIM COMPLIANCE REVIEW REPORT', 'subtitle' => 'Summary of registrations, screening reviews, and open compliance deadlines.'],
        'gst_reconciliation_worksheet' => ['name' => 'GST Reconciliation Worksheet', 'category' => 'compliance', 'issuer' => 'draft_application', 'heading' => 'OPERATIONAL GST / LUT WORKSHEET', 'subtitle' => 'Operational preparation worksheet. Not a statutory GST portal filing acknowledgement.'],
        'incentive_tracking_statement' => ['name' => 'Incentive Tracking Statement', 'category' => 'compliance', 'issuer' => 'draft_application', 'heading' => 'EXPORT INCENTIVE & REFUND STATEMENT', 'subtitle' => 'Internal tracking for RoDTEP, Drawback, and GST refund claims.'],
    ];

    public function __construct(
        private readonly PdfRendererClient $pdfClient,
        private readonly AuditLogger $audit,
        private readonly DocumentBrandingService $branding,
    ) {}

    /**
     * Builds structured snapshot from authoritative source record.
     *
     * @return array<string, mixed>
     */
    public function buildSnapshot(string $tenantId, string $sourceType, string $sourceId, string $templateCode): array
    {
        if (! array_key_exists($templateCode, self::TEMPLATES)) {
            throw new InvalidArgumentException("Unsupported template code: {$templateCode}");
        }

        $meta = self::TEMPLATES[$templateCode];

        $sourceTableMap = [
            'quotation' => ['table' => 'quotations', 'items' => 'quotation_items', 'fk' => 'quotation_id', 'num' => 'quotation_number', 'date' => 'quotation_date'],
            'proforma_invoice' => ['table' => 'proforma_invoices', 'items' => 'proforma_invoice_items', 'fk' => 'proforma_invoice_id', 'num' => 'pi_number', 'date' => 'pi_date'],
            'sales_contract' => ['table' => 'sales_contracts', 'items' => 'sales_contract_items', 'fk' => 'sales_contract_id', 'num' => 'contract_number', 'date' => 'contract_date'],
            'export_order' => ['table' => 'export_orders', 'items' => 'export_order_items', 'fk' => 'export_order_id', 'num' => 'order_number', 'date' => 'order_date'],
            'commercial_invoice' => ['table' => 'commercial_invoices', 'items' => 'commercial_invoice_items', 'fk' => 'commercial_invoice_id', 'num' => 'invoice_number', 'date' => 'invoice_date'],
            'packing_list' => ['table' => 'packing_lists', 'items' => 'packing_list_items', 'fk' => 'packing_list_id', 'num' => 'packing_list_number', 'date' => 'packing_date'],
            'adjustment_note' => ['table' => 'adjustment_notes', 'items' => null, 'fk' => null, 'num' => 'note_number', 'date' => 'note_date'],
            /* Phase 3.4 shipping/customs source types */
            'shipment' => ['table' => 'shipments', 'items' => 'shipment_items', 'fk' => 'shipment_id', 'num' => 'shipment_number', 'date' => 'created_at'],
            /* Phase 4.22 finance source types */
            'finance_payment' => ['table' => 'finance_payments', 'items' => null, 'fk' => null, 'num' => 'payment_number', 'date' => 'payment_date'],
            'operational_expense' => ['table' => 'operational_expenses', 'items' => null, 'fk' => null, 'num' => 'expense_number', 'date' => 'expense_date'],
        ];

        if (! array_key_exists($sourceType, $sourceTableMap)) {
            throw new InvalidArgumentException("Unsupported source type: {$sourceType}");
        }

        $map = $sourceTableMap[$sourceType];
        $record = DB::table($map['table'])->where('tenant_id', $tenantId)->where('id', $sourceId)->first();
        if ($record === null) {
            throw new InvalidArgumentException('Source record not found in current workspace.');
        }

        $items = $map['items'] !== null
            ? DB::table($map['items'])->where('tenant_id', $tenantId)->where($map['fk'], $sourceId)->orderBy('sort_order')->get()->map(static fn (object $r): array => (array) $r)->all()
            : [];

        $decode = static function (mixed $v): ?array {
            if (is_array($v)) {
                return $v;
            }
            if (is_string($v) && $v !== '') {
                $decoded = json_decode($v, true);

                return is_array($decoded) ? $decoded : null;
            }

            return null;
        };

        $recArr = (array) $record;

        // Enrich shipment source records with linked export order, organization, container, and checklist context
        if ($sourceType === 'shipment') {
            $recArr['port_of_loading'] = $recArr['port_of_loading'] ?? ($recArr['pol_code'] ?? null);
            $recArr['port_of_discharge'] = $recArr['port_of_discharge'] ?? ($recArr['pod_code'] ?? null);
            $recArr['shipment_mode'] = $recArr['shipment_mode'] ?? ($recArr['transport_mode'] ?? null);
            $recArr['bl_awb_number'] = $recArr['bl_awb_number'] ?? ($recArr['bl_awb_ref'] ?? null);
            $recArr['shipment_reference'] = $recArr['shipment_reference'] ?? ($recArr['booking_ref'] ?? ($recArr['shipment_number'] ?? null));
            $recArr['vessel_flight'] = trim(($recArr['vessel_name'] ?? '').' '.($recArr['voyage_number'] ?? ($recArr['flight_number'] ?? ''))) ?: null;

            if (! empty($recArr['export_order_id'])) {
                $eo = DB::table('export_orders')
                    ->where('tenant_id', $tenantId)
                    ->where('id', $recArr['export_order_id'])
                    ->first();
                if ($eo !== null) {
                    $eoArr = (array) $eo;
                    foreach (['currency_code', 'incoterm', 'named_place', 'payment_terms', 'buyer_po_reference', 'country_of_origin', 'country_of_destination', 'exporter_snapshot', 'buyer_snapshot', 'consignee_snapshot'] as $k) {
                        $recArr[$k] = $recArr[$k] ?? ($eoArr[$k] ?? null);
                    }
                    if ($items === []) {
                        $items = DB::table('export_order_items')
                            ->where('tenant_id', $tenantId)
                            ->where('export_order_id', $recArr['export_order_id'])
                            ->orderBy('sort_order')
                            ->get()
                            ->map(static fn (object $r): array => (array) $r)
                            ->all();
                    }
                }
            }

            if (empty($recArr['exporter_snapshot'])) {
                $org = DB::table('organizations')->where('tenant_id', $tenantId)->first();
                if ($org !== null) {
                    $recArr['exporter_snapshot'] = json_encode((array) $org);
                }
            }

            $containers = DB::table('containers')
                ->where('tenant_id', $tenantId)
                ->where('shipment_id', $sourceId)
                ->get(['container_number', 'seal_number', 'cargo_weight_kg', 'verified_gross_mass_kg', 'cbm']);
            if ($containers->isNotEmpty()) {
                $recArr['container_numbers'] = $containers->pluck('container_number')->implode(', ');
                $recArr['seal_number'] = $containers->pluck('seal_number')->filter()->implode(', ');
            }
        }

        $currency = (string) ($recArr['currency_code'] ?? 'USD');
        $totalAmount = (string) ($recArr['total_amount'] ?? '0.0000');

        $brand = $this->branding->getForTenant($tenantId);
        if (! empty($recArr['partner_id'])) {
            $partnerPref = DB::table('business_partners')
                ->where('tenant_id', $tenantId)
                ->where('id', (string) $recArr['partner_id'])
                ->first(['preferred_template_family', 'document_preferences']);
            if ($partnerPref !== null) {
                $prefFamily = (string) ($partnerPref->preferred_template_family ?? '');
                if (in_array($prefFamily, DocumentBrandingService::TEMPLATE_FAMILIES, true)) {
                    $brand['template_family'] = $prefFamily;
                }
                $prefs = $decode($partnerPref->document_preferences ?? null);
                if (is_array($prefs) && ! empty($prefs['declaration_text']) && is_string($prefs['declaration_text'])) {
                    $brand['declaration_text'] = $prefs['declaration_text'];
                }
            }
        }
        $exporter = $decode($recArr['exporter_snapshot'] ?? null);
        if ($exporter === null || ($exporter['legal_name'] ?? '') === 'Exporter Organization') {
            $exporter = array_filter([
                'legal_name' => $brand['legal_name'] !== '' ? $brand['legal_name'] : ($exporter['legal_name'] ?? 'Issuing Organization'),
                'trade_name' => $brand['trade_name'],
                'registered_address' => $brand['registered_address'],
                'gstin' => $brand['gstin'],
                'iec' => $brand['iec'],
                'pan' => $brand['pan'],
                'ad_code' => $brand['ad_code'],
                'lut_number' => $brand['lut_number'],
                'rcmc_number' => $brand['rcmc_number'],
                'contact_email' => $brand['contact_email'],
                'contact_phone' => $brand['contact_phone'],
                'website' => $brand['website'],
            ], static fn ($v): bool => is_string($v) && $v !== '');
        }

        $bank = $decode($recArr['bank_snapshot'] ?? null) ?? $brand['default_bank'];
        $signatory = $decode($recArr['signatory_snapshot'] ?? null);
        if ($signatory === null && ! empty($brand['signatory_name'])) {
            $signatory = [
                'full_name' => $brand['signatory_name'],
                'designation' => $brand['signatory_designation'] ?? null,
            ];
        }

        return [
            'template_code' => $templateCode,
            'template_meta' => $meta,
            'branding' => $brand,
            'document_number' => (string) ($recArr[$map['num']] ?? 'DOC'),
            'document_date' => (string) ($recArr[$map['date']] ?? now('UTC')->toDateString()),
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'is_finalized' => (bool) ($recArr['is_finalized'] ?? false),
            'currency_code' => $currency,
            'subtotal' => (string) ($recArr['subtotal'] ?? $recArr['amount'] ?? '0.0000'),
            'discount_amount' => (string) ($recArr['discount_amount'] ?? '0.0000'),
            'additional_charges' => (string) ($recArr['additional_charges'] ?? '0.0000'),
            'tax_amount' => (string) ($recArr['tax_amount'] ?? '0.0000'),
            'total_amount' => $totalAmount,
            'amount_in_words' => isset($recArr['total_amount']) ? CommercialMath::amountInWords($totalAmount, $currency) : null,
            'total_net_weight_kg' => (string) ($recArr['total_net_weight_kg'] ?? '0.0000'),
            'total_gross_weight_kg' => (string) ($recArr['total_gross_weight_kg'] ?? '0.0000'),
            'total_packages' => (int) ($recArr['total_packages'] ?? 0),
            'total_cbm' => (string) ($recArr['total_cbm'] ?? '0.0000'),
            'buyer_po_reference' => $recArr['buyer_po_reference'] ?? null,
            'shipment_reference' => $recArr['shipment_reference'] ?? null,
            'vessel_flight' => $recArr['vessel_flight'] ?? null,
            'bl_awb_number' => $recArr['bl_awb_number'] ?? null,
            'container_numbers' => $recArr['container_numbers'] ?? ($recArr['container_number'] ?? null),
            'seal_number' => $recArr['seal_number'] ?? null,
            'shipping_marks' => $recArr['shipping_marks'] ?? null,
            'incoterm' => $recArr['incoterm'] ?? null,
            'named_place' => $recArr['named_place'] ?? null,
            'shipment_mode' => $recArr['shipment_mode'] ?? null,
            'payment_terms' => $recArr['payment_terms'] ?? null,
            'port_of_loading' => $recArr['port_of_loading'] ?? null,
            'port_of_discharge' => $recArr['port_of_discharge'] ?? null,
            'final_destination' => $recArr['final_destination'] ?? null,
            'country_of_origin' => $recArr['country_of_origin'] ?? null,
            'country_of_destination' => $recArr['country_of_destination'] ?? null,
            'lut_reference' => $recArr['lut_reference'] ?? null,
            'reason' => $recArr['reason'] ?? null,
            'notes' => $recArr['customer_notes'] ?? ($recArr['notes'] ?? null),
            'terms_and_conditions' => $recArr['terms_and_conditions'] ?? null,
            'exporter' => $exporter,
            'buyer' => $decode($recArr['buyer_snapshot'] ?? null),
            'consignee' => $decode($recArr['consignee_snapshot'] ?? null),
            'notify_party' => $decode($recArr['notify_party_snapshot'] ?? null),
            'bank' => $bank,
            'signatory' => $signatory,
            'items' => $items,
            'generated_at' => now('UTC')->toIso8601String(),
        ];
    }

    /**
     * Builds a synthetic sample snapshot for branding preview and visual approval.
     *
     * @param  array<string, mixed>  $brand
     * @return array<string, mixed>
     */
    public function buildSampleSnapshot(string $templateCode, array $brand): array
    {
        $meta = self::TEMPLATES[$templateCode] ?? self::TEMPLATES['commercial_invoice'];
        $hasOrgName = ($brand['legal_name'] ?? '') !== '';
        $exporter = array_filter([
            'legal_name' => $hasOrgName ? $brand['legal_name'] : 'Sample Exports Private Limited',
            'trade_name' => $hasOrgName ? ($brand['trade_name'] ?? null) : null,
            'registered_address' => ($brand['registered_address'] ?? '') !== '' ? $brand['registered_address'] : 'Plot 42, Spice Park Industrial Estate, Unjha, Gujarat 384170, India',
            'gstin' => ($brand['gstin'] ?? '') !== '' ? $brand['gstin'] : '24AABCS1234F1Z5',
            'iec' => ($brand['iec'] ?? '') !== '' ? $brand['iec'] : '0819004512',
            'pan' => ($brand['pan'] ?? '') !== '' ? $brand['pan'] : 'AABCS1234F',
            'ad_code' => ($brand['ad_code'] ?? '') !== '' ? $brand['ad_code'] : '0240018',
            'lut_number' => ($brand['lut_number'] ?? '') !== '' ? $brand['lut_number'] : 'AD240326001122K',
            'contact_email' => ($brand['contact_email'] ?? '') !== '' ? $brand['contact_email'] : 'exports@example-company.com',
            'contact_phone' => ($brand['contact_phone'] ?? '') !== '' ? $brand['contact_phone'] : '+91 2767 254100',
            'website' => ($brand['website'] ?? '') !== '' ? $brand['website'] : 'https://example-company.com',
        ], static fn ($v): bool => is_string($v) && $v !== '');

        return [
            'template_code' => $templateCode,
            'template_meta' => $meta,
            'branding' => $brand,
            'document_number' => match ($templateCode) {
                'proforma_invoice' => 'PI-2026-0042',
                'quotation' => 'QT-2026-0108',
                'packing_list' => 'PL-2026-0084',
                'shipping_instructions' => 'SI-2026-0031',
                'purchase_order' => 'PO-2026-0059',
                default => 'CI-2026-0084',
            },
            'document_date' => '2026-12-21',
            'valid_until' => '2027-01-20',
            'source_type' => $templateCode,
            'source_id' => '00000000-0000-7000-8000-000000000001',
            'is_finalized' => ! in_array($templateCode, ['quotation', 'proforma_invoice', 'shipping_instructions'], true),
            'currency_code' => 'USD',
            'subtotal' => '41750.0000',
            'discount_amount' => '250.0000',
            'additional_charges' => '1200.0000',
            'tax_amount' => '0.0000',
            'total_amount' => '42700.0000',
            'amount_in_words' => CommercialMath::amountInWords('42700.0000', 'USD'),
            'total_net_weight_kg' => '15000.0000',
            'total_gross_weight_kg' => '15360.0000',
            'total_packages' => 600,
            'total_cbm' => '24.8000',
            'buyer_po_reference' => 'ABST-PO-8891',
            'shipment_reference' => 'EXP-2026-084',
            'vessel_flight' => 'MSC ANNA / V.412W',
            'bl_awb_number' => $templateCode === 'shipping_instructions' ? null : 'MSCUIN9928412',
            'container_numbers' => 'MSCU4829104 (1x20ft FCL)',
            'seal_number' => 'IN-MUND-774920',
            'shipping_marks' => 'AL BARAKAH / DXB / CROP 2026 / LOT 01-600',
            'incoterm' => 'CIF',
            'named_place' => 'Jebel Ali Port, UAE',
            'shipment_mode' => 'sea',
            'payment_terms' => '30% Advance T/T, 70% against scanned BL copy',
            'port_of_loading' => 'INMUN — Mundra Port, India',
            'port_of_discharge' => 'AEJEA — Jebel Ali, UAE',
            'final_destination' => 'Dubai, United Arab Emirates',
            'country_of_origin' => 'India',
            'country_of_destination' => 'United Arab Emirates',
            'lut_reference' => 'LUT ARN AD240326001122K (Zero-Rated Export)',
            'notes' => 'Moisture below 8.5%, Purity 99.0% min machine clean. Fumigated with Methyl Bromide prior to stuffing.',
            'terms_and_conditions' => '1. Goods remain property of Seller until full realization. 2. Any quality claim must be notified within 7 days of discharge with independent surveyor report.',
            'exporter' => $exporter,
            'buyer' => [
                'company_name' => 'Al Barakah Spice Trading LLC',
                'address' => 'Warehouse 14, Al Ras Spice Souq Logistics Hub, Deira, Dubai, UAE',
                'tax_id' => 'TRN 100482910400003',
                'contact_email' => 'procurement@albarakah.example.test',
                'contact_phone' => '+971 4 226 8890',
            ],
            'consignee' => [
                'company_name' => 'Al Barakah Spice Trading LLC',
                'address' => 'Gate 4, Jebel Ali Free Zone (JAFZA), Dubai, UAE',
            ],
            'notify_party' => [
                'company_name' => 'Gulf Horizon Customs Clearance Co.',
                'address' => 'Office 308, Al Mina Road, Dubai, UAE',
            ],
            'bank' => $brand['default_bank'] ?? [
                'bank_name' => 'State Bank of India (Commercial Branch)',
                'account_name' => 'Origintra Exim Private Limited',
                'account_number' => '389104827100',
                'ifsc_swift' => 'SBININBB301 / SBIN0004120',
                'branch' => 'Unjha Trade Finance Branch, Gujarat',
            ],
            'signatory' => [
                'full_name' => $brand['signatory_name'] ?? 'Rajeshkumar Patel',
                'designation' => $brand['signatory_designation'] ?? 'Director — International Trade',
            ],
            'items' => [
                [
                    'description' => 'Cumin Seeds (Jeera) — Singapore 99% Machine Clean, Crop 2026, Max Moisture 8.5%',
                    'hs_code' => '09093129',
                    'packaging_type' => '25 kg New Multi-Wall PP Bags',
                    'package_range' => 'Bags 1–400',
                    'package_count' => 400,
                    'quantity' => '10000.0000',
                    'uom_code' => 'KG',
                    'unit_price' => '3.1500',
                    'line_total' => '31500.0000',
                    'net_weight_kg' => '10000.0000',
                    'gross_weight_kg' => '10240.0000',
                ],
                [
                    'description' => 'Turmeric Finger — Salem Grade, Curcumin 3.0%+, Double Polished',
                    'hs_code' => '09103020',
                    'packaging_type' => '25 kg Jute-Laminated Bags',
                    'package_range' => 'Bags 401–600',
                    'package_count' => 200,
                    'quantity' => '5000.0000',
                    'uom_code' => 'KG',
                    'unit_price' => '2.0500',
                    'line_total' => '10250.0000',
                    'net_weight_kg' => '5000.0000',
                    'gross_weight_kg' => '5120.0000',
                ],
            ],
            'generated_at' => now('UTC')->toIso8601String(),
        ];
    }

    /**
     * Renders a document HTML view via Blade template.
     *
     * @param  array<string, mixed>  $snapshot
     */
    public function renderHtml(string $templateCode, array $snapshot, ?string $familyOverride = null): string
    {
        $specificView = "pdf.{$templateCode}";
        $meta = self::TEMPLATES[$templateCode] ?? ['name' => 'Trade Document', 'category' => 'commercial', 'heading' => 'TRADE DOCUMENT', 'subtitle' => '', 'issuer' => 'exporter_issued'];
        $defaultView = in_array($meta['category'], ['finance', 'banking', 'compliance'], true)
            ? 'pdf.financial_schedule'
            : 'pdf.trade_document';
        $viewName = View::exists($specificView) ? $specificView : $defaultView;
        $family = $familyOverride ?? ($snapshot['branding']['template_family'] ?? 'international_trade');
        if (! in_array($family, DocumentBrandingService::TEMPLATE_FAMILIES, true)) {
            $family = 'international_trade';
        }

        return View::make($viewName, [
            'doc' => $snapshot,
            'templateCode' => $templateCode,
            'family' => $family,
            'brand' => $snapshot['branding'] ?? [],
            'meta' => $meta,
        ])->render();
    }

    /**
     * Creates a document record and renders PDF synchronously (or from queue worker) into private storage.
     */
    public function generateAndStore(
        string $tenantId,
        string $sourceType,
        string $sourceId,
        string $templateCode,
        ?string $actorId = null,
    ): string {
        $snapshot = $this->buildSnapshot($tenantId, $sourceType, $sourceId, $templateCode);
        $recordId = (string) Str::uuid7();
        $disk = (string) config('documents.storage_disk', 's3_private');
        $now = now('UTC');

        $existingCount = DB::table('document_records')
            ->where('tenant_id', $tenantId)
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('template_code', $templateCode)
            ->count();

        $family = (string) ($snapshot['branding']['template_family'] ?? 'international_trade');

        DB::table('document_records')->insert([
            'id' => $recordId,
            'tenant_id' => $tenantId,
            'document_number' => (string) $snapshot['document_number'],
            'template_code' => $templateCode,
            'template_version' => 2,
            'template_family' => $family,
            'branding_snapshot' => json_encode($snapshot['branding'] ?? [], JSON_THROW_ON_ERROR),
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'title' => self::TEMPLATES[$templateCode]['name'].' - '.$snapshot['document_number'],
            'status' => 'rendering',
            'is_immutable' => (bool) $snapshot['is_finalized'],
            'revision' => $existingCount + 1,
            'storage_disk' => $disk,
            'data_snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR),
            'created_by' => $actorId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        try {
            $html = $this->renderHtml($templateCode, $snapshot);
            $docNumSafe = e((string) $snapshot['document_number']);
            $headingSafe = e((string) $snapshot['template_meta']['heading']);
            $issuerNameSafe = e((string) ($snapshot['exporter']['legal_name'] ?? ''));
            $footerHtml = '<div style="font-size:7.5px;color:#64748b;width:100%;padding:0 10mm;display:flex;justify-content:space-between;align-items:center;font-family:\'IBM Plex Sans\',sans-serif;">'
                ."<span>{$headingSafe} | {$docNumSafe}</span>"
                .($issuerNameSafe !== '' ? '<span style="color:#94a3b8;">'.$issuerNameSafe.'</span>' : '<span></span>')
                .'<span>Page <span class="pageNumber"></span> of <span class="totalPages"></span></span>'
                .'</div>';

            $pdfBinary = $this->pdfClient->render($html, [
                'paper_format' => 'A4',
                'footer_html' => $footerHtml,
                'display_header_footer' => true,
            ]);

            $sha256 = hash('sha256', $pdfBinary);
            $objectKey = "tenants/{$tenantId}/documents/{$recordId}.pdf";
            Storage::disk($disk)->put($objectKey, $pdfBinary, [
                'visibility' => 'private',
                'ContentType' => 'application/pdf',
            ]);

            DB::table('document_records')
                ->where('tenant_id', $tenantId)
                ->where('id', $recordId)
                ->update([
                    'status' => 'ready',
                    'object_key' => $objectKey,
                    'sha256_hash' => $sha256,
                    'byte_size' => strlen($pdfBinary),
                    'rendered_at' => now('UTC'),
                    'updated_at' => now('UTC'),
                ]);

            DB::table('document_versions')->insert([
                'id' => (string) Str::uuid7(),
                'tenant_id' => $tenantId,
                'document_record_id' => $recordId,
                'version_number' => $existingCount + 1,
                'object_key' => $objectKey,
                'sha256_hash' => $sha256,
                'byte_size' => strlen($pdfBinary),
                'generated_by' => $actorId,
                'generated_at' => now('UTC'),
            ]);

            $this->audit->record(
                action: 'document.generated',
                resourceType: 'document_record',
                resourceId: $recordId,
                after: [
                    'template_code' => $templateCode,
                    'document_number' => $snapshot['document_number'],
                    'sha256_hash' => $sha256,
                    'byte_size' => strlen($pdfBinary),
                ],
                tenantId: $tenantId,
                actorUserId: $actorId,
            );
        } catch (\Throwable $e) {
            DB::table('document_records')
                ->where('tenant_id', $tenantId)
                ->where('id', $recordId)
                ->update([
                    'status' => 'failed',
                    'error_message' => substr($e->getMessage(), 0, 1000),
                    'updated_at' => now('UTC'),
                ]);

            throw new RuntimeException('Document PDF generation failed: '.$e->getMessage(), 0, $e);
        }

        return $recordId;
    }

    /**
     * @return array{url: string, expires_at: string, share_id: string}
     */
    public function createShareLink(string $tenantId, string $documentRecordId, string $recipientLabel, int $hours = 72, ?string $actorId = null): array
    {
        $exists = DB::table('document_records')
            ->where('tenant_id', $tenantId)
            ->where('id', $documentRecordId)
            ->where('status', 'ready')
            ->exists();

        if (! $exists) {
            throw new InvalidArgumentException('Document not found or not yet ready for sharing.');
        }

        $plainToken = Str::random(48);
        $tokenHash = hash('sha256', $plainToken);
        $shareId = (string) Str::uuid7();
        $expiresAt = now('UTC')->addHours(max(1, min(720, $hours)));

        DB::table('document_shares')->insert([
            'id' => $shareId,
            'tenant_id' => $tenantId,
            'document_record_id' => $documentRecordId,
            'token_hash' => $tokenHash,
            'recipient_label' => $recipientLabel,
            'expires_at' => $expiresAt,
            'created_by' => $actorId,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        $this->audit->record(
            action: 'document.share.created',
            resourceType: 'document_share',
            resourceId: $shareId,
            after: [
                'document_record_id' => $documentRecordId,
                'expires_at' => $expiresAt->toIso8601String(),
            ],
            tenantId: $tenantId,
            actorUserId: $actorId,
        );

        return [
            'url' => url("/documents/shared/{$plainToken}"),
            'expires_at' => $expiresAt->toIso8601String(),
            'share_id' => $shareId,
        ];
    }
}
