@extends('admin.layouts.app')
@section('title', 'Email')

@section('content')
@include('admin.email._not-connected')

<div class="d-flex align-items-center flex-wrap gap-2 mb-3">
  <div>
    <h5 class="fw-semibold mb-0">Sent log</h5>
    <div class="small text-muted">Every email the portal sends: your own messages, broadcasts, invitations and automatic notices. Sending through: {{ $transport }}.</div>
  </div>
  <a href="{{ route('admin.email.create') }}" class="btn btn-primary btn-sm ms-auto"><i class="bi bi-pencil-square me-1"></i>Compose</a>
</div>

@if($failed30)
  <div class="alert alert-danger py-2 small"><i class="bi bi-x-octagon me-1"></i>{{ $failed30 }} email(s) failed in the last 30 days. <a href="{{ route('admin.email.index', ['status' => 'failed']) }}">Show failures</a></div>
@endif

<form class="row g-2 mb-3" method="GET">
  <div class="col-sm-5"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search recipient or subject"></div>
  <div class="col-sm-3">
    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
      <option value="">All statuses</option>
      <option value="sent" @selected(request('status') === 'sent')>Sent</option>
      <option value="failed" @selected(request('status') === 'failed')>Failed</option>
    </select>
  </div>
  <div class="col-auto"><button class="btn btn-sm btn-outline-secondary">Filter</button></div>
</form>

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
      <thead class="table-light"><tr><th class="ps-3">When</th><th>To</th><th>Subject</th><th>Type</th><th>By</th><th>Status</th></tr></thead>
      <tbody>
      @forelse($logs as $log)
        <tr>
          <td class="ps-3 small text-nowrap">{{ $log->created_at?->format('d M Y H:i') }}</td>
          <td class="small text-break" style="max-width:240px">{{ $log->recipients }}</td>
          <td class="small">{{ $log->subject }}</td>
          <td><span class="badge bg-light text-dark border">{{ $log->sourceLabel() }}</span></td>
          <td class="small text-muted">{{ $log->user?->name ?? 'System' }}</td>
          <td>
            @if($log->status === 'sent')
              <span class="badge bg-success-subtle text-success-emphasis">Sent</span>
            @else
              <button type="button" class="badge bg-danger border-0" data-bs-toggle="modal" data-bs-target="#err{{ $log->id }}">Failed <i class="bi bi-info-circle"></i></button>
              <div class="modal fade" id="err{{ $log->id }}" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
                  <div class="modal-header"><h6 class="modal-title"><i class="bi bi-exclamation-circle"></i>Why this email failed</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                  <div class="modal-body small">
                    <p class="mb-2"><strong>To:</strong> {{ $log->recipients }}<br><strong>Subject:</strong> {{ $log->subject }}</p>
                    <div class="bg-light border rounded p-2">{{ \App\Http\Controllers\Admin\EmailController::explain((string) $log->error) }}</div>
                  </div>
                  <div class="modal-footer"><a href="{{ route('admin.email.settings') }}" class="btn btn-sm btn-outline-secondary">Email Settings</a><button class="btn btn-sm btn-primary" data-bs-dismiss="modal">Close</button></div>
                </div></div>
              </div>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="6" class="text-center text-muted py-4">No emails yet.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
<div class="mt-3">{{ $logs->links() }}</div>
@endsection
