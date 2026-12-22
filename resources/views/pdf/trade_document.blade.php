<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{{ $meta['heading'] ?? 'COMMERCIAL DOCUMENT' }} - {{ $doc['document_number'] }}</title>
@include('pdf.partials.styles')
</head>
<body>
<div class="page-wrap family-{{ $family ?? 'international_trade' }}">
  @include('pdf.partials.header')
  @if($showParties ?? true)
    @include('pdf.partials.parties')
  @endif
  @include('pdf.partials.shipment_grid')

  @hasSection('body')
    @yield('body')
  @else
    <table class="items">
      <thead>
        <tr>
          <th style="width:5%;">#</th>
          <th style="width:45%;">Description</th>
          <th style="width:14%;">HS Code</th>
          <th class="num" style="width:12%;">Qty</th>
          <th class="num" style="width:12%;">Unit Price</th>
          <th class="num" style="width:12%;">Amount ({{ $doc['currency_code'] ?? 'USD' }})</th>
        </tr>
      </thead>
      <tbody>
        @forelse($doc['items'] ?? [] as $idx => $item)
        <tr>
          <td>{{ $idx + 1 }}</td>
          <td>{{ $item['description'] ?? '-' }}</td>
          <td class="mono">{{ $item['hs_code'] ?? '-' }}</td>
          <td class="num">{{ number_format((float) ($item['quantity'] ?? 0), 2) }} {{ $item['uom_code'] ?? '' }}</td>
          <td class="num">{{ number_format((float) ($item['unit_price'] ?? 0), 2) }}</td>
          <td class="num">{{ number_format((float) ($item['line_total'] ?? 0), 2) }}</td>
        </tr>
        @empty
        <tr>
          <td colspan="6" class="muted" style="text-align:center;">No line items recorded.</td>
        </tr>
        @endforelse
      </tbody>
    </table>
  @endif

  @if(!($hideFinancials ?? false))
    @include('pdf.partials.totals_and_bank')
  @endif

  @include('pdf.partials.footer_signature')
</div>
</body>
</html>
