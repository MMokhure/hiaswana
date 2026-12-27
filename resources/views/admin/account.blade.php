@extends('admin.layouts.app')
@section('title', 'My Account & Security')

@section('content')
@if($errors->any())
  <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

@if($recoveryCodes)
<div class="modal fade" id="codesModal" tabindex="-1" data-open-on-load data-bs-backdrop="static">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title"><i class="bi bi-key me-1"></i>Save your recovery codes</h5></div>
      <div class="modal-body">
        <p class="small">Each code signs you in once if you lose your phone. Store them somewhere safe, such as a password manager. <strong>They will not be shown again.</strong></p>
        <div class="row row-cols-2 g-2 font-monospace text-center" id="codesList">
          @foreach($recoveryCodes as $c)<div class="col"><div class="border rounded py-1 bg-light">{{ $c }}</div></div>@endforeach
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" onclick="navigator.clipboard.writeText(@js(implode("\n", $recoveryCodes)));this.textContent='Copied'"><i class="bi bi-clipboard me-1"></i>Copy</button>
        <button type="button" class="btn btn-primary" data-bs-dismiss="modal">I have saved them</button>
      </div>
    </div>
  </div>
</div>
@endif

<div class="row g-4">
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-white fw-semibold"><i class="bi bi-person me-1"></i>Profile</div>
      <div class="card-body">
        <form method="POST" action="{{ route('admin.account.profile') }}">
          @csrf @method('PUT')
          <div class="mb-3"><label class="form-label small fw-semibold">Name</label>
            <input name="name" class="form-control" required maxlength="255" value="{{ old('name', $user->name) }}"></div>
          <div class="mb-3"><label class="form-label small fw-semibold">Email (used to sign in)</label>
            <input type="email" name="email" class="form-control" required value="{{ old('email', $user->email) }}"></div>
          <button class="btn btn-primary btn-sm">Save details</button>
          @if($user->last_login_at)
            <span class="small text-muted ms-2">Last sign-in {{ $user->last_login_at->format('d M Y H:i') }} from {{ $user->last_login_ip }}</span>
          @endif
        </form>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white fw-semibold"><i class="bi bi-lock me-1"></i>Change password</div>
      <div class="card-body">
        <form method="POST" action="{{ route('admin.account.password') }}">
          @csrf @method('PUT')
          <div class="mb-3"><label class="form-label small fw-semibold">Current password</label>
            <input type="password" name="current_password" class="form-control" required autocomplete="current-password"></div>
          <div class="mb-3"><label class="form-label small fw-semibold">New password</label>
            <input type="password" name="password" class="form-control" required minlength="10" autocomplete="new-password">
            <div class="form-text">At least 10 characters, with letters and numbers.</div></div>
          <div class="mb-3"><label class="form-label small fw-semibold">Confirm new password</label>
            <input type="password" name="password_confirmation" class="form-control" required autocomplete="new-password"></div>
          <button class="btn btn-primary btn-sm">Change password</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white fw-semibold d-flex align-items-center">
        <i class="bi bi-shield-lock me-1"></i>Two-factor authentication
        @if($user->hasTwoFactor())
          <span class="badge bg-success ms-auto">On</span>
        @else
          <span class="badge bg-secondary ms-auto">Off</span>
        @endif
      </div>
      <div class="card-body">
        @if($user->hasTwoFactor())
          <p class="small">Since {{ $user->two_factor_confirmed_at->format('d M Y') }}, signing in needs your password and a 6-digit code from <strong>any one</strong> of your linked devices.</p>

          <div class="small fw-semibold mb-2">Linked devices</div>
          <ul class="list-group mb-3" id="twoFactorDevices">
            @foreach($devices as $d)
              <li class="list-group-item d-flex align-items-center gap-2 px-3">
                <i class="bi bi-phone fs-5 text-primary"></i>
                <div class="flex-grow-1 small">
                  <div class="fw-semibold">{{ $d->name }}</div>
                  <div class="text-muted">Added {{ $d->created_at?->format('d M Y') }} · {{ $d->last_used_at ? 'last used ' . $d->last_used_at->diffForHumans() : 'not used to sign in yet' }}</div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#removeDevice{{ $d->id }}" aria-label="Remove {{ $d->name }}"><i class="bi bi-trash"></i></button>
              </li>
            @endforeach
          </ul>

          <p class="small mb-3">Recovery codes left: <strong class="{{ $codesLeft <= 2 ? 'text-danger' : '' }}">{{ $codesLeft }}</strong> of 8.</p>
          <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addDeviceModal"><i class="bi bi-plus-lg me-1"></i>Add another device</button>
            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#regenModal"><i class="bi bi-arrow-repeat me-1"></i>New recovery codes</button>
            @if(setting('require_2fa', '0') !== '1')
              <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#disable2faModal">Turn off</button>
            @else
              <span class="small text-muted align-self-center">Required for all admins.</span>
            @endif
          </div>
        @else
          @if(setting('require_2fa', '0') === '1')
            <div class="alert alert-warning small">Two-factor authentication is required for admins. Set it up to continue using the portal.</div>
          @endif
          @include('admin.partials._2fa-setup', ['adding' => false])
        @endif
      </div>
    </div>
  </div>
</div>

@if($user->hasTwoFactor())
<div class="modal fade" id="addDeviceModal" tabindex="-1" aria-hidden="true" @if(session('open_add_device') || $errors->has('device_name') || ($errors->has('password') && old('code'))) data-open-on-load @endif>
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title"><i class="bi bi-phone"></i>Add another device</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <p class="small text-muted">Link a second phone, a tablet or a password manager, so you can still sign in if one device is lost or flat. Each device gets its own key and can be removed on its own.</p>
        @include('admin.partials._2fa-setup', ['adding' => true])
      </div>
    </div>
  </div>
</div>
@foreach($devices as $d)
<div class="modal fade" id="removeDevice{{ $d->id }}" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="{{ route('admin.account.2fa.devices.destroy', $d) }}" class="modal-content">
      @csrf @method('DELETE')
      <div class="modal-header"><h5 class="modal-title text-danger"><i class="bi bi-phone"></i>Remove “{{ $d->name }}”?</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <p class="small">Codes from this device will stop working. Do this if it was lost, stolen or replaced.
          @if($devices->count() === 1)
            <strong>It is your only device{{ setting('require_2fa', '0') === '1' ? ', so add another device first.' : ', so two-factor will be turned off.' }}</strong>
          @endif
        </p>
        <input type="password" name="password" class="form-control" required autocomplete="current-password" placeholder="Your password">
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Remove device</button></div>
    </form>
  </div>
</div>
@endforeach
<div class="modal fade" id="regenModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="{{ route('admin.account.2fa.codes') }}" class="modal-content">
      @csrf
      <div class="modal-header"><h5 class="modal-title"><i class="bi bi-arrow-repeat"></i>New recovery codes</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <p class="small">Your current recovery codes will stop working. Enter your password to continue.</p>
        <input type="password" name="password" class="form-control" required autocomplete="current-password" placeholder="Password">
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Create new codes</button></div>
    </form>
  </div>
</div>
<div class="modal fade" id="disable2faModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="{{ route('admin.account.2fa.disable') }}" class="modal-content">
      @csrf @method('DELETE')
      <div class="modal-header"><h5 class="modal-title text-danger"><i class="bi bi-shield-x"></i>Turn off two-factor?</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <p class="small">Your account will be protected by your password only. Enter your password to continue.</p>
        <input type="password" name="password" class="form-control" required autocomplete="current-password" placeholder="Password">
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Turn off</button></div>
    </form>
  </div>
</div>
@endif
@endsection
