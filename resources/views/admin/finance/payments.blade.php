@extends('admin.layouts.app')
@section('title', 'Payments')

@section('content')
<div class="d-flex flex-wrap align-items-center gap-2 mb-4">
  <h5 class="mb-0 fw-semibold">Membership Payments</h5>
  <div class="ms-auto d-flex gap-2">
    <a href="{{ route('admin.payments.export', request()->query()) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-filetype-csv me-1"></i>Export CSV</a>
    <a href="{{ route('admin.finance.report') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-graph-up me-1"></i>Income Report</a>
  </div>
</div>

@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <a href="{{ route('admin.payments.index', ['status' => 'pending']) }}" class="text-decoration-none">
      <div class="card border-0 shadow-sm h-100 {{ $pendingCount ? 'border-start border-warning border-4' : '' }}">
        <div class="card-body">
          <div class="text-muted small">Waiting for verification</div>
          <div class="fs-3 fw-bold text-dark">{{ $pendingCount }}</div>
        </div>
      </div>
    </a>
  </div>
  <div class="col-md-4">
    <div class="card border-0 shadow-sm h-100"><div class="card-body">
      <div class="text-muted small">Verified (this filter)</div>
      <div class="fs-3 fw-bold text-success">{{ \App\Models\Member::feeCurrency() }} {{ number_format($totals['verified'], 2) }}</div>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="card border-0 shadow-sm h-100"><div class="card-body">
      <div class="text-muted small">Pending (this filter)</div>
      <div class="fs-3 fw-bold text-warning">{{ \App\Models\Member::feeCurrency() }} {{ number_format($totals['pending'], 2) }}</div>
    </div></div>
  </div>
</div>

@if($unmatched->isNotEmpty())
<div class="alert alert-warning">
  <strong><i class="bi bi-exclamation-triangle me-1"></i>{{ $unmatched->count() }} online payment(s) could not be matched to a member.</strong>
  The payer gave a membership number or email that was not found. Record each one against the right member with <em>Record payment</em> on the member's page.
  <ul class="mb-0 mt-2 small">
    @foreach($unmatched as $u)
      <li>{{ $u->completed_at?->format('d M Y') }}: {{ $u->payer_name }} ({{ $u->payer_email }}{{ $u->membership_number ? ', ' . $u->membership_number : '' }}), {{ $u->currency }} {{ number_format($u->amount, 2) }}, ref {{ $u->reference }}</li>
    @endforeach
  </ul>
</div>
@endif

<form class="card border-0 shadow-sm mb-3" method="GET">
  <div class="card-body row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label small mb-1">Search</label>
      <input name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Name, number, reference, receipt"></div>
    <div class="col-md-2"><label class="form-label small mb-1">Status</label>
      <select name="status" class="form-select form-select-sm">
        <option value="">All</option>
        @foreach(['pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Rejected'] as $k => $v)
          <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
        @endforeach
      </select></div>
    <div class="col-md-2"><label class="form-label small mb-1">Method</label>
      <select name="method" class="form-select form-select-sm">
        <option value="">All</option>
        @foreach(\App\Models\MembershipPayment::METHODS as $k => $v)
          <option value="{{ $k }}" @selected(request('method') === $k)>{{ $v }}</option>
        @endforeach
      </select></div>
    <div class="col-md-1"><label class="form-label small mb-1">Category</label>
      <select name="category" class="form-select form-select-sm">
        <option value="">All</option>
        @foreach(['Professional', 'Student', 'Associate', 'Institutional'] as $c)
          <option @selected(request('category') === $c)>{{ $c }}</option>
        @endforeach
      </select></div>
    <div class="col-md-1"><label class="form-label small mb-1">From</label><input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm"></div>
    <div class="col-md-1"><label class="form-label small mb-1">To</label><input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm"></div>
    <div class="col-md-2 d-flex gap-1">
      <button class="btn btn-primary btn-sm flex-fill"><i class="bi bi-funnel"></i> Filter</button>
      <a href="{{ route('admin.payments.index') }}" class="btn btn-outline-secondary btn-sm">Clear</a>
    </div>
  </div>
</form>

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light"><tr>
        <th class="ps-3">Paid on</th><th>Member</th><th>Amount</th><th>Method</th><th>Reference</th><th>Status</th><th>Receipt</th><th class="text-end pe-3">Actions</th>
      </tr></thead>
      <tbody>
      @forelse($payments as $p)
        <tr class="{{ $p->status === 'pending' ? 'table-warning' : '' }}">
          <td class="ps-3"><small>{{ $p->paid_on?->format('d M Y') ?? '—' }}</small></td>
          <td>
            @if($p->member)
              <a href="{{ route('admin.members.show', $p->member) }}" class="fw-semibold text-decoration-none">{{ $p->member->full_name }}</a>
              <div class="small text-muted">{{ $p->member->membership_number ?? 'No number yet' }} · {{ $p->member->category }}</div>
            @else <span class="text-muted">Deleted member</span> @endif
          </td>
          <td class="fw-semibold">{{ $p->currency }} {{ number_format($p->amount, 2) }}</td>
          <td><small>{{ $p->methodLabel() }}</small>@if($p->source === 'online')<span class="badge bg-info-subtle text-info-emphasis ms-1">online</span>@endif</td>
          <td><small>{{ $p->reference ?: '—' }}</small>
            @if($p->payment_proof)<a href="{{ Storage::url($p->payment_proof) }}" target="_blank" class="ms-1 small"><i class="bi bi-paperclip"></i>proof</a>@endif
          </td>
          <td>
            @php($cls = ['pending' => 'warning text-dark', 'verified' => 'success', 'rejected' => 'danger'][$p->status] ?? 'secondary')
            <span class="badge bg-{{ $cls }}">{{ ucfirst($p->status) }}</span>
            @if($p->status === 'verified' && $p->verifier)<div class="small text-muted">by {{ $p->verifier->name }}</div>@endif
          </td>
          <td>
            @if($p->receipt_number)
              <a href="{{ route('admin.payments.receipt', $p) }}" target="_blank" class="small text-decoration-none"><i class="bi bi-receipt me-1"></i>{{ $p->receipt_number }}</a>
            @else <small class="text-muted">—</small> @endif
          </td>
          <td class="text-end pe-3 text-nowrap">
            @if($p->status === 'pending' && $p->member)
              <form method="POST" action="{{ route('admin.members.payments.verify', [$p->member, $p]) }}" class="d-inline">@csrf
                <button class="btn btn-sm btn-success" title="Verify"><i class="bi bi-check-lg"></i> Verify</button>
              </form>
              <form method="POST" action="{{ route('admin.members.payments.reject', [$p->member, $p]) }}" class="d-inline" onsubmit="return confirm('Reject this payment?')">@csrf
                <button class="btn btn-sm btn-outline-danger" title="Reject"><i class="bi bi-x-lg"></i></button>
              </form>
            @elseif($p->receipt_number && $p->member?->email)
              <form method="POST" action="{{ route('admin.payments.email-receipt', $p) }}" class="d-inline">@csrf
                <button class="btn btn-sm btn-outline-secondary" title="Email receipt to member"><i class="bi bi-envelope"></i></button>
              </form>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="8" class="text-center text-muted py-4">No payments match.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
<div class="mt-3 d-flex justify-content-between align-items-center">
  <small class="text-muted">{{ $totals['count'] }} payment(s)</small>
  {{ $payments->links() }}
</div>
@endsection
