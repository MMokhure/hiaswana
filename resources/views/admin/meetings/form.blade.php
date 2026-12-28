@extends('admin.layouts.app')
@section('title', $meeting->exists ? 'Edit Meeting' : 'New Meeting')

@section('content')
<div class="d-flex align-items-center gap-2 mb-4">
  <a href="{{ $meeting->exists ? route('admin.meetings.show', $meeting) : route('admin.meetings.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
  <h5 class="mb-0 fw-semibold">{{ $meeting->exists ? 'Edit Meeting' : 'New Meeting' }}</h5>
</div>
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="card border-0 shadow-sm" style="max-width:820px">
  <div class="card-body">
    <form method="POST" action="{{ $meeting->exists ? route('admin.meetings.update', $meeting) : route('admin.meetings.store') }}" class="row g-3">
      @csrf
      @if($meeting->exists) @method('PUT') @endif
      <div class="col-md-8">
        <label class="form-label" for="title">Title</label>
        <input id="title" name="title" class="form-control" required maxlength="255" value="{{ old('title', $meeting->title) }}" placeholder="HIASWANA Annual General Meeting {{ now()->year }}">
      </div>
      <div class="col-md-4">
        <label class="form-label" for="type">Type</label>
        <select id="type" name="type" class="form-select">
          @foreach(\App\Models\Meeting::TYPES as $k => $label)
            <option value="{{ $k }}" {{ old('type', $meeting->type) === $k ? 'selected' : '' }}>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="starts_at">Starts</label>
        <input type="datetime-local" id="starts_at" name="starts_at" class="form-control" required value="{{ old('starts_at', $meeting->starts_at?->format('Y-m-d\TH:i')) }}">
        <div class="form-text">Time not settled yet? Set it to 00:00 and it shows as "Time to be confirmed".</div>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="rsvp_deadline">RSVP deadline (optional)</label>
        <input type="datetime-local" id="rsvp_deadline" name="rsvp_deadline" class="form-control" value="{{ old('rsvp_deadline', $meeting->rsvp_deadline?->format('Y-m-d\TH:i')) }}">
      </div>
      <div class="col-md-4">
        <label class="form-label" for="status">Status</label>
        <select id="status" name="status" class="form-select">
          @foreach(['open' => 'Open (accepting replies)', 'draft' => 'Draft', 'closed' => 'Closed'] as $k => $label)
            <option value="{{ $k }}" {{ old('status', $meeting->status) === $k ? 'selected' : '' }}>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-8">
        <label class="form-label" for="venue">Venue</label>
        <input id="venue" name="venue" class="form-control" maxlength="255" value="{{ old('venue', $meeting->venue) }}">
      </div>
      <div class="col-md-4">
        <label class="form-label" for="participation">Participation</label>
        <select id="participation" name="participation" class="form-select">
          <option value="">Not stated</option>
          @foreach(\App\Models\Meeting::PARTICIPATION as $k => $label)
            <option value="{{ $k }}" {{ old('participation', $meeting->participation) === $k ? 'selected' : '' }}>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-12">
        <label class="form-label" for="contacts">Contacts for questions <small class="text-muted">(one per line, as Name; email)</small></label>
        <textarea id="contacts" name="contacts" rows="2" maxlength="1000" class="form-control">{{ old('contacts', $meeting->contacts) }}</textarea>
        <div class="form-text">If the meeting is announced on the website, these names and addresses are public.</div>
      </div>
      <div class="col-12">
        <label class="form-label" for="agenda">Agenda <small class="text-muted">(one item per line; shown in the invitation, on the RSVP page and in the minutes)</small></label>
        <textarea id="agenda" name="agenda" rows="7" class="form-control" placeholder="Welcome and apologies&#10;Minutes of the previous AGM&#10;President's report&#10;Treasurer's report and financial statements&#10;Election of the Executive Committee&#10;Any other business">{{ old('agenda', $meeting->agenda) }}</textarea>
      </div>
      <div class="col-12">
        <label class="form-label" for="description">Details (shown in the invitation)</label>
        <textarea id="description" name="description" rows="7" class="form-control">{{ old('description', $meeting->description) }}</textarea>
      </div>
      <div class="col-12">
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="show_on_site" id="show_on_site" value="1" {{ old('show_on_site', $meeting->show_on_site) ? 'checked' : '' }}>
          <label class="form-check-label fw-semibold" for="show_on_site">Announce on the website</label>
          <div class="form-text mt-0">Shows the title, date, venue, participation, contacts and reply deadline to everyone on the home and events pages until the day has passed. The agenda and details stay private. If the venue is an online meeting link, leave this off or keep the link in the details instead.</div>
        </div>
      </div>
      <div class="col-12">
        <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save</button>
      </div>
    </form>
  </div>
</div>
@endsection
