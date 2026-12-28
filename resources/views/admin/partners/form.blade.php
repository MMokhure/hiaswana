@extends('admin.layouts.app')
@section('title', $partner->exists ? 'Edit Partner' : 'Add Partner')

@section('content')
<div class="d-flex align-items-center gap-2 mb-4">
  <a href="{{ route('admin.partners.index') }}" class="btn btn-sm btn-outline-secondary" aria-label="Back"><i class="bi bi-arrow-left"></i></a>
  <h5 class="mb-0 fw-semibold">{{ $partner->exists ? 'Edit Partner' : 'Add Partner' }}</h5>
</div>
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="card border-0 shadow-sm" style="max-width:700px">
  <div class="card-body p-4">
    <form method="POST" enctype="multipart/form-data" class="row g-3"
          action="{{ $partner->exists ? route('admin.partners.update', $partner) : route('admin.partners.store') }}">
      @csrf
      @if($partner->exists) @method('PUT') @endif
      <div class="col-12">
        <label class="form-label fw-semibold" for="name">Organisation <span class="text-danger">*</span></label>
        <input id="name" name="name" class="form-control" required maxlength="255" value="{{ old('name', $partner->name) }}">
      </div>
      <div class="col-12">
        <label class="form-label fw-semibold" for="headline">Agreement</label>
        <input id="headline" name="headline" class="form-control" maxlength="255" value="{{ old('headline', $partner->headline) }}" placeholder="Memorandum of Understanding on ...">
      </div>
      <div class="col-12">
        <label class="form-label fw-semibold" for="description">What you will do together</label>
        <textarea id="description" name="description" rows="4" maxlength="2000" class="form-control">{{ old('description', $partner->description) }}</textarea>
      </div>
      <div class="col-md-6">
        <label class="form-label fw-semibold" for="announced_on">Date announced</label>
        <input type="date" id="announced_on" name="announced_on" class="form-control" value="{{ old('announced_on', $partner->announced_on?->format('Y-m-d')) }}">
      </div>
      <div class="col-md-6">
        <label class="form-label fw-semibold" for="status">Status</label>
        <select id="status" name="status" class="form-select">
          @foreach(['published' => 'Published', 'draft' => 'Draft'] as $k => $label)
            <option value="{{ $k }}" {{ old('status', $partner->status) === $k ? 'selected' : '' }}>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-12">
        <label class="form-label fw-semibold" for="link_url">Web link</label>
        <input type="url" id="link_url" name="link_url" class="form-control" maxlength="500" placeholder="https://" value="{{ old('link_url', $partner->link_url) }}">
      </div>
      <div class="col-12">
        <label class="form-label fw-semibold" for="image">Photo</label>
        @if($partner->image)
          <div class="mb-2"><img src="{{ Storage::disk('public')->url($partner->image) }}" alt="Current photo" style="height:80px;border-radius:6px"></div>
          <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="remove_image" id="remove_image" value="1">
            <label class="form-check-label" for="remove_image">Remove current photo</label>
          </div>
        @endif
        <input type="file" id="image" name="image" accept="image/*" class="form-control">
        <div class="form-text">Optional, for example the signing ceremony. Up to 2 MB.</div>
      </div>
      <div class="col-12"><button class="btn btn-primary">Save</button></div>
    </form>
  </div>
</div>
@endsection
