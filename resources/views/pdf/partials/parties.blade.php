@php
  $buyer = $doc['buyer'] ?? null;
  $consignee = $doc['consignee'] ?? null;
  $notify = $doc['notify_party'] ?? null;
  $bLabel = $buyerLabel ?? 'Buyer / Importer';
  $cLabel = $consigneeLabel ?? 'Consignee (If Different from Buyer)';
@endphp
@if(!empty($buyer) || !empty($consignee) || !empty($notify))
<table class="parties-table">
  <tr>
    @if(!empty($buyer))
    <td style="width: {{ !empty($consignee) ? '50%' : '100%' }};">
      <div class="section-label">{{ $bLabel }}</div>
      <div class="party-name">{{ $buyer['company_name'] ?? '-' }}</div>
      @if(!empty($buyer['address']))<div class="small muted">{{ $buyer['address'] }}</div>@endif
      @if(!empty($buyer['tax_id']))<div class="micro mono muted" style="margin-top:2px;">Tax / Reg ID: {{ $buyer['tax_id'] }}</div>@endif
      @php $bContacts = array_filter([$buyer['contact_email'] ?? null, $buyer['contact_phone'] ?? null]); @endphp
      @if(!empty($bContacts))<div class="micro subtle" style="margin-top:2px;">{{ implode(' · ', $bContacts) }}</div>@endif
    </td>
    @endif
    @if(!empty($consignee))
    <td style="width: {{ !empty($buyer) ? '50%' : '100%' }};">
      <div class="section-label">{{ $cLabel }}</div>
      <div class="party-name">{{ $consignee['company_name'] ?? '-' }}</div>
      @if(!empty($consignee['address']))<div class="small muted">{{ $consignee['address'] }}</div>@endif
      @if(!empty($notify))
        <div style="margin-top:6px; padding-top:5px; border-top:1px dashed var(--line-hair);">
          <div class="section-label">Notify Party</div>
          <div class="small" style="font-weight:600;">{{ $notify['company_name'] ?? '-' }}</div>
          @if(!empty($notify['address']))<div class="micro muted">{{ $notify['address'] }}</div>@endif
        </div>
      @endif
    </td>
    @endif
  </tr>
</table>
@endif
