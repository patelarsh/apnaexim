<?php

declare(strict_types=1);

namespace App\Modules\Commercial\Support;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Exact decimal line-item and document totals helper using Brick\Math.
 */
final class CommercialMath
{
    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array{
     *   lines: array<int, array{line_subtotal: string, line_discount: string, line_tax: string, line_total: string}>,
     *   subtotal: string,
     *   discount_amount: string,
     *   tax_amount: string,
     *   additional_charges: string,
     *   total_amount: string,
     *   total_net_weight_kg: string,
     *   total_gross_weight_kg: string,
     *   total_packages: int
     * }
     */
    public static function calculateLines(array $items, string $documentDiscount = '0', string $additionalCharges = '0'): array
    {
        $subtotal = BigDecimal::zero();
        $lineDiscountTotal = BigDecimal::zero();
        $taxTotal = BigDecimal::zero();
        $netWeightTotal = BigDecimal::zero();
        $grossWeightTotal = BigDecimal::zero();
        $packagesTotal = 0;
        $computedLines = [];

        foreach ($items as $item) {
            $qty = BigDecimal::of((string) ($item['quantity'] ?? '0'));
            $price = BigDecimal::of((string) ($item['unit_price'] ?? '0'));
            $discPct = BigDecimal::of((string) ($item['discount_percent'] ?? '0'));
            $taxPct = BigDecimal::of((string) ($item['tax_percent'] ?? '0'));

            $lineSubtotal = $qty->multipliedBy($price)->toScale(4, RoundingMode::HalfUp);
            $lineDiscount = $lineSubtotal->multipliedBy($discPct)->dividedBy(100, 4, RoundingMode::HalfUp);
            $taxable = $lineSubtotal->minus($lineDiscount);
            $lineTax = $taxable->multipliedBy($taxPct)->dividedBy(100, 4, RoundingMode::HalfUp);
            $lineTotal = $taxable->plus($lineTax)->toScale(4, RoundingMode::HalfUp);

            $subtotal = $subtotal->plus($lineSubtotal);
            $lineDiscountTotal = $lineDiscountTotal->plus($lineDiscount);
            $taxTotal = $taxTotal->plus($lineTax);

            $netWeightTotal = $netWeightTotal->plus(BigDecimal::of((string) ($item['net_weight_kg'] ?? '0')));
            $grossWeightTotal = $grossWeightTotal->plus(BigDecimal::of((string) ($item['gross_weight_kg'] ?? '0')));
            $packagesTotal += (int) ($item['package_count'] ?? 0);

            $computedLines[] = [
                'line_subtotal' => (string) $lineSubtotal,
                'line_discount' => (string) $lineDiscount,
                'line_tax' => (string) $lineTax,
                'line_total' => (string) $lineTotal,
            ];
        }

        $docDisc = BigDecimal::of($documentDiscount !== '' ? $documentDiscount : '0')->toScale(4, RoundingMode::HalfUp);
        $addChg = BigDecimal::of($additionalCharges !== '' ? $additionalCharges : '0')->toScale(4, RoundingMode::HalfUp);

        $totalDiscount = $lineDiscountTotal->plus($docDisc)->toScale(4, RoundingMode::HalfUp);
        $grandTotal = $subtotal->minus($totalDiscount)->plus($taxTotal)->plus($addChg)->toScale(4, RoundingMode::HalfUp);

        if ($grandTotal->isNegative()) {
            $grandTotal = BigDecimal::of('0.0000');
        }

        return [
            'lines' => $computedLines,
            'subtotal' => (string) $subtotal->toScale(4, RoundingMode::HalfUp),
            'discount_amount' => (string) $totalDiscount,
            'tax_amount' => (string) $taxTotal->toScale(4, RoundingMode::HalfUp),
            'additional_charges' => (string) $addChg,
            'total_amount' => (string) $grandTotal,
            'total_net_weight_kg' => (string) $netWeightTotal->toScale(4, RoundingMode::HalfUp),
            'total_gross_weight_kg' => (string) $grossWeightTotal->toScale(4, RoundingMode::HalfUp),
            'total_packages' => $packagesTotal,
        ];
    }

    /**
     * Converts a decimal monetary amount into English words for trade documents.
     */
    public static function amountInWords(string $amount, string $currencyCode = 'USD'): string
    {
        $scaled = BigDecimal::of($amount)->toScale(2, RoundingMode::HalfUp);
        $negative = $scaled->isNegative();
        $abs = $scaled->abs();
        $parts = explode('.', (string) $abs);
        $whole = (int) $parts[0];
        $cents = (int) ($parts[1] ?? 0);

        $unitNames = [
            'USD' => ['US Dollar', 'US Dollars', 'Cent', 'Cents'],
            'EUR' => ['Euro', 'Euros', 'Cent', 'Cents'],
            'GBP' => ['Pound Sterling', 'Pounds Sterling', 'Penny', 'Pence'],
            'INR' => ['Indian Rupee', 'Indian Rupees', 'Paisa', 'Paise'],
            'AED' => ['UAE Dirham', 'UAE Dirhams', 'Fils', 'Fils'],
        ];

        $meta = $unitNames[strtoupper($currencyCode)] ?? [strtoupper($currencyCode), strtoupper($currencyCode), 'Subunit', 'Subunits'];
        $words = self::numberToWords($whole).' '.($whole === 1 ? $meta[0] : $meta[1]);

        if ($cents > 0) {
            $words .= ' and '.self::numberToWords($cents).' '.($cents === 1 ? $meta[2] : $meta[3]);
        }

        return ($negative ? 'Minus ' : '').$words.' Only';
    }

    private static function numberToWords(int $number): string
    {
        if ($number === 0) {
            return 'Zero';
        }

        $ones = [
            '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
            'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen',
        ];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
        $scales = ['', 'Thousand', 'Million', 'Billion', 'Trillion'];

        $chunks = [];
        $scaleIdx = 0;

        while ($number > 0) {
            $chunk = $number % 1000;
            if ($chunk > 0) {
                $chunkWords = self::chunkToWords($chunk, $ones, $tens);
                $label = $scales[$scaleIdx] ?? '';
                $chunks[] = trim($chunkWords.' '.$label);
            }
            $number = intdiv($number, 1000);
            $scaleIdx++;
        }

        return implode(' ', array_reverse($chunks));
    }

    /**
     * @param  array<int, string>  $ones
     * @param  array<int, string>  $tens
     */
    private static function chunkToWords(int $chunk, array $ones, array $tens): string
    {
        $parts = [];
        if ($chunk >= 100) {
            $parts[] = $ones[intdiv($chunk, 100)].' Hundred';
            $chunk %= 100;
        }
        if ($chunk >= 20) {
            $parts[] = $tens[intdiv($chunk, 10)];
            $chunk %= 10;
        }
        if ($chunk > 0) {
            $parts[] = $ones[$chunk];
        }

        return implode(' ', $parts);
    }
}
