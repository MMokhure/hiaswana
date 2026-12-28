{{-- Photo slideshow with captions and controls. Behaviour is in main.js.
     Expects $slides (Slide models), $fallback (image names in assets/img, used
     when there are no slides), $label, $eager (load the first photo at once) and
     $captions (true: titles on the photo; false: a numbered index below it). --}}
@php
  $items = $slides->isNotEmpty()
      ? $slides->values()->map(fn ($s) => [
          'video' => $s->type === 'video' ? $s->media_url : null,
          'image' => $s->image_url, 'title' => $s->title, 'text' => $s->subtitle,
      ])
      : collect($fallback)->map(fn ($f) => ['video' => null, 'image' => asset('assets/img/' . $f), 'title' => null, 'text' => null]);
  $hasCaptions = $captions && $items->contains(fn ($i) => $i['title'] || $i['text']);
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
  @if($captions)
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
      @include('partials.slideshow-buttons')
    </div>
    @endif
  </div>
  @elseif($items->count() > 1)
  <div class="show-foot show-index {{ $items->count() > 4 ? 'is-long' : '' }}">
    <div class="container">
      @foreach($items as $item)
      <button type="button" class="show-bar {{ $loop->first ? 'is-active' : '' }}" aria-label="Show slide {{ $loop->iteration }} of {{ $loop->count }}{{ $item['title'] ? ': ' . $item['title'] : '' }}">
        <span></span>
        <b>{{ sprintf('%02d', $loop->iteration) }}</b>
        @if($item['title'])<em>{{ $item['title'] }}</em>@endif
      </button>
      @endforeach
      <div class="show-buttons">@include('partials.slideshow-buttons')</div>
    </div>
  </div>
  @endif
</div>
