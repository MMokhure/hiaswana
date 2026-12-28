@extends('layouts.app')
@section('content')
<section class="page-hero section dark-background">
  <div class="container mt-5 py-5">
    <span class="badge bg-info text-dark mb-2">{{ $meeting->typeLabel() }}</span>
    <h1 class="display-6 fw-bold mb-2">{{ $meeting->title }}</h1>
    <p class="lead mb-0"><i class="bi bi-calendar-event me-1"></i> {{ $meeting->whenLabel() }}
      @if($meeting->venue)&nbsp;&middot;&nbsp;<i class="bi bi-geo-alt me-1"></i>{{ $meeting->venue }}@endif
      @if($meeting->participationLabel())&nbsp;&middot;&nbsp;<i class="bi bi-people me-1"></i>{{ $meeting->participationLabel() }}@endif</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="row justify-content-center g-4">
      <div class="col-lg-7">
        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

        <div class="card border-0 shadow-sm">
          <div class="card-body p-4">
            <p>Dear {{ $invitation->member->name }},</p>
            @if($meeting->description)<p>{!! nl2br(e($meeting->description)) !!}</p>@endif
            @if($meeting->agendaItems())
              <p style="margin-bottom:4px"><strong>Agenda</strong></p>
              <ol style="margin-top:0">@foreach($meeting->agendaItems() as $item)<li>{{ $item }}</li>@endforeach</ol>
            @endif
            @if($meeting->rsvp_deadline)<p class="text-muted small">Please reply by {{ $meeting->rsvp_deadline->format('d F Y H:i') }}.</p>@endif

            @if($meeting->contactList())<p class="small">For clarification, email @foreach($meeting->contactList() as $c){{ $loop->first ? '' : ' or ' }}{{ $c['name'] }} (<a href="mailto:{{ $c['email'] }}">{{ $c['email'] }}</a>)@endforeach.</p>@endif

            <p class="mb-3">Your current reply:
              @if($invitation->rsvp_status === 'attending')<span class="badge bg-success">Attending</span>
              @elseif($invitation->rsvp_status === 'declined')<span class="badge bg-secondary">Not attending</span>
              @else<span class="badge bg-warning text-dark">No reply yet</span>@endif
            </p>

            @if($invitation->checked_in_at)
              <div class="alert alert-info mb-0"><i class="bi bi-check2-circle"></i> You were checked in at {{ $invitation->checked_in_at->format('H:i, d M Y') }}.</div>
            @elseif($meeting->rsvpOpen())
              <form method="POST" action="{{ route('rsvp.update', $invitation->token) }}">
                @csrf
                <div class="mb-3">
                  <label class="form-label" for="rsvp_note">Note (optional)</label>
                  <input id="rsvp_note" name="rsvp_note" maxlength="500" class="form-control" value="{{ old('rsvp_note', $invitation->rsvp_note) }}" placeholder="e.g. dietary requirements, apology message">
                </div>
                <div class="d-flex gap-2 flex-wrap">
                  <button name="rsvp_status" value="attending" class="btn btn-success"><i class="bi bi-check-lg me-1"></i> I will attend</button>
                  <button name="rsvp_status" value="declined" class="btn btn-outline-secondary"><i class="bi bi-x-lg me-1"></i> I can't attend</button>
                </div>
              </form>
            @else
              <div class="alert alert-secondary mb-0">Replies for this meeting are closed.</div>
            @endif
          </div>
        </div>
      </div>

      @if($ballots->isNotEmpty() || $proxiesFor->isNotEmpty())
      <div class="col-lg-7 order-last" id="voting">
        <div class="card border-0 shadow-sm">
          <div class="card-body p-4">
            <h2 class="h5 mb-1" style="color:#264A9D"><i class="bi bi-check2-square me-1"></i>Voting</h2>
            <p class="small text-muted">Your vote is secret: the association records that you voted, not how you voted.</p>
            @if($proxiesFor->isNotEmpty())
              <p class="small">You hold proxies for: <strong>{{ $proxiesFor->map->full_name->join(', ') }}</strong>. Vote for each of them separately below.</p>
            @endif
            @if(! $canVote)
              <div class="alert alert-warning small mb-0">Only members in good standing can vote. Your membership fees are not current. Please renew to vote.</div>
            @elseif($ballots->isEmpty())
              <p class="text-muted small mb-0">No voting is open right now. Come back to this page when the chair opens voting.</p>
            @else
              @foreach($ballots as $item)
                @php($ballot = $item['ballot'])
                <div class="border rounded p-3 mb-3">
                  <div class="fw-semibold">{{ $ballot->title }}</div>
                  @if($ballot->description)<div class="small text-muted mb-2">{{ $ballot->description }}</div>@endif
                  @if($ballot->kind === 'election')<div class="small mb-2">Choose up to <strong>{{ $ballot->maxChoices() }}</strong>.</div>@endif
                  @forelse($item['voters'] as $voter)
                    <form method="POST" action="{{ route('rsvp.vote', [$invitation->token, $ballot]) }}" class="mt-2 vote-form" data-max="{{ $ballot->maxChoices() }}">
                      @csrf
                      <input type="hidden" name="for" value="{{ $voter->id }}">
                      @if($voter->id !== $invitation->member_id)<div class="small fw-semibold text-primary mb-1">As proxy for {{ $voter->full_name }}</div>@endif
                      @foreach($ballot->options as $opt)
                        <div class="form-check">
                          <input class="form-check-input" type="{{ $ballot->maxChoices() > 1 ? 'checkbox' : 'radio' }}" name="options[]" value="{{ $opt->id }}" id="o{{ $ballot->id }}-{{ $voter->id }}-{{ $opt->id }}">
                          <label class="form-check-label" for="o{{ $ballot->id }}-{{ $voter->id }}-{{ $opt->id }}">{{ $opt->label }}</label>
                        </div>
                      @endforeach
                      <button class="btn btn-sm btn-primary mt-2" data-confirm="Submit this vote? It cannot be changed.">Submit vote</button>
                    </form>
                  @empty
                    <div class="small text-success"><i class="bi bi-check-circle me-1"></i>Vote recorded.</div>
                  @endforelse
                </div>
              @endforeach
            @endif
          </div>
        </div>
      </div>
      <script>
        document.querySelectorAll('.vote-form').forEach(function (f) {
          const max = parseInt(f.dataset.max, 10);
          f.addEventListener('change', function () {
            const boxes = f.querySelectorAll('input[type=checkbox]');
            const n = Array.from(boxes).filter(b => b.checked).length;
            boxes.forEach(b => { if (!b.checked) b.disabled = n >= max; });
          });
        });
      </script>
      @endif

      @if($qr && ! $invitation->checked_in_at)
      <div class="col-lg-4">
        <div class="card border-0 shadow-sm text-center">
          <div class="card-body p-4">
            <h2 class="h5" style="color:#264A9D">Your entry pass</h2>
            <img src="{{ $qr }}" alt="Entry pass QR code" class="img-fluid my-2" style="max-width:220px">
            <div>Check-in code: <strong style="letter-spacing:2px">{{ $invitation->shortCode() }}</strong></div>
            <div class="small text-muted mt-2">{{ $invitation->member->full_name }}@if($invitation->member->membership_number) &middot; {{ $invitation->member->membership_number }}@endif</div>
          </div>
        </div>
      </div>
      @endif
    </div>
  </div>
</section>
@endsection
