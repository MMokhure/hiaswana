@extends('admin.auth.layout')
@section('title', 'Two-factor authentication')
@section('subtitle', 'Two-factor authentication')
@section('content')
<form method="POST" action="{{ route('admin.two-factor.verify') }}" id="codeForm">
  @csrf
  <p class="small text-muted"><i class="bi bi-phone me-1"></i>Open your authenticator app and enter the 6-digit code for HIASWANA.</p>
  <input name="code" class="form-control code-input mb-3" inputmode="numeric" autocomplete="one-time-code" maxlength="7" placeholder="000000" autofocus>
  <button class="btn btn-primary w-100">Verify</button>
</form>

<div class="text-center mt-3">
  <a href="#" class="small" data-bs-toggle="collapse" data-bs-target="#recovery">Lost your phone? Use a recovery code</a>
</div>
<div class="collapse mt-3" id="recovery">
  <form method="POST" action="{{ route('admin.two-factor.verify') }}">
    @csrf
    <input name="recovery_code" class="form-control mb-2" placeholder="xxxxx-xxxxx" autocomplete="off">
    <button class="btn btn-outline-secondary w-100 btn-sm">Use recovery code</button>
  </form>
</div>
<div class="text-center mt-3"><a href="{{ route('admin.login') }}" class="small text-muted">Back to sign in</a></div>
@endsection
