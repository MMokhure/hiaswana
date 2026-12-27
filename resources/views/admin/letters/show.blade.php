@extends('admin.layouts.app')
@section('title', 'Letter ' . ($letter->reference ?? '(draft)'))

@section('content')
@if($errors->any())
  <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="d-flex align-items-center flex-wrap gap-2 mb-3">
  <a href="{{ route('admin.letters.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
  <h5 class="fw-semibold mb-0">{{ $letter->reference ?? 'Draft letter' }}</h5>
  <span class="badge {{ $letter->statusBadge() }}">{{ ucfirst($letter->status) }}</span>
  <div class="ms-auto d-flex flex-wrap gap-2">
    @if($letter->isDraft())
      <a href="{{ route('admin.letters.edit', $letter) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
      <form method="POST" action="{{ route('admin.letters.issue', $letter) }}" data-confirm="Issue this letter? It gets the next reference number and can no longer be edited." data-confirm-title="Issue letter" data-confirm-ok="Issue letter" data-confirm-variant="primary">
        @csrf<button class="btn btn-sm btn-primary"><i class="bi bi-check2-circle me-1"></i>Issue letter</button>
      </form>
    @else
      <a href="{{ route('admin.letters.pdf', $letter) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-download me-1"></i>Download</a>
      @if($letter->isIssued())
        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#emailLetterModal"><i class="bi bi-envelope me-1"></i>Email</button>
      @endif
    @endif
    <div class="dropdown">
      <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">More</button>
      <ul class="dropdown-menu dropdown-menu-end shadow-sm">
        <li><a class="dropdown-item" href="{{ route('admin.letters.pdf', [$letter, 'inline' => 1]) }}" target="_blank"><i class="bi bi-printer me-2"></i>Open to print</a></li>
        @unless($letter->isConfirmation())
        <li><form method="POST" action="{{ route('admin.letters.duplicate', $letter) }}">@csrf<button class="dropdown-item"><i class="bi bi-copy me-2"></i>Duplicate as new draft</button></form></li>
        @endunless
        @if($letter->isIssued())
          <li><a class="dropdown-item" href="{{ $letter->verificationUrl() }}" target="_blank"><i class="bi bi-patch-check me-2"></i>Public check page</a></li>
          <li><hr class="dropdown-divider"></li>
          <li><button class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#voidLetterModal"><i class="bi bi-x-octagon me-2"></i>Void letter…</button></li>
        @endif
        @if($letter->isDraft())
          <li><hr class="dropdown-divider"></li>
          <li><form method="POST" action="{{ route('admin.letters.destroy', $letter) }}" data-confirm="Delete this draft letter?">@csrf @method('DELETE')<button class="dropdown-item text-danger"><i class="bi bi-trash me-2"></i>Delete draft</button></form></li>
        @endif
      </ul>
    </div>
  </div>
</div>

@if($letter->isConfirmation() && ! $letter->isVoid())
  <div class="alert alert-info small"><i class="bi bi-info-circle me-1"></i>The standard confirmation of membership letter, recorded when it was first downloaded or emailed. It covers the membership period ending {{ $letter->valid_until?->format('d M Y') ?? '(fees outstanding)' }}; after a renewal the next one gets a new reference.@if($letter->member) <a href="{{ route('admin.members.show', $letter->member) }}">Open member</a>@endif</div>
@endif
@if($letter->isVoid())
  <div class="alert alert-danger"><i class="bi bi-x-octagon me-1"></i><strong>Void</strong> since {{ $letter->voided_at->format('d M Y H:i') }}{{ $letter->voider ? ' by ' . $letter->voider->name : '' }}. Reason: {{ $letter->void_reason }}. Anyone checking it online is told it was withdrawn.</div>
@elseif($letter->isDraft())
  @if($missing = $letter->unfilledPlaceholders())
    <div class="alert alert-warning small">This draft uses {{ implode(', ', $missing) }}, which need a member. Choose a member or remove them before issuing.</div>
  @endif
@endif

<div class="row g-4">
  <div class="col-xl-8">
    <div class="card border-0 shadow-sm">
      <iframe src="{{ route('admin.letters.pdf', [$letter, 'html' => 1]) }}" title="Letter preview" class="rounded w-100 border-0 d-block" style="height:min(1150px, 140vw); background:#eef1f5"></iframe>
    </div>
  </div>
  <div class="col-xl-4">
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-white fw-semibold">Details</div>
      <div class="card-body small">
        <dl class="row mb-0">
          <dt class="col-5 text-muted fw-normal">To</dt><dd class="col-7">{{ $letter->recipient_name }}
            @if($letter->member)<br><a href="{{ route('admin.members.show', $letter->member) }}">{{ $letter->member->membership_number ?? 'Member record' }}</a>@endif</dd>
          <dt class="col-5 text-muted fw-normal">Subject</dt><dd class="col-7">{{ $letter->isDraft() ? $letter->fillPlaceholders($letter->subject) : $letter->subject }}</dd>
          <dt class="col-5 text-muted fw-normal">Letter date</dt><dd class="col-7">{{ $letter->letter_date->format('d F Y') }}</dd>
          <dt class="col-5 text-muted fw-normal">Type</dt><dd class="col-7">{{ $letter->typeLabel() }}</dd>
          <dt class="col-5 text-muted fw-normal">Signed by</dt><dd class="col-7"><strong>{{ $letter->signatory_name }}</strong>@if($letter->signatory_title)<br><span class="text-muted">{{ $letter->signatory_title }}</span>@endif</dd>
          <dt class="col-5 text-muted fw-normal">Signature</dt><dd class="col-7">
            @if($sig = $letter->signatureDataUri())
              <img src="{{ $sig }}" alt="Signature of {{ $letter->signatory_name }}" style="max-height:46px; max-width:100%" class="d-block mb-1"><span class="text-muted">Uploaded signature printed on the letter</span>
            @else
              <span class="text-muted">None: signed by hand after printing</span>
            @endif
          </dd>
          @if($letter->isIssued() || $letter->isVoid())
            <dt class="col-5 text-muted fw-normal">Check code</dt><dd class="col-7"><code>{{ $letter->checkCode() }}</code></dd>
          @endif
        </dl>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white fw-semibold"><i class="bi bi-clock-history me-1"></i>History</div>
      <ul class="list-group list-group-flush small">
        <li class="list-group-item"><i class="bi bi-pencil-square text-secondary me-2"></i>Written {{ $letter->created_at->format('d M Y H:i') }}{{ $letter->creator ? ' by ' . $letter->creator->name : '' }}</li>
        @if($letter->issued_at)
          <li class="list-group-item"><i class="bi bi-check2-circle text-success me-2"></i>Issued {{ $letter->issued_at->format('d M Y H:i') }}{{ $letter->issuer ? ' by ' . $letter->issuer->name : '' }}</li>
        @endif
        @if($letter->download_count)
          <li class="list-group-item"><i class="bi bi-download text-primary me-2"></i>Downloaded or opened {{ $letter->download_count }} time(s), last {{ $letter->last_downloaded_at?->format('d M Y H:i') }}</li>
        @endif
        @if($letter->emailed_at)
          <li class="list-group-item"><i class="bi bi-envelope-check text-primary me-2"></i>Emailed to {{ $letter->emailed_to }} on {{ $letter->emailed_at->format('d M Y H:i') }}</li>
        @endif
        @if($letter->voided_at)
          <li class="list-group-item"><i class="bi bi-x-octagon text-danger me-2"></i>Voided {{ $letter->voided_at->format('d M Y H:i') }}{{ $letter->voider ? ' by ' . $letter->voider->name : '' }}</li>
        @endif
      </ul>
    </div>
  </div>
</div>

@if($letter->isIssued())
<div class="modal fade" id="emailLetterModal" tabindex="-1" aria-hidden="true" @if($errors->hasAny(['to', 'message'])) data-open-on-load @endif>
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="{{ route('admin.letters.email', $letter) }}" class="modal-content">
      @csrf
      <div class="modal-header"><h5 class="modal-title"><i class="bi bi-envelope"></i>Email letter {{ $letter->reference }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        @unless(\App\Support\MailConfig::connected())
          <div class="alert alert-warning small py-2">Email is not connected yet, so this will only be written to the log. <a href="{{ route('admin.email.settings') }}">Connect email</a></div>
        @endunless
        <div class="mb-3"><label class="form-label small fw-semibold">To</label>
          <input type="email" name="to" class="form-control" required value="{{ old('to', $letter->emailed_to ?? $letter->recipient_email ?? $letter->member?->email) }}"></div>
        <div><label class="form-label small fw-semibold">Message <span class="text-muted fw-normal">(optional)</span></label>
          <textarea name="message" rows="4" class="form-control" placeholder="Please find attached a letter from the Health Informatics Association of Botswana.">{{ old('message') }}</textarea></div>
        <div class="form-text">The letter is attached as a PDF and the email is recorded in the Sent log.</div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary"><i class="bi bi-send me-1"></i>Send</button></div>
    </form>
  </div>
</div>
<div class="modal fade" id="voidLetterModal" tabindex="-1" aria-hidden="true" @error('reason') data-open-on-load @enderror>
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="{{ route('admin.letters.void', $letter) }}" class="modal-content">
      @csrf
      <div class="modal-header"><h5 class="modal-title text-danger"><i class="bi bi-x-octagon"></i>Void letter {{ $letter->reference }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <p class="small">Use this if the letter was issued in error or has been replaced. It stays in the register, the PDF is marked VOID, and the online check tells anyone holding it that it was withdrawn. This cannot be undone.</p>
        <label class="form-label small fw-semibold">Reason</label>
        <input name="reason" class="form-control @error('reason') is-invalid @enderror" required maxlength="500" placeholder="e.g. Wrong date; replaced by a new letter">
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Void letter</button></div>
    </form>
  </div>
</div>
@endif
@endsection
