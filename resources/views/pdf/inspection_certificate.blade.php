@extends('pdf.trade_document', ['showTotals' => false, 'hideFinancials' => true])
@section('body')
<div class="info-block">
  <strong>Inspection Certificate:</strong> Quality verification document. Internal draft for exporter review prior to final inspection. Distinct from independently issued laboratory certificates.
</div>

<table class="kv-grid">
  <tr>
    <td><div class="section-label">Exporter</div>{{ $doc['exporter']['legal_name'] ?? 'Issuing Organization' }}</td>
    <td><div class="section-label">Buyer</div>{{ $doc['buyer']['company_name'] ?? '-' }}</td>
  </tr>
  <tr>
    <td><div class="section-label">Inspection Date</div>{{ $doc['document_date'] ?? '-' }}</td>
    <td><div class="section-label">Shipment Ref</div>{{ $doc['shipment_reference'] ?? '-' }}</td>
  </tr>
  <tr>
    <td><div class="section-label">Lot / Batch</div>{{ $doc['lot_batch'] ?? '-' }}</td>
    <td><div class="section-label">Sample ID</div>{{ $doc['sample_id'] ?? '-' }}</td>
  </tr>
</table>

<table class="items">
  <thead>
    <tr>
      <th style="width:5%;">#</th>
      <th style="width:30%;">Parameter</th>
      <th style="width:15%;">Specification</th>
      <th style="width:15%;">Result</th>
      <th style="width:10%;">Unit</th>
      <th style="width:15%;">Method</th>
      <th style="width:10%;">Status</th>
    </tr>
  </thead>
  <tbody>
    @foreach($doc['items'] as $idx => $item)
    <tr>
      <td>{{ $idx + 1 }}</td>
      <td>{{ $item['parameter'] ?? $item['description'] ?? '' }}</td>
      <td class="mono">{{ $item['specification'] ?? '-' }}</td>
      <td class="mono">{{ $item['result'] ?? '-' }}</td>
      <td>{{ $item['unit'] ?? '-' }}</td>
      <td class="small">{{ $item['method'] ?? '-' }}</td>
      <td>{{ $item['status'] ?? '-' }}</td>
    </tr>
    @endforeach
  </tbody>
</table>

<div class="info-block">
  <strong>Remark:</strong> This is an internal quality inspection record. It is not an independently issued laboratory certificate. For official lab results, refer to the external laboratory certificate attached to this shipment record.
</div>
@endsection