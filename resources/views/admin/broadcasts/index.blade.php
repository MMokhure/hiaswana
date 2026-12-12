@extends('admin.layouts.app')
@section('title', 'Broadcasts')

@section('content')
<div class="d-flex align-items-center mb-4">
  <h5 class="mb-0 fw-semibold">Broadcasts</h5>
  <a href="{{ route('admin.broadcasts.create') }}" class="btn btn-primary btn-sm ms-auto"><i class="bi bi-megaphone me-1"></i>New Broadcast</a>
</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light"><tr>
        <th class="ps-3">Subject</th><th>Audience</th><th>Delivered</th><th>Sent</th><th>By</th><th></th>
      </tr></thead>
      <tbody>
      @forelse($broadcasts as $b)
        <tr>
          <td class="ps-3 fw-semibold">{{ $b->subject }}</td>
          <td><small>{{ $b->audienceLabel() }}</small></td>
          <td>
            {{ $b->sent_count }} / {{ $b->recipients_count }}
            @if($b->failed_count)<span class="badge bg-danger ms-1">{{ $b->failed_count }} failed</span>@endif
          </td>
          <td><small>{{ $b->sent_at?->format('M d, Y H:i') ?? 'Not sent' }}</small></td>
          <td><small>{{ $b->sender?->name ?? '—' }}</small></td>
          <td class="text-end pe-3"><a href="{{ route('admin.broadcasts.show', $b) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a></td>
        </tr>
      @empty
        <tr><td colspan="6" class="text-center text-muted py-4">No broadcasts yet.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
<div class="mt-3">{{ $broadcasts->links() }}</div>
@endsection
