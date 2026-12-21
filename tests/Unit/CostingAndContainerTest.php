<?php

declare(strict_types=1);

use App\Modules\Costing\Services\ExportCostingCalculator;
use App\Modules\Logistics\Services\ContainerCalculator;
use Illuminate\Validation\ValidationException;

it('rejects sea-only Incoterms 2020 on air freight and computes exact decimal margin pricing', function (): void {
    $calc = new ExportCostingCalculator;

    expect(fn () => $calc->calculate(
        incoterm: 'FOB',
        transportMode: 'AIR',
        items: [['bucket' => 'procurement', 'amount_base' => '100000']],
        fxRate: '84.00',
        fxBufferPercent: '0',
        contingencyPercent: '0',
        marginPercent: '10',
        pricingMode: 'margin',
        quantityKg: '1000',
        cartonsCount: '40',
        unitsCount: '40',
    ))->toThrow(ValidationException::class);

    // FOB excludes freight & insurance (buyer responsibility); procurement+inland=100,000; 2% contingency=102,000; 20% gross margin => 102000 / 0.8 = 127500.0000
    $res = $calc->calculate(
        incoterm: 'FOB',
        transportMode: 'SEA',
        items: [
            ['bucket' => 'procurement', 'amount_base' => '90000'],
            ['bucket' => 'inland_transport', 'amount_base' => '10000'],
            ['bucket' => 'freight', 'amount_base' => '50000'], // Excluded under FOB
        ],
        fxRate: '85.000000',
        fxBufferPercent: '0',
        contingencyPercent: '2',
        marginPercent: '20',
        pricingMode: 'margin',
        quantityKg: '1000',
        cartonsCount: '40',
        unitsCount: '40',
    );

    expect($res['seller_subtotal_base'])->toBe('100000.0000')
        ->and($res['buyer_excluded_base'])->toBe('50000.0000')
        ->and($res['break_even_base'])->toBe('102000.0000')
        ->and($res['selling_price_base'])->toBe('127500.0000')
        ->and($res['selling_price_quote'])->toBe('1500.0000')
        ->and($res['per_kg_quote'])->toBe('1.5000');
});

it('warns accurately when container volume or payload is exceeded', function (): void {
    $calc = new ContainerCalculator;
    $over = $calc->estimate('20GP', 1200, '25', '0.25', '60', '40', '18', 40);

    expect($over['total_gross_kg'])->toBe('30300.0000')
        ->and($over['total_cbm'])->toBe('51.8400')
        ->and($over['warnings'])->toHaveCount(2);
});
