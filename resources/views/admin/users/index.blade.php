@extends('admin.layouts.app')
@section('title', 'Users & Access')

@section('content')
@if($errors->any())
  <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="d-flex align-items-center mb-3">
  <div>
    <h5 class="fw-semibold mb-0">Portal administrators</h5>
    <div class="small text-muted">People who can sign in to this admin portal.</div>
  </div>
  <button class="btn btn-primary btn-sm ms-auto" data-bs-toggle="modal" data-bs-target="#addUserModal"><i class="bi bi-person-plus me-1"></i>Add administrator</button>
</div>

<div class="card border-0 shadow-sm mb-4">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light"><tr><th class="ps-3">Name</th><th>Status</th><th class="d-none d-sm-table-cell">Two-factor</th><th class="d-none d-md-table-cell">Last sign-in</th><th class="text-end pe-3">Actions</th></tr></thead>
      <tbody>
      @foreach($users as $u)
        <tr class="{{ $u->is_active ? '' : 'text-muted' }}">
          <td class="ps-3">
            <div class="fw-semibold">{{ $u->name }} @if($u->is(auth()->user()))<span class="badge bg-light text-dark border">You</span>@endif</div>
            <div class="small text-muted text-break-any">{{ $u->email }}</div>
            <div class="small text-muted d-sm-none">2FA {{ $u->hasTwoFactor() ? 'on' : 'off' }}</div>
          </td>
          <td>@if($u->is_active)<span class="badge bg-success-subtle text-success-emphasis">Active</span>@else<span class="badge bg-secondary">Deactivated</span>@endif</td>
          <td class="d-none d-sm-table-cell">@if($u->hasTwoFactor())<span class="text-success"><i class="bi bi-shield-check"></i> On</span> <span class="small text-muted">· {{ $u->twoFactorDevices->count() }} {{ Str::plural('device', $u->twoFactorDevices->count()) }}</span>@else<span class="text-muted"><i class="bi bi-shield"></i> Off</span>@endif</td>
          <td class="text-nowrap small d-none d-md-table-cell">{{ $u->last_login_at?->format('d M Y H:i') ?? 'Never' }}</td>
          <td class="text-end pe-3">
            <div class="dropdown">
              <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">Manage</button>
              <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li><button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#editUser{{ $u->id }}"><i class="bi bi-pencil me-2"></i>Edit details</button></li>
                @if($u->is_active)
                <li><form method="POST" action="{{ route('admin.users.reset-link', $u) }}" data-confirm="Email a password reset link to {{ $u->email }}?" data-confirm-variant="primary" data-confirm-ok="Send link">@csrf<button class="dropdown-item"><i class="bi bi-envelope me-2"></i>Send password reset link</button></form></li>
                @endif
                @if($u->hasTwoFactor())
                <li><form method="POST" action="{{ route('admin.users.reset-2fa', $u) }}" data-confirm="Reset two-factor for {{ $u->name }}? Use this if they lost their phone and recovery codes. They will need to set it up again.">@csrf<button class="dropdown-item"><i class="bi bi-shield-x me-2"></i>Reset two-factor</button></form></li>
                @endif
                @unless($u->is(auth()->user()))
                <li><hr class="dropdown-divider"></li>
                <li><form method="POST" action="{{ route('admin.users.toggle', $u) }}" data-confirm="{{ $u->is_active ? "Deactivate {$u->name}? They will be signed out and cannot sign in until reactivated." : "Reactivate {$u->name}? They will be able to sign in again." }}" @unless($u->is_active) data-confirm-variant="primary" @endunless>@csrf<button class="dropdown-item">@if($u->is_active)<i class="bi bi-person-slash me-2"></i>Deactivate @else<i class="bi bi-person-check me-2"></i>Reactivate @endif</button></form></li>
                <li><form method="POST" action="{{ route('admin.users.destroy', $u) }}" data-confirm="Delete the account for {{ $u->name }} ({{ $u->email }})? This cannot be undone.">@csrf @method('DELETE')<button class="dropdown-item text-danger"><i class="bi bi-trash me-2"></i>Delete account</button></form></li>
                @endunless
              </ul>
            </div>
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
</div>

<div class="card border-0 shadow-sm" style="max-width:820px">
  <div class="card-header bg-white fw-semibold"><i class="bi bi-shield-lock me-1"></i>Sign-in security</div>
  <div class="card-body">
    <form method="POST" action="{{ route('admin.users.security') }}" class="d-flex align-items-center gap-3 flex-wrap"
          data-confirm="{{ $require2fa ? 'Make two-factor authentication optional for admins?' : 'Require two-factor authentication for every admin? Admins without it must set it up before they can use the portal.' }}" data-confirm-variant="primary">
      @csrf
      <input type="hidden" name="require_2fa" value="{{ $require2fa ? 0 : 1 }}">
      <div class="flex-grow-1">
        <div class="fw-semibold">Require two-factor authentication</div>
        <div class="small text-muted">Currently <strong>{{ $require2fa ? 'required' : 'optional' }}</strong>. {{ $users->filter->hasTwoFactor()->count() }} of {{ $users->count() }} admins have it on.</div>
      </div>
      <button class="btn btn-sm {{ $require2fa ? 'btn-outline-secondary' : 'btn-primary' }}">{{ $require2fa ? 'Make optional' : 'Require for all admins' }}</button>
    </form>
    <hr>
    <ul class="small text-muted mb-0">
      <li>Sign-in is limited to 3 failed attempts per 15 minutes for each email address and IP.</li>
      <li>Forgotten passwords are reset from the sign-in page; links expire after 60 minutes.</li>
      <li>Deactivated admins are signed out at their next click.</li>
    </ul>
  </div>
</div>

{{-- Add administrator --}}
<div class="modal fade" id="addUserModal" tabindex="-1" @if($errors->hasAny(['name','email','password']) && ! old('_edit')) data-open-on-load @endif>
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="{{ route('admin.users.store') }}" class="modal-content">
      @csrf
      <div class="modal-header"><h5 class="modal-title"><i class="bi bi-person-plus"></i>Add administrator</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label small fw-semibold">Name</label>
          <input name="name" class="form-control @error('name') is-invalid @enderror" required value="{{ old('_edit') ? '' : old('name') }}">
          @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="mb-3"><label class="form-label small fw-semibold">Email</label>
          <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" required value="{{ old('_edit') ? '' : old('email') }}">
          @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="form-check mb-2">
          <input class="form-check-input" type="checkbox" id="setPw" data-bs-toggle="collapse" data-bs-target="#pwFields" @if($errors->has('password')) checked @endif>
          <label class="form-check-label small" for="setPw">Set a password now (otherwise they are emailed a link to choose one)</label>
        </div>
        <div class="collapse @if($errors->has('password')) show @endif" id="pwFields">
          <div class="mb-2"><input type="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Password (10+ characters, letters and numbers)" autocomplete="new-password">
            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
          <input type="password" name="password_confirmation" class="form-control" placeholder="Confirm password" autocomplete="new-password">
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Create account</button></div>
    </form>
  </div>
</div>

@foreach($users as $u)
<div class="modal fade" id="editUser{{ $u->id }}" tabindex="-1" @if(old('_edit') == $u->id && $errors->any()) data-open-on-load @endif>
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="{{ route('admin.users.update', $u) }}" class="modal-content">
      @csrf @method('PUT')
      <input type="hidden" name="_edit" value="{{ $u->id }}">
      <div class="modal-header"><h5 class="modal-title"><i class="bi bi-person-gear"></i>Edit {{ $u->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label small fw-semibold">Name</label>
          <input name="name" class="form-control" required value="{{ old('_edit') == $u->id ? old('name') : $u->name }}"></div>
        <div class="mb-3"><label class="form-label small fw-semibold">Email</label>
          <input type="email" name="email" class="form-control" required value="{{ old('_edit') == $u->id ? old('email') : $u->email }}"></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save</button></div>
    </form>
  </div>
</div>
@endforeach
@endsection
