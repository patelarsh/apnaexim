@extends('pdf.trade_document', ['showTotals' => false, 'hideFinancials' => true, 'showParties' => false])
@section('body')
<div class="section-box">
  <strong>Shipment Document Checklist:</strong> Per-shipment required documents tracking. Distinguishes collected vs pending items. Internal checklist - not an official document.
</div>

<table class="kv-table">
  <tr>
    <td><div class="label">Shipment Reference</div>{{ $doc['shipment_reference'] ?? '-' }}</td>
    <td><div class="label">Export Order</div>{{ $doc['buyer_po_reference'] ?? '-' }}</td>
  </tr>
  <tr>
    <td><div class="label">Port of Loading</div>{{ $doc['port_of_loading'] ?? '-' }}</td>
    <td><div class="label">Destination</div>{{ $doc['final_destination'] ?? '-' }}</td>
  </tr>
</table>

<table class="items">
  <thead>
    <tr>
      <th style="width:5%;">#</th>
      <th style="width:35%;">Document Name</th>
      <th style="width:15%;">Type</th>
      <th style="width:15%;">Required</th>
      <th style="width:15%;">Status</th>
      <th style="width:15%;">Expiry / Notes</th>
    </tr>
  </thead>
  <tbody>
    @foreach($doc['items'] as $idx => $item)
    <tr>
      <td>{{ $idx + 1 }}</td>
      <td>{{ $item['document_name'] ?? $item['description'] ?? '' }}</td>
      <td>{{ $item['document_type'] ?? '-' }}</td>
      <td>{{ ($item['is_required'] ?? true) ? 'Yes' : 'No' }}</td>
      <td>{{ $item['status'] ?? 'Pending' }}</td>
      <td class="small">{{ $item['expiry_date'] ?? $item['notes'] ?? '-' }}</td>
    </tr>
    @endforeach
  </tbody>
</table>

<div class="section-box">
  <strong>Legend:</strong> Collected = document received and verified. Pending = not yet received. Expired = past validity date. N/A = not applicable for this shipment.
</div>
@endsection