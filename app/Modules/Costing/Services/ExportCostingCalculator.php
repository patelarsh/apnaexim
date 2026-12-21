<?php

declare(strict_types=1);

namespace App\Modules\Costing\Services;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Validation\ValidationException;

/**
 * Authoritative decimal export costing engine supporting all 11 ICC Incoterms 2020.
 * Never uses IEEE 754 floating-point math for financial totals, margins, or FX conversions.
 */
final class ExportCostingCalculator
{
    /** @var list<string> */
    public const SEA_ONLY_INCOTERMS = ['FAS', 'FOB', 'CFR', 'CIF'];

    /** @var array<string, list<string>> */
    public const SELLER_BUCKETS = [
        'EXW' => ['procurement', 'processing', 'sorting', 'packaging', 'labeling'],
        'FCA' => ['procurement', 'processing', 'sorting', 'packaging', 'labeling', 'palletization', 'inland_transport', 'loading', 'customs_clearance', 'documentation'],
        'FAS' => ['procurement', 'processing', 'sorting', 'packaging', 'labeling', 'palletization', 'inland_transport', 'customs_clearance', 'documentation'],
        'FOB' => ['procurement', 'processing', 'sorting', 'packaging', 'labeling', 'palletization', 'inland_transport', 'loading', 'customs_clearance', 'documentation', 'port_handling', 'inspection', 'certification'],
        'CFR' => ['procurement', 'processing', 'sorting', 'packaging', 'labeling', 'palletization', 'inland_transport', 'loading', 'customs_clearance', 'documentation', 'port_handling', 'inspection', 'certification', 'freight'],
        'CPT' => ['procurement', 'processing', 'sorting', 'packaging', 'labeling', 'palletization', 'inland_transport', 'loading', 'customs_clearance', 'documentation', 'port_handling', 'inspection', 'certification', 'freight'],
        'CIF' => ['procurement', 'processing', 'sorting', 'packaging', 'labeling', 'palletization', 'inland_transport', 'loading', 'customs_clearance', 'documentation', 'port_handling', 'inspection', 'certification', 'freight', 'insurance'],
        'CIP' => ['procurement', 'processing', 'sorting', 'packaging', 'labeling', 'palletization', 'inland_transport', 'loading', 'customs_clearance', 'documentation', 'port_handling', 'inspection', 'certification', 'freight', 'insurance'],
        'DAP' => ['procurement', 'processing', 'sorting', 'packaging', 'labeling', 'palletization', 'inland_transport', 'loading', 'customs_clearance', 'documentation', 'port_handling', 'inspection', 'certification', 'freight', 'insurance', 'destination_charges'],
        'DPU' => ['procurement', 'processing', 'sorting', 'packaging', 'labeling', 'palletization', 'inland_transport', 'loading', 'customs_clearance', 'documentation', 'port_handling', 'inspection', 'certification', 'freight', 'insurance', 'destination_charges', 'unloading'],
        'DDP' => ['procurement', 'processing', 'sorting', 'packaging', 'labeling', 'palletization', 'inland_transport', 'loading', 'customs_clearance', 'documentation', 'port_handling', 'inspection', 'certification', 'freight', 'insurance', 'destination_charges', 'unloading', 'import_duty'],
    ];

    /**
     * Always-seller overhead buckets regardless of Incoterm (if included in costing).
     *
     * @var list<string>
     */
    private const OVERHEAD_BUCKETS = ['bank_charges', 'commission', 'financing', 'misc'];

    /**
     * @param  list<array{bucket: string, amount_base: string}>  $items
     * @return array<string, mixed>
     */
    public function calculate(
        string $incoterm,
        string $transportMode,
        array $items,
        string $fxRate,
        string $fxBufferPercent,
        string $contingencyPercent,
        string $marginPercent,
        string $pricingMode,
        string $quantityKg,
        string $cartonsCount,
        string $unitsCount,
    ): array {
        $term = strtoupper(trim($incoterm));
        $mode = strtoupper(trim($transportMode));

        if (! isset(self::SELLER_BUCKETS[$term])) {
            throw ValidationException::withMessages(['incoterm_code' => ["Unsupported Incoterm 2020: {$term}."]]);
        }

        if (in_array($term, self::SEA_ONLY_INCOTERMS, true) && ! in_array($mode, ['SEA', 'INLAND_WATERWAY'], true)) {
            throw ValidationException::withMessages([
                'incoterm_code' => ["Incoterm {$term} is valid only for sea and inland waterway transport (selected: {$mode})."],
            ]);
        }

        $allowedSeller = array_merge(self::SELLER_BUCKETS[$term], self::OVERHEAD_BUCKETS);
        $sellerSubtotal = BigDecimal::zero();
        $buyerSubtotal = BigDecimal::zero();

        foreach ($items as $item) {
            $amt = BigDecimal::of($item['amount_base']);
            if (in_array(strtolower($item['bucket']), $allowedSeller, true)) {
                $sellerSubtotal = $sellerSubtotal->plus($amt);
            } else {
                $buyerSubtotal = $buyerSubtotal->plus($amt);
            }
        }

        $contingencyRate = BigDecimal::of($contingencyPercent)->dividedBy('100', 8, RoundingMode::HalfUp);
        $contingencyAmt = $sellerSubtotal->multipliedBy($contingencyRate)->toScale(4, RoundingMode::HalfUp);
        $breakEvenBase = $sellerSubtotal->plus($contingencyAmt)->toScale(4, RoundingMode::HalfUp);

        $pct = BigDecimal::of($marginPercent);
        if ($pricingMode === 'margin') {
            if ($pct->isGreaterThanOrEqualTo('100')) {
                throw ValidationException::withMessages(['margin_percent' => ['Gross margin percentage must be less than 100%.']]);
            }
            $denom = BigDecimal::one()->minus($pct->dividedBy('100', 8, RoundingMode::HalfUp));
            $sellingBase = $breakEvenBase->dividedBy($denom, 4, RoundingMode::HalfUp);
        } else {
            // Markup mode: selling = cost * (1 + markup/100)
            $factor = BigDecimal::one()->plus($pct->dividedBy('100', 8, RoundingMode::HalfUp));
            $sellingBase = $breakEvenBase->multipliedBy($factor)->toScale(4, RoundingMode::HalfUp);
        }

        $profitBase = $sellingBase->minus($breakEvenBase)->toScale(4, RoundingMode::HalfUp);

        // Apply currency fluctuation buffer defensively (reduces effective base->quote FX rate or increases quote).
        $rawFx = BigDecimal::of($fxRate);
        if ($rawFx->isLessThanOrEqualTo('0')) {
            throw ValidationException::withMessages(['fx_rate_snapshot' => ['Exchange rate must be greater than zero.']]);
        }
        $bufferFactor = BigDecimal::one()->plus(BigDecimal::of($fxBufferPercent)->dividedBy('100', 8, RoundingMode::HalfUp));
        $sellingQuote = $sellingBase->dividedBy($rawFx, 6, RoundingMode::HalfUp)->multipliedBy($bufferFactor)->toScale(4, RoundingMode::HalfUp);
        $breakEvenQuote = $breakEvenBase->dividedBy($rawFx, 4, RoundingMode::HalfUp);

        $qtyKg = BigDecimal::of($quantityKg);
        $qtyMt = $qtyKg->isGreaterThan('0') ? $qtyKg->dividedBy('1000', 6, RoundingMode::HalfUp) : BigDecimal::zero();
        $cartons = BigDecimal::of($cartonsCount);
        $units = BigDecimal::of($unitsCount);

        return [
            'incoterm_code' => $term,
            'transport_mode' => $mode,
            'pricing_mode' => $pricingMode,
            'seller_subtotal_base' => $sellerSubtotal->toScale(4, RoundingMode::HalfUp)->__toString(),
            'buyer_excluded_base' => $buyerSubtotal->toScale(4, RoundingMode::HalfUp)->__toString(),
            'contingency_base' => $contingencyAmt->__toString(),
            'break_even_base' => $breakEvenBase->__toString(),
            'profit_base' => $profitBase->__toString(),
            'selling_price_base' => $sellingBase->__toString(),
            'break_even_quote' => $breakEvenQuote->__toString(),
            'selling_price_quote' => $sellingQuote->__toString(),
            'per_kg_quote' => $qtyKg->isGreaterThan('0') ? $sellingQuote->dividedBy($qtyKg, 4, RoundingMode::HalfUp)->__toString() : '0.0000',
            'per_mt_quote' => $qtyMt->isGreaterThan('0') ? $sellingQuote->dividedBy($qtyMt, 4, RoundingMode::HalfUp)->__toString() : '0.0000',
            'per_carton_quote' => $cartons->isGreaterThan('0') ? $sellingQuote->dividedBy($cartons, 4, RoundingMode::HalfUp)->__toString() : '0.0000',
            'per_unit_quote' => $units->isGreaterThan('0') ? $sellingQuote->dividedBy($units, 4, RoundingMode::HalfUp)->__toString() : '0.0000',
            'disclaimer' => 'Estimated calculation using supplied cost inputs and FX snapshot. Verify duties, taxes, and carrier freight rates before binding quotes.',
        ];
    }
}
