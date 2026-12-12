@unless($connected)
<div class="alert alert-warning d-flex align-items-center gap-2">
  <i class="bi bi-exclamation-triangle fs-5"></i>
  <div class="flex-grow-1"><strong>Email is not connected.</strong> Messages are only written to the server log and nobody receives them.</div>
  <a href="{{ route('admin.email.settings') }}" class="btn btn-sm btn-warning">Connect email</a>
</div>
@endunless
