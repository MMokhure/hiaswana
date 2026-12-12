@extends('admin.layouts.app')
@section('title', 'Broadcast')

@section('content')
<div class="d-flex align-items-center gap-2 mb-4">
  <a href="{{ route('admin.broadcasts.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
  <h5 class="mb-0 fw-semibold">{{ $broadcast->subject }}</h5>
</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white fw-semibold">Message</div>
      <div class="card-body" style="white-space:pre-wrap">{{ $broadcast->body }}</div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <dl class="mb-0">
          <dt>Audience</dt><dd>{{ $broadcast->audienceLabel() }}</dd>
          <dt>Delivered</dt><dd>{{ $broadcast->sent_count }} of {{ $broadcast->recipients_count }}</dd>
          <dt>Sent</dt><dd>{{ $broadcast->sent_at?->format('M d, Y H:i') ?? '—' }} by {{ $broadcast->sender?->name ?? '—' }}</dd>
          @if($broadcast->failed_count)
            <dt class="text-danger">Failed ({{ $broadcast->failed_count }})</dt>
            <dd><small>{{ implode(', ', $broadcast->failed_emails ?? []) }}</small></dd>
          @endif
        </dl>
      </div>
    </div>
  </div>
</div>
@endsection
