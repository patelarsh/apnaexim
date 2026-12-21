<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{{ $meta['heading'] ?? 'TRADE DOCUMENT' }} - {{ $doc['document_number'] }}</title>
<style>
  * { box-sizing: border-box; }
  html, body {
    margin: 0;
    padding: 0;
    font-family: "Inter", "Noto Sans", Arial, sans-serif;
    font-size: 9.5pt;
    line-height: 1.38;
    color: #17212e;
  }
  .page-wrap { width: 100%; }
  .banner-draft {
    border: 1px solid #b45309;
    background: #fef3c7;
    color: #78350f;
    padding: 5px 8px;
    font-size: 7.5pt;
    font-weight: 600;
    margin-bottom: 10px;
  }
  .header-table { width: 100%; border-collapse: collapse; border-bottom: 2px solid #011c3e; padding-bottom: 8px; margin-bottom: 12px; }
  .header-table td { vertical-align: top; padding-bottom: 8px; }
  .brand-name { font-size: 14pt; font-weight: 700; color: #011c3e; letter-spacing: -0.01em; margin: 0 0 2px 0; }
  .doc-title { font-size: 13pt; font-weight: 700; color: #011c3e; text-align: right; margin: 0; letter-spacing: 0.02em; }
  .doc-subtitle { font-size: 7.5pt; color: #475569; text-align: right; margin-top: 2px; }
  .muted { color: #475569; }
  .small { font-size: 8pt; }
  .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 8.5pt; }
  .meta-grid { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
  .meta-grid td { border: 1px solid #cbd5e1; padding: 6px 8px; vertical-align: top; width: 50%; }
  .label { font-size: 7pt; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #475569; margin-bottom: 2px; }
  .kv-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
  .kv-table td { border: 1px solid #cbd5e1; padding: 4px 7px; vertical-align: top; font-size: 8.2pt; width: 25%; }
  table.items { width: 100%; border-collapse: collapse; margin: 10px 0; font-size: 8.4pt; }
  table.items thead { display: table-header-group; }
  table.items tr { break-inside: avoid; page-break-inside: avoid; }
  table.items th {
    background: #011c3e;
    color: #ffffff;
    font-weight: 600;
    font-size: 7.6pt;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    padding: 5px 6px;
    border: 1px solid #011c3e;
    text-align: left;
  }
  table.items th.num, table.items td.num { text-align: right; font-variant-numeric: tabular-nums; }
  table.items td { padding: 5px 6px; border: 1px solid #cbd5e1; vertical-align: top; }
  table.items tbody tr:nth-child(even) td { background: #f8fafc; }
  .totals-wrap { width: 100%; border-collapse: collapse; margin-top: 8px; break-inside: avoid; }
  .totals-wrap td { vertical-align: top; }
  .totals-box { width: 100%; border-collapse: collapse; font-size: 8.8pt; }
  .totals-box td { padding: 4px 8px; border: 1px solid #cbd5e1; }
  .totals-box .grand td { background: #f1f5f9; font-weight: 700; font-size: 9.8pt; color: #011c3e; border-top: 2px solid #011c3e; }
  .words-box { border: 1px solid #cbd5e1; background: #f8fafc; padding: 6px 8px; margin-top: 8px; font-size: 8.4pt; break-inside: avoid; }
  .section-box { border: 1px solid #cbd5e1; padding: 7px 9px; margin-top: 10px; font-size: 8.2pt; break-inside: avoid; }
  .sig-row { width: 100%; border-collapse: collapse; margin-top: 18px; break-inside: avoid; }
  .sig-row td { width: 50%; vertical-align: bottom; padding-top: 24px; }
  .sig-line { border-top: 1px solid #334155; padding-top: 4px; font-size: 8pt; width: 220px; }
  .sig-right { margin-left: auto; text-align: right; }
</style>
</head>
<body>
<div class="page-wrap">
  @if(($meta['issuer'] ?? 'exporter_issued') === 'draft_application')
    <div class="banner-draft">
      DRAFT / APPLICATION DOCUMENT PREPARED BY EXPORTER. Not an official carrier-issued, bank-issued, or government-issued certificate.
    </div>
  @endif

  <table class="header-table">
    <tr>
      <td style="width: 58%;">
        @php
          $logoPath = public_path('brand/apnaexim-logo.png');
          $logoDataUri = is_file($logoPath) ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath)) : null;
        @endphp
        @if($logoDataUri)
          <div style="margin-bottom: 6px;"><img src="{{ $logoDataUri }}" alt="ApnaExim" style="height: 24px; width: auto;"></div>
        @endif
        <div class="brand-name">{{ $doc['exporter']['legal_name'] ?? 'Exporter Organization' }}</div>
        @if(!empty($doc['exporter']['registered_address']))
          <div class="small muted">{{ $doc['exporter']['registered_address'] }}</div>
        @endif
        <div class="small mono muted" style="margin-top: 3px;">
          @if(!empty($doc['exporter']['gstin'])) GSTIN: {{ $doc['exporter']['gstin'] }} &nbsp;|&nbsp; @endif
          @if(!empty($doc['exporter']['iec'])) IEC: {{ $doc['exporter']['iec'] }} &nbsp;|&nbsp; @endif
          @if(!empty($doc['exporter']['pan'])) PAN: {{ $doc['exporter']['pan'] }} @endif
        </div>
        @if(!empty($doc['exporter']['contact_email']) || !empty($doc['exporter']['contact_phone']))
          <div class="small muted">
            {{ $doc['exporter']['contact_email'] ?? '' }}
            @if(!empty($doc['exporter']['contact_email']) && !empty($doc['exporter']['contact_phone'])) | @endif
            {{ $doc['exporter']['contact_phone'] ?? '' }}
          </div>
        @endif
      </td>
      <td style="width: 42%;">
        <div class="doc-title">{{ $heading ?? $meta['heading'] ?? 'TRADE DOCUMENT' }}</div>
        @if(!empty($meta['subtitle']))
          <div class="doc-subtitle">{{ $meta['subtitle'] }}</div>
        @endif
        <div class="small mono" style="text-align: right; margin-top: 6px;">
          <strong>No:</strong> {{ $doc['document_number'] }}<br>
          <strong>Date:</strong> {{ $doc['document_date'] }}
          @if(!empty($doc['buyer_po_reference']))<br><strong>Buyer PO:</strong> {{ $doc['buyer_po_reference'] }}@endif
          @if(!empty($doc['lut_reference']))<br><strong>LUT Ref:</strong> {{ $doc['lut_reference'] }}@endif
        </div>
      </td>
    </tr>
  </table>

  @if(!empty($showParties ?? true))
  <table class="meta-grid">
    <tr>
      <td>
        <div class="label">{{ $buyerLabel ?? 'Buyer / Bill To' }}</div>
        @if(!empty($doc['buyer']))
          <div style="font-weight: 600;">{{ $doc['buyer']['company_name'] ?? '' }}</div>
          @if(!empty($doc['buyer']['address']))<div class="small muted">{{ $doc['buyer']['address'] }}</div>@endif
          @if(!empty($doc['buyer']['tax_id']))<div class="small mono">Tax ID: {{ $doc['buyer']['tax_id'] }}</div>@endif
          @if(!empty($doc['buyer']['email']))<div class="small muted">{{ $doc['buyer']['email'] }}</div>@endif
        @else
          <div class="small muted">Not specified</div>
        @endif
      </td>
      <td>
        <div class="label">{{ $consigneeLabel ?? 'Consignee / Ship To' }}</div>
        @php $shipTo = $doc['consignee'] ?? $doc['buyer'] ?? null; @endphp
        @if(!empty($shipTo))
          <div style="font-weight: 600;">{{ $shipTo['company_name'] ?? '' }}</div>
          @if(!empty($shipTo['address']))<div class="small muted">{{ $shipTo['address'] }}</div>@endif
          @if(!empty($shipTo['country_code']))<div class="small mono">Country: {{ $shipTo['country_code'] }}</div>@endif
        @else
          <div class="small muted">Same as Buyer</div>
        @endif
        @if(!empty($doc['notify_party']))
          <div style="margin-top: 6px; padding-top: 5px; border-top: 1px dashed #cbd5e1;">
            <div class="label">Notify Party</div>
            <div class="small" style="font-weight: 600;">{{ $doc['notify_party']['company_name'] ?? '' }}</div>
            @if(!empty($doc['notify_party']['address']))<div class="small muted">{{ $doc['notify_party']['address'] }}</div>@endif
          </div>
        @endif
      </td>
    </tr>
  </table>
  @endif

  <table class="kv-table">
    <tr>
      <td><div class="label">Country of Origin</div>{{ $doc['country_of_origin'] ?? 'India' }}</td>
      <td><div class="label">Country of Destination</div>{{ $doc['country_of_destination'] ?? ($doc['buyer']['country_code'] ?? '-') }}</td>
      <td><div class="label">Incoterm 2020</div>{{ !empty($doc['incoterm']) ? $doc['incoterm'].' '.($doc['named_place'] ?? '') : '-' }}</td>
      <td><div class="label">Shipment Mode</div>{{ !empty($doc['shipment_mode']) ? strtoupper((string) $doc['shipment_mode']) : '-' }}</td>
    </tr>
    <tr>
      <td><div class="label">Port of Loading</div>{{ $doc['port_of_loading'] ?? '-' }}</td>
      <td><div class="label">Port of Discharge</div>{{ $doc['port_of_discharge'] ?? '-' }}</td>
      <td><div class="label">Final Destination</div>{{ $doc['final_destination'] ?? '-' }}</td>
      <td><div class="label">Payment Terms</div>{{ $doc['payment_terms'] ?? '-' }}</td>
    </tr>
    @if(!empty($doc['vessel_flight']) || !empty($doc['bl_awb_number']) || !empty($doc['container_numbers']) || !empty($doc['shipping_marks']))
    <tr>
      <td><div class="label">Vessel / Flight</div>{{ $doc['vessel_flight'] ?? '-' }}</td>
      <td><div class="label">BL / AWB Ref (Manual)</div>{{ $doc['bl_awb_number'] ?? '-' }}</td>
      <td><div class="label">Container / Seal</div>{{ $doc['container_numbers'] ?? '-' }} @if(!empty($doc['seal_number'])) / {{ $doc['seal_number'] }} @endif</td>
      <td><div class="label">Shipping Marks</div>{{ $doc['shipping_marks'] ?? '-' }}</td>
    </tr>
    @endif
  </table>

  @yield('body')

  @if(!empty($showTotals ?? false) && empty($hideFinancials ?? false))
  <table class="totals-wrap">
    <tr>
      <td style="width: 55%; padding-right: 12px;">
        @if(!empty($doc['bank']) && ($showBank ?? true))
        <div class="section-box" style="margin-top: 0;">
          <div class="label">Remittance / Bank Instructions</div>
          <div><strong>{{ $doc['bank']['bank_name'] ?? '' }}</strong> @if(!empty($doc['bank']['branch_name'])) - {{ $doc['bank']['branch_name'] }} @endif</div>
          <div class="small">A/C Name: {{ $doc['bank']['account_holder'] ?? '' }}</div>
          <div class="small mono">A/C No: {{ $doc['bank']['account_number'] ?? ('****'.($doc['bank']['account_last4'] ?? '')) }}</div>
          <div class="small mono">
            @if(!empty($doc['bank']['swift_bic'])) SWIFT/BIC: {{ $doc['bank']['swift_bic'] }} &nbsp;|&nbsp; @endif
            @if(!empty($doc['bank']['ifsc_code'])) IFSC: {{ $doc['bank']['ifsc_code'] }} @endif
          </div>
        </div>
        @endif
      </td>
      <td style="width: 45%;">
        <table class="totals-box">
          <tr><td>Subtotal</td><td class="num mono">{{ $doc['currency_code'] ?? 'USD' }} {{ number_format((float) ($doc['subtotal'] ?? ($doc['subtotal_amount'] ?? 0)), 2) }}</td></tr>
          @if((float) ($doc['discount_amount'] ?? 0) > 0)
            <tr><td>Discount</td><td class="num mono">- {{ $doc['currency_code'] ?? 'USD' }} {{ number_format((float) $doc['discount_amount'], 2) }}</td></tr>
          @endif
          @if((float) ($doc['additional_charges'] ?? 0) > 0)
            <tr><td>Additional Charges</td><td class="num mono">{{ $doc['currency_code'] ?? 'USD' }} {{ number_format((float) $doc['additional_charges'], 2) }}</td></tr>
          @endif
          @if((float) ($doc['tax_amount'] ?? 0) > 0)
            <tr><td>Tax</td><td class="num mono">{{ $doc['currency_code'] ?? 'USD' }} {{ number_format((float) $doc['tax_amount'], 2) }}</td></tr>
          @endif
          <tr class="grand">
            <td>Total ({{ $doc['currency_code'] ?? 'USD' }})</td>
            <td class="num mono">{{ $doc['currency_code'] ?? 'USD' }} {{ number_format((float) ($doc['total_amount'] ?? 0), 2) }}</td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
  @if(!empty($doc['amount_in_words']))
    <div class="words-box"><strong>Amount in words:</strong> {{ $doc['amount_in_words'] }}</div>
  @endif
  @endif

  @if(!empty($doc['terms_and_conditions']) || !empty($doc['notes']))
  <div class="section-box">
    @if(!empty($doc['notes']))
      <div class="label">Notes</div>
      <div style="margin-bottom: 5px;">{{ $doc['notes'] }}</div>
    @endif
    @if(!empty($doc['terms_and_conditions']))
      <div class="label">Terms &amp; Conditions</div>
      <div>{{ $doc['terms_and_conditions'] }}</div>
    @endif
  </div>
  @endif

  <table class="sig-row">
    <tr>
      <td class="small muted">
        Declaration: We declare that this document shows the actual particulars described and that all stated details are true and correct to the best of our knowledge.
        <div style="margin-top: 4px;">Generated by ApnaExim | {{ $doc['generated_at'] ?? now('UTC')->toIso8601String() }}</div>
      </td>
      <td style="text-align: right;">
        <div class="sig-line sig-right">
          <strong>For {{ $doc['exporter']['legal_name'] ?? 'Exporter' }}</strong><br>
          @if(!empty($doc['signatory']['full_name']))
            {{ $doc['signatory']['full_name'] }}
            @if(!empty($doc['signatory']['designation'])) ({{ $doc['signatory']['designation'] }}) @endif
          @else
            Authorized Signatory
          @endif
          <div class="muted" style="font-size: 6.8pt; margin-top: 2px;">Signature image placeholder; not a certified digital signature (DSC).</div>
        </div>
      </td>
    </tr>
  </table>
</div>
</body>
</html>


