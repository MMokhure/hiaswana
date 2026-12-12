@extends('layouts.app')
@section('content')
<section class="page-hero section dark-background">
  <div class="container mt-5 py-5">
    <span class="badge bg-info text-dark mb-2">{{ $meeting->typeLabel() }}</span>
    <h1 class="display-6 fw-bold mb-2">{{ $meeting->title }}</h1>
    <p class="lead mb-0"><i class="bi bi-calendar-event me-1"></i> {{ $meeting->starts_at->format('l, d F Y \a\t H:i') }}
      @if($meeting->venue)&nbsp;&middot;&nbsp;<i class="bi bi-geo-alt me-1"></i>{{ $meeting->venue }}@endif</p>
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
            @if($meeting->rsvp_deadline)<p class="text-muted small">Please reply by {{ $meeting->rsvp_deadline->format('d F Y H:i') }}.</p>@endif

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
