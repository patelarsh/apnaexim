<?php

declare(strict_types=1);

namespace App\Modules\Commercial\Services;

use App\Modules\Commercial\Support\CommercialMath;
use App\Modules\Tenancy\Services\DocumentSequenceService;
use App\Support\AuditLogger;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

final class CommercialWorkflowService
{
    public function __construct(
        private readonly DocumentSequenceService $sequences,
        private readonly AuditLogger $audit,
    ) {}

    public function resolveCurrentFinancialYearId(string $tenantId): string
    {
        $fy = DB::table('financial_years')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('is_current')
            ->orderByDesc('starts_on')
            ->first();

        if ($fy !== null) {
            return (string) $fy->id;
        }

        // Auto-create Indian financial year (Apr-Mar) if tenant skipped onboarding step.
        $now = now('UTC');
        $startYear = $now->month >= 4 ? $now->year : $now->year - 1;
        $endYear = $startYear + 1;
        $id = (string) Str::uuid7();

        DB::table('financial_years')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'label' => sprintf('FY %d-%02d', $startYear, $endYear % 100),
            'starts_on' => sprintf('%04d-04-01', $startYear),
            'ends_on' => sprintf('%04d-03-31', $endYear),
            'is_current' => true,
            'is_closed' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $id;
    }

    public function nextDocNumber(string $tenantId, string $documentType, string $prefix): string
    {
        $fyId = $this->resolveCurrentFinancialYearId($tenantId);

        return $this->sequences->nextNumber($tenantId, $fyId, $documentType, $prefix);
    }

    /**
     * @return array<string, mixed>
     */
    public function exporterSnapshot(string $tenantId): array
    {
        $org = DB::table('organizations')->where('tenant_id', $tenantId)->first();
        if ($org === null) {
            return ['legal_name' => 'Exporter Organization'];
        }

        return [
            'legal_name' => (string) $org->legal_name,
            'trade_name' => $org->trade_name,
            'registered_address' => $org->registered_address,
            'factory_address' => $org->factory_address,
            'country_code' => $org->country_code,
            'state' => $org->state,
            'contact_email' => $org->contact_email,
            'contact_phone' => $org->contact_phone,
            'website' => $org->website,
            'gstin' => $org->gstin,
            'iec' => $org->iec,
            'pan' => $org->pan,
            'ad_code' => $org->ad_code,
            'lut_number' => $org->lut_number,
            'rcmc_number' => $org->rcmc_number,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function partnerSnapshot(string $tenantId, ?string $partnerId): ?array
    {
        if ($partnerId === null || $partnerId === '') {
            return null;
        }

        $partner = DB::table('business_partners')
            ->where('tenant_id', $tenantId)
            ->where('id', $partnerId)
            ->first();

        if ($partner === null) {
            throw new InvalidArgumentException('Selected business partner does not belong to this workspace.');
        }

        $billing = DB::table('partner_addresses')
            ->where('tenant_id', $tenantId)
            ->where('partner_id', $partnerId)
            ->orderByDesc('is_default')
            ->first();

        $contact = DB::table('partner_contacts')
            ->where('tenant_id', $tenantId)
            ->where('partner_id', $partnerId)
            ->orderByDesc('is_primary')
            ->first();

        $addressLines = $billing !== null
            ? trim(implode(', ', array_filter([
                $billing->address_line ?? null,
                $billing->city ?? null,
                $billing->state ?? null,
                $billing->postal_code ?? null,
                $billing->country_code ?? null,
            ])))
            : null;

        return [
            'id' => (string) $partner->id,
            'company_name' => (string) $partner->company_name,
            'legal_name' => $partner->legal_name ?? null,
            'country_code' => $partner->country_code ?? null,
            'tax_id' => $partner->tax_id ?? null,
            'email' => $partner->email ?? ($contact->email ?? null),
            'phone' => $partner->phone ?? ($contact->phone ?? null),
            'contact_name' => $contact->full_name ?? null,
            'address' => $addressLines,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function defaultBankSnapshot(string $tenantId): ?array
    {
        $bank = DB::table('org_bank_accounts')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('is_default')
            ->first();

        if ($bank === null) {
            return null;
        }

        try {
            $accountNumber = Crypt::decryptString((string) $bank->account_number_encrypted);
        } catch (\Throwable) {
            $accountNumber = '****'.$bank->account_last4;
        }

        return [
            'bank_name' => (string) $bank->bank_name,
            'branch_name' => $bank->branch_name,
            'account_holder' => (string) $bank->account_holder,
            'account_number' => $accountNumber,
            'account_last4' => (string) $bank->account_last4,
            'ifsc_code' => $bank->ifsc_code,
            'swift_bic' => $bank->swift_bic,
            'currency_code' => (string) $bank->currency_code,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function defaultSignatorySnapshot(string $tenantId): ?array
    {
        $sig = DB::table('org_signatories')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('is_default')
            ->first();

        if ($sig === null) {
            return null;
        }

        return [
            'full_name' => (string) $sig->full_name,
            'designation' => $sig->designation,
            'has_signature_image' => ! empty($sig->signature_object_key),
            'note' => 'Image representation only; not a legally certified digital signature (DSC).',
        ];
    }

    public function logActivity(
        string $tenantId,
        string $entityType,
        string $entityId,
        string $event,
        string $description,
        ?string $actorId = null,
    ): void {
        DB::table('commercial_activities')->insert([
            'id' => (string) Str::uuid7(),
            'tenant_id' => $tenantId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'event' => $event,
            'description' => $description,
            'actor_user_id' => $actorId,
            'occurred_at' => now('UTC'),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $items
     */
    public function createQuotation(string $tenantId, ?string $actorId, array $data, array $items): string
    {
        return DB::transaction(function () use ($tenantId, $actorId, $data, $items): string {
            $id = (string) Str::uuid7();
            $number = $this->nextDocNumber($tenantId, 'quotation', 'QT-');
            $calc = CommercialMath::calculateLines(
                $items,
                (string) ($data['discount_amount'] ?? '0'),
                (string) ($data['additional_charges'] ?? '0'),
            );

            $now = now('UTC');
            DB::table('quotations')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'quotation_number' => $number,
                'revision' => 1,
                'inquiry_id' => $data['inquiry_id'] ?? null,
                'costing_sheet_id' => $data['costing_sheet_id'] ?? null,
                'partner_id' => (string) $data['partner_id'],
                'consignee_id' => $data['consignee_id'] ?? null,
                'quotation_date' => $data['quotation_date'] ?? $now->toDateString(),
                'valid_until' => $data['valid_until'] ?? null,
                'currency_code' => strtoupper((string) ($data['currency_code'] ?? 'USD')),
                'exchange_rate_to_base' => (string) ($data['exchange_rate_to_base'] ?? '1.000000'),
                'incoterm' => strtoupper((string) ($data['incoterm'] ?? 'FOB')),
                'named_place' => $data['named_place'] ?? null,
                'shipment_mode' => $data['shipment_mode'] ?? 'sea',
                'payment_terms' => $data['payment_terms'] ?? null,
                'port_of_loading' => $data['port_of_loading'] ?? null,
                'port_of_discharge' => $data['port_of_discharge'] ?? null,
                'final_destination' => $data['final_destination'] ?? null,
                'country_of_origin' => $data['country_of_origin'] ?? 'India',
                'country_of_destination' => $data['country_of_destination'] ?? null,
                'delivery_schedule' => $data['delivery_schedule'] ?? null,
                'subtotal' => $calc['subtotal'],
                'discount_amount' => $calc['discount_amount'],
                'additional_charges' => $calc['additional_charges'],
                'tax_amount' => $calc['tax_amount'],
                'total_amount' => $calc['total_amount'],
                'total_net_weight_kg' => $calc['total_net_weight_kg'],
                'total_gross_weight_kg' => $calc['total_gross_weight_kg'],
                'status' => 'draft',
                'is_finalized' => false,
                'exporter_snapshot' => json_encode($this->exporterSnapshot($tenantId), JSON_THROW_ON_ERROR),
                'buyer_snapshot' => json_encode($this->partnerSnapshot($tenantId, (string) $data['partner_id']), JSON_THROW_ON_ERROR),
                'customer_notes' => $data['customer_notes'] ?? null,
                'internal_notes' => $data['internal_notes'] ?? null,
                'terms_and_conditions' => $data['terms_and_conditions'] ?? null,
                'created_by' => $actorId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($items as $idx => $item) {
                $lineCalc = $calc['lines'][$idx];
                DB::table('quotation_items')->insert([
                    'id' => (string) Str::uuid7(),
                    'tenant_id' => $tenantId,
                    'quotation_id' => $id,
                    'product_id' => $item['product_id'] ?? null,
                    'sku' => $item['sku'] ?? null,
                    'description' => (string) $item['description'],
                    'hs_code' => $item['hs_code'] ?? null,
                    'quantity' => (string) $item['quantity'],
                    'uom_code' => (string) ($item['uom_code'] ?? 'KG'),
                    'unit_price' => (string) $item['unit_price'],
                    'discount_percent' => (string) ($item['discount_percent'] ?? '0'),
                    'tax_percent' => (string) ($item['tax_percent'] ?? '0'),
                    'line_subtotal' => $lineCalc['line_subtotal'],
                    'line_discount' => $lineCalc['line_discount'],
                    'line_tax' => $lineCalc['line_tax'],
                    'line_total' => $lineCalc['line_total'],
                    'package_count' => isset($item['package_count']) ? (int) $item['package_count'] : null,
                    'packaging_type' => $item['packaging_type'] ?? null,
                    'net_weight_kg' => (string) ($item['net_weight_kg'] ?? '0'),
                    'gross_weight_kg' => (string) ($item['gross_weight_kg'] ?? '0'),
                    'product_snapshot' => json_encode($item, JSON_THROW_ON_ERROR),
                    'sort_order' => $idx,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            if (! empty($data['inquiry_id'])) {
                DB::table('inquiries')
                    ->where('tenant_id', $tenantId)
                    ->where('id', (string) $data['inquiry_id'])
                    ->update(['status' => 'quoted', 'updated_at' => $now]);
            }

            $this->logActivity($tenantId, 'quotation', $id, 'created', "Quotation {$number} created.", $actorId);
            $this->audit->record(
                action: 'commercial.quotation.created',
                resourceType: 'quotation',
                resourceId: $id,
                after: ['number' => $number, 'total' => $calc['total_amount']],
                tenantId: $tenantId,
                actorUserId: $actorId,
            );

            return $id;
        });
    }

    public function convertQuotationToPi(string $tenantId, string $quotationId, ?string $actorId): string
    {
        return DB::transaction(function () use ($tenantId, $quotationId, $actorId): string {
            $qt = DB::table('quotations')->where('tenant_id', $tenantId)->where('id', $quotationId)->first();
            if ($qt === null) {
                throw new InvalidArgumentException('Quotation not found.');
            }
            if (in_array((string) $qt->status, ['cancelled', 'rejected'], true)) {
                throw new RuntimeException('Cancelled or rejected quotations cannot be converted.');
            }

            $items = DB::table('quotation_items')
                ->where('tenant_id', $tenantId)
                ->where('quotation_id', $quotationId)
                ->orderBy('sort_order')
                ->get();

            $id = (string) Str::uuid7();
            $number = $this->nextDocNumber($tenantId, 'proforma_invoice', 'PI-');
            $now = now('UTC');

            DB::table('proforma_invoices')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'pi_number' => $number,
                'quotation_id' => $quotationId,
                'partner_id' => $qt->partner_id,
                'consignee_id' => $qt->consignee_id,
                'pi_date' => $now->toDateString(),
                'valid_until' => $qt->valid_until,
                'currency_code' => $qt->currency_code,
                'exchange_rate_to_base' => $qt->exchange_rate_to_base,
                'incoterm' => $qt->incoterm,
                'named_place' => $qt->named_place,
                'shipment_mode' => $qt->shipment_mode,
                'payment_terms' => $qt->payment_terms,
                'port_of_loading' => $qt->port_of_loading,
                'port_of_discharge' => $qt->port_of_discharge,
                'final_destination' => $qt->final_destination,
                'country_of_origin' => $qt->country_of_origin,
                'country_of_destination' => $qt->country_of_destination,
                'delivery_schedule' => $qt->delivery_schedule,
                'subtotal' => $qt->subtotal,
                'discount_amount' => $qt->discount_amount,
                'additional_charges' => $qt->additional_charges,
                'tax_amount' => $qt->tax_amount,
                'total_amount' => $qt->total_amount,
                'total_net_weight_kg' => $qt->total_net_weight_kg,
                'total_gross_weight_kg' => $qt->total_gross_weight_kg,
                'status' => 'draft',
                'is_finalized' => false,
                'exporter_snapshot' => $qt->exporter_snapshot,
                'buyer_snapshot' => $qt->buyer_snapshot,
                'bank_snapshot' => json_encode($this->defaultBankSnapshot($tenantId), JSON_THROW_ON_ERROR),
                'customer_notes' => $qt->customer_notes,
                'internal_notes' => $qt->internal_notes,
                'terms_and_conditions' => $qt->terms_and_conditions,
                'created_by' => $actorId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($items as $item) {
                DB::table('proforma_invoice_items')->insert([
                    'id' => (string) Str::uuid7(),
                    'tenant_id' => $tenantId,
                    'proforma_invoice_id' => $id,
                    'product_id' => $item->product_id,
                    'sku' => $item->sku,
                    'description' => $item->description,
                    'hs_code' => $item->hs_code,
                    'quantity' => $item->quantity,
                    'uom_code' => $item->uom_code,
                    'unit_price' => $item->unit_price,
                    'discount_percent' => $item->discount_percent,
                    'tax_percent' => $item->tax_percent,
                    'line_subtotal' => $item->line_subtotal,
                    'line_discount' => $item->line_discount,
                    'line_tax' => $item->line_tax,
                    'line_total' => $item->line_total,
                    'package_count' => $item->package_count,
                    'packaging_type' => $item->packaging_type,
                    'net_weight_kg' => $item->net_weight_kg,
                    'gross_weight_kg' => $item->gross_weight_kg,
                    'product_snapshot' => $item->product_snapshot,
                    'sort_order' => $item->sort_order,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            DB::table('quotations')
                ->where('tenant_id', $tenantId)
                ->where('id', $quotationId)
                ->update(['status' => 'converted', 'updated_at' => $now]);

            $this->logActivity($tenantId, 'proforma_invoice', $id, 'converted_from_quotation', "Converted from {$qt->quotation_number}.", $actorId);
            $this->audit->record(
                action: 'commercial.pi.converted',
                resourceType: 'proforma_invoice',
                resourceId: $id,
                after: ['quotation' => $qt->quotation_number, 'pi_number' => $number],
                tenantId: $tenantId,
                actorUserId: $actorId,
            );

            return $id;
        });
    }

    public function convertPiToExportOrder(string $tenantId, string $piId, ?string $actorId, ?string $buyerPoRef = null): string
    {
        return DB::transaction(function () use ($tenantId, $piId, $actorId, $buyerPoRef): string {
            $pi = DB::table('proforma_invoices')->where('tenant_id', $tenantId)->where('id', $piId)->first();
            if ($pi === null) {
                throw new InvalidArgumentException('Proforma invoice not found.');
            }
            if ((string) $pi->status === 'cancelled') {
                throw new RuntimeException('Cancelled proforma invoices cannot be converted.');
            }

            $items = DB::table('proforma_invoice_items')
                ->where('tenant_id', $tenantId)
                ->where('proforma_invoice_id', $piId)
                ->orderBy('sort_order')
                ->get();

            $id = (string) Str::uuid7();
            $number = $this->nextDocNumber($tenantId, 'export_order', 'EO-');
            $now = now('UTC');

            DB::table('export_orders')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'order_number' => $number,
                'quotation_id' => $pi->quotation_id,
                'proforma_invoice_id' => $piId,
                'partner_id' => $pi->partner_id,
                'consignee_id' => $pi->consignee_id,
                'notify_party_id' => $pi->notify_party_id,
                'order_date' => $now->toDateString(),
                'buyer_po_reference' => $buyerPoRef ?? $pi->buyer_po_reference,
                'currency_code' => $pi->currency_code,
                'exchange_rate_to_base' => $pi->exchange_rate_to_base,
                'incoterm' => $pi->incoterm,
                'named_place' => $pi->named_place,
                'shipment_mode' => $pi->shipment_mode,
                'payment_terms' => $pi->payment_terms,
                'port_of_loading' => $pi->port_of_loading,
                'port_of_discharge' => $pi->port_of_discharge,
                'final_destination' => $pi->final_destination,
                'country_of_origin' => $pi->country_of_origin,
                'country_of_destination' => $pi->country_of_destination,
                'subtotal' => $pi->subtotal,
                'discount_amount' => $pi->discount_amount,
                'additional_charges' => $pi->additional_charges,
                'tax_amount' => $pi->tax_amount,
                'total_amount' => $pi->total_amount,
                'invoiced_amount' => '0.0000',
                'status' => 'confirmed',
                'exporter_snapshot' => $pi->exporter_snapshot,
                'buyer_snapshot' => $pi->buyer_snapshot,
                'consignee_snapshot' => $pi->consignee_snapshot,
                'customer_notes' => $pi->customer_notes,
                'internal_notes' => $pi->internal_notes,
                'terms_and_conditions' => $pi->terms_and_conditions,
                'confirmed_by' => $actorId,
                'confirmed_at' => $now,
                'created_by' => $actorId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($items as $item) {
                DB::table('export_order_items')->insert([
                    'id' => (string) Str::uuid7(),
                    'tenant_id' => $tenantId,
                    'export_order_id' => $id,
                    'product_id' => $item->product_id,
                    'sku' => $item->sku,
                    'description' => $item->description,
                    'hs_code' => $item->hs_code,
                    'quantity' => $item->quantity,
                    'invoiced_quantity' => '0.0000',
                    'uom_code' => $item->uom_code,
                    'unit_price' => $item->unit_price,
                    'discount_percent' => $item->discount_percent,
                    'tax_percent' => $item->tax_percent,
                    'line_subtotal' => $item->line_subtotal,
                    'line_discount' => $item->line_discount,
                    'line_tax' => $item->line_tax,
                    'line_total' => $item->line_total,
                    'package_count' => $item->package_count,
                    'packaging_type' => $item->packaging_type,
                    'net_weight_kg' => $item->net_weight_kg,
                    'gross_weight_kg' => $item->gross_weight_kg,
                    'product_snapshot' => $item->product_snapshot,
                    'sort_order' => $item->sort_order,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            DB::table('proforma_invoices')
                ->where('tenant_id', $tenantId)
                ->where('id', $piId)
                ->update(['status' => 'converted', 'updated_at' => $now]);

            $this->logActivity($tenantId, 'export_order', $id, 'confirmed', "Export order {$number} created from {$pi->pi_number}.", $actorId);
            $this->audit->record(
                action: 'commercial.order.created',
                resourceType: 'export_order',
                resourceId: $id,
                after: ['pi' => $pi->pi_number, 'order_number' => $number],
                tenantId: $tenantId,
                actorUserId: $actorId,
            );

            return $id;
        });
    }

    /**
     * Converts an Export Order into a Commercial/Export Invoice (supports partial invoicing!).
     *
     * @param  array<string, string>|null  $itemQuantities  Map of export_order_item_id => qty to invoice
     */
    public function convertOrderToInvoice(
        string $tenantId,
        string $orderId,
        ?string $actorId,
        string $invoiceType = 'commercial_invoice',
        ?array $itemQuantities = null,
    ): string {
        return DB::transaction(function () use ($tenantId, $orderId, $actorId, $invoiceType, $itemQuantities): string {
            $order = DB::table('export_orders')->where('tenant_id', $tenantId)->where('id', $orderId)->lockForUpdate()->first();
            if ($order === null) {
                throw new InvalidArgumentException('Export order not found.');
            }
            if ((string) $order->status === 'cancelled') {
                throw new RuntimeException('Cancelled orders cannot be invoiced.');
            }

            $orderItems = DB::table('export_order_items')
                ->where('tenant_id', $tenantId)
                ->where('export_order_id', $orderId)
                ->orderBy('sort_order')
                ->lockForUpdate()
                ->get();

            $invoicePayloadItems = [];
            $selectedOrderItems = [];

            foreach ($orderItems as $oi) {
                $remaining = BigDecimal::of((string) $oi->quantity)->minus(BigDecimal::of((string) $oi->invoiced_quantity));
                if ($remaining->isLessThanOrEqualTo(0)) {
                    continue;
                }

                $qtyToInvoice = $itemQuantities !== null && array_key_exists((string) $oi->id, $itemQuantities)
                    ? BigDecimal::of($itemQuantities[(string) $oi->id])
                    : $remaining;

                if ($qtyToInvoice->isLessThanOrEqualTo(0)) {
                    continue;
                }

                if ($qtyToInvoice->isGreaterThan($remaining)) {
                    throw new RuntimeException("Invoice quantity exceeds remaining order quantity for {$oi->description}.");
                }

                $ratio = $qtyToInvoice->dividedBy(BigDecimal::of((string) $oi->quantity), 8, RoundingMode::HalfUp);
                $netWeight = BigDecimal::of((string) $oi->net_weight_kg)->multipliedBy($ratio)->toScale(4, RoundingMode::HalfUp);
                $grossWeight = BigDecimal::of((string) $oi->gross_weight_kg)->multipliedBy($ratio)->toScale(4, RoundingMode::HalfUp);
                $packages = $oi->package_count !== null ? max(1, (int) round((float) $oi->package_count * (float) (string) $ratio)) : null;

                $invoicePayloadItems[] = [
                    'export_order_item_id' => (string) $oi->id,
                    'product_id' => $oi->product_id,
                    'sku' => $oi->sku,
                    'description' => (string) $oi->description,
                    'hs_code' => $oi->hs_code,
                    'quantity' => (string) $qtyToInvoice->toScale(4, RoundingMode::HalfUp),
                    'uom_code' => (string) $oi->uom_code,
                    'unit_price' => (string) $oi->unit_price,
                    'discount_percent' => (string) $oi->discount_percent,
                    'tax_percent' => (string) $oi->tax_percent,
                    'package_count' => $packages,
                    'packaging_type' => $oi->packaging_type,
                    'net_weight_kg' => (string) $netWeight,
                    'gross_weight_kg' => (string) $grossWeight,
                    'product_snapshot' => $oi->product_snapshot,
                ];

                $selectedOrderItems[] = ['item' => $oi, 'qty' => $qtyToInvoice];
            }

            if ($invoicePayloadItems === []) {
                throw new RuntimeException('No remaining uninvoiced quantity available on this export order.');
            }

            $calc = CommercialMath::calculateLines($invoicePayloadItems);
            $id = (string) Str::uuid7();
            $prefix = $invoiceType === 'export_invoice' ? 'EXP-' : ($invoiceType === 'delivery_challan' ? 'DC-' : 'INV-');
            $number = $this->nextDocNumber($tenantId, $invoiceType, $prefix);
            $now = now('UTC');

            DB::table('commercial_invoices')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'invoice_type' => $invoiceType,
                'invoice_number' => $number,
                'export_order_id' => $orderId,
                'partner_id' => $order->partner_id,
                'consignee_id' => $order->consignee_id,
                'notify_party_id' => $order->notify_party_id,
                'invoice_date' => $now->toDateString(),
                'buyer_po_reference' => $order->buyer_po_reference,
                'shipment_reference' => $order->shipment_reference,
                'currency_code' => $order->currency_code,
                'exchange_rate_to_base' => $order->exchange_rate_to_base,
                'incoterm' => $order->incoterm,
                'named_place' => $order->named_place,
                'shipment_mode' => $order->shipment_mode,
                'payment_terms' => $order->payment_terms,
                'port_of_loading' => $order->port_of_loading,
                'port_of_discharge' => $order->port_of_discharge,
                'final_destination' => $order->final_destination,
                'country_of_origin' => $order->country_of_origin,
                'country_of_destination' => $order->country_of_destination,
                'subtotal' => $calc['subtotal'],
                'discount_amount' => $calc['discount_amount'],
                'additional_charges' => $calc['additional_charges'],
                'tax_amount' => $calc['tax_amount'],
                'total_amount' => $calc['total_amount'],
                'total_net_weight_kg' => $calc['total_net_weight_kg'],
                'total_gross_weight_kg' => $calc['total_gross_weight_kg'],
                'total_packages' => $calc['total_packages'],
                'status' => 'draft',
                'is_finalized' => false,
                'exporter_snapshot' => $order->exporter_snapshot,
                'buyer_snapshot' => $order->buyer_snapshot,
                'consignee_snapshot' => $order->consignee_snapshot,
                'notify_party_snapshot' => json_encode($this->partnerSnapshot($tenantId, $order->notify_party_id !== null ? (string) $order->notify_party_id : null), JSON_THROW_ON_ERROR),
                'bank_snapshot' => json_encode($this->defaultBankSnapshot($tenantId), JSON_THROW_ON_ERROR),
                'signatory_snapshot' => json_encode($this->defaultSignatorySnapshot($tenantId), JSON_THROW_ON_ERROR),
                'customer_notes' => $order->customer_notes,
                'internal_notes' => $order->internal_notes,
                'terms_and_conditions' => $order->terms_and_conditions,
                'created_by' => $actorId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($invoicePayloadItems as $idx => $pItem) {
                $lineCalc = $calc['lines'][$idx];
                DB::table('commercial_invoice_items')->insert([
                    'id' => (string) Str::uuid7(),
                    'tenant_id' => $tenantId,
                    'commercial_invoice_id' => $id,
                    'export_order_item_id' => $pItem['export_order_item_id'],
                    'product_id' => $pItem['product_id'],
                    'sku' => $pItem['sku'],
                    'description' => $pItem['description'],
                    'hs_code' => $pItem['hs_code'],
                    'quantity' => $pItem['quantity'],
                    'uom_code' => $pItem['uom_code'],
                    'unit_price' => $pItem['unit_price'],
                    'discount_percent' => $pItem['discount_percent'],
                    'tax_percent' => $pItem['tax_percent'],
                    'line_subtotal' => $lineCalc['line_subtotal'],
                    'line_discount' => $lineCalc['line_discount'],
                    'line_tax' => $lineCalc['line_tax'],
                    'line_total' => $lineCalc['line_total'],
                    'package_count' => $pItem['package_count'],
                    'packaging_type' => $pItem['packaging_type'],
                    'net_weight_kg' => $pItem['net_weight_kg'],
                    'gross_weight_kg' => $pItem['gross_weight_kg'],
                    'product_snapshot' => $pItem['product_snapshot'],
                    'sort_order' => $idx,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            foreach ($selectedOrderItems as $sel) {
                $newInvoiced = BigDecimal::of((string) $sel['item']->invoiced_quantity)->plus($sel['qty'])->toScale(4, RoundingMode::HalfUp);
                DB::table('export_order_items')
                    ->where('tenant_id', $tenantId)
                    ->where('id', $sel['item']->id)
                    ->update(['invoiced_quantity' => (string) $newInvoiced, 'updated_at' => $now]);
            }

            $allItemsAfter = DB::table('export_order_items')->where('tenant_id', $tenantId)->where('export_order_id', $orderId)->get();
            $fullyInvoiced = true;
            foreach ($allItemsAfter as $row) {
                if (BigDecimal::of((string) $row->invoiced_quantity)->isLessThan(BigDecimal::of((string) $row->quantity))) {
                    $fullyInvoiced = false;
                    break;
                }
            }

            $newOrderInvoicedAmt = BigDecimal::of((string) $order->invoiced_amount)->plus(BigDecimal::of($calc['total_amount']))->toScale(4, RoundingMode::HalfUp);
            DB::table('export_orders')
                ->where('tenant_id', $tenantId)
                ->where('id', $orderId)
                ->update([
                    'invoiced_amount' => (string) $newOrderInvoicedAmt,
                    'status' => $fullyInvoiced ? 'invoiced' : 'partially_invoiced',
                    'updated_at' => $now,
                ]);

            $this->logActivity($tenantId, 'commercial_invoice', $id, 'created_from_order', "Invoice {$number} created from {$order->order_number}.", $actorId);
            $this->audit->record(
                action: 'commercial.invoice.created',
                resourceType: 'commercial_invoice',
                resourceId: $id,
                after: ['invoice_number' => $number, 'order_number' => $order->order_number, 'total' => $calc['total_amount']],
                tenantId: $tenantId,
                actorUserId: $actorId,
            );

            return $id;
        });
    }

    public function generatePackingListFromInvoice(string $tenantId, string $invoiceId, ?string $actorId): string
    {
        return DB::transaction(function () use ($tenantId, $invoiceId, $actorId): string {
            $inv = DB::table('commercial_invoices')->where('tenant_id', $tenantId)->where('id', $invoiceId)->first();
            if ($inv === null) {
                throw new InvalidArgumentException('Commercial invoice not found.');
            }

            $items = DB::table('commercial_invoice_items')
                ->where('tenant_id', $tenantId)
                ->where('commercial_invoice_id', $invoiceId)
                ->orderBy('sort_order')
                ->get();

            $id = (string) Str::uuid7();
            $number = $this->nextDocNumber($tenantId, 'packing_list', 'PL-');
            $now = now('UTC');
            $totalPackages = 0;
            $runningStart = 1;

            DB::table('packing_lists')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'packing_list_number' => $number,
                'commercial_invoice_id' => $invoiceId,
                'export_order_id' => $inv->export_order_id,
                'partner_id' => $inv->partner_id,
                'consignee_id' => $inv->consignee_id,
                'packing_date' => $now->toDateString(),
                'buyer_po_reference' => $inv->buyer_po_reference,
                'shipment_reference' => $inv->shipment_reference,
                'shipping_marks' => $inv->shipping_marks,
                'port_of_loading' => $inv->port_of_loading,
                'port_of_discharge' => $inv->port_of_discharge,
                'final_destination' => $inv->final_destination,
                'total_packages' => (int) $inv->total_packages,
                'total_net_weight_kg' => $inv->total_net_weight_kg,
                'total_gross_weight_kg' => $inv->total_gross_weight_kg,
                'total_cbm' => '0.0000',
                'status' => 'draft',
                'is_finalized' => false,
                'exporter_snapshot' => $inv->exporter_snapshot,
                'buyer_snapshot' => $inv->buyer_snapshot,
                'consignee_snapshot' => $inv->consignee_snapshot,
                'created_by' => $actorId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($items as $idx => $item) {
                $pkgCount = max(1, (int) ($item->package_count ?? 1));
                $pkgEnd = $runningStart + $pkgCount - 1;
                $totalPackages += $pkgCount;

                DB::table('packing_list_items')->insert([
                    'id' => (string) Str::uuid7(),
                    'tenant_id' => $tenantId,
                    'packing_list_id' => $id,
                    'product_id' => $item->product_id,
                    'package_range' => $pkgCount === 1 ? "Pkg {$runningStart}" : "Pkg {$runningStart}-{$pkgEnd}",
                    'description' => $item->description,
                    'hs_code' => $item->hs_code,
                    'package_count' => $pkgCount,
                    'packaging_type' => $item->packaging_type,
                    'quantity' => $item->quantity,
                    'uom_code' => $item->uom_code,
                    'net_weight_kg' => $item->net_weight_kg,
                    'gross_weight_kg' => $item->gross_weight_kg,
                    'cbm' => '0.0000',
                    'product_snapshot' => $item->product_snapshot,
                    'sort_order' => $idx,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $runningStart = $pkgEnd + 1;
            }

            DB::table('packing_lists')
                ->where('tenant_id', $tenantId)
                ->where('id', $id)
                ->update(['total_packages' => $totalPackages]);

            $this->logActivity($tenantId, 'packing_list', $id, 'created_from_invoice', "Packing list {$number} generated from {$inv->invoice_number}.", $actorId);

            return $id;
        });
    }

    public function finalizeInvoice(string $tenantId, string $invoiceId, ?string $actorId): void
    {
        DB::transaction(function () use ($tenantId, $invoiceId, $actorId): void {
            $inv = DB::table('commercial_invoices')->where('tenant_id', $tenantId)->where('id', $invoiceId)->lockForUpdate()->first();
            if ($inv === null) {
                throw new InvalidArgumentException('Commercial invoice not found.');
            }
            if ((bool) $inv->is_finalized) {
                throw new RuntimeException('Invoice is already finalized and immutable.');
            }

            DB::table('commercial_invoices')
                ->where('tenant_id', $tenantId)
                ->where('id', $invoiceId)
                ->update([
                    'status' => 'finalized',
                    'is_finalized' => true,
                    'finalized_at' => now('UTC'),
                    'approved_by' => $actorId,
                    'updated_at' => now('UTC'),
                ]);

            $this->logActivity($tenantId, 'commercial_invoice', $invoiceId, 'finalized', "Invoice {$inv->invoice_number} finalized and locked.", $actorId);
            $this->audit->record(
                action: 'commercial.invoice.finalized',
                resourceType: 'commercial_invoice',
                resourceId: $invoiceId,
                before: ['status' => $inv->status],
                after: ['status' => 'finalized', 'is_finalized' => true],
                tenantId: $tenantId,
                actorUserId: $actorId,
            );
        });
    }

    public function finalizePackingList(string $tenantId, string $packingListId, ?string $actorId): void
    {
        DB::transaction(function () use ($tenantId, $packingListId, $actorId): void {
            $pl = DB::table('packing_lists')->where('tenant_id', $tenantId)->where('id', $packingListId)->lockForUpdate()->first();
            if ($pl === null) {
                throw new InvalidArgumentException('Packing list not found.');
            }
            if ((bool) $pl->is_finalized) {
                throw new RuntimeException('Packing list is already finalized and immutable.');
            }

            DB::table('packing_lists')
                ->where('tenant_id', $tenantId)
                ->where('id', $packingListId)
                ->update([
                    'status' => 'finalized',
                    'is_finalized' => true,
                    'finalized_at' => now('UTC'),
                    'updated_at' => now('UTC'),
                ]);

            $this->logActivity($tenantId, 'packing_list', $packingListId, 'finalized', "Packing list {$pl->packing_list_number} finalized and locked.", $actorId);
            $this->audit->record(
                action: 'commercial.packing_list.finalized',
                resourceType: 'packing_list',
                resourceId: $packingListId,
                after: ['status' => 'finalized'],
                tenantId: $tenantId,
                actorUserId: $actorId,
            );
        });
    }

    public function createSalesContractFromPi(string $tenantId, string $piId, ?string $actorId): string
    {
        return DB::transaction(function () use ($tenantId, $piId, $actorId): string {
            $pi = DB::table('proforma_invoices')->where('tenant_id', $tenantId)->where('id', $piId)->first();
            if ($pi === null) {
                throw new InvalidArgumentException('Proforma invoice not found.');
            }

            $items = DB::table('proforma_invoice_items')->where('tenant_id', $tenantId)->where('proforma_invoice_id', $piId)->orderBy('sort_order')->get();
            $id = (string) Str::uuid7();
            $number = $this->nextDocNumber($tenantId, 'sales_contract', 'SC-');
            $now = now('UTC');

            DB::table('sales_contracts')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'contract_number' => $number,
                'proforma_invoice_id' => $piId,
                'quotation_id' => $pi->quotation_id,
                'partner_id' => $pi->partner_id,
                'contract_date' => $now->toDateString(),
                'buyer_po_reference' => $pi->buyer_po_reference,
                'currency_code' => $pi->currency_code,
                'incoterm' => $pi->incoterm,
                'named_place' => $pi->named_place,
                'shipment_mode' => $pi->shipment_mode,
                'payment_terms' => $pi->payment_terms,
                'port_of_loading' => $pi->port_of_loading,
                'port_of_discharge' => $pi->port_of_discharge,
                'final_destination' => $pi->final_destination,
                'country_of_origin' => $pi->country_of_origin,
                'subtotal' => $pi->subtotal,
                'discount_amount' => $pi->discount_amount,
                'additional_charges' => $pi->additional_charges,
                'tax_amount' => $pi->tax_amount,
                'total_amount' => $pi->total_amount,
                'status' => 'draft',
                'is_finalized' => false,
                'exporter_snapshot' => $pi->exporter_snapshot,
                'buyer_snapshot' => $pi->buyer_snapshot,
                'terms_and_conditions' => $pi->terms_and_conditions,
                'created_by' => $actorId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($items as $item) {
                DB::table('sales_contract_items')->insert([
                    'id' => (string) Str::uuid7(),
                    'tenant_id' => $tenantId,
                    'sales_contract_id' => $id,
                    'product_id' => $item->product_id,
                    'sku' => $item->sku,
                    'description' => $item->description,
                    'hs_code' => $item->hs_code,
                    'quantity' => $item->quantity,
                    'uom_code' => $item->uom_code,
                    'unit_price' => $item->unit_price,
                    'line_total' => $item->line_total,
                    'product_snapshot' => $item->product_snapshot,
                    'sort_order' => $item->sort_order,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $this->logActivity($tenantId, 'sales_contract', $id, 'created', "Sales contract {$number} generated from {$pi->pi_number}.", $actorId);

            return $id;
        });
    }
}
