@if($whatsOn['past']->isNotEmpty())
<section id="past-events" class="section past-events">
  <div class="container">
    <div class="on-head">
      <h2>{{ $whatsOn['past']->every(fn ($e) => $e->category === 'conference') ? 'Our conferences' : 'Our past events' }}</h2>
      <a href="{{ url('/events') }}">All events <i class="bi bi-arrow-right"></i></a>
    </div>
    @foreach($whatsOn['past'] as $event)
    <article class="past-card {{ $event->image ? '' : 'past-card-plain' }}">
      @if($event->image)
      <div class="past-photo"><img src="{{ $event->imageUrl() }}" alt="{{ $event->title }}" loading="lazy"></div>
      @endif
      <div class="past-body">
        <h3>{{ $event->title }}</h3>
        @if($event->theme)<p class="on-theme">{{ $event->theme }}</p>@endif
        <ul class="on-meta">
          @if($event->event_date)<li><i class="bi bi-calendar-check"></i>{{ $event->dateLabel() }}</li>@endif
          @if($event->location)<li><i class="bi bi-geo-alt"></i>{{ $event->location }}</li>@endif
        </ul>
        @if($event->description)<p class="on-note">{{ Str::limit($event->description, 420) }}</p>@endif
        @if($event->link_url)
        <div class="on-actions"><a href="{{ $event->link_url }}" target="_blank" rel="noopener" class="btn btn-primary">{{ $event->category === "conference" ? "Visit the conference page" : "Read more" }} <i class="bi bi-box-arrow-up-right ms-1"></i></a></div>
        @endif
      </div>
    </article>
    @endforeach
  </div>
</section>
@endif
