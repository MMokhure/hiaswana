<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'Sign in') · HIASWANA Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    body { background: linear-gradient(135deg, #1a2e4a 0%, #2c5282 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1rem; }
    .login-card { width: 100%; max-width: 420px; border: none; border-radius: 12px; box-shadow: 0 20px 60px rgba(0,0,0,.3); }
    .login-header { background: #1a2e4a; color: #fff; border-radius: 12px 12px 0 0; padding: 2rem; text-align: center; }
    .code-input { font-size: 1.6rem; letter-spacing: .5rem; text-align: center; font-family: ui-monospace, monospace; }
  </style>
  <link href="{{ asset('assets/css/admin.css') }}?v={{ @filemtime(public_path('assets/css/admin.css')) }}" rel="stylesheet">
</head>
<body>
  <div class="login-card card">
    <div class="login-header">
      <h4 class="mb-0 fw-bold">HIASWANA Admin</h4>
      <p class="mb-0 opacity-75 small mt-1">@yield('subtitle', 'Content Management System')</p>
    </div>
    <div class="card-body p-4">
      @if(session('status'))<div class="alert alert-success py-2 small">{{ session('status') }}</div>@endif
      @if($errors->any())<div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>@endif
      @yield('content')
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
