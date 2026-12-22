@extends('pdf.trade_document', ['showTotals' => false, 'hideFinancials' => true])
@section('body')
<div class="info-block">
  <strong>Insurance Certificate:</strong> Marine cargo insurance policy certificate. Privately issued by insurer. Official externally issued document.
</div>

<table class="kv-grid">
  <tr>
    <td><div class="section-label">Insured / Exporter</div>{{ $doc['exporter']['legal_name'] ?? 'Issuing Organization' }}</td>
    <td><div class="section-label">Consignee</div>{{ $doc['consignee']['company_name'] ?? ($doc['buyer']['company_name'] ?? '-') }}</td>
  </tr>
  <tr>
    <td><div class="section-label">Policy / Certificate No.</div>{{ $doc['document_number'] ?? '-' }}</td>
    <td><div class="section-label">Date</div>{{ $doc['document_date'] ?? '-' }}</td>
  </tr>
  <tr>
    <td><div class="section-label">Voyage From</div>{{ $doc['port_of_loading'] ?? '-' }}</td>
    <td><div class="section-label">Voyage To</div>{{ $doc['final_destination'] ?? '-' }}</td>
  </tr>
  <tr>
    <td><div class="section-label">Vessel/Flight</div>{{ $doc['vessel_flight'] ?? '-' }}</td>
    <td><div class="section-label">BL/AWB Ref</div>{{ $doc['bl_awb_number'] ?? '-' }}</td>
  </tr>
</table>

<table class="items">
  <thead>
    <tr>
      <th style="width:5%;">#</th>
      <th style="width:45%;">Description of Goods</th>
      <th style="width:12%;">HS Code</th>
      <th class="num" style="width:12%;">Quantity</th>
      <th class="num" style="width:14%;">Sum Insured</th>
      <th class="num" style="width:12%;">Premium</th>
    </tr>
  </thead>
  <tbody>
    @foreach($doc['items'] as $idx => $item)
    <tr>
      <td>{{ $idx + 1 }}</td>
      <td>{{ $item['description'] ?? '' }}</td>
      <td class="mono">{{ $item['hs_code'] ?? '-' }}</td>
      <td class="num">{{ number_format((float) ($item['quantity'] ?? 0), 2) }} {{ $item['uom_code'] ?? '' }}</td>
      <td class="num mono">{{ $doc['currency_code'] ?? 'USD' }} {{ number_format((float) ($item['sum_insured'] ?? $item['line_total'] ?? 0), 2) }}</td>
      <td class="num mono">{{ $doc['currency_code'] ?? 'USD' }} {{ number_format((float) ($item['premium'] ?? 0), 2) }}</td>
    </tr>
    @endforeach
  </tbody>
</table>

<div class="info-block">
  <strong>Coverage:</strong> Marine cargo insurance as per policy terms. This is a draft record. Official Insurance Certificate is issued by the insurance company.
</div>
@endsection