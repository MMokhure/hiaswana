@extends('layouts.app')
@section('content')
<section class="page-hero section dark-background">
  <div class="container mt-5 py-5">
    <h1 class="display-5 fw-bold mb-0">Payment {{ $online->status === 'paid' ? 'received' : 'not completed' }}</h1>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-6">
        <div class="card border-0 shadow-sm" data-pay-status="{{ $online->status }}">
          <div class="card-body p-4 text-center">
            @switch($online->status)
              @case('paid')
                <i class="bi bi-check-circle-fill text-success" style="font-size:3rem"></i>
                <h2 class="h4 mt-2">Thank you!</h2>
                <p>Your payment of <strong>{{ $online->currency }} {{ number_format($online->amount, 2) }}</strong> was successful.
                  @if($online->purpose === 'donation')
                    A receipt has been emailed to you.
                  @elseif($online->membership_payment_id)
                    It has been recorded against your membership, and a receipt will be emailed to you.
                  @else
                    The secretariat will match it to your membership and email your receipt.
                  @endif
                </p>
                @break
              @case('declined')
                <i class="bi bi-x-circle-fill text-danger" style="font-size:3rem"></i>
                <h2 class="h4 mt-2">Payment declined</h2>
                <p>Your bank declined the payment. No money was taken. You can <a href="{{ route('pay.form', ['purpose' => $online->purpose]) }}">try again</a> or pay by bank transfer.</p>
                @break
              @case('cancelled')
                <i class="bi bi-slash-circle text-secondary" style="font-size:3rem"></i>
                <h2 class="h4 mt-2">Payment cancelled</h2>
                <p>The payment was cancelled. You can <a href="{{ route('pay.form', ['purpose' => $online->purpose]) }}">start again</a> at any time.</p>
                @break
              @default
                <i class="bi bi-hourglass-split text-warning" style="font-size:3rem"></i>
                <h2 class="h4 mt-2">We are waiting for confirmation</h2>
                <p>We have not yet had confirmation from the payment gateway. If money was taken, it will be recorded automatically and you will receive a receipt by email. If you are unsure, contact {{ setting('contact_email', 'info@hiaswana.co.bw') }} quoting the reference below.</p>
            @endswitch
            <p class="small text-muted mb-0">Reference: <code>{{ $online->reference }}</code></p>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
@endsection
