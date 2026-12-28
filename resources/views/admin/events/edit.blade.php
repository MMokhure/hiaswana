@extends('admin.layouts.app')
@section('title', 'Edit Event')

@section('content')
<div class="d-flex align-items-center gap-2 mb-4">
  <a href="{{ route('admin.events.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
  <h5 class="mb-0 fw-semibold">Edit Event</h5>
</div>

<div class="card border-0 shadow-sm" style="max-width:700px;">
  <div class="card-body p-4">
    <form method="POST" action="{{ route('admin.events.update', $event) }}" enctype="multipart/form-data">
      @csrf @method('PUT')
      @include('admin.events._form')
      <div class="d-flex gap-2 mt-4">
        <button type="submit" class="btn btn-primary">Save Changes</button>
        <a href="{{ route('admin.events.index') }}" class="btn btn-outline-secondary">Cancel</a>
      </div>
    </form>
  </div>
</div>

<div class="card border-0 shadow-sm mt-4" style="max-width:700px;" id="sponsors">
  <div class="card-body p-4">
    <h6 class="fw-semibold mb-1">Sponsors and partners</h6>
    <p class="small text-muted">Their logos show with this event on the website, highest level first.</p>
    @foreach($event->sponsorsInOrder() as $sponsor)
    <div class="d-flex align-items-center gap-3 py-2 border-top">
      <div class="d-flex align-items-center justify-content-center" style="width:90px;height:50px;flex:none">
        @if($sponsor->logo)<img src="{{ $sponsor->logoUrl() }}" alt="" style="max-width:100%;max-height:100%">@endif
      </div>
      <div class="flex-grow-1" style="min-width:0"><div class="fw-medium">{{ $sponsor->name }}</div><div class="small text-muted">{{ $sponsor->levelLabel() }}</div></div>
      <form method="POST" action="{{ route('admin.events.sponsors.destroy', [$event, $sponsor]) }}" data-confirm="Remove {{ $sponsor->name }}?">
        @csrf @method('DELETE')
        <button class="btn btn-sm btn-outline-danger" title="Remove" aria-label="Remove {{ $sponsor->name }}"><i class="bi bi-trash"></i></button>
      </form>
    </div>
    @endforeach
    <form method="POST" action="{{ route('admin.events.sponsors.store', $event) }}" enctype="multipart/form-data" class="row g-3 mt-2">
      @csrf
      @if($errors->sponsor->any())<div class="col-12"><div class="alert alert-danger mb-0">{{ $errors->sponsor->first() }}</div></div>@endif
      <div class="col-md-7">
        <label class="form-label" for="sponsor_name">Name</label>
        <input id="sponsor_name" name="name" class="form-control" required maxlength="255">
      </div>
      <div class="col-md-5">
        <label class="form-label" for="sponsor_level">Level</label>
        <select id="sponsor_level" name="level" class="form-select">
          @foreach(\App\Models\EventSponsor::LEVELS as $k => $label)<option value="{{ $k }}" @selected($k === 'sponsor')>{{ $label }}</option>@endforeach
        </select>
      </div>
      <div class="col-12">
        <label class="form-label" for="sponsor_logo">Logo</label>
        <input type="file" id="sponsor_logo" name="logo" accept="image/*" class="form-control" required>
        <div class="form-text">Best on a white or clear background. Up to 2 MB.</div>
      </div>
      <div class="col-12"><button class="btn btn-primary">Add sponsor</button></div>
    </form>
  </div>
</div>
@endsection
