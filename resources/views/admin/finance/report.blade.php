@extends('admin.layouts.app')
@section('title', 'Income Report')

@section('content')
<div class="d-flex flex-wrap align-items-center gap-2 mb-4">
  <h5 class="mb-0 fw-semibold">Income Report {{ $year }}</h5>
  <form method="GET" class="ms-3">
    <select name="year" class="form-select form-select-sm" onchange="this.form.submit()">
      @foreach($years as $y)<option @selected($y == $year)>{{ $y }}</option>@endforeach
    </select>
  </form>
  <div class="ms-auto d-flex gap-2">
    <a href="{{ route('admin.finance.report.csv', ['year' => $year]) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-filetype-csv me-1"></i>CSV</a>
    <a href="{{ route('admin.finance.report.pdf', ['year' => $year]) }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</a>
  </div>
</div>

<div class="row g-3 mb-4">
  @foreach([
    ['Total income', $grandTotal, 'primary', null],
    ['Membership fees', $membershipTotal, 'success', $paymentCount . ' verified ' . Str::plural('payment', $paymentCount)],
    ['Donations', $donationTotal, 'info', $donationCount . ' ' . Str::plural('donation', $donationCount)],
    ['Pending verification', $pendingTotal, 'warning', 'all years, not counted above'],
  ] as [$label, $value, $color, $sub])
  <div class="col-md-3">
    <div class="card border-0 shadow-sm h-100"><div class="card-body">
      <div class="text-muted small">{{ $label }}</div>
      <div class="fs-4 fw-bold text-{{ $color }}">{{ $currency }} {{ number_format($value, 2) }}</div>
      @if($sub)<div class="small text-muted">{{ $sub }}</div>@endif
    </div></div>
  </div>
  @endforeach
</div>

<div class="card border-0 shadow-sm mb-4">
  <div class="card-header bg-white fw-semibold">By month and membership category</div>
  <div class="table-responsive">
    <table class="table table-sm align-middle mb-0 text-end">
      <thead class="table-light"><tr>
        <th class="text-start ps-3">Month</th>
        @foreach($columns as $c)<th>{{ $c }}</th>@endforeach
        <th>Donations</th><th class="pe-3">Total</th>
      </tr></thead>
      <tbody>
      @foreach($months as $row)
        <tr class="{{ $row['total'] ? '' : 'text-muted' }}">
          <td class="text-start ps-3">{{ $row['label'] }}</td>
          @foreach($columns as $c)<td>{{ isset($row['by_category'][$c]) ? number_format($row['by_category'][$c], 2) : '–' }}</td>@endforeach
          <td>{{ $row['donations'] ? number_format($row['donations'], 2) : '–' }}</td>
          <td class="pe-3 fw-semibold">{{ $row['total'] ? number_format($row['total'], 2) : '–' }}</td>
        </tr>
      @endforeach
      </tbody>
      <tfoot class="table-light fw-bold"><tr>
        <td class="text-start ps-3">Total</td>
        @foreach($columns as $c)<td>{{ number_format($categoryTotals[$c], 2) }}</td>@endforeach
        <td>{{ number_format($donationTotal, 2) }}</td>
        <td class="pe-3">{{ number_format($grandTotal, 2) }}</td>
      </tr></tfoot>
    </table>
  </div>
</div>

<div class="card border-0 shadow-sm" style="max-width:520px">
  <div class="card-header bg-white fw-semibold">By payment method</div>
  <table class="table table-sm mb-0">
    @forelse($byMethod as $method => $amount)
      <tr><td class="ps-3">{{ $method }}</td><td class="text-end pe-3">{{ $currency }} {{ number_format($amount, 2) }}</td></tr>
    @empty
      <tr><td class="text-muted ps-3 py-3">No income recorded for {{ $year }}.</td></tr>
    @endforelse
  </table>
</div>
@endsection
