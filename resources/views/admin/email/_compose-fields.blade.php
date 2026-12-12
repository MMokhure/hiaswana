{{-- Shared subject / message / attachment fields for the Compose page and the "Email member" pop-up. --}}
<div class="mb-3">
  <label class="form-label small fw-semibold" for="{{ $idp }}subject">Subject</label>
  <input id="{{ $idp }}subject" name="subject" class="form-control" maxlength="200" required value="{{ old('subject') }}">
</div>
<div class="mb-3">
  <label class="form-label small fw-semibold" for="{{ $idp }}body">Message</label>
  <textarea id="{{ $idp }}body" name="body" class="form-control" rows="{{ $rows ?? 10 }}" required>{{ old('body', "Dear {name},\n\n") }}</textarea>
  <div class="form-text"><code>{name}</code> becomes the member's name. The sign-off and HIASWANA letterhead are added automatically.</div>
</div>
<div class="mb-3">
  <label class="form-label small fw-semibold" for="{{ $idp }}att">Attachments <span class="text-muted fw-normal">(optional, up to 5 files, 10 MB each)</span></label>
  <input id="{{ $idp }}att" type="file" name="attachments[]" multiple class="form-control form-control-sm" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.jpg,.jpeg,.png">
</div>
<div class="form-check">
  <input type="hidden" name="reply_to_me" value="0">
  <input class="form-check-input" type="checkbox" name="reply_to_me" value="1" id="{{ $idp }}reply" checked>
  <label class="form-check-label small" for="{{ $idp }}reply">Replies go to me ({{ auth()->user()->email }})</label>
</div>
