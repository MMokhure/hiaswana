{{-- Shared form fields for Slides create/edit --}}
@php $slide = $slide ?? null; @endphp

<div class="row g-3">
  <div class="col-md-6">
    <label class="form-label fw-semibold">Location <span class="text-danger">*</span></label>
    <select name="location" class="form-select @error('location') is-invalid @enderror" required>
      <option value="hero"  {{ old('location', $slide?->location) === 'hero'  ? 'selected' : '' }}>Hero Slideshow (Homepage Banner)</option>
      <option value="about" {{ old('location', $slide?->location) === 'about' ? 'selected' : '' }}>About Section Slideshow</option>
    </select>
    @error('location')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-3">
    <label class="form-label fw-semibold">Sort Order</label>
    <input type="number" name="sort_order" min="0" class="form-control @error('sort_order') is-invalid @enderror"
           value="{{ old('sort_order', $slide?->sort_order ?? 0) }}">
    @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-3 d-flex align-items-end">
    <div class="form-check form-switch mb-2">
      <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1"
             {{ old('is_active', $slide?->is_active ?? true) ? 'checked' : '' }}>
      <label class="form-check-label fw-semibold" for="is_active">Active</label>
    </div>
  </div>
</div>

<div class="mb-3 mt-3">
  <label class="form-label fw-semibold">Title <span class="text-muted small fw-normal">(optional)</span></label>
  <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
         value="{{ old('title', $slide?->title) }}" placeholder="Slide caption title">
  @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
  <label class="form-label fw-semibold">Subtitle <span class="text-muted small fw-normal">(optional)</span></label>
  <textarea name="subtitle" rows="2" class="form-control @error('subtitle') is-invalid @enderror"
            placeholder="Short description shown on slide">{{ old('subtitle', $slide?->subtitle) }}</textarea>
  @error('subtitle')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
  <label class="form-label fw-semibold">Slide Media @if(!$slide)<span class="text-danger">*</span>@endif</label>
  <div class="row g-2">
    <div class="col-md-6">
      <label class="form-label small">Image (optional)</label>
      <input type="file" name="image" accept="image/*" class="form-control @error('image') is-invalid @enderror" id="imageInput">
    </div>
    <div class="col-md-6">
      <label class="form-label small">Video (optional, mp4/webm/ogg)</label>
      <input type="file" name="video" accept="video/*" class="form-control @error('video') is-invalid @enderror" id="videoInput">
    </div>
  </div>
  @if($slide?->image_path)
    <div class="form-check mt-2">
      <input class="form-check-input" type="checkbox" name="remove_image" id="remove_slide_image" value="1">
      <label class="form-check-label" for="remove_slide_image">Remove current image</label>
    </div>
  @endif
  @if($slide?->video_path)
    <div class="form-check mt-2">
      <input class="form-check-input" type="checkbox" name="remove_video" id="remove_slide_video" value="1">
      <label class="form-check-label" for="remove_slide_video">Remove current video</label>
    </div>
  @endif
  <div class="form-text">Upload an image or a video. For videos, prefer MP4/WebM and keep the file size reasonable.</div>
  @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
  @error('video')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

@php
  $media = $slide ? ($slide->type === 'video' ? $slide->media_url : ($slide->image_path ? $slide->image_url : null)) : null;
@endphp
<div class="framer" id="framer" data-src="{{ $media }}" data-type="{{ $slide?->type ?? 'image' }}" {{ $media ? '' : 'hidden' }}>
  <div class="fw-semibold mb-1">Position the photo</div>
  <p class="form-text mt-0 mb-2" id="framerHelp">Drag the photo to place it. Zoom in to move it more freely. This is how it will look on the website.</p>
  <div class="framer-views">
    <figure>
      <div class="framer-view is-wide" tabindex="0" role="group" aria-label="Photo on a computer. Arrow keys move it." aria-describedby="framerHelp">
        <div class="framer-text"><strong></strong><span></span></div>
      </div>
      <figcaption>Computer</figcaption>
    </figure>
    <figure>
      <div class="framer-view is-phone" tabindex="0" role="group" aria-label="Photo on a phone. Arrow keys move it." aria-describedby="framerHelp">
        <div class="framer-text"><strong></strong><span></span></div>
      </div>
      <figcaption>Phone</figcaption>
    </figure>
  </div>
  <div class="d-flex align-items-center gap-3 mt-2">
    <label for="zoom" class="form-label small mb-0">Zoom</label>
    <input type="range" class="form-range" name="zoom" id="zoom" min="100" max="250" value="{{ old('zoom', $slide?->zoom ?? 100) }}">
    <button type="button" class="btn btn-sm btn-outline-secondary flex-shrink-0" id="framerReset">Reset</button>
  </div>
  <input type="hidden" name="position_x" id="positionX" value="{{ old('position_x', $slide?->position_x ?? 50) }}">
  <input type="hidden" name="position_y" id="positionY" value="{{ old('position_y', $slide?->position_y ?? 0) }}">
  @foreach(['position_x', 'position_y', 'zoom'] as $field)
    @error($field)<div class="text-danger small">{{ $message }}</div>@enderror
  @endforeach
</div>

@push('styles')
<style>
  .framer-views { display: flex; align-items: flex-start; gap: 20px; }
  .framer-views figure { margin: 0; min-width: 0; }
  /* Widths in proportion to the frames' shapes, so both previews are equally tall */
  .framer-views figure:first-child { flex: 1.99; }
  .framer-views figure:last-child { flex: .54; }
  .framer-views figcaption { margin-top: 6px; font-size: .8rem; color: #6c757d; text-align: center; }
  .framer-view { position: relative; overflow: hidden; container-type: inline-size; border-radius: 0 0 12px 12px; background: #0a0f1c; cursor: grab; touch-action: none; user-select: none; }
  .framer-view.is-dragging { cursor: grabbing; }
  .framer-view:focus-visible { outline: 3px solid #47c4f2; outline-offset: 3px; }
  .framer-view :is(img, video) { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; object-position: var(--x) var(--y); transform: scale(var(--zoom)); transform-origin: var(--x) var(--y); pointer-events: none; }
  .framer-view::after { content: ""; position: absolute; inset: 0; pointer-events: none; }
  .framer-text { position: absolute; z-index: 1; left: 0; right: 0; bottom: 0; color: #fff; pointer-events: none; }
  .framer-text strong { display: block; font-family: Raleway, sans-serif; font-weight: 700; line-height: 1.08; text-wrap: balance; }
  .framer-text span { display: block; opacity: .9; line-height: 1.5; }
  /* Sizes and shading follow the home page banner (.show-full in theme.css) */
  .is-wide { aspect-ratio: 1440 / 724; }
  .is-wide::after { background: linear-gradient(90deg, rgba(8,12,22,.78), rgba(8,12,22,.45) 34%, rgba(8,12,22,0) 62%), linear-gradient(0deg, rgba(8,12,22,.82), rgba(8,12,22,.3) 26%, rgba(8,12,22,0) 46%); }
  .is-wide .framer-text { padding: 0 7.5cqw 5cqw; }
  .is-wide strong { max-width: 15ch; margin-bottom: 1.2cqw; font-size: 4.3cqw; }
  .is-wide span { max-width: 46ch; font-size: 1.4cqw; }
  .is-phone { aspect-ratio: 375 / 700; }
  .is-phone::after { background: linear-gradient(0deg, rgba(8,12,22,.94), rgba(8,12,22,.74) 34%, rgba(8,12,22,0) 68%); }
  .is-phone .framer-text { padding: 0 4.3cqw 9cqw; }
  .is-phone strong { margin-bottom: 2.6cqw; font-size: 8.8cqw; }
  .is-phone span { font-size: 4.3cqw; }
  /* About section: smaller frame, all corners round */
  .framer.is-about figure:first-child { flex: 1.25; }
  .framer.is-about figure:last-child { flex: .715; }
  .framer.is-about .framer-views { max-width: 720px; }
  .is-about .framer-view { border-radius: 12px; }
  .is-about .is-wide { aspect-ratio: 624 / 499; }
  .is-about .is-phone { aspect-ratio: 343 / 480; }
  .is-about .framer-view::after { background: linear-gradient(0deg, rgba(8,12,24,.8), rgba(8,12,24,.58) 24%, rgba(8,12,24,0) 46%); }
  .is-about .framer-text { padding: 0 3.9cqw 3.9cqw; }
  .is-about strong { max-width: none; margin-bottom: 1cqw; font-size: 3cqw; }
  .is-about span { max-width: none; font-size: 2.45cqw; }
  .is-about .is-phone strong { font-size: 5.4cqw; }
  .is-about .is-phone span { font-size: 4.4cqw; }
  @@media (max-width: 575.98px) { .framer-views { flex-direction: column; } .framer-views figure:first-child { width: 100%; } .framer-views figure:last-child { width: 55%; align-self: center; } }
</style>
@endpush

@push('scripts')
<script>
(() => {
  const framer = document.getElementById('framer');
  const views = [...framer.querySelectorAll('.framer-view')];
  const form = framer.closest('form');
  const field = { x: form.position_x, y: form.position_y, zoom: form.zoom };
  let at = { x: +field.x.value, y: +field.y.value };
  let blob = null;

  const show = () => {
    field.x.value = Math.round(at.x);
    field.y.value = Math.round(at.y);
    framer.style.setProperty('--x', `${at.x}%`);
    framer.style.setProperty('--y', `${at.y}%`);
    framer.style.setProperty('--zoom', field.zoom.value / 100);
  };
  const reset = () => {
    at = { x: 50, y: 0 };
    field.zoom.value = 100;
    show();
  };

  const load = (src, type) => {
    framer.hidden = !src;
    views.forEach((view) => {
      view.querySelector('img, video')?.remove();
      if (!src) return;
      const media = document.createElement(type === 'video' ? 'video' : 'img');
      if (type === 'video') Object.assign(media, { muted: true, loop: true, autoplay: true, playsInline: true });
      else media.alt = '';
      media.src = src;
      view.prepend(media);
    });
  };

  // Moves the photo by a distance in pixels, stopping at its edges
  const move = (view, dx, dy) => {
    const media = view.querySelector('img, video');
    const width = media?.naturalWidth || media?.videoWidth;
    const height = media?.naturalHeight || media?.videoHeight;
    if (!width) return;
    const scale = Math.max(view.clientWidth / width, view.clientHeight / height) * field.zoom.value / 100;
    const spare = { x: width * scale - view.clientWidth, y: height * scale - view.clientHeight };
    const shift = (value, by, room) => (room < 1 ? value : Math.min(100, Math.max(0, value - by / room * 100)));
    at = { x: shift(at.x, dx, spare.x), y: shift(at.y, dy, spare.y) };
    show();
  };

  views.forEach((view) => {
    let last = null;
    view.addEventListener('pointerdown', (e) => {
      if (e.button) return;
      last = e;
      view.setPointerCapture(e.pointerId);
      view.classList.add('is-dragging');
    });
    view.addEventListener('pointermove', (e) => {
      if (!last || e.pointerId !== last.pointerId) return;
      move(view, e.clientX - last.clientX, e.clientY - last.clientY);
      last = e;
    });
    ['pointerup', 'pointercancel'].forEach((name) => view.addEventListener(name, () => {
      last = null;
      view.classList.remove('is-dragging');
    }));
    view.addEventListener('keydown', (e) => {
      const step = { ArrowLeft: [-8, 0], ArrowRight: [8, 0], ArrowUp: [0, -8], ArrowDown: [0, 8] }[e.key];
      if (!step) return;
      e.preventDefault();
      move(view, ...step);
    });
  });
  field.zoom.addEventListener('input', show);
  document.getElementById('framerReset').addEventListener('click', reset);

  // The website shows the video when a slide has both
  const pick = () => {
    if (blob) URL.revokeObjectURL(blob);
    const video = form.video.files[0];
    const file = video || form.image.files[0];
    blob = file ? URL.createObjectURL(file) : null;
    if (video || (file && framer.dataset.type !== 'video')) load(blob, video ? 'video' : 'image');
    else load(framer.dataset.src, framer.dataset.type);
    if (file) reset();
  };
  [form.image, form.video].forEach((input) => input.addEventListener('change', pick));

  const text = () => {
    framer.classList.toggle('is-about', form.location.value === 'about');
    views.forEach((view) => {
      view.querySelector('strong').textContent = form.title.value;
      view.querySelector('span').textContent = form.subtitle.value;
    });
  };
  [form.title, form.subtitle, form.location].forEach((input) => input.addEventListener('input', text));

  load(framer.dataset.src, framer.dataset.type);
  text();
  show();
})();
</script>
@endpush
