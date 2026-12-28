{{-- Public notice for a members' meeting such as the AGM. Expects $meeting. --}}
<article class="on-card on-card-meeting">
  <div class="on-date" aria-hidden="true">
    <span class="on-date-day">{{ $meeting->starts_at->format('d') }}</span>
    <span class="on-date-month">{{ $meeting->starts_at->format('M Y') }}</span>
  </div>
  <div class="on-body">
    <span class="on-label">{{ $meeting->typeLabel() }}</span>
    <h3>{{ $meeting->title }}</h3>
    <ul class="on-meta">
      <li><i class="bi bi-calendar-event"></i>{{ $meeting->whenLabel() }}</li>
      @if($meeting->venue)<li><i class="bi bi-geo-alt"></i>{{ $meeting->venue }}</li>@endif
      @if($meeting->participationLabel())<li><i class="bi bi-people"></i>{{ $meeting->participationLabel() }}</li>@endif
      @if($meeting->rsvpOpen() && $meeting->rsvp_deadline)<li><i class="bi bi-reply"></i>Reply by {{ $meeting->rsvp_deadline->format('d F Y') }}</li>@endif
    </ul>
    <p class="on-note">
      @if($meeting->rsvpOpen() && $meeting->invitations()->exists())Members: reply using the personal link in your invitation email.@endif
      @if(in_array($meeting->type, ['agm', 'sgm']))Fees must be up to date to vote.@endif
    </p>
    @if($meeting->contactList())
    <div class="on-contacts">
      <p>For clarification, email:</p>
      <ul>
        @foreach($meeting->contactList() as $c)<li>{{ $c['name'] }} <a href="mailto:{{ $c['email'] }}?subject={{ rawurlencode($meeting->title) }}">{{ $c['email'] }}</a></li>@endforeach
      </ul>
    </div>
    @endif
    <div class="on-actions">
      <a href="{{ url('/membership') }}#payment" class="btn btn-accent">Pay membership fees</a>
      @if(! $meeting->contactList())<a href="{{ url('/contact') }}" class="btn btn-ghost">Ask a question</a>@endif
    </div>
  </div>
</article>
