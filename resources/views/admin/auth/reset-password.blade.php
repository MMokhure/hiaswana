@extends('admin.auth.layout')
@section('title', 'Choose a new password')
@section('subtitle', 'Choose a new password')
@section('content')
<form method="POST" action="{{ route('admin.password.update') }}">
  @csrf
  <input type="hidden" name="token" value="{{ $token }}">
  <div class="mb-3">
    <label class="form-label fw-semibold">Email address</label>
    <input type="email" name="email" class="form-control" value="{{ old('email', $email) }}" required autocomplete="username">
  </div>
  <div class="mb-3">
    <label class="form-label fw-semibold">New password</label>
    <input type="password" name="password" class="form-control" required autocomplete="new-password" minlength="10">
    <div class="form-text">At least 10 characters, with letters and numbers.</div>
  </div>
  <div class="mb-4">
    <label class="form-label fw-semibold">Confirm new password</label>
    <input type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
  </div>
  <button class="btn btn-primary w-100">Save new password</button>
</form>
@endsection
