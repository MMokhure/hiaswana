@extends('admin.layouts.app')
@section('title', 'New Broadcast')

@section('content')
<div class="d-flex align-items-center gap-2 mb-4">
  <a href="{{ route('admin.broadcasts.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
  <h5 class="mb-0 fw-semibold">New Broadcast</h5>
</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <form method="POST" action="{{ route('admin.broadcasts.store') }}" id="broadcastForm">
          @csrf
          <div class="mb-3">
            <label class="form-label fw-semibold" for="audience">Send to</label>
            <select id="audience" name="audience" class="form-select" required>
              @foreach(\App\Models\Member::AUDIENCES as $key => $label)
                <option value="{{ $key }}" data-count="{{ $audienceCounts[$key] }}" {{ old('audience', 'active') === $key ? 'selected' : '' }}>
                  {{ $label }} ({{ $audienceCounts[$key] }})
                </option>
              @endforeach
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold" for="subject">Subject</label>
            <input id="subject" name="subject" class="form-control" maxlength="200" required value="{{ old('subject') }}">
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold" for="body">Message</label>
            <textarea id="body" name="body" class="form-control" rows="12" required>{{ old('body', "Dear {name},\n\n") }}</textarea>
          </div>
          <div class="d-flex gap-2">
            <button name="action" value="test" class="btn btn-outline-primary" formnovalidate><i class="bi bi-envelope me-1"></i>Send test to me</button>
            <button name="action" value="send" class="btn btn-primary" id="sendBroadcastBtn"
                    data-confirm="Send this email?" data-confirm-title="Send broadcast" data-confirm-ok="Send now"
                    onmousedown="var o=document.getElementById('audience').selectedOptions[0];this.dataset.confirm='Send this email to '+o.dataset.count+' recipient(s)? This cannot be undone.'"
                    onfocus="this.onmousedown()">
              <i class="bi bi-send me-1"></i>Send broadcast
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white fw-semibold">Personalisation</div>
      <div class="card-body small">
        <p class="mb-2">These placeholders are replaced for each member, in the subject and message:</p>
        <ul class="mb-3">
          <li><code>{name}</code> first name</li>
          <li><code>{surname}</code></li>
          <li><code>{membership_number}</code></li>
          <li><code>{valid_until}</code> membership expiry date</li>
        </ul>
        <p class="text-muted mb-0">The sign-off and footer are added automatically. Change the sign-off under Site Settings &rarr; Membership Documents.</p>
      </div>
    </div>
  </div>
</div>
@endsection
