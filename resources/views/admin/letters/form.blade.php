@extends('admin.layouts.app')
@section('title', $letter->exists ? 'Edit Letter' : 'New Letter')

@section('content')
@if($errors->any())
  <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="d-flex align-items-center gap-2 mb-3">
  <a href="{{ $letter->exists ? route('admin.letters.show', $letter) : route('admin.letters.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
  <h5 class="fw-semibold mb-0">{{ $letter->exists ? 'Edit draft letter' : 'New letter' }}</h5>
</div>

<form method="POST" action="{{ $letter->exists ? route('admin.letters.update', $letter) : route('admin.letters.store') }}" id="letterForm" enctype="multipart/form-data">
  @csrf
  @if($letter->exists) @method('PUT') <input type="hidden" name="letter_id" value="{{ $letter->id }}"> @endif

  <div class="row g-4">
    <div class="col-xl-8">
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold"><i class="bi bi-person me-1"></i>Recipient</div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-7">
              <label class="form-label small fw-semibold" for="memberPick">Member <span class="text-muted fw-normal">(optional, fills in their details)</span></label>
              <div class="input-group">
                <input id="memberPick" list="memberOptions" class="form-control" autocomplete="off" placeholder="Type a name or membership number"
                       value="{{ $letter->member ? ($letter->member->membership_number ? $letter->member->membership_number . ' · ' : '') . $letter->member->full_name : '' }}">
                <button class="btn btn-outline-secondary" type="button" id="memberClear" title="Not to a member"><i class="bi bi-x-lg"></i></button>
              </div>
              <input type="hidden" name="member_id" id="memberId" value="{{ old('member_id', $letter->member_id) }}">
              <datalist id="memberOptions">
                @foreach($members as $m)
                  <option value="{{ ($m->membership_number ? $m->membership_number . ' · ' : '') . $m->full_name }}"></option>
                @endforeach
              </datalist>
            </div>
            <div class="col-md-5">
              <label class="form-label small fw-semibold">Letter date</label>
              <input type="date" name="letter_date" class="form-control" required value="{{ old('letter_date', $letter->letter_date?->toDateString()) }}">
            </div>
            <div class="col-md-7">
              <label class="form-label small fw-semibold">Name</label>
              <input name="recipient_name" id="rName" class="form-control" required maxlength="255" value="{{ old('recipient_name', $letter->recipient_name) }}" placeholder="e.g. The Director, Ministry of Health">
            </div>
            <div class="col-md-5">
              <label class="form-label small fw-semibold">Email <span class="text-muted fw-normal">(for sending)</span></label>
              <input type="email" name="recipient_email" id="rEmail" class="form-control" value="{{ old('recipient_email', $letter->recipient_email) }}">
            </div>
            <div class="col-md-7">
              <label class="form-label small fw-semibold">Title, organisation and address</label>
              <textarea name="recipient_address" id="rAddress" rows="3" class="form-control" placeholder="One item per line">{{ old('recipient_address', $letter->recipient_address) }}</textarea>
            </div>
            <div class="col-md-5">
              <label class="form-label small fw-semibold">Greeting</label>
              <input name="salutation" id="rSalutation" class="form-control" value="{{ old('salutation', $letter->salutation) }}" placeholder="Dear Sir/Madam,">
            </div>
          </div>
        </div>
      </div>

      <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold d-flex align-items-center gap-2">
          <i class="bi bi-file-text"></i>Letter
          <select name="letter_template_id" id="templatePick" class="form-select form-select-sm ms-auto" style="max-width:260px" aria-label="Template">
            <option value="">No template</option>
            @foreach($templates as $t)
              <option value="{{ $t->id }}" @selected(old('letter_template_id', $letter->letter_template_id) == $t->id)>{{ $t->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="card-body">
          <div class="alert alert-info small d-none align-items-center gap-2" id="templateAsk">
            <span class="flex-grow-1">Replace the subject and text with the <strong id="templateAskName"></strong> template?</span>
            <button type="button" class="btn btn-sm btn-primary" id="templateYes">Replace</button>
            <button type="button" class="btn btn-sm btn-light" id="templateNo">Keep mine</button>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Subject</label>
            <input name="subject" id="lSubject" class="form-control" required maxlength="255" value="{{ old('subject', $letter->subject) }}">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Text</label>
            <div id="lBodyWrap">@include('admin.letters._editor', ['name' => 'body', 'value' => \App\Support\RichText::toHtml(old('body', $letter->body)), 'height' => 360])</div>
            <div class="form-text">Use the toolbar for headings, bold, lists, alignment and links. The letterhead, date, reference, greeting and signature are added for you.</div>
          </div>
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Closing</label>
              <select name="closing" class="form-select">
                @foreach(['Yours sincerely,', 'Yours faithfully,', 'Kind regards,', 'Yours truly,'] as $c)
                  <option @selected(old('closing', $letter->closing) === $c)>{{ $c }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-8">
              <label class="form-label small fw-semibold">Copy to (cc) <span class="text-muted fw-normal">(optional)</span></label>
              <input name="cc" class="form-control" maxlength="255" value="{{ old('cc', $letter->cc) }}" placeholder="e.g. The President, HIASWANA">
            </div>
          </div>
        </div>
      </div>

      @php
        $pickedSig = old('letter_signatory_id', $letter->letter_signatory_id);
        $letterSig = $letter->signatureDataUri();
        // A new letter shows the chosen signatory's signature straight away.
        $currentSig = $letterSig ?? (! $letter->exists && $pickedSig ? $signatories->firstWhere('id', $pickedSig)?->signatureDataUri() : null);
      @endphp
      <div class="card border-0 shadow-sm mt-4" id="signCard">
        <div class="card-header bg-white fw-semibold d-flex align-items-center gap-2">
          <i class="bi bi-pen"></i>Signature
          <a href="{{ route('admin.letters.signatories.index') }}" class="small fw-normal ms-auto" target="_blank">Manage signatories</a>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label small fw-semibold" for="signPick">Who is signing</label>
              <select name="letter_signatory_id" id="signPick" class="form-select">
                @foreach($signatories as $sg)
                  <option value="{{ $sg->id }}" @selected($pickedSig == $sg->id)>{{ $sg->label() }}{{ $sg->hasSignature() ? '' : ' (no signature)' }}</option>
                @endforeach
                <option value="" @selected(! $pickedSig)>Someone else…</option>
              </select>
              <div class="row g-2 mt-1">
                <div class="col-12">
                  <label class="form-label small fw-semibold mb-1" for="sName">Name</label>
                  <input name="signatory_name" id="sName" class="form-control" required maxlength="255" value="{{ old('signatory_name', $letter->signatory_name) }}" placeholder="e.g. Dr Neo Kgosi">
                </div>
                <div class="col-12">
                  <label class="form-label small fw-semibold mb-1" for="sTitle">Title</label>
                  <input name="signatory_title" id="sTitle" class="form-control" maxlength="255" value="{{ old('signatory_title', $letter->signatory_title) }}" placeholder="e.g. Secretary General, HIASWANA">
                </div>
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Signature on the letter</label>
              @include('admin.letters._signature-upload', ['current' => $currentSig, 'key' => 'letter'])
              <input type="hidden" name="keep_signature" id="keepSig" value="{{ $letterSig ? 1 : 0 }}">
              <input type="hidden" name="signature_choice" id="sigChoice" value="use">
              <button type="button" class="btn btn-sm btn-link text-danger px-0" id="sigRemove" @unless($currentSig) hidden @endunless><i class="bi bi-x-circle me-1"></i>No signature (sign by hand after printing)</button>
            </div>
            <div class="col-12">
              <div class="sign-as small rounded border bg-light px-3 py-2" id="signAs" aria-live="polite"></div>
              <div class="form-check mt-2" id="saveSigWrap" hidden>
                <input class="form-check-input" type="checkbox" name="save_signatory" value="1" id="saveSig" checked>
                <label class="form-check-label small" for="saveSig" id="saveSigLabel">Save to the list of signatories for future letters</label>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-4">
      <div class="card border-0 shadow-sm mb-4 position-sticky" style="top:76px">
        <div class="card-body">
          <button type="submit" formaction="{{ route('admin.letters.preview') }}" formtarget="_blank" formnovalidate class="btn btn-outline-primary w-100 mb-2">
            <i class="bi bi-eye me-1"></i>Preview PDF
          </button>
          <button type="submit" name="action" value="draft" class="btn btn-outline-secondary w-100 mb-2"><i class="bi bi-save me-1"></i>Save draft</button>
          <button type="submit" name="action" value="issue" class="btn btn-primary w-100"
                  data-confirm="Issue this letter? It gets the next reference number and can no longer be edited. If something is wrong later you can void it and write a new one."
                  data-confirm-title="Issue letter" data-confirm-ok="Issue letter" data-confirm-variant="primary">
            <i class="bi bi-check2-circle me-1"></i>Issue letter
          </button>
          <p class="small text-muted mt-3 mb-0">Issuing gives the letter a reference such as <code>{{ \App\Models\Letter::REFERENCE_PREFIX }}/{{ now()->year }}/001</code> and a QR code anyone can scan to check it is genuine.</p>
        </div>
        <div class="card-footer bg-white">
          <div class="small fw-semibold mb-2">Placeholders <span class="text-muted fw-normal">(click to insert)</span></div>
          <div class="d-flex flex-wrap gap-1">
            @foreach(\App\Models\Letter::PLACEHOLDERS as $ph => $desc)
              <button type="button" class="btn btn-sm btn-light border font-monospace py-0 px-1 ph-insert" data-ph="{{ $ph }}" title="{{ $desc }}">{{ $ph }}</button>
            @endforeach
          </div>
          <div class="small text-muted mt-2">Member placeholders are filled in from the chosen member when the letter is issued.</div>
        </div>
      </div>
    </div>
  </div>
</form>

@php
  $memberData = [];
  foreach ($members as $m) {
      $memberData[($m->membership_number ? $m->membership_number . ' · ' : '') . $m->full_name] = [
          'id' => $m->id, 'name' => $m->full_name, 'first' => $m->name, 'email' => $m->email,
          'address' => \App\Models\Letter::defaultRecipientAddress($m),
      ];
  }
  $signatoryData = $signatories->mapWithKeys(fn ($sg) => [$sg->id => ['name' => $sg->name, 'title' => $sg->title, 'img' => $sg->signatureDataUri()]]);
  $templateData = $templates->mapWithKeys(fn ($t) => [$t->id => ['name' => $t->name, 'subject' => $t->subject, 'body' => \App\Support\RichText::toHtml($t->body)]]);
@endphp
<script>
(function () {
  const members = @json($memberData);
  const templates = @json($templateData);
  const signatories = @json($signatoryData);
  const $ = id => document.getElementById(id);

  // Member picker fills in the recipient.
  $('memberPick').addEventListener('change', function () {
    const m = members[this.value];
    if (!m) return;
    $('memberId').value = m.id;
    $('rName').value = m.name;
    $('rEmail').value = m.email || '';
    $('rAddress').value = m.address || '';
    $('rSalutation').value = 'Dear ' + m.first + ',';
  });
  $('memberClear').addEventListener('click', function () {
    $('memberPick').value = ''; $('memberId').value = '';
    if ($('rSalutation').value.startsWith('Dear ') && $('rSalutation').value !== 'Dear Sir/Madam,') $('rSalutation').value = 'Dear Sir/Madam,';
  });

  // Switching template asks before replacing what was typed.
  const editorWrap = () => document.querySelector('#lBodyWrap [data-rich-editor]');
  function setBody(html) {
    const w = editorWrap();
    if (w && w.quill) { w.quill.setContents([], 'api'); w.quill.clipboard.dangerouslyPasteHTML(0, html || '', 'api'); w.dataset.dirty = ''; }
    else { const ta = document.querySelector('#lBodyWrap textarea'); if (ta) ta.value = (html || '').replace(/<[^>]+>/g, '\n').replace(/\n{3,}/g, '\n\n').trim(); }
  }
  function bodyText() { const w = editorWrap(); return w && w.quill ? w.quill.getText().trim() : (document.querySelector('#lBodyWrap textarea')?.value || '').trim(); }
  let lastTemplate = $('templatePick').value, pending = null;
  function applyTemplate(t) { $('lSubject').value = t.subject; setBody(t.body); }
  $('templatePick').addEventListener('change', function () {
    const t = templates[this.value];
    if (!t) { lastTemplate = this.value; return; }
    const w = editorWrap();
    if (!bodyText() || (w && !w.dataset.dirty)) { applyTemplate(t); lastTemplate = this.value; return; }
    pending = this.value;
    $('templateAskName').textContent = t.name;
    $('templateAsk').classList.replace('d-none', 'd-flex');
  });
  $('templateYes').addEventListener('click', function () { applyTemplate(templates[pending]); lastTemplate = pending; $('templateAsk').classList.replace('d-flex', 'd-none'); });
  $('templateNo').addEventListener('click', function () { lastTemplate = pending; $('templateAsk').classList.replace('d-flex', 'd-none'); });

  // Who is signing: picking a signatory fills in their name, title and signature.
  const sigWrap = document.querySelector('#signCard [data-sig-upload]');
  const sigImg = sigWrap.querySelector('[data-sig-img]'), sigEmpty = sigWrap.querySelector('[data-sig-empty]'), sigFile = sigWrap.querySelector('[data-sig-file]');
  const originalPick = $('signPick').value;
  function showSig(src) {
    sigImg.hidden = !src; sigEmpty.hidden = !!src; if (src) sigImg.src = src;
    $('sigRemove').hidden = !src;
  }
  function updateSignAs() {
    const name = $('sName').value.trim(), title = $('sTitle').value.trim();
    const signed = !sigImg.hidden;
    $('signAs').innerHTML = '';
    const icon = document.createElement('i'); icon.className = 'bi ' + (signed ? 'bi-pen-fill text-primary' : 'bi-pen text-muted') + ' me-1';
    const strong = document.createElement('strong'); strong.textContent = name || '(no name)';
    $('signAs').append(icon, signed ? 'Signed by ' : 'To be signed by hand by ', strong, title ? ', ' + title : '');
    const pick = $('signPick').value, s = signatories[pick];
    const newFile = sigFile.files.length > 0;
    const changed = !pick || newFile || (s && (s.name !== name || (s.title || '') !== title));
    $('saveSigWrap').hidden = !changed || !name;
    $('saveSigLabel').textContent = pick && s
      ? (newFile ? 'Save this as ' + s.name + "'s signature for future letters" : 'Update ' + s.name + ' in the list of signatories')
      : 'Save ' + (name || 'this person') + ' to the list of signatories for future letters';
  }
  $('signPick').addEventListener('change', function () {
    const s = signatories[this.value];
    sigFile.value = ''; sigWrap.querySelector('[data-sig-name]').textContent = '';
    $('sigChoice').value = 'use'; $('keepSig').value = 0;
    if (s) { $('sName').value = s.name; $('sTitle').value = s.title || ''; showSig(s.img); }
    else { $('sName').value = ''; $('sTitle').value = ''; showSig(null); $('sName').focus(); }
    updateSignAs();
  });
  sigWrap.addEventListener('signature:chosen', () => { $('sigChoice').value = 'use'; $('keepSig').value = 0; $('sigRemove').hidden = false; updateSignAs(); });
  $('sigRemove').addEventListener('click', () => { sigFile.value = ''; sigWrap.querySelector('[data-sig-name]').textContent = ''; $('sigChoice').value = 'none'; $('keepSig').value = 0; showSig(null); updateSignAs(); });
  ['input', 'change'].forEach(ev => { $('sName').addEventListener(ev, updateSignAs); $('sTitle').addEventListener(ev, updateSignAs); });
  updateSignAs();

  // Insert a placeholder where the cursor is (subject or letter text).
  let lastField = 'body';
  $('lSubject').addEventListener('focus', () => lastField = 'subject');
  document.addEventListener('focusin', e => { if (e.target.closest && e.target.closest('#lBodyWrap')) lastField = 'body'; });
  document.querySelectorAll('.ph-insert').forEach(b => b.addEventListener('click', function () {
    const ph = this.dataset.ph, w = editorWrap();
    if (lastField === 'body' && w && w.quill) {
      const r = w.quill.getSelection(true);
      w.quill.insertText(r ? r.index : w.quill.getLength() - 1, ph, 'user');
      return;
    }
    const el = lastField === 'subject' ? $('lSubject') : document.querySelector('#lBodyWrap textarea');
    if (!el) return;
    const s = el.selectionStart ?? el.value.length, e = el.selectionEnd ?? s;
    el.value = el.value.slice(0, s) + ph + el.value.slice(e);
    el.focus(); el.selectionStart = el.selectionEnd = s + ph.length;
  }));
})();
</script>
@endsection
