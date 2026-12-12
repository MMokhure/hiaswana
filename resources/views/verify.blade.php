@extends('layouts.app')
@section('content')
<section class="page-hero section dark-background">
  <div class="container mt-5 py-5">
    <h1 class="display-5 fw-bold mb-3">Verify a Membership</h1>
    <p class="lead mb-0">Confirm that a person is a registered member of HIASWANA and whether their membership is current.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-7">
        @if($searched)
          @if($member)
            @php $good = $member->isInGoodStanding(); @endphp
            <div class="card border-0 shadow-sm mb-4" data-verify-result="{{ $good ? 'valid' : 'not-current' }}">
              <div class="card-body p-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                  <i class="bi {{ $good ? 'bi-patch-check-fill text-success' : 'bi-exclamation-octagon-fill text-warning' }}" style="font-size:2.6rem"></i>
                  <div>
                    <h2 class="h4 mb-0">{{ $good ? 'Valid member' : 'Registered member, not in good standing' }}</h2>
                    <small class="text-muted">Checked {{ now()->format('d M Y H:i') }}</small>
                  </div>
                </div>
                <dl class="row mb-0">
                  <dt class="col-sm-5">Name</dt><dd class="col-sm-7">{{ $member->full_name }}</dd>
                  <dt class="col-sm-5">Membership number</dt><dd class="col-sm-7"><code>{{ $member->membership_number }}</code></dd>
                  <dt class="col-sm-5">Category</dt><dd class="col-sm-7">{{ $member->category }}</dd>
                  <dt class="col-sm-5">Member since</dt><dd class="col-sm-7">{{ ($member->membership_started_at ?? $member->approved_at)?->format('d M Y') ?? '—' }}</dd>
                  <dt class="col-sm-5">Valid until</dt>
                  <dd class="col-sm-7">
                    @if($member->membership_expires_at)
                      {{ $member->membership_expires_at->format('d M Y') }}
                      @unless($good)<span class="badge bg-danger ms-1">Expired</span>@endunless
                    @else
                      <span class="badge bg-secondary">Fees outstanding</span>
                    @endif
                  </dd>
                </dl>
              </div>
            </div>
          @else
            <div class="alert alert-danger d-flex gap-2 align-items-start" data-verify-result="not-found">
              <i class="bi bi-x-octagon-fill fs-4"></i>
              <div><strong>No matching member found.</strong><br>Check the membership number and surname, or contact {{ setting('contact_email','info@hiaswana.co.bw') }}.</div>
            </div>
          @endif
        @endif

        <div class="card border-0 shadow-sm">
          <div class="card-body p-4">
            <h2 class="h5 mb-3">Look up a member</h2>
            <form method="POST" action="{{ route('verify.lookup') }}" class="row g-3">
              @csrf
              <div class="col-md-6">
                <label for="membership_number" class="form-label">Membership number</label>
                <input id="membership_number" name="membership_number" class="form-control @error('membership_number') is-invalid @enderror"
                       placeholder="HIAS-2026-0001" value="{{ old('membership_number', request('membership_number')) }}" required>
                @error('membership_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-md-6">
                <label for="surname" class="form-label">Surname</label>
                <input id="surname" name="surname" class="form-control @error('surname') is-invalid @enderror" value="{{ old('surname') }}" required>
                @error('surname')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-12">
                <button class="btn btn-primary" style="background:#264A9D;border-color:#264A9D;"><i class="bi bi-search me-1"></i> Verify</button>
              </div>
            </form>
            <p class="small text-muted mt-3 mb-0">You can also scan the QR code on a HIASWANA membership card or confirmation letter.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
@endsection
