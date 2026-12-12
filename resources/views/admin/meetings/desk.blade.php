@extends('admin.layouts.app')
@section('title', 'Check-in Desk')

@section('content')
<div class="d-flex align-items-center gap-2 mb-4">
  <a href="{{ route('admin.meetings.show', $meeting) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
  <div>
    <h5 class="mb-0 fw-semibold">Check-in: {{ $meeting->title }}</h5>
    <small class="text-muted">{{ $meeting->starts_at->format('l, d M Y H:i') }}</small>
  </div>
  <div class="ms-auto text-end">
    <div class="fs-3 fw-bold lh-1">{{ $stats['checked_in'] }} <span class="fs-6 text-muted fw-normal">/ {{ $stats['attending'] }} expected</span></div>
    <small class="text-muted">checked in</small>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    @if($scan = session('scan'))
      @php $cls = ['success' => 'success', 'warning' => 'warning', 'error' => 'danger'][$scan['result']]; @endphp
      <div class="alert alert-{{ $cls }} d-flex gap-3 align-items-center" id="scanResult">
        <i class="bi {{ $scan['result'] === 'success' ? 'bi-check-circle-fill' : ($scan['result'] === 'warning' ? 'bi-exclamation-circle-fill' : 'bi-x-circle-fill') }} fs-1"></i>
        <div>
          <div class="fw-bold fs-5">{{ $scan['message'] }}</div>
          @isset($scan['member'])
            <div>{{ $scan['member']['number'] }} &middot; {{ $scan['member']['category'] }} &middot;
              <span class="badge {{ $scan['member']['good'] ? 'bg-success' : 'bg-danger' }}">{{ $scan['member']['standing'] }}</span></div>
          @endisset
        </div>
      </div>
    @endif

    <div class="card border-0 shadow-sm">
      <div class="card-body p-4">
        <form method="POST" action="{{ route('admin.meetings.scan', $meeting) }}">
          @csrf
          <label for="code" class="form-label fw-semibold">Scan entry pass or type code</label>
          <div class="input-group input-group-lg">
            <span class="input-group-text"><i class="bi bi-qr-code-scan"></i></span>
            <input id="code" name="code" class="form-control" autocomplete="off" autofocus required
                   placeholder="QR scan, 8-character code, or membership number">
            <button class="btn btn-success">Check in</button>
          </div>
          <div class="form-text">A USB or Bluetooth QR scanner types straight into this box. You can also type the code under the member's QR, or their membership number.</div>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white fw-semibold">Recent check-ins</div>
      <ul class="list-group list-group-flush">
        @forelse($recent as $inv)
          <li class="list-group-item d-flex justify-content-between">
            <span>{{ $inv->member->full_name }} <small class="text-muted">{{ $inv->member->membership_number }}</small></span>
            <small class="text-muted">{{ $inv->checked_in_at->format('H:i') }}</small>
          </li>
        @empty
          <li class="list-group-item text-muted">Nobody checked in yet.</li>
        @endforelse
      </ul>
    </div>
  </div>
</div>
@endsection
