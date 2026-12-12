@extends('admin.layouts.app')
@section('title', 'Minutes')

@section('content')
<div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
  <a href="{{ route('admin.meetings.show', $meeting) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
  <h5 class="mb-0 fw-semibold">Minutes: {{ $meeting->title }}</h5>
  @php($st = $meeting->minutes_status)
  <span class="badge {{ $st === 'approved' ? 'bg-success' : ($st === 'draft' ? 'bg-warning text-dark' : 'bg-secondary') }}">{{ $st === 'none' ? 'Not started' : ucfirst($st) }}</span>
  <div class="ms-auto d-flex gap-2">
    <a href="{{ route('admin.meetings.agenda', $meeting) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-list-ol me-1"></i>Agenda PDF</a>
    @if($meeting->minutes)
      <a href="{{ route('admin.meetings.minutes.pdf', $meeting) }}" target="_blank" class="btn btn-sm btn-outline-danger"><i class="bi bi-file-earmark-pdf me-1"></i>Minutes PDF</a>
    @endif
  </div>
</div>
<p class="text-muted small mb-4">{{ $meeting->typeLabel() }} &middot; {{ $meeting->starts_at->format('d M Y H:i') }}. The PDF adds the agenda, attendance, apologies and closed voting results automatically.</p>

<div class="row g-4">
  <div class="col-lg-8">
    <form method="POST" action="{{ route('admin.meetings.minutes.update', $meeting) }}" class="card border-0 shadow-sm">
      @csrf @method('PUT')
      <div class="card-body">
        <textarea name="minutes" rows="24" class="form-control font-monospace @error('minutes') is-invalid @enderror" style="font-size:.9rem">{{ old('minutes', $template) }}</textarea>
        @error('minutes')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>
      <div class="card-footer bg-white d-flex gap-2 align-items-center">
        <button name="approve" value="0" class="btn btn-outline-primary"><i class="bi bi-save me-1"></i>Save draft</button>
        <button name="approve" value="1" class="btn btn-success" onclick="return confirm('Mark these minutes as approved (adopted by the meeting)?')"><i class="bi bi-check2-circle me-1"></i>Save as approved</button>
      </div>
    </form>
  </div>
  <div class="col-lg-4">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-header bg-white fw-semibold">Publish</div>
      <div class="card-body">
        @if($meeting->minutes_status === 'approved')
          <form method="POST" action="{{ route('admin.meetings.minutes.publish', $meeting) }}">
            @csrf
            <select name="visibility" class="form-select form-select-sm mb-2">
              @foreach(\App\Models\Document::VISIBILITY as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
            </select>
            <button class="btn btn-sm btn-primary w-100"><i class="bi bi-journal-arrow-up me-1"></i>Publish to document library</button>
          </form>
          @if($doc = $meeting->documents()->where('category', 'minutes')->first())
            <p class="small text-muted mt-2 mb-0">Published {{ $doc->updated_at->format('d M Y') }} ({{ $doc->visibility }}). Publishing again replaces the file.</p>
          @endif
        @else
          <p class="small text-muted mb-0">Approve the minutes first. Draft minutes are marked DRAFT on the PDF.</p>
        @endif
      </div>
    </div>
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white fw-semibold">Agenda</div>
      <div class="card-body small">
        @if($meeting->agendaItems())
          <ol class="mb-0 ps-3">@foreach($meeting->agendaItems() as $i)<li>{{ $i }}</li>@endforeach</ol>
        @else
          <span class="text-muted">No agenda yet. <a href="{{ route('admin.meetings.edit', $meeting) }}">Add one</a>.</span>
        @endif
      </div>
    </div>
  </div>
</div>
@endsection
