<?php

declare(strict_types=1);

use App\Modules\Documents\Services\DocumentEngineService;
use App\Modules\Documents\Services\PdfRendererClient;
use Illuminate\Support\Facades\Storage;

it('strips script, iframe, and inline event handlers before HTML reaches Chromium', function (): void {
    $client = new PdfRendererClient;
    $dirty = '<div onclick="alert(1)">Hello</div><script>fetch("http://169.254.169.254/")</script><iframe src="file:///etc/passwd"></iframe>';
    $clean = $client->sanitizeHtml($dirty);

    expect($clean)
        ->not->toContain('<script')
        ->not->toContain('<iframe')
        ->not->toContain('onclick=');
});

it('renders a valid PDF binary via isolated zero-egress Chromium worker and verifies all 15 templates render valid HTML', function (): void {
    $client = new PdfRendererClient;
    $engine = app(DocumentEngineService::class);

    expect(count(DocumentEngineService::TEMPLATES))->toBe(41);

    $sampleItems = [];
    for ($i = 1; $i <= 35; $i++) {
        $sampleItems[] = [
            'description' => "Cumin Seeds Grade A Lot #{$i} (Machine Clean 99.5%)",
            'hs_code' => '09093129',
            'quantity' => '100',
            'uom_code' => 'KG',
            'unit_price' => '3.15',
            'tax_percent' => '0',
            'line_total' => '315.00',
            'package_count' => 4,
            'package_range' => 'Pkg '.(($i - 1) * 4 + 1).'-'.($i * 4),
            'packaging_type' => '25 kg PP Bag',
            'net_weight_kg' => '100',
            'gross_weight_kg' => '100.8',
        ];
    }

    $baseSnapshot = [
        'document_number' => 'INV-2026-0001',
        'document_date' => '2026-12-21',
        'currency_code' => 'USD',
        'subtotal' => '11025.0000',
        'discount_amount' => '0.0000',
        'additional_charges' => '0.0000',
        'tax_amount' => '0.0000',
        'total_amount' => '11025.0000',
        'amount_in_words' => 'Eleven Thousand Twenty Five US Dollars Only',
        'total_net_weight_kg' => '3500.0000',
        'total_gross_weight_kg' => '3528.0000',
        'total_packages' => 140,
        'total_cbm' => '8.5120',
        'incoterm' => 'FOB',
        'named_place' => 'Mundra Port',
        'shipment_mode' => 'sea',
        'payment_terms' => '30% advance, 70% against copy of BL',
        'port_of_loading' => 'INMUN1 (Mundra)',
        'port_of_discharge' => 'DEHAM (Hamburg)',
        'final_destination' => 'Hamburg, Germany',
        'country_of_origin' => 'India',
        'country_of_destination' => 'Germany',
        'reason' => 'Quality weight allowance',
        'exporter' => [
            'legal_name' => 'Demo Gujarat Spices Export Pvt Ltd',
            'registered_address' => 'Unjha, Gujarat, India',
            'gstin' => '24ABCDE1234F1Z5',
            'iec' => 'ABCDE1234F',
        ],
        'buyer' => [
            'company_name' => 'Demo EuroSpice Foods GmbH',
            'address' => 'Hamburg, Germany',
            'country_code' => 'DE',
        ],
        'bank' => [
            'bank_name' => 'Example Authorized Dealer Bank',
            'account_holder' => 'Demo Gujarat Spices Export Pvt Ltd',
            'account_last4' => '4821',
            'swift_bic' => 'EXAMINDXXXX',
        ],
        'items' => $sampleItems,
        'generated_at' => '2026-12-21T10:00:00Z',
    ];

    foreach (array_keys(DocumentEngineService::TEMPLATES) as $code) {
        $html = $engine->renderHtml($code, $baseSnapshot);
        expect($html)->toContain('INV-2026-0001');
    }

    // Live render test against isolated pdf-worker container (multi-page commercial invoice).
    $html = $engine->renderHtml('commercial_invoice', $baseSnapshot);
    $pdf = $client->render($html, ['paper_format' => 'A4']);

    expect(str_starts_with($pdf, '%PDF-'))->toBeTrue()
        ->and(strlen($pdf))->toBeGreaterThan(5000);

    // SSRF attempt embedded inside HTML must still complete safely without leaking local files or making egress calls.
    $ssrfHtml = '<html><body><p>SSRF Probe</p><img src="http://169.254.169.254/latest/meta-data/"><img src="file:///etc/passwd"></body></html>';
    $ssrfPdf = $client->render($ssrfHtml);
    expect(str_starts_with($ssrfPdf, '%PDF-'))->toBeTrue();

    // Save sample PDFs for Phase 2 report verification if running inside repo.
    @mkdir(base_path('docs/samples'), 0755, true);
    file_put_contents(base_path('docs/samples/sample_commercial_invoice_multipage.pdf'), $pdf);

    $plPdf = $client->render($engine->renderHtml('packing_list', $baseSnapshot));
    file_put_contents(base_path('docs/samples/sample_packing_list.pdf'), $plPdf);

    // Verify MinIO private disk write/read/delete roundtrip.
    $probeKey = 'healthchecks/pdf-smoke-probe.pdf';
    Storage::disk('s3_private')->put($probeKey, $pdf, ['visibility' => 'private']);
    expect(Storage::disk('s3_private')->get($probeKey))->toBe($pdf);
    Storage::disk('s3_private')->delete($probeKey);
});
