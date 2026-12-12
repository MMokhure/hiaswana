@extends('admin.layouts.app')
@section('title', 'Compose Email')

@section('content')
@include('admin.email._not-connected')
@if($errors->any())
  <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="d-flex align-items-center gap-2 mb-3">
  <a href="{{ route('admin.email.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
  <h5 class="fw-semibold mb-0">Compose email</h5>
</div>

<div class="card border-0 shadow-sm" style="max-width:860px">
  <div class="card-body">
    <form method="POST" action="{{ route('admin.email.send') }}" enctype="multipart/form-data" id="composeForm"
          data-confirm="Send this email?" data-confirm-title="Send email" data-confirm-ok="Send" data-confirm-variant="primary">
      @csrf
      <div class="mb-3">
        <label class="form-label small fw-semibold" for="toInput">To</label>
        <div class="form-control d-flex flex-wrap gap-1 align-items-center" id="toBox" style="min-height:42px" onclick="document.getElementById('toInput').focus()">
          <input id="toInput" list="memberList" class="border-0 flex-grow-1" style="outline:none;min-width:220px" placeholder="Type a member's name or any email address, then press Enter" autocomplete="off">
        </div>
        <datalist id="memberList">
          @foreach($members as $m)
            <option value="{{ $m->email }}">{{ $m->full_name }}{{ $m->membership_number ? ' · ' . $m->membership_number : '' }}</option>
          @endforeach
        </datalist>
        <div class="form-text">Each person gets their own copy, so recipients cannot see each other. Up to {{ $max }} people; use <a href="{{ route('admin.broadcasts.create') }}">Broadcasts</a> for whole membership groups.</div>
      </div>

      @include('admin.email._compose-fields', ['idp' => 'c_'])

      <div class="d-flex align-items-center gap-2 mt-4">
        <button class="btn btn-primary"><i class="bi bi-send me-1"></i>Send</button>
        <span class="small text-muted">Sending through: {{ $transport }}</span>
      </div>
    </form>
  </div>
</div>

<template id="chipTpl">
  <span class="badge rounded-pill text-bg-light border d-inline-flex align-items-center gap-1 py-2 px-2 fw-normal">
    <span class="chip-label"></span>
    <input type="hidden" name="to[]">
    <button type="button" class="btn-close" style="font-size:.55rem" aria-label="Remove"></button>
  </span>
</template>
<script>
(function () {
  const box = document.getElementById('toBox'), input = document.getElementById('toInput');
  const tpl = document.getElementById('chipTpl'), form = document.getElementById('composeForm');
  const names = {};
  document.querySelectorAll('#memberList option').forEach(o => names[o.value.toLowerCase()] = o.textContent);
  const ok = e => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(e);
  function count() {
    const n = box.querySelectorAll('input[name="to[]"]').length;
    form.dataset.confirm = 'Send this email to ' + n + ' recipient' + (n === 1 ? '' : 's') + '?';
  }
  function add(raw) {
    raw.split(/[\s,;]+/).map(s => s.trim().toLowerCase()).filter(Boolean).forEach(function (e) {
      if (!ok(e)) { input.classList.add('text-danger'); input.value = e; return; }
      if ([...box.querySelectorAll('input[name="to[]"]')].some(i => i.value === e)) return;
      const chip = tpl.content.firstElementChild.cloneNode(true);
      chip.querySelector('.chip-label').textContent = names[e] ? names[e].split(' · ')[0] + ' <' + e + '>' : e;
      chip.querySelector('input').value = e;
      chip.querySelector('button').onclick = function () { chip.remove(); count(); };
      box.insertBefore(chip, input);
      input.value = ''; input.classList.remove('text-danger');
    });
    count();
  }
  input.addEventListener('keydown', function (e) {
    if (['Enter', ',', ';', 'Tab'].includes(e.key) && input.value.trim()) { e.preventDefault(); add(input.value); }
    if (e.key === 'Backspace' && !input.value) { const c = input.previousElementSibling; if (c) { c.remove(); count(); } }
  });
  input.addEventListener('change', function () { if (names[input.value.toLowerCase()]) add(input.value); });
  input.addEventListener('blur', function () { if (input.value.trim()) add(input.value); });
  input.addEventListener('paste', function () { setTimeout(function () { if (/[\s,;]/.test(input.value)) add(input.value); }, 0); });
  form.addEventListener('submit', function () { if (input.value.trim()) add(input.value); }, true);
  @json(array_values(old('to', $preset))).forEach(add);
})();
</script>
@endsection
