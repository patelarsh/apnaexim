@php
  $exporter = $doc['exporter'] ?? [];
  $logoUri = $brand['logo_data_uri'] ?? null;
  $logoPlace = $brand['logo_placement'] ?? 'left';
  $orgName = $exporter['legal_name'] ?? ($brand['legal_name'] ?? 'Issuing Organization');
@endphp

@if(($meta['issuer'] ?? 'exporter_issued') === 'draft_application')
  <div class="banner-draft">
    DRAFT / PREPARATION WORKSHEET — Issued by {{ $orgName }} for operational review. Not an officially issued carrier, bank, or customs document.
  </div>
@endif

@if(!empty($brand['header_text']))
  <div class="micro subtle" style="text-align: right; margin-bottom: 4px;">{{ $brand['header_text'] }}</div>
@endif

<table class="doc-header">
  <tr>
    <td style="width: 58%; @if($logoPlace === 'center') text-align: center; @endif">
      @if($logoUri && $logoPlace !== 'right')
        <img src="{{ $logoUri }}" alt="{{ $orgName }}" class="company-logo" @if($logoPlace === 'center') style="margin-left:auto;margin-right:auto;" @endif>
      @elseif(!$logoUri && $logoPlace !== 'right')
        <div class="company-monogram" @if($logoPlace === 'center') style="margin-left:auto;margin-right:auto;" @endif>{{ strtoupper(mb_substr(preg_replace('/[^A-Za-z0-9]/', '', $orgName) ?: 'CO', 0, 2)) }}</div>
      @endif
      <div class="company-name">{{ $orgName }}</div>
      @if(!empty($exporter['trade_name']) && $exporter['trade_name'] !== $orgName)
        <div class="small muted" style="font-weight: 600;">{{ $exporter['trade_name'] }}</div>
      @endif
      @if(!empty($exporter['registered_address']))
        <div class="small muted" style="max-width: 340px; @if($logoPlace === 'center') margin: 0 auto; @endif">{{ $exporter['registered_address'] }}</div>
      @endif
      <div class="micro mono muted" style="margin-top: 3px;">
        @php
          $ids = array_filter([
            !empty($exporter['gstin']) ? 'GSTIN: '.$exporter['gstin'] : null,
            !empty($exporter['iec']) ? 'IEC: '.$exporter['iec'] : null,
            !empty($exporter['pan']) ? 'PAN: '.$exporter['pan'] : null,
            !empty($exporter['ad_code']) ? 'AD: '.$exporter['ad_code'] : null,
          ]);
        @endphp
        {{ implode('  |  ', $ids) }}
      </div>
      @php
        $contacts = array_filter([
          $exporter['contact_email'] ?? null,
          $exporter['contact_phone'] ?? null,
          $exporter['website'] ?? null,
        ]);
      @endphp
      @if(!empty($contacts))
        <div class="micro subtle" style="margin-top: 2px;">{{ implode('  ·  ', $contacts) }}</div>
      @endif
    </td>
    <td style="width: 42%; text-align: right;">
      @if($logoUri && $logoPlace === 'right')
        <img src="{{ $logoUri }}" alt="{{ $orgName }}" class="company-logo" style="margin-left: auto;">
      @elseif(!$logoUri && $logoPlace === 'right')
        <div class="company-monogram" style="margin-left: auto;">{{ strtoupper(mb_substr(preg_replace('/[^A-Za-z0-9]/', '', $orgName) ?: 'CO', 0, 2)) }}</div>
      @endif
      <h1 class="doc-heading">{{ $meta['heading'] ?? 'COMMERCIAL DOCUMENT' }}</h1>
      @if(!empty($meta['subtitle']))
        <div class="doc-subheading">{{ $meta['subtitle'] }}</div>
      @endif
      <table class="doc-ref-table">
        <tr>
          <td>Document No.</td>
          <td class="mono">{{ $doc['document_number'] }}</td>
        </tr>
        <tr>
          <td>Date</td>
          <td>{{ \Illuminate\Support\Carbon::parse($doc['document_date'])->format('d M Y') }}</td>
        </tr>
        @if(!empty($doc['valid_until']))
        <tr>
          <td>Valid Until</td>
          <td>{{ \Illuminate\Support\Carbon::parse($doc['valid_until'])->format('d M Y') }}</td>
        </tr>
        @endif
        @if(!empty($doc['buyer_po_reference']))
        <tr>
          <td>Buyer Ref / PO</td>
          <td class="mono">{{ $doc['buyer_po_reference'] }}</td>
        </tr>
        @endif
        <tr>
          <td>Status</td>
          <td><span class="status-pill">{{ !empty($doc['is_finalized']) ? 'Finalized' : 'Draft' }}</span></td>
        </tr>
      </table>
    </td>
  </tr>
</table>
