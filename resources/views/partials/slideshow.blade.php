{{-- Photo slideshow with captions. It changes by itself, or by swiping. Behaviour is in main.js.
     Expects $slides (Slide models), $fallback (image names in assets/img, used
     when there are no slides), $label, $eager (load the first photo at once) and
     $full (true: the home page banner, filling the screen). --}}
@php
  // Uploads on this site: use the visitor's own address for it, because
  // browsers only let the transitions read photos from the same address.
  $base = rtrim((string) config('filesystems.disks.public.url'), '/') . '/';
  $local = fn ($url) => $url && str_starts_with($url, $base) ? asset('storage/' . substr($url, strlen($base))) : $url;
  $items = $slides->isNotEmpty()
      ? $slides->values()->map(fn ($s) => [
          'video' => $s->type === 'video' ? $local($s->media_url) : null,
          'image' => $local($s->image_url), 'framing' => $s->framing, 'title' => $s->title, 'text' => $s->subtitle,
      ])
      : collect($fallback)->map(fn ($f) => ['video' => null, 'image' => asset('assets/img/' . $f), 'framing' => null, 'title' => null, 'text' => null]);
  $hasCaptions = $items->contains(fn ($i) => $i['title'] || $i['text']);
@endphp
<div class="show {{ $full ? 'show-full' : '' }}" data-slideshow role="region" aria-roledescription="carousel" aria-label="{{ $label }}">
  <div class="show-frame">
    @foreach($items as $item)
    <div class="show-slide {{ $loop->first ? 'is-active' : '' }}" @if($item['framing']) style="{{ $item['framing'] }}" @endif>
      @if($item['video'])
        <video muted loop playsinline preload="metadata" poster="{{ $item['image'] }}" src="{{ $item['video'] }}" aria-label="{{ $item['title'] ?: 'Video' }}"></video>
      @else
        <img src="{{ $item['image'] }}" alt="{{ $item['title'] ?: 'HIASWANA photo' }}" {!! $loop->first && $eager ? 'fetchpriority="high"' : 'loading="lazy"' !!}>
      @endif
    </div>
    @endforeach
  </div>
  @if($hasCaptions)
  <div class="show-foot"><div class="show-foot-in show-captions">
    @foreach($items as $item)
    <div class="show-caption {{ $loop->first ? 'is-active' : '' }}">
      @if($item['title'])<p class="show-title">{{ $item['title'] }}</p>@endif
      @if($item['text'])<p class="show-text">{{ $item['text'] }}</p>@endif
    </div>
    @endforeach
  </div></div>
  @endif
  @if($items->count() > 1)
  {{-- Not drawn on the page: appears only for people moving around by keyboard --}}
  <button type="button" class="show-pause visually-hidden-focusable">Pause slideshow</button>
  @endif
</div>
