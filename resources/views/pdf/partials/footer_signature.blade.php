@php
  $exporter = $doc['exporter'] ?? [];
  $orgName = $exporter['legal_name'] ?? ($brand['legal_name'] ?? 'Issuing Organization');
  $declaration = $brand['declaration_text'] ?? 'We declare that this document shows the actual particulars of the goods described and that all particulars are true and correct.';
  $showSig = $brand['show_signature'] ?? true;
  $showStamp = $brand['show_stamp'] ?? true;
@endphp

@if(!empty($doc['notes']) || !empty($doc['terms_and_conditions']))
<div class="info-block">
  @if(!empty($doc['notes']))
    <div class="section-label">Remarks &amp; Specifications</div>
    <div style="margin-bottom: 5px;">{{ $doc['notes'] }}</div>
  @endif
  @if(!empty($doc['terms_and_conditions']))
    <div class="section-label">Terms &amp; Conditions</div>
    <div>{{ $doc['terms_and_conditions'] }}</div>
  @endif
</div>
@endif

<table class="sig-table">
  <tr>
    <td style="width: 58%; padding-right: 16px;">
      <div class="section-label">Declaration</div>
      <div class="small muted">{{ $declaration }}</div>
    </td>
    <td style="width: 42%; text-align: right;">
      @if($showSig)
      <div class="sig-box">
        @if($showStamp && !empty($brand['stamp_data_uri']))
          <img src="{{ $brand['stamp_data_uri'] }}" alt="Company Stamp" class="stamp-img">
        @endif
        @if(!empty($brand['signature_data_uri']))
          <img src="{{ $brand['signature_data_uri'] }}" alt="Authorized Signature" class="sig-img">
        @else
          <div style="height: 28px;"></div>
        @endif
        <div class="sig-rule">
          <strong>For {{ $orgName }}</strong><br>
          @if(!empty($doc['signatory']['full_name']))
            {{ $doc['signatory']['full_name'] }}
            @if(!empty($doc['signatory']['designation']))<span class="muted"> — {{ $doc['signatory']['designation'] }}</span>@endif
          @else
            Authorized Signatory
          @endif
        </div>
      </div>
      @endif
    </td>
  </tr>
</table>

@if(!empty($brand['footer_text']))
  <div class="org-footer">{{ $brand['footer_text'] }}</div>
@endif
