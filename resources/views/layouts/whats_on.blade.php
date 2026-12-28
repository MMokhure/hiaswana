@if($whatsOn['meetings']->isNotEmpty() || $whatsOn['upcoming']->isNotEmpty())
<section id="coming-up" class="section whats-on">
  <div class="container">
    <div class="on-head">
      <h2>Coming up</h2>
      <a href="{{ url('/events') }}">All events <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="on-grid">
      @foreach($whatsOn['meetings'] as $meeting)
        @include('partials.meeting-notice')
      @endforeach
      @foreach($whatsOn['upcoming'] as $event)
      <article class="on-card on-card-event">
        <div class="on-date" aria-hidden="true">
          @if($event->event_date)
          <span class="on-date-day">{{ $event->event_date->format('d') }}</span>
          <span class="on-date-month">{{ $event->event_date->format('M Y') }}</span>
          @else
          <span class="on-date-month">Date to be announced</span>
          @endif
        </div>
        <div class="on-body">
          <span class="on-label">{{ $event->categoryLabel() }}</span>
          <h3>{{ $event->title }}</h3>
          @if($event->theme)<p class="on-theme">{{ $event->theme }}</p>@endif
          <ul class="on-meta">
            <li><i class="bi bi-calendar-event"></i>{{ $event->dateLabel() }}</li>
            @if($event->location)<li><i class="bi bi-geo-alt"></i>{{ $event->location }}</li>@endif
          </ul>
          @if($event->description)<p class="on-note">{{ Str::limit($event->description, 180) }}</p>@endif
          @if($event->link_url)
          <div class="on-actions"><a href="{{ $event->link_url }}" target="_blank" rel="noopener" class="btn btn-primary">Details and registration <i class="bi bi-box-arrow-up-right ms-1"></i></a></div>
          @endif
        </div>
      </article>
      @endforeach
    </div>
  </div>
</section>
@endif
