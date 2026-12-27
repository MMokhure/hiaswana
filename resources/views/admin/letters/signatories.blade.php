@extends('admin.layouts.app')
@section('title', 'Letter Signatories')

@section('content')
@if($errors->any())
  <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="d-flex align-items-center flex-wrap gap-2 mb-3">
  <a href="{{ route('admin.letters.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
  <div>
    <h5 class="fw-semibold mb-0">Who signs letters</h5>
    <div class="small text-muted">The people who sign HIASWANA letters, with their signatures. The default signs membership confirmation letters and is picked first for new letters.</div>
  </div>
  <button class="btn btn-sm btn-primary ms-auto" data-bs-toggle="modal" data-bs-target="#sigNew"><i class="bi bi-plus-lg me-1"></i>Add signatory</button>
</div>

<div class="row g-3">
  @forelse($signatories as $s)
    <div class="col-md-6 col-xl-4">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body">
          <div class="sig-box mb-3">
            @if($uri = $s->signatureDataUri())
              <img src="{{ $uri }}" alt="Signature of {{ $s->name }}">
            @else
              <span class="text-muted small"><i class="bi bi-pen me-1"></i>No signature uploaded: letters are signed by hand</span>
            @endif
          </div>
          <div class="fw-semibold">{{ $s->name }} @if($s->is_default)<span class="badge bg-primary-subtle text-primary-emphasis ms-1">Default</span>@endif</div>
          <div class="small text-muted">{{ $s->title ?: '—' }}</div>
          <div class="small text-muted mt-1">Signed {{ $s->letters_count }} letter(s)</div>
        </div>
        <div class="card-footer bg-white d-flex gap-2">
          <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#sig{{ $s->id }}"><i class="bi bi-pencil me-1"></i>Edit</button>
          @unless($s->is_default)
            <form method="POST" action="{{ route('admin.letters.signatories.update', $s) }}">@csrf @method('PUT')
              <input type="hidden" name="name" value="{{ $s->name }}"><input type="hidden" name="title" value="{{ $s->title }}"><input type="hidden" name="is_default" value="1">
              <button class="btn btn-sm btn-outline-primary">Make default</button></form>
          @endunless
          <form method="POST" action="{{ route('admin.letters.signatories.destroy', $s) }}" class="ms-auto" data-confirm="Remove {{ $s->name }} from the list? Letters they already signed keep their signature." data-confirm-title="Remove signatory">
            @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" aria-label="Remove"><i class="bi bi-trash"></i></button>
          </form>
        </div>
      </div>
    </div>
  @empty
    <div class="col-12"><div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">
      <i class="bi bi-pen fs-2 d-block mb-2"></i>No signatories yet. Add the person who signs letters (for example the Secretary General) and upload their signature.
    </div></div></div>
  @endforelse
</div>

@foreach($signatories->concat([new \App\Models\LetterSignatory()]) as $s)
<div class="modal fade" id="{{ $s->exists ? 'sig' . $s->id : 'sigNew' }}" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" enctype="multipart/form-data" action="{{ $s->exists ? route('admin.letters.signatories.update', $s) : route('admin.letters.signatories.store') }}" class="modal-content">
      @csrf @if($s->exists) @method('PUT') @endif
      <div class="modal-header"><h5 class="modal-title"><i class="bi bi-pen"></i>{{ $s->exists ? 'Edit ' . $s->name : 'Add signatory' }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label small fw-semibold">Full name</label><input name="name" class="form-control" required maxlength="255" value="{{ $s->name }}" placeholder="e.g. Dr Neo Kgosi"></div>
        <div class="mb-3"><label class="form-label small fw-semibold">Title</label><input name="title" class="form-control" maxlength="255" value="{{ $s->title }}" placeholder="e.g. Secretary General, HIASWANA"></div>
        <label class="form-label small fw-semibold">Signature</label>
        @include('admin.letters._signature-upload', ['current' => $s->signatureDataUri(), 'key' => $s->id ?? 'new'])
        @if($s->signature_path)
          <div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="remove_signature" value="1" id="rm{{ $s->id }}"><label class="form-check-label small" for="rm{{ $s->id }}">Remove the signature</label></div>
        @endif
        <div class="form-check form-switch mt-3"><input class="form-check-input" type="checkbox" name="is_default" value="1" id="def{{ $s->id ?? 'n' }}" @checked($s->is_default)><label class="form-check-label small" for="def{{ $s->id ?? 'n' }}">Default signatory (signs membership confirmation letters)</label></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save</button></div>
    </form>
  </div>
</div>
@endforeach
@endsection
