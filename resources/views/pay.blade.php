@extends('layouts.app')
@section('content')
<section class="page-hero section dark-background">
  <div class="container mt-5 py-5">
    <h1 class="display-5 fw-bold mb-3">Pay Online</h1>
    <p class="lead mb-0">Pay your membership fee or make a donation by card. Payments are processed securely by PayGate.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-7">
        @if($errors->has('payment'))
          <div class="alert alert-danger">{{ $errors->first('payment') }}</div>
        @endif

        <div class="card border-0 shadow-sm">
          <div class="card-body p-4">
            <form method="POST" action="{{ route('pay.start') }}" class="row g-3" id="payForm">
              @csrf
              @php($p = old('purpose', $purpose))
              <div class="col-12">
                <div class="btn-group w-100" role="group">
                  <input type="radio" class="btn-check" name="purpose" id="pMembership" value="membership" @checked($p === 'membership')>
                  <label class="btn btn-outline-primary" for="pMembership"><i class="bi bi-person-badge me-1"></i>Membership fee</label>
                  <input type="radio" class="btn-check" name="purpose" id="pDonation" value="donation" @checked($p === 'donation')>
                  <label class="btn btn-outline-primary" for="pDonation"><i class="bi bi-heart me-1"></i>Donation</label>
                </div>
              </div>

              <div class="col-md-6">
                <label class="form-label" for="payer_name">Full name</label>
                <input id="payer_name" name="payer_name" value="{{ old('payer_name') }}" class="form-control @error('payer_name') is-invalid @enderror" required>
                @error('payer_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-md-6">
                <label class="form-label" for="payer_email">Email</label>
                <input id="payer_email" type="email" name="payer_email" value="{{ old('payer_email') }}" class="form-control @error('payer_email') is-invalid @enderror" required>
                <div class="form-text">Use the email on your membership application. Your receipt is sent here.</div>
                @error('payer_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>

              <div class="col-md-6 membership-only">
                <label class="form-label" for="category">Membership category</label>
                <select id="category" name="category" class="form-select @error('category') is-invalid @enderror">
                  @foreach($fees as $cat => $fee)
                    <option value="{{ $cat }}" @selected(old('category') === $cat)>{{ $cat }}: {{ $currency }} {{ number_format($fee, 2) }}</option>
                  @endforeach
                </select>
                @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-md-6 membership-only">
                <label class="form-label" for="membership_number">Membership number <small class="text-muted">(if you have one)</small></label>
                <input id="membership_number" name="membership_number" value="{{ old('membership_number') }}" class="form-control" placeholder="HIA-2026/001">
              </div>

              <div class="col-md-6 donation-only">
                <label class="form-label" for="amount">Amount ({{ $currency }})</label>
                <input id="amount" type="number" name="amount" min="10" step="0.01" value="{{ old('amount') }}" class="form-control @error('amount') is-invalid @enderror">
                @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>

              <div class="col-12">
                <button class="btn btn-primary btn-lg w-100" style="background:#264A9D;border-color:#264A9D;">
                  <i class="bi bi-lock-fill me-1"></i>Continue to secure payment
                </button>
                <p class="form-text text-center mt-2 mb-0">You will be taken to PayGate to enter your card details. HIASWANA never sees your card number.</p>
              </div>
            </form>
          </div>
        </div>
        <p class="text-center small text-muted mt-3">Prefer bank transfer? See the <a href="{{ url('/membership') }}#payment">bank details on the membership page</a>.</p>
      </div>
    </div>
  </div>
</section>

<script>
  (function () {
    const form = document.getElementById('payForm');
    function sync() {
      const donation = form.querySelector('input[name="purpose"]:checked').value === 'donation';
      form.querySelectorAll('.membership-only').forEach(el => el.style.display = donation ? 'none' : '');
      form.querySelectorAll('.donation-only').forEach(el => el.style.display = donation ? '' : 'none');
      form.querySelector('#amount').required = donation;
    }
    form.querySelectorAll('input[name="purpose"]').forEach(r => r.addEventListener('change', sync));
    sync();
  })();
</script>
@endsection
