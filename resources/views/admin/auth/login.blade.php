@extends('admin.auth.layout')
@section('content')
<form method="POST" action="{{ route('admin.login.post') }}">
  @csrf
  <div class="mb-3">
    <label class="form-label fw-semibold" for="email">Email address</label>
    <input type="email" id="email" name="email" class="form-control" value="{{ old('email') }}" required autofocus autocomplete="username">
  </div>
  <div class="mb-3">
    <div class="d-flex justify-content-between">
      <label class="form-label fw-semibold" for="password">Password</label>
      <a href="{{ route('admin.password.request') }}" class="small">Forgot password?</a>
    </div>
    <input type="password" id="password" name="password" class="form-control" required autocomplete="current-password">
  </div>
  <div class="mb-4 form-check">
    <input type="checkbox" name="remember" class="form-check-input" id="remember">
    <label class="form-check-label" for="remember">Remember me</label>
  </div>
  <button type="submit" class="btn btn-primary w-100">Sign In</button>
</form>
@endsection
