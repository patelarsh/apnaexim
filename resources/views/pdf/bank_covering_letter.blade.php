@extends('pdf.trade_document', ['showTotals' => false, 'hideFinancials' => true, 'showParties' => false])
@section('body')
<div class="section-box" style="margin-top:0; font-size:9.2pt; line-height:1.55;">
  <p style="margin:0 0 8px 0;"><strong>To:</strong> The Branch Manager, Trade Finance Department<br>
  {{ $doc['bank']['bank_name'] ?? '[Authorized Dealer Bank Name]' }} @if(!empty($doc['bank']['branch_name'])) - {{ $doc['bank']['branch_name'] }} @endif</p>
  <p style="margin:0 0 8px 0;"><strong>Subject:</strong> Submission of export documents for collection / negotiation under Invoice No. <span class="mono">{{ $doc['document_number'] }}</span> for {{ $doc['currency_code'] }} {{ number_format((float) $doc['total_amount'], 2) }}.</p>
  <p style="margin:0 0 8px 0;">Dear Sir/Madam, we enclose the following exporter-prepared commercial records relating to our shipment to <strong>{{ $doc['buyer']['company_name'] ?? 'Buyer' }}</strong>:</p>
  <table class="items">
    <thead>
      <tr>
        <th style="width:8%;">#</th>
        <th style="width:52%;">Document Description</th>
        <th style="width:20%;">Originals</th>
        <th style="width:20%;">Copies</th>
      </tr>
    </thead>
    <tbody>
      <tr><td>1</td><td>Signed Commercial / Export Invoice</td><td>[ ]</td><td>[ ]</td></tr>
      <tr><td>2</td><td>Packing List</td><td>[ ]</td><td>[ ]</td></tr>
      <tr><td>3</td><td>Bill of Lading / Air Waybill (Carrier-Issued)</td><td>[ ]</td><td>[ ]</td></tr>
      <tr><td>4</td><td>Bill of Exchange (First &amp; Second)</td><td>[ ]</td><td>[ ]</td></tr>
      <tr><td>5</td><td>Certificate of Origin / Inspection / Insurance (if applicable)</td><td>[ ]</td><td>[ ]</td></tr>
    </tbody>
  </table>
  <p class="small muted" style="margin:8px 0 0 0;">Note: Tick actual enclosures prior to bank submission. Proceeds to be credited per AD Code / account instructions.</p>
</div>
@endsection
