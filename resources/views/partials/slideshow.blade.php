{{-- Photo slideshow with captions and controls. Behaviour is in main.js.
     Expects $slides (Slide models), $fallback (image names in assets/img, used
     when there are no slides), $label, $eager (load the first photo at once) and
     $stage (true: current slide in the centre, its neighbours angled beside it). --}}
@php
  $items = $slides->isNotEmpty()
      ? $slides->values()->map(fn ($s) => [
          'video' => $s->type === 'video' ? $s->media_url : null,
          'image' => $s->image_url, 'title' => $s->title, 'text' => $s->subtitle,
      ])
      : collect($fallback)->map(fn ($f) => ['video' => null, 'image' => asset('assets/img/' . $f), 'title' => null, 'text' => null]);
  $hasCaptions = $items->contains(fn ($i) => $i['title'] || $i['text']);
@endphp
<div class="show {{ $stage ? 'show-stage' : '' }}" data-slideshow role="region" aria-roledescription="carousel" aria-label="{{ $label }}">
  @if($stage)
  {{-- Tiny blurred copies of the photos light the backdrop --}}
  <div class="show-glows" aria-hidden="true">
    @foreach($items as $item)
    <div class="show-glow {{ $loop->first ? 'is-active' : '' }}">@if($item['image'])<img src="{{ $item['image'] }}" alt="">@endif</div>
    @endforeach
  </div>
  @endif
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
        <button type="button" class="show-bar {{ $loop->first ? 'is-active' : '' }}" aria-label="Show slide {{ $loop->iteration }} of {{ $loop->count }}{{ $item['title'] ? ': ' . $item['title'] : '' }}"><span></span></button>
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
