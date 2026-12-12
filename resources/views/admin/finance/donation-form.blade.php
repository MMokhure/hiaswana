@extends('admin.layouts.app')
@section('title', $donation->exists ? 'Edit Donation' : 'Record Donation')

@section('content')
<div class="d-flex align-items-center mb-4">
  <a href="{{ route('admin.donations.index') }}" class="btn btn-sm btn-outline-secondary me-3"><i class="bi bi-arrow-left"></i></a>
  <h5 class="mb-0 fw-semibold">{{ $donation->exists ? 'Edit donation ' . $donation->receipt_number : 'Record a donation or sponsorship' }}</h5>
</div>

@if($errors->any())
  <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<form method="POST" action="{{ $donation->exists ? route('admin.donations.update', $donation) : route('admin.donations.store') }}" class="card border-0 shadow-sm">
  @csrf
  @if($donation->exists) @method('PUT') @endif
  <div class="card-body row g-3">
    <div class="col-md-6"><label class="form-label">Donor name *</label>
      <input name="donor_name" value="{{ old('donor_name', $donation->donor_name) }}" class="form-control" required></div>
    <div class="col-md-6"><label class="form-label">Organisation</label>
      <input name="organisation" value="{{ old('organisation', $donation->organisation) }}" class="form-control"></div>
    <div class="col-md-4"><label class="form-label">Email</label>
      <input type="email" name="donor_email" value="{{ old('donor_email', $donation->donor_email) }}" class="form-control"></div>
    <div class="col-md-4"><label class="form-label">Phone</label>
      <input name="donor_phone" value="{{ old('donor_phone', $donation->donor_phone) }}" class="form-control"></div>
    <div class="col-md-4"><label class="form-label">Membership number <small class="text-muted">(if a member)</small></label>
      <input name="membership_number" value="{{ old('membership_number', $donation->member?->membership_number) }}" class="form-control" placeholder="HIA-2026/001"></div>
    <div class="col-md-3"><label class="form-label">Amount ({{ $donation->currency ?? \App\Models\Member::feeCurrency() }}) *</label>
      <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount', $donation->amount) }}" class="form-control" required></div>
    <div class="col-md-3"><label class="form-label">Received on *</label>
      <input type="date" name="received_on" value="{{ old('received_on', $donation->received_on?->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" class="form-control" required></div>
    <div class="col-md-3"><label class="form-label">Method *</label>
      <select name="payment_method" class="form-select" required>
        @foreach(\App\Models\MembershipPayment::METHODS as $k => $v)
          <option value="{{ $k }}" @selected(old('payment_method', $donation->payment_method ?? 'bank_transfer') === $k)>{{ $v }}</option>
        @endforeach
      </select></div>
    <div class="col-md-3"><label class="form-label">Reference</label>
      <input name="reference" value="{{ old('reference', $donation->reference) }}" class="form-control"></div>
    <div class="col-12"><label class="form-label">Purpose</label>
      <input name="purpose" value="{{ old('purpose', $donation->purpose) }}" class="form-control" placeholder="e.g. AGM 2026 sponsorship, general fund"></div>
    <div class="col-12"><label class="form-label">Notes</label>
      <textarea name="notes" rows="3" class="form-control">{{ old('notes', $donation->notes) }}</textarea></div>
    @unless($donation->exists)
    <div class="col-12 form-check ms-2">
      <input type="checkbox" class="form-check-input" name="email_receipt" value="1" id="emailReceipt" @checked(old('email_receipt', true))>
      <label class="form-check-label" for="emailReceipt">Email a receipt to the donor (needs an email address)</label>
    </div>
    @endunless
  </div>
  <div class="card-footer bg-white text-end">
    <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ $donation->exists ? 'Save changes' : 'Record donation' }}</button>
  </div>
</form>
@endsection
