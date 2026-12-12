@extends('admin.layouts.app')
@section('title', $document->exists ? 'Edit Document' : 'Upload Document')

@section('content')
<div class="d-flex align-items-center mb-4">
  <a href="{{ route('admin.documents.index') }}" class="btn btn-sm btn-outline-secondary me-3"><i class="bi bi-arrow-left"></i></a>
  <h5 class="mb-0 fw-semibold">{{ $document->exists ? 'Edit document' : 'Upload a document' }}</h5>
</div>

@if($errors->any())
  <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<form method="POST" enctype="multipart/form-data" action="{{ $document->exists ? route('admin.documents.update', $document) : route('admin.documents.store') }}" class="card border-0 shadow-sm" style="max-width:820px">
  @csrf
  @if($document->exists) @method('PUT') @endif
  <div class="card-body row g-3">
    <div class="col-12"><label class="form-label">Title *</label>
      <input name="title" value="{{ old('title', $document->title) }}" class="form-control" required placeholder="e.g. HIASWANA Constitution (amended 2025)"></div>
    <div class="col-md-5"><label class="form-label">Category *</label>
      <select name="category" class="form-select">
        @foreach(\App\Models\Document::CATEGORIES as $k => $v)<option value="{{ $k }}" @selected(old('category', $document->category) === $k)>{{ $v }}</option>@endforeach
      </select></div>
    <div class="col-md-3"><label class="form-label">Date</label>
      <input type="date" name="document_date" value="{{ old('document_date', $document->document_date?->format('Y-m-d')) }}" class="form-control"></div>
    <div class="col-md-4"><label class="form-label">Visibility *</label>
      <select name="visibility" class="form-select">
        @foreach(\App\Models\Document::VISIBILITY as $k => $v)<option value="{{ $k }}" @selected(old('visibility', $document->visibility) === $k)>{{ $v }}</option>@endforeach
      </select></div>
    <div class="col-md-6"><label class="form-label">Related meeting</label>
      <select name="meeting_id" class="form-select">
        <option value="">None</option>
        @foreach($meetings as $m)<option value="{{ $m->id }}" @selected((string) old('meeting_id', $document->meeting_id) === (string) $m->id)>{{ $m->title }} ({{ $m->starts_at->format('Y') }})</option>@endforeach
      </select></div>
    <div class="col-md-6"><label class="form-label">File {{ $document->exists ? '(leave empty to keep current)' : '*' }}</label>
      <input type="file" name="file" class="form-control" {{ $document->exists ? '' : 'required' }} accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.odt,.ods,.txt,.csv,.jpg,.jpeg,.png">
      <div class="form-text">Up to 20 MB. @if($document->exists)Current: {{ $document->original_name }} ({{ $document->sizeLabel() }})@endif</div></div>
    <div class="col-12"><label class="form-label">Description</label>
      <textarea name="description" rows="3" class="form-control">{{ old('description', $document->description) }}</textarea></div>
  </div>
  <div class="card-footer bg-white text-end"><button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save</button></div>
</form>
@endsection
