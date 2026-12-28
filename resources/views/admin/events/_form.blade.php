{{-- Shared form fields for Events create/edit --}}
@php $event = $event ?? null; @endphp

<div class="mb-3">
  <label class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
  <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
         value="{{ old('title', $event?->title) }}" required>
  @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
  <label class="form-label fw-semibold" for="event_theme">Theme</label>
  <input type="text" id="event_theme" name="theme" maxlength="255" class="form-control @error('theme') is-invalid @enderror" value="{{ old('theme', $event?->theme) }}">
  <div class="form-text">Optional. The conference theme or tagline.</div>
  @error('theme')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
  <label class="form-label fw-semibold">Description</label>
  <textarea name="description" rows="4" class="form-control @error('description') is-invalid @enderror">{{ old('description', $event?->description) }}</textarea>
  @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="row g-3">
  <div class="col-md-6">
    <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
    <select name="category" class="form-select @error('category') is-invalid @enderror" required>
      @foreach(['workshops' => 'Workshops & Trainings', 'conference' => 'Conference', 'webinars' => 'Webinars', 'forums' => 'Forums'] as $val => $label)
        <option value="{{ $val }}" {{ old('category', $event?->category) === $val ? 'selected' : '' }}>{{ $label }}</option>
      @endforeach
    </select>
    @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-6">
    <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
    <select name="status" class="form-select @error('status') is-invalid @enderror" required>
      <option value="published" {{ old('status', $event?->status ?? 'published') === 'published' ? 'selected' : '' }}>Published</option>
      <option value="draft" {{ old('status', $event?->status) === 'draft' ? 'selected' : '' }}>Draft</option>
    </select>
  </div>
</div>

<div class="row g-3 mt-1">
  <div class="col-md-6">
    <label class="form-label fw-semibold">Start date</label>
    <input type="date" name="event_date" class="form-control @error('event_date') is-invalid @enderror"
           value="{{ old('event_date', $event?->event_date?->format('Y-m-d')) }}">
    @error('event_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-6">
    <label class="form-label fw-semibold" for="event_end_date">End date</label>
    <input type="date" id="event_end_date" name="end_date" class="form-control @error('end_date') is-invalid @enderror"
           value="{{ old('end_date', $event?->end_date?->format('Y-m-d')) }}">
    <div class="form-text">Leave empty for a one-day event.</div>
    @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-6">
    <label class="form-label fw-semibold">Location</label>
    <input type="text" name="location" class="form-control @error('location') is-invalid @enderror"
           value="{{ old('location', $event?->location) }}">
    @error('location')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-6">
    <label class="form-label fw-semibold" for="event_link">Web link</label>
    <input type="url" id="event_link" name="link_url" maxlength="500" placeholder="https://" class="form-control @error('link_url') is-invalid @enderror"
           value="{{ old('link_url', $event?->link_url) }}">
    <div class="form-text">Registration page. It shows as a Register button until the event is over.</div>
    @error('link_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
</div>

<div class="form-check mt-3">
  <input class="form-check-input" type="checkbox" name="show_on_home" id="show_on_home" value="1" {{ old('show_on_home', $event?->show_on_home) ? 'checked' : '' }}>
  <label class="form-check-label fw-semibold" for="show_on_home">Show on the home page</label>
  <div class="form-text mt-0">It appears under "Coming up", then moves to the past events by itself once it is over.</div>
</div>

<div class="mt-3">
  <label class="form-label fw-semibold">Image</label>
  @if($event?->image)
    <div class="mb-2">
      <img src="{{ $event->imageUrl() }}" alt="Current image" style="height:80px;object-fit:cover;border-radius:6px;">
      <small class="text-muted ms-2">Current image</small>
    </div>
  @endif
  <input type="file" name="image" accept="image/*" class="form-control @error('image') is-invalid @enderror"
         onchange="previewImage(this, 'event-image-preview')">
  <div id="event-image-preview" class="mt-2"></div>
  @if($event?->image)
    <div class="form-check mt-2">
      <input class="form-check-input" type="checkbox" name="remove_image" id="remove_event_image" value="1">
      <label class="form-check-label" for="remove_event_image">Remove current image</label>
    </div>
  @endif
  @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
