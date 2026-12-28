@extends('admin.layouts.app')
@section('title', 'Member Application')

@section('content')
<div class="d-flex align-items-center gap-2 mb-4">
  <a href="{{ route('admin.members.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
  <h5 class="mb-0 fw-semibold text-break">{{ Str::limit(trim($member->name . ' ' . $member->surname), 80) }}</h5>
  @if($member->membership_number)
    <code class="text-success ms-2">{{ $member->membership_number }}</code>
  @endif
  <div class="ms-auto d-flex gap-2">
  @if($member->status === 'approved' && $member->membership_number)
    <a href="{{ route('admin.members.card', [$member, 'inline' => 1]) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-person-vcard me-1"></i>Card</a>
    <a href="{{ route('admin.members.letter', [$member, 'inline' => 1]) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-file-earmark-text me-1"></i>Letter</a>
    <form method="POST" action="{{ route('admin.members.send-documents', $member) }}" data-confirm="Email the membership card and confirmation letter to {{ $member->email }}?">
      @csrf
      <button class="btn btn-sm btn-outline-success"><i class="bi bi-envelope me-1"></i>Email documents</button>
    </form>
    <a href="{{ $member->verificationUrl() }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Public verification page"><i class="bi bi-patch-check"></i></a>
  @endif
  @if($member->email && ! $member->anonymised_at)
  <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#emailMemberModal"><i class="bi bi-envelope-paper me-1"></i>Email member</button>
  @endif
  <a href="{{ route('admin.members.edit', $member) }}" class="btn btn-sm btn-outline-primary">
    <i class="bi bi-pencil me-1"></i>Edit
  </a>
  </div>
</div>

@if(\App\Support\SpamGuard::looksLikeSpam($member))
<div class="alert alert-dark d-flex flex-wrap align-items-center gap-2">
  <i class="bi bi-robot fs-5"></i>
  <div class="flex-grow-1"><strong>This application looks like spam:</strong> {{ implode('; ', \App\Support\SpamGuard::reasons($member)) }}.</div>
  <form method="POST" action="{{ route('admin.members.destroy', $member) }}" data-confirm="Delete this spam application and any file it uploaded? This cannot be undone." data-confirm-title="Delete spam" data-confirm-ok="Delete">
    @csrf @method('DELETE')<button class="btn btn-sm btn-danger"><i class="bi bi-trash me-1"></i>Delete as spam</button>
  </form>
</div>
@endif
@if(session('success'))
  <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
@endif
@if($errors->any())
  <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="row g-4">
  <div class="col-md-6">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-header bg-white fw-semibold">Contact Details</div>
      <div class="card-body">
        <dl class="row mb-0">
          <dt class="col-sm-4">Name</dt><dd class="col-sm-8">{{ $member->name }} {{ $member->surname }}</dd>
          <dt class="col-sm-4">ID / Passport</dt><dd class="col-sm-8">{{ $member->identification_number ?: '—' }}</dd>
          <dt class="col-sm-4">Nationality</dt><dd class="col-sm-8">{{ $member->nationality ?: '—' }}</dd>
          <dt class="col-sm-4">Email</dt><dd class="col-sm-8">{{ $member->email }}</dd>
          <dt class="col-sm-4">Contact No.</dt><dd class="col-sm-8">{{ $member->phone ?: '—' }}</dd>
          <dt class="col-sm-4">Organization</dt><dd class="col-sm-8">{{ $member->organization ?: '—' }}</dd>
          <dt class="col-sm-4">Residential</dt><dd class="col-sm-8">{{ $member->residential_address ?: '—' }}</dd>
          <dt class="col-sm-4">Postal</dt><dd class="col-sm-8">{{ $member->postal_address ?: '—' }}</dd>
          <dt class="col-sm-4">Category</dt><dd class="col-sm-8"><span class="badge bg-secondary">{{ $member->category }}</span></dd>
          <dt class="col-sm-4">Applied</dt><dd class="col-sm-8">{{ $member->created_at->format('M d, Y H:i') }}</dd>
          <dt class="col-sm-4">Status</dt>
          <dd class="col-sm-8">
            @if($member->status === 'pending')
              <span class="badge bg-warning text-dark">Pending</span>
            @elseif($member->status === 'approved')
              <span class="badge bg-success">Approved</span>
            @elseif($member->status === 'withdrawn')
              <span class="badge bg-dark">Anonymised {{ $member->anonymised_at?->format('d M Y') }}</span>
            @else
              <span class="badge bg-danger">Rejected</span>
            @endif
          </dd>
          @if($member->membership_number)
          <dt class="col-sm-4">Membership No.</dt>
          <dd class="col-sm-8"><code class="text-success fw-bold">{{ $member->membership_number }}</code></dd>
          @endif
          @if($member->approved_at)
          <dt class="col-sm-4">Approved</dt>
          <dd class="col-sm-8">{{ $member->approved_at->format('M d, Y H:i') }}</dd>
          @endif
          <dt class="col-sm-4">Payment</dt>
          <dd class="col-sm-8">
            @if($member->payment_status === 'paid' && $member->membershipState() === 'expired')
              <span class="badge bg-danger">Renewal Due</span>
            @elseif($member->payment_status === 'paid')
              <span class="badge bg-success">Paid</span>
            @elseif($member->payment_status === 'pending_verification')
              <span class="badge bg-warning text-dark">Pending Verification</span>
            @else
              <span class="badge bg-secondary">Unpaid</span>
            @endif
            @if($member->payment_proof)
              <a href="{{ Storage::url($member->payment_proof) }}" target="_blank" class="btn btn-sm btn-outline-info ms-2">
                <i class="bi bi-eye"></i> View Proof
              </a>
            @endif
          </dd>
          <dt class="col-sm-4">Membership</dt>
          <dd class="col-sm-8">
            @switch($member->membershipState())
              @case('active')
                <span class="badge bg-success">Active</span>
                <small class="text-muted d-block mt-1">Valid until {{ $member->membership_expires_at->format('M d, Y') }}</small>
                @break
              @case('expired')
                <span class="badge bg-danger">Expired</span>
                <small class="text-muted d-block mt-1">Expired {{ $member->membership_expires_at->format('M d, Y') }}</small>
                @break
              @default
                <span class="badge bg-secondary">No paid period</span>
            @endswitch
            @if($member->membership_started_at)
              <small class="text-muted d-block">Member since {{ $member->membership_started_at->format('M d, Y') }}</small>
            @endif
          </dd>
          <dt class="col-sm-4">Annual Fee</dt>
          <dd class="col-sm-8">{{ \App\Models\Member::feeCurrency() }} {{ number_format($member->annualFee(), 2) }}</dd>
        </dl>
      </div>
    </div>
  </div>

  <div class="col-md-6">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-header bg-white fw-semibold">Motivation</div>
      <div class="card-body">
        <p class="mb-0 text-muted">{{ $member->motivation ?: 'No motivation provided.' }}</p>
      </div>
    </div>
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white fw-semibold">Admin Notes</div>
      <div class="card-body">
        <p class="mb-0 text-muted">{{ $member->notes ?: 'No notes.' }}</p>
      </div>
    </div>

    <div class="card border-0 shadow-sm mt-3">
      <div class="card-header bg-white fw-semibold">Legal & Consent</div>
      <div class="card-body">
        <dl class="row mb-0">
          <dt class="col-sm-5">Privacy Consent</dt>
          <dd class="col-sm-7">
            @if($member->privacy_consent_at)
              <span class="badge bg-success">Given</span>
              <small class="text-muted d-block mt-1">{{ $member->privacy_consent_at->format('M d, Y H:i') }}</small>
            @else
              <span class="badge bg-secondary">Not Recorded</span>
            @endif
          </dd>
          <dt class="col-sm-5">Terms Consent</dt>
          <dd class="col-sm-7">
            @if($member->terms_consent_at)
              <span class="badge bg-success">Given</span>
              <small class="text-muted d-block mt-1">{{ $member->terms_consent_at->format('M d, Y H:i') }}</small>
            @else
              <span class="badge bg-secondary">Not Recorded</span>
            @endif
          </dd>
          <dt class="col-sm-5">Consent IP</dt>
          <dd class="col-sm-7">{{ $member->consent_ip ?: 'Not recorded' }}</dd>
        </dl>
      </div>
    </div>
  </div>
</div>

<div class="card border-0 shadow-sm mt-4">
  <div class="card-header bg-white fw-semibold d-flex align-items-center">
    Payments
    <button class="btn btn-sm btn-outline-primary ms-auto" type="button" data-bs-toggle="modal" data-bs-target="#recordPayment">
      <i class="bi bi-plus-lg me-1"></i>Record Payment
    </button>
  </div>
  <div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th class="ps-3">Paid On</th>
          <th>Amount</th>
          <th>Method</th>
          <th>Reference</th>
          <th>Period</th>
          <th>Status</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        @forelse($member->payments as $p)
        <tr>
          <td class="text-nowrap ps-3">{{ $p->paid_on?->format('M d, Y') ?? '—' }}</td>
          <td>{{ $p->currency }} {{ number_format($p->amount, 2) }}</td>
          <td>{{ $p->methodLabel() }}</td>
          <td>{{ $p->reference ?: '—' }}</td>
          <td>
            @if($p->period_start)
              {{ $p->period_start->format('M d, Y') }} &ndash; {{ $p->period_end->format('M d, Y') }}
            @else
              —
            @endif
          </td>
          <td>
            @if($p->status === 'verified')
              <span class="badge bg-success">Verified</span>
            @elseif($p->status === 'pending')
              <span class="badge bg-warning text-dark">Pending</span>
            @else
              <span class="badge bg-danger">Rejected</span>
            @endif
            @if($p->verified_at)
              <small class="text-muted d-block">{{ $p->verified_at->format('M d, Y') }}@if($p->verifier) by {{ $p->verifier->name }}@endif</small>
            @endif
            @if($p->notes)<small class="text-muted d-block">{{ $p->notes }}</small>@endif
          </td>
          <td class="text-end pe-3 text-nowrap">
            @if($p->payment_proof)
              <a href="{{ Storage::url($p->payment_proof) }}" target="_blank" class="btn btn-sm btn-outline-info" title="View proof"><i class="bi bi-eye"></i></a>
            @endif
            @if($p->status === 'pending')
              <form method="POST" action="{{ route('admin.members.payments.verify', [$member, $p]) }}" class="d-inline">
                @csrf
                <button class="btn btn-sm btn-success" title="Verify"><i class="bi bi-check-lg"></i></button>
              </form>
              <form method="POST" action="{{ route('admin.members.payments.reject', [$member, $p]) }}" class="d-inline"
                    data-confirm="Reject this payment?">
                @csrf
                <button class="btn btn-sm btn-outline-danger" title="Reject"><i class="bi bi-x-lg"></i></button>
              </form>
            @endif
          </td>
        </tr>
        @empty
        <tr><td colspan="7" class="text-center text-muted py-3">No payments recorded.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<div class="d-flex gap-2 mt-4 flex-wrap">
  @if($member->status !== 'approved')
  <form method="POST" action="{{ route('admin.members.approve', $member) }}" class="d-flex align-items-center gap-2">
    @csrf
    <button class="btn btn-success"><i class="bi bi-check-lg me-1"></i>Approve</button>
    <div class="form-check mb-0 small">
      <input type="hidden" name="notify" value="0">
      <input class="form-check-input" type="checkbox" name="notify" value="1" id="notifyApprove" checked>
      <label class="form-check-label" for="notifyApprove">Email welcome pack</label>
    </div>
  </form>
  @endif
  @if($member->status !== 'rejected')
  <button class="btn btn-warning" type="button" data-bs-toggle="modal" data-bs-target="#rejectBox"><i class="bi bi-x-lg me-1"></i>Reject…</button>
  @endif
  @if($member->payment_status === 'pending_verification')
  <form method="POST" action="{{ route('admin.members.verify-payment', $member) }}">
    @csrf
    <button class="btn btn-info"><i class="bi bi-check-circle me-1"></i>Verify Payment</button>
  </form>
  @endif
  <form method="POST" action="{{ route('admin.members.destroy', $member) }}"
        data-confirm="Permanently delete this member, ALL their payment records and uploaded files? To keep payment records for the accounts, use Anonymise instead.">
    @csrf @method('DELETE')
    <button class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Delete</button>
  </form>
</div>
@if($member->status !== 'rejected')
<div class="modal fade" id="rejectBox" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="{{ route('admin.members.reject', $member) }}" class="modal-content">
      @csrf
      <div class="modal-header"><h5 class="modal-title text-danger"><i class="bi bi-x-circle"></i>Reject application</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <label class="form-label small fw-semibold" for="reason">Reason (optional, included in the email and saved to admin notes)</label>
        <textarea id="reason" name="reason" rows="4" maxlength="1000" class="form-control mb-3"></textarea>
        <div class="form-check mb-0 small">
          <input type="hidden" name="notify" value="0">
          <input class="form-check-input" type="checkbox" name="notify" value="1" id="notifyReject" checked>
          <label class="form-check-label" for="notifyReject">Email the applicant</label>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-warning"><i class="bi bi-x-lg me-1"></i>Reject application</button>
      </div>
    </form>
  </div>
</div>
@endif

<div class="card border-0 shadow-sm mt-4" id="letters">
  <div class="card-header bg-white fw-semibold d-flex align-items-center">
    <i class="bi bi-file-earmark-text me-1"></i>Letters
    <button class="btn btn-sm btn-outline-primary ms-auto" type="button" data-bs-toggle="modal" data-bs-target="#newLetterModal"><i class="bi bi-plus-lg me-1"></i>New letter</button>
  </div>
  @php $memberLetters = $member->letters()->with('template')->get(); @endphp
  @if($memberLetters->isEmpty())
    <div class="card-body small text-muted">No letters written to {{ $member->name }} yet. Good standing, recommendation and introduction letters fill in their details for you.</div>
  @else
  <div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
      <thead class="table-light"><tr><th class="ps-3">Reference</th><th>Date</th><th>Subject</th><th>Status</th><th></th></tr></thead>
      <tbody>
      @foreach($memberLetters as $l)
        <tr>
          <td class="ps-3"><a href="{{ route('admin.letters.show', $l) }}">{{ $l->reference ?? 'Draft' }}</a></td>
          <td class="small text-nowrap">{{ $l->letter_date->format('d M Y') }}</td>
          <td class="small">{{ \Illuminate\Support\Str::limit($l->isDraft() ? $l->fillPlaceholders($l->subject) : $l->subject, 60) }}</td>
          <td><span class="badge {{ $l->statusBadge() }}">{{ ucfirst($l->status) }}</span>@if($l->emailed_at) <i class="bi bi-envelope-check text-primary" title="Emailed {{ $l->emailed_at->format('d M Y') }}"></i>@endif</td>
          <td class="text-end pe-3"><a href="{{ route('admin.letters.pdf', [$l, 'inline' => 1]) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-file-earmark-pdf"></i></a></td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
  @endif
</div>
@include('admin.letters._new-modal', ['templates' => \App\Models\LetterTemplate::active()->get(), 'forMember' => $member])

<div class="card border-0 shadow-sm mt-4" style="max-width:820px" id="data-protection">
  <div class="card-header bg-white fw-semibold"><i class="bi bi-shield-lock me-1"></i>Data protection requests</div>
  <div class="card-body">
    <div class="row g-4">
      <div class="col-md-6">
        <h6 class="fw-semibold">Access request</h6>
        <p class="small text-muted mb-2">Download everything held on this person: application, membership, payments, donations, meeting invitations, reminders and uploaded files (ZIP).</p>
        <a href="{{ route('admin.members.export-data', $member) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-download me-1"></i>Export member data</a>
      </div>
      <div class="col-md-6">
        <h6 class="fw-semibold">Erasure request</h6>
        @if($member->anonymised_at)
          <p class="small mb-0">Personal data was removed on {{ $member->anonymised_at->format('d M Y H:i') }}. Payment records remain as anonymous financial records.</p>
        @else
          <p class="small text-muted mb-2"><strong>Anonymise</strong> removes name, contact details, ID number, addresses and uploaded files, but keeps payments and receipts for the accounts. <strong>Delete</strong> (above) removes everything.</p>
          <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#anonymiseModal"><i class="bi bi-eraser me-1"></i>Anonymise…</button>
        @endif
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="recordPayment" tabindex="-1" aria-hidden="true" @if($errors->hasAny(['amount','payment_method','reference','paid_on','payment_proof','notes'])) data-open-on-load @endif>
  <div class="modal-dialog modal-lg modal-dialog-centered">
      <form method="POST" action="{{ route('admin.members.payments.store', $member) }}" enctype="multipart/form-data" class="modal-content">
        @csrf
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-cash-coin"></i>Record payment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body row g-3 m-0">
        <div class="col-md-3">
          <label class="form-label small">Amount ({{ \App\Models\Member::feeCurrency() }})</label>
          <input type="number" step="0.01" min="0" name="amount" class="form-control form-control-sm" required
                 value="{{ old('amount', $member->annualFee()) }}">
        </div>
        <div class="col-md-3">
          <label class="form-label small">Method</label>
          <select name="payment_method" class="form-select form-select-sm" required>
            @foreach(\App\Models\MembershipPayment::METHODS as $value => $label)
              <option value="{{ $value }}" {{ old('payment_method') === $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label small">Paid On</label>
          <input type="date" name="paid_on" class="form-control form-control-sm" required
                 value="{{ old('paid_on', now()->toDateString()) }}" max="{{ now()->toDateString() }}">
        </div>
        <div class="col-md-3">
          <label class="form-label small">Reference</label>
          <input type="text" name="reference" maxlength="255" class="form-control form-control-sm" value="{{ old('reference') }}">
        </div>
        <div class="col-md-6">
          <label class="form-label small">Proof (optional)</label>
          <input type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.pdf" class="form-control form-control-sm">
        </div>
        <div class="col-md-6">
          <label class="form-label small">Notes</label>
          <input type="text" name="notes" maxlength="1000" class="form-control form-control-sm" value="{{ old('notes') }}">
        </div>
        </div>
        <div class="modal-footer">
          <span class="small text-muted me-auto">Recording a payment extends the membership by {{ \App\Models\Member::periodYears() }} year(s).</span>
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
          <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save &amp; Verify</button>
        </div>
      </form>
  </div>
</div>

@if(! $member->anonymised_at)
<div class="modal fade" id="anonymiseModal" tabindex="-1" aria-hidden="true" @error('confirm') data-open-on-load @enderror>
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="{{ route('admin.members.anonymise', $member) }}" class="modal-content">
      @csrf
      <div class="modal-header"><h5 class="modal-title text-danger"><i class="bi bi-eraser me-1"></i>Anonymise member</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <p class="small">This permanently removes {{ $member->name }}'s name, contact details, ID number, addresses and uploaded files. Payments and receipts stay as anonymous records. This cannot be undone.</p>
        <label class="form-label small fw-semibold" for="anonConfirm">Type <code>ANONYMISE</code> to confirm</label>
        <input id="anonConfirm" name="confirm" class="form-control @error('confirm') is-invalid @enderror" autocomplete="off" required pattern="ANONYMISE">
        @error('confirm')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-danger">Anonymise</button>
      </div>
    </form>
  </div>
</div>
@endif

@if($member->email && ! $member->anonymised_at)
<div class="modal fade" id="emailMemberModal" tabindex="-1" aria-hidden="true" @if($errors->hasAny(['subject','body','attachments','attachments.*','to'])) data-open-on-load @endif>
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <form method="POST" action="{{ route('admin.email.send') }}" enctype="multipart/form-data" class="modal-content">
      @csrf
      <input type="hidden" name="to[]" value="{{ $member->email }}">
      <input type="hidden" name="return_to" value="{{ url()->current() }}">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-envelope-paper me-1"></i>Email {{ $member->full_name }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        @unless(\App\Support\MailConfig::connected())
          <div class="alert alert-warning small py-2">Email is not connected yet, so this message will only be written to the log. <a href="{{ route('admin.email.settings') }}">Connect email</a></div>
        @endunless
        <p class="small text-muted mb-3">To: <strong>{{ $member->email }}</strong></p>
        @include('admin.email._compose-fields', ['idp' => 'm_', 'rows' => 8])
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-primary"><i class="bi bi-send me-1"></i>Send email</button>
      </div>
    </form>
  </div>
</div>
@endif
@endsection