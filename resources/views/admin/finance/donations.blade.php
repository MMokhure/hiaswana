@extends('admin.layouts.app')
@section('title', 'Donations')

@section('content')
<div class="d-flex flex-wrap align-items-center gap-2 mb-4">
  <h5 class="mb-0 fw-semibold">Donations &amp; Sponsorships</h5>
  <a href="{{ route('admin.donations.create') }}" class="btn btn-primary btn-sm ms-auto"><i class="bi bi-plus-lg me-1"></i>Record donation</a>
</div>

<form class="d-flex flex-wrap gap-2 mb-3" method="GET">
  <input name="search" value="{{ request('search') }}" class="form-control form-control-sm" style="max-width:280px" placeholder="Donor, organisation, purpose, receipt">
  <input name="year" type="number" value="{{ request('year') }}" class="form-control form-control-sm" style="max-width:110px" placeholder="Year">
  <button class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i></button>
  <span class="ms-auto align-self-center small text-muted">Total shown: <strong>{{ \App\Models\Member::feeCurrency() }} {{ number_format($total, 2) }}</strong></span>
</form>

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light"><tr>
        <th class="ps-3">Received</th><th>Donor</th><th>Purpose</th><th>Amount</th><th>Method</th><th>Receipt</th><th class="text-end pe-3"></th>
      </tr></thead>
      <tbody>
      @forelse($donations as $d)
        <tr>
          <td class="ps-3"><small>{{ $d->received_on->format('d M Y') }}</small></td>
          <td>
            <div class="fw-semibold">{{ $d->donor_name }}</div>
            <div class="small text-muted">{{ collect([$d->organisation, $d->donor_email, $d->member?->membership_number])->filter()->join(' · ') }}</div>
          </td>
          <td><small>{{ $d->purpose ?: '—' }}</small></td>
          <td class="fw-semibold">{{ $d->currency }} {{ number_format($d->amount, 2) }}</td>
          <td><small>{{ $d->methodLabel() }}</small>@if($d->source === 'online')<span class="badge bg-info-subtle text-info-emphasis ms-1">online</span>@endif</td>
          <td><a href="{{ route('admin.donations.receipt', $d) }}" target="_blank" class="small text-decoration-none"><i class="bi bi-receipt me-1"></i>{{ $d->receipt_number }}</a></td>
          <td class="text-end pe-3 text-nowrap">
            @if($d->donor_email)
              <form method="POST" action="{{ route('admin.donations.email-receipt', $d) }}" class="d-inline">@csrf
                <button class="btn btn-sm btn-outline-secondary" title="Email receipt"><i class="bi bi-envelope"></i></button>
              </form>
            @endif
            <a href="{{ route('admin.donations.edit', $d) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
            <form method="POST" action="{{ route('admin.donations.destroy', $d) }}" class="d-inline" onsubmit="return confirm('Delete this donation? Its receipt number will not be reused.')">@csrf @method('DELETE')
              <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
      @empty
        <tr><td colspan="7" class="text-center text-muted py-4">No donations recorded yet.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
<div class="mt-3">{{ $donations->links() }}</div>
@endsection
