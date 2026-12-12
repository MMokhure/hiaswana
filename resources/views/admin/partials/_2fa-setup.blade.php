{{-- QR set-up for an authenticator app. $adding: true when the account already has a device. --}}
<ol class="small ps-3">
  <li>Install an authenticator app on the device (Google Authenticator, Microsoft Authenticator, Authy or 1Password).</li>
  <li>Scan this QR code, or type the key in by hand.</li>
  <li>Give the device a name and enter the 6-digit code it shows.</li>
</ol>
<div class="d-flex flex-wrap gap-3 align-items-center mb-3">
  <img src="{{ $setup['qr'] }}" alt="Authenticator QR code" width="170" height="170" class="border rounded p-1 bg-white">
  <div class="small">
    <div class="text-muted">Setup key</div>
    <code class="fs-6 user-select-all">{{ $setup['secret'] }}</code>
    <div class="text-muted mt-1">Account: {{ $user->email }}</div>
  </div>
</div>
<form method="POST" action="{{ route('admin.account.2fa.enable') }}" style="max-width:380px">
  @csrf
  <div class="mb-2">
    <label class="form-label small fw-semibold mb-1" for="devName{{ $adding ? 'Add' : '' }}">Device name</label>
    <input name="device_name" id="devName{{ $adding ? 'Add' : '' }}" class="form-control" maxlength="60" value="{{ old('device_name') }}" placeholder="{{ $adding ? 'e.g. Work phone, iPad, 1Password' : 'e.g. My phone' }}">
  </div>
  @if($adding)
    <div class="mb-2">
      <label class="form-label small fw-semibold mb-1" for="devPass">Your password</label>
      <input type="password" name="password" id="devPass" class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password">
      @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
  @endif
  <label class="form-label small fw-semibold mb-1" for="devCode{{ $adding ? 'Add' : '' }}">6-digit code from the new device</label>
  <div class="d-flex gap-2">
    <input name="code" id="devCode{{ $adding ? 'Add' : '' }}" class="form-control @error('code') is-invalid @enderror" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" placeholder="123456" required>
    <button class="btn btn-primary text-nowrap">{{ $adding ? 'Add device' : 'Turn on' }}</button>
  </div>
  @error('code')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
</form>
