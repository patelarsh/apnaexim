@php
  $fields = array_values(array_filter([
    !empty($doc['incoterm']) ? ['label' => 'Incoterms 2020', 'value' => trim($doc['incoterm'].' '.($doc['named_place'] ?? ''))] : null,
    !empty($doc['payment_terms']) ? ['label' => 'Payment Terms', 'value' => $doc['payment_terms']] : null,
    !empty($doc['shipment_mode']) ? ['label' => 'Transport Mode', 'value' => strtoupper((string) $doc['shipment_mode'])] : null,
    !empty($doc['country_of_origin']) ? ['label' => 'Origin / Destination', 'value' => ($doc['country_of_origin'] ?? '').(!empty($doc['country_of_destination']) ? ' → '.$doc['country_of_destination'] : '')] : null,
    !empty($doc['port_of_loading']) ? ['label' => 'Port of Loading', 'value' => $doc['port_of_loading']] : null,
    !empty($doc['port_of_discharge']) ? ['label' => 'Port of Discharge', 'value' => $doc['port_of_discharge']] : null,
    !empty($doc['vessel_flight']) ? ['label' => 'Vessel / Flight', 'value' => $doc['vessel_flight']] : null,
    !empty($doc['container_numbers']) ? ['label' => 'Container / Seal', 'value' => trim($doc['container_numbers'].(!empty($doc['seal_number']) ? ' · Seal: '.$doc['seal_number'] : ''))] : null,
  ]));
@endphp
@if(count($fields) > 0)
<table class="kv-grid">
  @foreach(array_chunk($fields, 4) as $row)
  <tr>
    @foreach($row as $cell)
      <td style="width: 25%;">
        <div class="section-label">{{ $cell['label'] }}</div>
        <div>{{ $cell['value'] }}</div>
      </td>
    @endforeach
    @for($i = count($row); $i < 4; $i++)
      <td style="width: 25%;"></td>
    @endfor
  </tr>
  @endforeach
</table>
@endif
@if(!empty($doc['shipping_marks']) || !empty($doc['lut_reference']))
  <div class="small muted" style="margin-bottom: 8px;">
    @if(!empty($doc['shipping_marks']))<strong>Shipping Marks:</strong> <span class="mono">{{ $doc['shipping_marks'] }}</span>@endif
    @if(!empty($doc['shipping_marks']) && !empty($doc['lut_reference'])) &nbsp;|&nbsp; @endif
    @if(!empty($doc['lut_reference']))<strong>Export LUT / Tax Ref:</strong> {{ $doc['lut_reference'] }}@endif
  </div>
@endif
