@extends('admin.layouts.app')
@section('title', 'Document Library')

@section('content')
<div class="d-flex flex-wrap align-items-center gap-2 mb-4">
  <h5 class="mb-0 fw-semibold">Document Library</h5>
  <a href="{{ route('documents.index') }}" target="_blank" class="small ms-2">View public page <i class="bi bi-box-arrow-up-right"></i></a>
  <a href="{{ route('admin.documents.create') }}" class="btn btn-primary btn-sm ms-auto"><i class="bi bi-upload me-1"></i>Upload document</a>
</div>

<form class="d-flex flex-wrap gap-2 mb-3" method="GET">
  <input name="search" value="{{ request('search') }}" class="form-control form-control-sm" style="max-width:240px" placeholder="Search">
  <select name="category" class="form-select form-select-sm" style="max-width:220px">
    <option value="">All categories</option>
    @foreach(\App\Models\Document::CATEGORIES as $k => $v)<option value="{{ $k }}" @selected(request('category') === $k)>{{ $v }}</option>@endforeach
  </select>
  <select name="visibility" class="form-select form-select-sm" style="max-width:160px">
    <option value="">Public &amp; internal</option>
    <option value="public" @selected(request('visibility') === 'public')>Public</option>
    <option value="internal" @selected(request('visibility') === 'internal')>Internal</option>
  </select>
  <button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i></button>
</form>

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light"><tr><th class="ps-3">Document</th><th>Category</th><th>Date</th><th>Visibility</th><th>File</th><th class="text-end pe-3"></th></tr></thead>
      <tbody>
      @forelse($documents as $d)
        <tr>
          <td class="ps-3">
            <div class="fw-semibold"><i class="bi {{ $d->icon() }} me-1 text-primary"></i>{{ $d->title }}</div>
            @if($d->meeting)<div class="small text-muted">Meeting: {{ $d->meeting->title }}</div>@endif
          </td>
          <td><small>{{ $d->categoryLabel() }}</small></td>
          <td><small>{{ $d->document_date?->format('d M Y') ?? '—' }}</small></td>
          <td><span class="badge {{ $d->visibility === 'public' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($d->visibility) }}</span></td>
          <td><small class="text-muted">{{ $d->sizeLabel() }}</small></td>
          <td class="text-end pe-3 text-nowrap">
            <a href="{{ route('admin.documents.download', $d) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-download"></i></a>
            <a href="{{ route('admin.documents.edit', $d) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
            <form method="POST" action="{{ route('admin.documents.destroy', $d) }}" class="d-inline" onsubmit="return confirm('Delete this document and its file?')">@csrf @method('DELETE')
              <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
      @empty
        <tr><td colspan="6" class="text-center text-muted py-4">No documents yet. Upload the constitution, past minutes and financial statements to start the library.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
<div class="mt-3">{{ $documents->links() }}</div>
@endsection
