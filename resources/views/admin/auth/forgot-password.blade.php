@extends('admin.auth.layout')
@section('title', 'Forgot password')
@section('subtitle', 'Reset your password')
@section('content')
<p class="small text-muted">Enter your admin email address and we will email you a link to choose a new password.</p>
<form method="POST" action="{{ route('admin.password.email') }}">
  @csrf
  <input type="email" name="email" class="form-control mb-3" value="{{ old('email') }}" required autofocus placeholder="you@hiaswana.org.bw">
  <button class="btn btn-primary w-100">Email me a reset link</button>
</form>
<div class="text-center mt-3"><a href="{{ route('admin.login') }}" class="small">Back to sign in</a></div>
@endsection
