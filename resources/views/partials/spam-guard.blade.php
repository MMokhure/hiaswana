{{-- Bot protection: a field people never see, and when the form was opened. --}}
<div class="hp-field" aria-hidden="true">
  <label for="{{ \App\Support\SpamGuard::HONEYPOT }}">Leave this empty</label>
  <input type="text" id="{{ \App\Support\SpamGuard::HONEYPOT }}" name="{{ \App\Support\SpamGuard::HONEYPOT }}" value="" tabindex="-1" autocomplete="off">
</div>
<input type="hidden" name="{{ \App\Support\SpamGuard::STAMP }}" value="{{ \App\Support\SpamGuard::stamp() }}">
<style>.hp-field{position:absolute!important;left:-10000px!important;top:auto;width:1px;height:1px;overflow:hidden}</style>
