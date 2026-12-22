@php
  $primary = $brand['primary_color'] ?? '#102B46';
  $accent = $brand['accent_color'] ?? '#087F70';
  $family = $family ?? ($brand['template_family'] ?? 'international_trade');

  $embedFont = static function (string $file): ?string {
      $path = public_path('fonts/pdf/'.$file);
      if (! is_file($path)) {
          return null;
      }
      return 'data:font/woff2;base64,'.base64_encode((string) file_get_contents($path));
  };

  $plexSans400 = $embedFont('ibm-plex-sans-latin-400-normal.woff2');
  $plexSans500 = $embedFont('ibm-plex-sans-latin-500-normal.woff2');
  $plexSans600 = $embedFont('ibm-plex-sans-latin-600-normal.woff2');
  $plexSans700 = $embedFont('ibm-plex-sans-latin-700-normal.woff2');
  $plexMono400 = $embedFont('ibm-plex-mono-latin-400-normal.woff2');
  $plexMono500 = $embedFont('ibm-plex-mono-latin-500-normal.woff2');
  $plexMono600 = $embedFont('ibm-plex-mono-latin-600-normal.woff2');
  $plexSerif400 = $embedFont('ibm-plex-serif-latin-400-normal.woff2');
  $plexSerif600 = $embedFont('ibm-plex-serif-latin-600-normal.woff2');
  $plexSerif700 = $embedFont('ibm-plex-serif-latin-700-normal.woff2');
@endphp
<style>
  @if($plexSans400) @font-face { font-family: "IBM Plex Sans"; src: url("{{ $plexSans400 }}") format("woff2"); font-weight: 400; font-style: normal; } @endif
  @if($plexSans500) @font-face { font-family: "IBM Plex Sans"; src: url("{{ $plexSans500 }}") format("woff2"); font-weight: 500; font-style: normal; } @endif
  @if($plexSans600) @font-face { font-family: "IBM Plex Sans"; src: url("{{ $plexSans600 }}") format("woff2"); font-weight: 600; font-style: normal; } @endif
  @if($plexSans700) @font-face { font-family: "IBM Plex Sans"; src: url("{{ $plexSans700 }}") format("woff2"); font-weight: 700; font-style: normal; } @endif
  @if($plexMono400) @font-face { font-family: "IBM Plex Mono"; src: url("{{ $plexMono400 }}") format("woff2"); font-weight: 400; font-style: normal; } @endif
  @if($plexMono500) @font-face { font-family: "IBM Plex Mono"; src: url("{{ $plexMono500 }}") format("woff2"); font-weight: 500; font-style: normal; } @endif
  @if($plexMono600) @font-face { font-family: "IBM Plex Mono"; src: url("{{ $plexMono600 }}") format("woff2"); font-weight: 600; font-style: normal; } @endif
  @if($plexSerif400) @font-face { font-family: "IBM Plex Serif"; src: url("{{ $plexSerif400 }}") format("woff2"); font-weight: 400; font-style: normal; } @endif
  @if($plexSerif600) @font-face { font-family: "IBM Plex Serif"; src: url("{{ $plexSerif600 }}") format("woff2"); font-weight: 600; font-style: normal; } @endif
  @if($plexSerif700) @font-face { font-family: "IBM Plex Serif"; src: url("{{ $plexSerif700 }}") format("woff2"); font-weight: 700; font-style: normal; } @endif

  :root {
    --brand-primary: {{ $primary }};
    --brand-accent: {{ $accent }};
    --ink-main: #0f172a;
    --ink-muted: #475569;
    --ink-subtle: #64748b;
    --line-hair: #cbd5e1;
    --line-soft: #e2e8f0;
    --tint-bg: #f8fafc;
  }
  @page {
    size: A4 portrait;
    margin: 12mm 14mm 14mm 14mm;
  }
  @media print {
    * {
      filter: none !important;
      backdrop-filter: none !important;
    }
  }
  * { box-sizing: border-box; }
  html, body {
    margin: 0;
    padding: 0;
    font-family: "IBM Plex Sans", "Noto Sans", "Noto Sans Devanagari", "Noto Naskh Arabic", Arial, sans-serif;
    font-size: 9pt;
    line-height: 1.44;
    color: var(--ink-main);
    background: #ffffff;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }
  .page-wrap { width: 100%; }
  .mono { font-family: "IBM Plex Mono", ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 8.1pt; font-variant-numeric: tabular-nums; }
  .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
  .muted { color: var(--ink-muted); }
  .subtle { color: var(--ink-subtle); }
  .small { font-size: 7.8pt; }
  .micro { font-size: 7pt; }
  .section-label {
    font-size: 6.8pt;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: var(--ink-subtle);
    margin-bottom: 3px;
  }

  /* Draft / non-official banner */
  .banner-draft {
    border-left: 3px solid #b45309;
    background: #fffbeb;
    color: #78350f;
    padding: 5px 9px;
    font-size: 7.5pt;
    font-weight: 600;
    margin-bottom: 10px;
  }

  /* Header */
  .doc-header { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
  .doc-header td { vertical-align: top; }
  .company-logo { max-height: 52px; max-width: 210px; width: auto; height: auto; object-fit: contain; display: block; margin-bottom: 6px; }
  .company-monogram {
    display: inline-block;
    min-width: 34px;
    height: 34px;
    line-height: 32px;
    text-align: center;
    padding: 0 7px;
    margin-bottom: 6px;
    font-size: 11pt;
    font-weight: 700;
    letter-spacing: 0.04em;
    color: #ffffff;
    background: var(--brand-primary);
    border-bottom: 3px solid var(--brand-accent);
    border-radius: 3px;
  }
  .company-name { font-size: 13.5pt; font-weight: 700; color: var(--brand-primary); line-height: 1.2; margin: 0 0 2px 0; }
  .doc-heading { font-size: 14pt; font-weight: 700; color: var(--brand-primary); letter-spacing: 0.03em; margin: 0; line-height: 1.15; }
  .doc-subheading { font-size: 7.6pt; color: var(--ink-muted); margin-top: 3px; }
  .doc-ref-table { margin-top: 7px; margin-left: auto; border-collapse: collapse; font-size: 8.1pt; }
  .doc-ref-table td { padding: 2px 0 2px 12px; text-align: right; }
  .doc-ref-table td:first-child { color: var(--ink-subtle); font-weight: 600; text-transform: uppercase; font-size: 7pt; letter-spacing: 0.04em; }
  .doc-ref-table td:last-child { font-weight: 600; color: var(--ink-main); font-variant-numeric: tabular-nums; }
  .status-pill {
    display: inline-block;
    padding: 1px 6px;
    font-size: 6.8pt;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    border: 1px solid var(--brand-accent);
    color: var(--brand-accent);
    border-radius: 2px;
  }

  /* Parties & Grids */
  .parties-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
  .parties-table td { vertical-align: top; }
  .party-name { font-weight: 700; font-size: 9.1pt; color: var(--ink-main); margin-bottom: 2px; }
  .kv-grid { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 8pt; }
  .kv-grid td { vertical-align: top; padding: 4px 7px; }

  /* Line Items Table */
  table.items { width: 100%; border-collapse: collapse; margin: 8px 0 10px 0; font-size: 8.3pt; }
  table.items thead { display: table-header-group; }
  table.items tr { break-inside: avoid; page-break-inside: avoid; }
  table.items th {
    font-weight: 700;
    font-size: 7.2pt;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    padding: 6px 6px;
    text-align: left;
  }
  table.items td { padding: 6px 6px; vertical-align: top; }

  /* Totals & Bank */
  .totals-wrap { width: 100%; border-collapse: collapse; margin-top: 6px; break-inside: avoid; }
  .totals-wrap > tbody > tr > td { vertical-align: top; }
  .totals-box { width: 100%; border-collapse: collapse; font-size: 8.4pt; }
  .totals-box td { padding: 4px 8px; }
  .totals-box .grand td { font-weight: 700; font-size: 9.8pt; color: var(--brand-primary); }
  .words-bar { padding: 6px 9px; margin-top: 8px; font-size: 8.1pt; break-inside: avoid; }
  .info-block { padding: 7px 9px; margin-top: 8px; font-size: 8pt; break-inside: avoid; }

  /* Signature & Footer */
  .sig-table { width: 100%; border-collapse: collapse; margin-top: 16px; break-inside: avoid; }
  .sig-table td { vertical-align: bottom; }
  .sig-box { width: 220px; margin-left: auto; text-align: right; }
  .sig-img { max-height: 44px; max-width: 150px; object-fit: contain; display: inline-block; margin-bottom: 4px; }
  .stamp-img { max-height: 54px; max-width: 90px; object-fit: contain; display: inline-block; margin-right: 10px; opacity: 0.9; }
  .sig-rule { border-top: 1px solid #334155; padding-top: 4px; font-size: 8pt; }
  .org-footer { margin-top: 12px; padding-top: 6px; border-top: 1px solid var(--line-soft); font-size: 7.4pt; color: var(--ink-subtle); text-align: center; }

  /* =========================================================
     FAMILY 1: CLASSIC CORPORATE (Formal Serif-Accented)
     ========================================================= */
  .family-classic_corporate .company-name,
  .family-classic_corporate .doc-heading {
    font-family: "IBM Plex Serif", "Noto Serif", Georgia, serif;
  }
  .family-classic_corporate .doc-header {
    border-bottom: 2.5px double var(--brand-primary);
    padding-bottom: 10px;
  }
  .family-classic_corporate .parties-table td {
    border: 1px solid var(--line-hair);
    padding: 7px 9px;
  }
  .family-classic_corporate .kv-grid td {
    border: 1px solid var(--line-hair);
    background: #ffffff;
  }
  .family-classic_corporate table.items th {
    background: var(--brand-primary);
    color: #ffffff;
    border: 1px solid var(--brand-primary);
  }
  .family-classic_corporate table.items td {
    border: 1px solid var(--line-hair);
  }
  .family-classic_corporate .totals-box td {
    border: 1px solid var(--line-hair);
  }
  .family-classic_corporate .totals-box .grand td {
    background: var(--tint-bg);
    border-top: 2px solid var(--brand-primary);
    border-bottom: 2px double var(--brand-primary);
  }
  .family-classic_corporate .words-bar,
  .family-classic_corporate .info-block {
    border: 1px solid var(--line-hair);
    background: var(--tint-bg);
  }

  /* =========================================================
     FAMILY 2: PREMIUM MINIMAL (Executive Clean Typography)
     ========================================================= */
  .family-premium_minimal .company-name,
  .family-premium_minimal .doc-heading {
    font-family: "IBM Plex Sans", sans-serif;
    letter-spacing: -0.025em;
  }
  .family-premium_minimal .doc-header {
    border-bottom: 1px solid var(--line-soft);
    padding-bottom: 12px;
    margin-bottom: 14px;
  }
  .family-premium_minimal .parties-table td {
    border: none;
    border-bottom: 1px solid var(--line-soft);
    padding: 6px 12px 10px 0;
  }
  .family-premium_minimal .kv-grid td {
    border: none;
    border-bottom: 1px solid var(--line-soft);
    padding: 5px 8px 5px 0;
  }
  .family-premium_minimal table.items th {
    background: transparent;
    color: var(--brand-primary);
    border-top: 1.5px solid var(--brand-primary);
    border-bottom: 1.5px solid var(--brand-primary);
    padding: 7px 6px;
  }
  .family-premium_minimal table.items td {
    border: none;
    border-bottom: 1px solid var(--line-soft);
    padding: 7px 6px;
  }
  .family-premium_minimal .totals-box td {
    border: none;
    border-bottom: 1px solid var(--line-soft);
  }
  .family-premium_minimal .totals-box .grand td {
    background: var(--tint-bg);
    border-top: 1.5px solid var(--brand-primary);
    border-bottom: 1.5px solid var(--brand-primary);
    padding: 6px 8px;
  }
  .family-premium_minimal .words-bar {
    border-left: 2px solid var(--brand-accent);
    background: var(--tint-bg);
  }
  .family-premium_minimal .info-block {
    border-top: 1px solid var(--line-soft);
    padding: 8px 0 2px 0;
  }

  /* =========================================================
     FAMILY 3: INTERNATIONAL TRADE (ICC/UN-Aligned Grid)
     ========================================================= */
  .family-international_trade .doc-header {
    border-top: 3.5px solid var(--brand-primary);
    border-bottom: 1.5px solid var(--brand-accent);
    padding: 10px 0 8px 0;
  }
  .family-international_trade .parties-table td {
    border: 1px solid var(--line-hair);
    padding: 6px 8px;
  }
  .family-international_trade .kv-grid td {
    border: 1px solid var(--line-hair);
    background: var(--tint-bg);
  }
  .family-international_trade table.items th {
    background: var(--brand-primary);
    color: #ffffff;
    border: 1px solid var(--brand-primary);
  }
  .family-international_trade table.items td {
    border: 1px solid var(--line-hair);
  }
  .family-international_trade table.items tbody tr:nth-child(even) td {
    background: #fafbfd;
  }
  .family-international_trade .totals-box td {
    border: 1px solid var(--line-hair);
  }
  .family-international_trade .totals-box .grand td {
    background: #f1f5f9;
    border-top: 1.5px solid var(--brand-primary);
  }
  .family-international_trade .words-bar,
  .family-international_trade .info-block {
    border: 1px solid var(--line-hair);
    background: #ffffff;
  }
</style>
