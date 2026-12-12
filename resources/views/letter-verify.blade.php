@extends('layouts.app')
@section('content')
<section class="page-hero section dark-background">
  <div class="container mt-5 py-5">
    <h1 class="display-5 fw-bold mb-3">Verify a Letter</h1>
    <p class="lead mb-0">Check that a letter on HIASWANA letterhead is genuine and has not been withdrawn.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-7">
        @if($searched)
          @if($letter)
            @php $ok = $letter->isIssued(); @endphp
            <div class="card border-0 shadow-sm mb-4" data-letter-result="{{ $ok ? 'valid' : 'void' }}">
              <div class="card-body p-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                  <i class="bi {{ $ok ? 'bi-patch-check-fill text-success' : 'bi-x-octagon-fill text-danger' }}" style="font-size:2.6rem"></i>
                  <div>
                    <h2 class="h4 mb-0">{{ $ok ? 'Genuine letter' : 'This letter has been withdrawn' }}</h2>
                    <small class="text-muted">Checked {{ now()->format('d M Y H:i') }}</small>
                  </div>
                </div>
                <dl class="row mb-0">
                  <dt class="col-sm-4">Reference</dt><dd class="col-sm-8"><code>{{ $letter->reference }}</code></dd>
                  <dt class="col-sm-4">Dated</dt><dd class="col-sm-8">{{ $letter->letter_date->format('d F Y') }}</dd>
                  <dt class="col-sm-4">Addressed to</dt><dd class="col-sm-8">{{ $letter->recipient_name }}</dd>
                  <dt class="col-sm-4">Subject</dt><dd class="col-sm-8">{{ $letter->subject }}</dd>
                  <dt class="col-sm-4">Signed by</dt><dd class="col-sm-8">{{ $letter->signatory_name }}@if($letter->signatory_title), {{ $letter->signatory_title }}@endif</dd>
                  @unless($ok)<dt class="col-sm-4">Withdrawn</dt><dd class="col-sm-8">{{ $letter->voided_at->format('d F Y') }}</dd>@endunless
                </dl>
                <p class="small text-muted mt-3 mb-0">Compare these details with the letter you hold. If anything differs, contact {{ setting('contact_email', 'info@hiaswana.co.bw') }}.</p>
              </div>
            </div>
          @else
            <div class="alert alert-danger d-flex gap-2" data-letter-result="not-found">
              <i class="bi bi-exclamation-triangle-fill fs-4"></i>
              <div><strong>No matching letter.</strong> Check the reference and check code printed at the bottom of the letter. If it still does not match, the letter may not be genuine: contact {{ setting('contact_email', 'info@hiaswana.co.bw') }}.</div>
            </div>
          @endif
        @endif

        <div class="card border-0 shadow-sm">
          <div class="card-body p-4">
            <h2 class="h5 mb-3">Check a letter</h2>
            <form method="POST" action="{{ route('letters.lookup.post') }}" class="row g-3">
              @csrf
              <div class="col-sm-7">
                <label class="form-label" for="reference">Reference</label>
                <input id="reference" name="reference" class="form-control" placeholder="HIA/LTR/{{ now()->year }}/001" required value="{{ old('reference', request('reference')) }}">
              </div>
              <div class="col-sm-5">
                <label class="form-label" for="code">Check code</label>
                <input id="code" name="code" class="form-control text-uppercase" placeholder="8 characters" maxlength="20" required value="{{ old('code') }}">
              </div>
              <div class="col-12"><button class="btn btn-primary"><i class="bi bi-search me-1"></i>Verify</button>
                <span class="small text-muted ms-2">Or scan the QR code at the bottom of the letter.</span></div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
@endsection
