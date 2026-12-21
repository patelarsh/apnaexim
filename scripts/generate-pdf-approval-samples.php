<?php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

use App\Modules\Documents\Services\DocumentBrandingService;
use App\Modules\Documents\Services\DocumentEngineService;
use App\Modules\Documents\Services\PdfRendererClient;
use Illuminate\Contracts\Console\Kernel;

/** @var DocumentEngineService $engine */
$engine = $app->make(DocumentEngineService::class);
/** @var PdfRendererClient $pdfClient */
$pdfClient = $app->make(PdfRendererClient::class);

// Authorized synthetic sample logo for Origintra Exim Private Limited (zero ApnaExim/Spaceon branding)
$origintraSvg = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 180 48" width="180" height="48">
  <rect x="2" y="4" width="40" height="40" rx="6" fill="#102B46"/>
  <path d="M12 31 L22 14 L32 31 Z" fill="none" stroke="#087F70" stroke-width="3.2" stroke-linejoin="round"/>
  <circle cx="22" cy="25" r="3" fill="#ffffff"/>
  <text x="52" y="24" font-family="Inter, Arial, sans-serif" font-size="14" font-weight="700" fill="#102B46">ORIGINTRA</text>
  <text x="52" y="38" font-family="Inter, Arial, sans-serif" font-size="8.5" font-weight="600" letter-spacing="1.8" fill="#087F70">EXIM PVT. LTD.</text>
</svg>
SVG;

$logoDataUri = 'data:image/svg+xml;base64,'.base64_encode($origintraSvg);

$templates = [
    'commercial_invoice',
    'proforma_invoice',
    'quotation',
    'packing_list',
    'shipping_instructions',
    'purchase_order',
];

$outBase = base_path('docs/samples/phase6-2-approval');
if (! is_dir($outBase)) {
    mkdir($outBase, 0775, true);
}

foreach (DocumentBrandingService::TEMPLATE_FAMILIES as $family) {
    $dir = "{$outBase}/{$family}";
    if (! is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $brand = [
        'legal_name' => 'Origintra Exim Private Limited',
        'trade_name' => 'Origintra Exim',
        'registered_address' => 'Plot 42, Spice Park Industrial Estate, Unjha, Gujarat 384170, India',
        'contact_email' => 'exports@origintra.example.test',
        'contact_phone' => '+91 2767 254100',
        'website' => 'https://origintra.example.test',
        'gstin' => '24AABCO1234F1Z5',
        'iec' => '0819004512',
        'pan' => 'AABCO1234F',
        'ad_code' => '0240018',
        'template_family' => $family,
        'primary_color' => '#102B46',
        'accent_color' => '#087F70',
        'logo_placement' => 'left',
        'logo_data_uri' => $logoDataUri,
        'stamp_data_uri' => null,
        'signature_data_uri' => null,
        'signatory_name' => 'Rajeshkumar Patel',
        'signatory_designation' => 'Director — International Trade',
        'default_bank' => [
            'bank_name' => 'State Bank of India (Commercial Branch)',
            'account_name' => 'Origintra Exim Private Limited',
            'account_number' => '389104827100',
            'ifsc_swift' => 'SBININBB301 / SBIN0004120',
            'branch' => 'Unjha Trade Finance Branch, Gujarat',
        ],
        'header_text' => 'Spices Board Reg. No. SB/GUJ/2026/0419 | APEDA RCMC/198422',
        'footer_text' => 'Origintra Exim Private Limited · Registered Office: Unjha, Gujarat, India',
        'declaration_text' => 'We declare that this document shows the actual price of the goods described and that all particulars are true and correct.',
        'show_stamp' => true,
        'show_signature' => true,
    ];

    foreach ($templates as $tpl) {
        $snapshot = $engine->buildSampleSnapshot($tpl, $brand);
        $html = $engine->renderHtml($tpl, $snapshot, $family);

        $docNumSafe = e((string) $snapshot['document_number']);
        $headingSafe = e((string) $snapshot['template_meta']['heading']);
        $footerHtml = '<div style="font-size:8px;color:#64748b;width:100%;padding:0 10mm;display:flex;justify-content:space-between;font-family:sans-serif;">'
            ."<span>{$headingSafe} | {$docNumSafe}</span>"
            .'<span>Page <span class="pageNumber"></span> of <span class="totalPages"></span></span>'
            .'</div>';

        $pdf = $pdfClient->render($html, [
            'paper_format' => 'A4',
            'footer_html' => $footerHtml,
            'display_header_footer' => true,
        ]);

        $path = "{$dir}/{$tpl}.pdf";
        file_put_contents($path, $pdf);
        echo "[GENERATED] {$family}/{$tpl}.pdf (".strlen($pdf)." bytes)\n";
    }
}
