<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><title>Redirecting to PayGate…</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>body{font-family:system-ui,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;color:#264A9D}</style>
</head><body>
<form id="pg" method="POST" action="{{ $action }}">
  @foreach($fields as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
  <p>Taking you to the secure payment page…</p>
  <noscript><button type="submit">Continue to PayGate</button></noscript>
</form>
<script>document.getElementById('pg').submit();</script>
</body></html>
