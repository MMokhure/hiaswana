@extends('admin.layouts.app')
@section('title', 'Email Settings')

@section('content')
@if($errors->any())
  <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="d-flex align-items-center mb-3">
  <div>
    <h5 class="fw-semibold mb-0">Email connection</h5>
    <div class="small text-muted">Connect the portal to the association's mailbox so it can send email.</div>
  </div>
  <span class="ms-auto badge {{ $connected ? 'bg-success' : 'bg-warning text-dark' }} fs-6 fw-normal">
    <i class="bi {{ $connected ? 'bi-check-circle' : 'bi-exclamation-triangle' }} me-1"></i>{{ $connected ? 'Connected' : 'Not connected' }}
  </span>
</div>

<div class="row g-4">
  <div class="col-xl-7">
    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <p class="small text-muted mb-3">Currently sending through: <strong>{{ $transport }}</strong></p>
        <form method="POST" action="{{ route('admin.email.settings.update') }}" autocomplete="off">
          @csrf @method('PUT')
          <div class="form-check form-switch mb-3">
            <input type="hidden" name="mail_enabled" value="0">
            <input class="form-check-input" type="checkbox" role="switch" name="mail_enabled" value="1" id="mailEnabled" @checked(old('mail_enabled', $s('mail_enabled', '0')) === '1')>
            <label class="form-check-label fw-semibold" for="mailEnabled">Send email through this SMTP server</label>
            <div class="form-text">When off, the MAIL_ settings in the server's .env file are used.</div>
          </div>

          <div class="row g-3">
            <div class="col-md-8">
              <label class="form-label small fw-semibold">SMTP server</label>
              <input name="mail_host" class="form-control" placeholder="smtp.hostinger.com" value="{{ old('mail_host', $s('mail_host')) }}">
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Port</label>
              <input name="mail_port" type="number" class="form-control" placeholder="465" value="{{ old('mail_port', $s('mail_port', '587')) }}">
            </div>
            <div class="col-md-12">
              <label class="form-label small fw-semibold">Encryption</label>
              <select name="mail_encryption" class="form-select" id="mailEnc">
                @foreach(['ssl' => 'SSL (usually port 465)', 'tls' => 'TLS / STARTTLS (usually port 587)', 'none' => 'None (not recommended)'] as $v => $l)
                  <option value="{{ $v }}" @selected(old('mail_encryption', $s('mail_encryption', 'tls')) === $v)>{{ $l }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Username</label>
              <input name="mail_username" class="form-control" placeholder="info@hiaswana.org.bw" autocomplete="off" value="{{ old('mail_username', $s('mail_username')) }}">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Password</label>
              <input name="mail_password" type="password" class="form-control" autocomplete="new-password"
                     placeholder="{{ $hasPassword ? '•••••••• (saved, leave blank to keep)' : 'Mailbox password' }}">
              @if($hasPassword && ! $passwordOk)
                <div class="small text-danger mt-1">The saved password can no longer be read (the app key changed). Enter it again.</div>
              @elseif($hasPassword)
                <div class="form-check mt-1">
                  <input class="form-check-input" type="checkbox" name="clear_password" value="1" id="clearPw">
                  <label class="form-check-label small" for="clearPw">Remove the saved password</label>
                </div>
              @endif
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">From address</label>
              <input name="mail_from_address" type="email" class="form-control" placeholder="info@hiaswana.org.bw" value="{{ old('mail_from_address', $s('mail_from_address')) }}">
              <div class="form-text">Usually the same mailbox as the username.</div>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">From name</label>
              <input name="mail_from_name" class="form-control" value="{{ old('mail_from_name', $s('mail_from_name', 'HIASWANA')) }}">
            </div>
          </div>
          <div class="mt-4"><button class="btn btn-primary"><i class="bi bi-save me-1"></i>Save settings</button></div>
        </form>
      </div>
    </div>
  </div>

  <div class="col-xl-5">
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-white fw-semibold"><i class="bi bi-send-check me-1"></i>Send a test email</div>
      <div class="card-body">
        <form method="POST" action="{{ route('admin.email.settings.test') }}" class="d-flex gap-2">
          @csrf
          <input type="email" name="test_to" class="form-control" required value="{{ old('test_to', auth()->user()->email) }}">
          <button class="btn btn-outline-primary text-nowrap">Send test</button>
        </form>
        @if($lastTest)
          <div class="small mt-2 {{ $lastTest->status === 'sent' ? 'text-success' : 'text-danger' }}">
            Last test {{ $lastTest->created_at->diffForHumans() }}: {{ $lastTest->status === 'sent' ? 'sent' : 'failed' }} ({{ $lastTest->recipients }})
          </div>
        @endif
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white fw-semibold"><i class="bi bi-lightbulb me-1"></i>Common settings</div>
      <div class="card-body small">
        <table class="table table-sm mb-2">
          <thead><tr><th>Provider</th><th>Server</th><th>Port / encryption</th></tr></thead>
          <tbody>
            <tr><td>Hostinger email</td><td>smtp.hostinger.com</td><td>465 / SSL</td></tr>
            <tr><td>Google Workspace / Gmail</td><td>smtp.gmail.com</td><td>587 / TLS</td></tr>
            <tr><td>Microsoft 365 / Outlook</td><td>smtp.office365.com</td><td>587 / TLS</td></tr>
          </tbody>
        </table>
        <ul class="text-muted mb-0 ps-3">
          <li>Gmail and Microsoft 365 need an <em>app password</em> when two-step sign-in is on.</li>
          <li>The password is stored encrypted and is never shown again.</li>
          <li>Every message is recorded in the <a href="{{ route('admin.email.index') }}">Sent log</a>, including errors.</li>
        </ul>
      </div>
    </div>
  </div>
</div>
@endsection
