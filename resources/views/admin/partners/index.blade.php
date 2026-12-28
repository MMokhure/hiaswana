@extends('admin.layouts.app')
@section('title', 'Partners')

@section('content')
<div class="d-flex justify-content-between align-items-center gap-2 mb-4">
  <h5 class="mb-0 fw-semibold">Partners and MOUs</h5>
  <a href="{{ route('admin.partners.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Add partner</a>
</div>
<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light"><tr><th class="ps-3">Partner</th><th>Announced</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        @forelse($partners as $partner)
        <tr>
          <td class="ps-3 fw-medium">{{ $partner->name }}</td>
          <td class="text-nowrap">{{ $partner->announced_on?->format('j M Y') ?? '—' }}</td>
          <td><span class="badge {{ $partner->status === 'published' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($partner->status) }}</span></td>
          <td class="text-nowrap">
            <a href="{{ route('admin.partners.edit', $partner) }}" class="btn btn-sm btn-outline-primary" title="Edit" aria-label="Edit {{ $partner->name }}"><i class="bi bi-pencil"></i></a>
            <form method="POST" action="{{ route('admin.partners.destroy', $partner) }}" class="d-inline" data-confirm="Delete this partner?">
              @csrf @method('DELETE')
              <button class="btn btn-sm btn-outline-danger" title="Delete" aria-label="Delete {{ $partner->name }}"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="4" class="text-center py-4 text-muted">No partners yet. <a href="{{ route('admin.partners.create') }}">Add one</a>.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
<div class="mt-3">{{ $partners->links() }}</div>
@endsection
