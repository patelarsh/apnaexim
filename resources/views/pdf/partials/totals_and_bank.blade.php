@php
  $showTotals = $showTotals ?? true;
  $showBank = $showBank ?? true;
  $bank = $showBank ? ($doc['bank'] ?? null) : null;
  $cur = $doc['currency_code'] ?? 'USD';
@endphp
@if($showTotals)
<table class="totals-wrap">
  <tr>
    <td style="width: 55%; padding-right: 12px;">
      @if(!empty($bank))
        <div class="info-block" style="margin-top: 0;">
          <div class="section-label">Remittance / Bank Details</div>
          <div style="font-weight: 600;">{{ $bank['bank_name'] ?? '' }}@if(!empty($bank['branch'])) — {{ $bank['branch'] }}@endif</div>
          @if(!empty($bank['account_name']))<div class="small muted">Account Name: {{ $bank['account_name'] }}</div>@endif
          <div class="small mono muted">
            @if(!empty($bank['account_number']))A/C: {{ $bank['account_number'] }}@endif
            @if(!empty($bank['account_number']) && !empty($bank['ifsc_swift'])) &nbsp;|&nbsp; @endif
            @if(!empty($bank['ifsc_swift']))SWIFT / IFSC: {{ $bank['ifsc_swift'] }}@endif
          </div>
        </div>
      @endif
    </td>
    <td style="width: 45%;">
      <table class="totals-box">
        <tr>
          <td class="muted">Subtotal</td>
          <td class="num mono">{{ number_format((float) ($doc['subtotal'] ?? 0), 2) }}</td>
        </tr>
        @if((float) ($doc['discount_amount'] ?? 0) > 0)
        <tr>
          <td class="muted">Discount</td>
          <td class="num mono">-{{ number_format((float) $doc['discount_amount'], 2) }}</td>
        </tr>
        @endif
        @if((float) ($doc['additional_charges'] ?? 0) > 0)
        <tr>
          <td class="muted">Freight / Additional Charges</td>
          <td class="num mono">{{ number_format((float) $doc['additional_charges'], 2) }}</td>
        </tr>
        @endif
        @if((float) ($doc['tax_amount'] ?? 0) > 0)
        <tr>
          <td class="muted">Tax / IGST</td>
          <td class="num mono">{{ number_format((float) $doc['tax_amount'], 2) }}</td>
        </tr>
        @endif
        <tr class="grand">
          <td>Grand Total ({{ $cur }})</td>
          <td class="num mono">{{ $cur }} {{ number_format((float) ($doc['total_amount'] ?? 0), 2) }}</td>
        </tr>
      </table>
    </td>
  </tr>
</table>
@if(!empty($doc['amount_in_words']))
  <div class="words-bar"><strong>Amount in Words:</strong> {{ $doc['amount_in_words'] }}</div>
@endif
@endif
