@extends('admin.layouts.app')
@section('title', 'Meetings & AGM')

@section('content')
<div class="d-flex align-items-center mb-4">
  <h5 class="mb-0 fw-semibold">Meetings &amp; AGM</h5>
  <a href="{{ route('admin.meetings.create') }}" class="btn btn-primary btn-sm ms-auto"><i class="bi bi-plus-lg me-1"></i>New Meeting</a>
</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light"><tr>
        <th class="ps-3">Meeting</th><th>Date</th><th>Status</th><th>Invited</th><th>Attending</th><th>Checked in</th><th></th>
      </tr></thead>
      <tbody>
      @forelse($meetings as $m)
        <tr>
          <td class="ps-3">
            <a href="{{ route('admin.meetings.show', $m) }}" class="fw-semibold text-decoration-none">{{ $m->title }}</a>
            <div class="small text-muted">{{ $m->typeLabel() }}@if($m->venue) &middot; {{ $m->venue }}@endif</div>
          </td>
          <td class="text-nowrap">{{ $m->starts_at->format('M d, Y H:i') }}</td>
          <td>
            @php $cls = ['open'=>'bg-success','draft'=>'bg-secondary','closed'=>'bg-dark'][$m->status] ?? 'bg-secondary'; @endphp
            <span class="badge {{ $cls }}">{{ ucfirst($m->status) }}</span>
          </td>
          <td>{{ $m->invitations_count }}</td>
          <td>{{ $m->attending_count }}</td>
          <td>{{ $m->checked_in_count }}</td>
          <td class="text-end pe-3 text-nowrap">
            <a href="{{ route('admin.meetings.desk', $m) }}" class="btn btn-sm btn-outline-success" title="Check-in desk"><i class="bi bi-qr-code-scan"></i></a>
            <a href="{{ route('admin.meetings.show', $m) }}" class="btn btn-sm btn-outline-secondary" title="Manage"><i class="bi bi-eye"></i></a>
          </td>
        </tr>
      @empty
        <tr><td colspan="7" class="text-center text-muted py-4">No meetings yet. Create your AGM to start sending invitations.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
<div class="mt-3">{{ $meetings->links() }}</div>
@endsection
