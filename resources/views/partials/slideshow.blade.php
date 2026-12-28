{{-- Photo slideshow with captions and controls. Behaviour is in main.js.
     Expects $slides (Slide models), $fallback (image names in assets/img, used
     when there are no slides), $label and $eager (load the first photo at once). --}}
@php
  // Uploaded files: use the address the visitor is on, so main.js may read their colours.
  $uploads = rtrim((string) config('filesystems.disks.public.url'), '/');
  $local = fn (string $url) => str_starts_with($url, $uploads . '/') ? asset('storage' . substr($url, strlen($uploads))) : $url;
  $items = $slides->isNotEmpty()
      ? $slides->values()->map(fn ($s) => [
          'video' => $s->type === 'video' ? $local($s->media_url) : null,
          'image' => $local($s->image_url), 'title' => $s->title, 'text' => $s->subtitle,
      ])
      : collect($fallback)->map(fn ($f) => ['video' => null, 'image' => asset('assets/img/' . $f), 'title' => null, 'text' => null]);
  $hasCaptions = $items->contains(fn ($i) => $i['title'] || $i['text']);
@endphp
<div class="show" data-slideshow role="region" aria-roledescription="carousel" aria-label="{{ $label }}">
  <div class="show-frame">
    @foreach($items as $item)
    <div class="show-slide {{ $loop->first ? 'is-active' : '' }}">
      @if($item['video'])
        <video muted loop playsinline preload="metadata" poster="{{ $item['image'] }}" src="{{ $item['video'] }}" aria-label="{{ $item['title'] ?: 'Video' }}"></video>
      @else
        <img src="{{ $item['image'] }}" alt="{{ $item['title'] ?: 'HIASWANA photo' }}" {!! $loop->first && $eager ? 'fetchpriority="high"' : 'loading="lazy"' !!}>
      @endif
    </div>
    @endforeach
  </div>
  @if($hasCaptions || $items->count() > 1)
  <div class="show-foot">
  @if($hasCaptions)
  <div class="show-captions">
    @foreach($items as $item)
    <div class="show-caption {{ $loop->first ? 'is-active' : '' }}">
      @if($item['title'])<p class="show-title">{{ $item['title'] }}</p>@endif
      @if($item['text'])<p class="show-text">{{ $item['text'] }}</p>@endif
    </div>
    @endforeach
  </div>
  @endif
  @if($items->count() > 1)
  <div class="show-controls">
    <div class="show-bars">
      @foreach($items as $item)
      <button type="button" class="show-bar {{ $loop->first ? 'is-active' : '' }}" aria-label="Show slide {{ $loop->iteration }} of {{ $loop->count }}"><span></span></button>
      @endforeach
    </div>
    <button type="button" class="show-btn" data-show="toggle" aria-label="Pause slideshow"><i class="bi bi-pause-fill"></i></button>
    <button type="button" class="show-btn" data-show="prev" aria-label="Previous slide"><i class="bi bi-arrow-left"></i></button>
    <button type="button" class="show-btn" data-show="next" aria-label="Next slide"><i class="bi bi-arrow-right"></i></button>
  </div>
  @endif
  </div>
  @endif
</div>
