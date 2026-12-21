<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Services;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Packaging, CBM, pallet, and nominal container utilization estimator.
 * Never claims certified physical safe loading instructions.
 */
final class ContainerCalculator
{
    /** @var array<string, array{usable_cbm: string, max_payload_kg: string}> */
    public const CONTAINERS = [
        '20GP' => ['usable_cbm' => '28.0000', 'max_payload_kg' => '28200.0000'],
        '40GP' => ['usable_cbm' => '58.0000', 'max_payload_kg' => '26700.0000'],
        '40HC' => ['usable_cbm' => '68.0000', 'max_payload_kg' => '26500.0000'],
        '20RF' => ['usable_cbm' => '25.0000', 'max_payload_kg' => '27400.0000'],
    ];

    /**
     * @return array<string, mixed>
     */
    public function estimate(
        string $containerType,
        int $cartonCount,
        string $netPerCartonKg,
        string $tarePerCartonKg,
        string $lengthCm,
        string $widthCm,
        string $heightCm,
        int $cartonsPerPallet = 0,
    ): array {
        $type = strtoupper($containerType);
        $spec = self::CONTAINERS[$type] ?? self::CONTAINERS['20GP'];

        $qty = BigDecimal::of($cartonCount);
        $netOne = BigDecimal::of($netPerCartonKg);
        $tareOne = BigDecimal::of($tarePerCartonKg);
        $grossOne = $netOne->plus($tareOne);

        $totalNetKg = $netOne->multipliedBy($qty)->toScale(4, RoundingMode::HalfUp);
        $totalTareKg = $tareOne->multipliedBy($qty)->toScale(4, RoundingMode::HalfUp);
        $totalGrossKg = $grossOne->multipliedBy($qty)->toScale(4, RoundingMode::HalfUp);

        $cbmOne = BigDecimal::of($lengthCm)
            ->multipliedBy($widthCm)
            ->multipliedBy($heightCm)
            ->dividedBy('1000000', 6, RoundingMode::HalfUp);
        $totalCbm = $cbmOne->multipliedBy($qty)->toScale(4, RoundingMode::HalfUp);

        $usableCbm = BigDecimal::of($spec['usable_cbm']);
        $maxPayload = BigDecimal::of($spec['max_payload_kg']);

        $volumeUtilPct = $totalCbm->dividedBy($usableCbm, 6, RoundingMode::HalfUp)->multipliedBy('100')->toScale(2, RoundingMode::HalfUp);
        $weightUtilPct = $totalGrossKg->dividedBy($maxPayload, 6, RoundingMode::HalfUp)->multipliedBy('100')->toScale(2, RoundingMode::HalfUp);

        $warnings = [];
        if ($totalCbm->isGreaterThan($usableCbm)) {
            $warnings[] = "Estimated volume ({$totalCbm} CBM) exceeds nominal usable {$type} capacity ({$usableCbm} CBM).";
        }
        if ($totalGrossKg->isGreaterThan($maxPayload)) {
            $warnings[] = "Estimated gross weight ({$totalGrossKg} kg) exceeds nominal {$type} payload ({$maxPayload} kg).";
        }

        $modeHint = $volumeUtilPct->isLessThan('45') && $weightUtilPct->isLessThan('45') ? 'LCL may be economical' : 'FCL recommended';
        $pallets = $cartonsPerPallet > 0 ? (int) ceil($cartonCount / $cartonsPerPallet) : 0;

        return [
            'container_type' => $type,
            'carton_count' => $cartonCount,
            'cbm_per_carton' => $cbmOne->__toString(),
            'total_cbm' => $totalCbm->__toString(),
            'total_net_kg' => $totalNetKg->__toString(),
            'total_tare_kg' => $totalTareKg->__toString(),
            'total_gross_kg' => $totalGrossKg->__toString(),
            'estimated_pallets' => $pallets,
            'volume_utilization_pct' => $volumeUtilPct->__toString(),
            'weight_utilization_pct' => $weightUtilPct->__toString(),
            'recommendation' => $modeHint,
            'warnings' => $warnings,
            'disclaimer' => 'Nominal volume/weight estimate only. Not a certified safe container loading plan; confirm stacking, dunnage, and carrier payload limits.',
        ];
    }
}
