{{-- Rich-text editor (Quill). Posts cleaned HTML in a hidden field called $name. --}}
<div class="rich-editor-wrap" data-rich-editor data-placeholder="{{ $placeholder ?? 'Write the letter…' }}">
  <input type="hidden" name="{{ $name }}" value="{{ $value }}" @isset($inputId) id="{{ $inputId }}" @endisset>
  <div class="rich-editor" style="min-height: {{ $height ?? 320 }}px">{!! $value !!}</div>
</div>
@once
@push('styles')
<link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
<style>
  .rich-editor-wrap .ql-toolbar.ql-snow { border-radius: .375rem .375rem 0 0; border-color: #dee2e6; background: #f8f9fa; position: sticky; top: 58px; z-index: 5; }
  .rich-editor-wrap .ql-container.ql-snow { border-radius: 0 0 .375rem .375rem; border-color: #dee2e6; font-family: inherit; font-size: 1rem; }
  .rich-editor-wrap .ql-editor { min-height: inherit; line-height: 1.6; padding: 1rem 1.1rem; }
  .rich-editor-wrap .ql-editor p { margin-bottom: .6em; }
  .rich-editor-wrap .ql-editor h2 { font-size: 1.3rem; } .rich-editor-wrap .ql-editor h3 { font-size: 1.12rem; }
  .rich-editor-wrap .ql-editor.ql-blank::before { font-style: normal; color: #9aa4b2; }
  .modal .rich-editor-wrap .ql-toolbar.ql-snow { position: static; }
  @media (max-width: 575.98px) { .rich-editor-wrap .ql-toolbar.ql-snow { top: 0; position: static; } }
</style>
@endpush
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
<script>
(function () {
  if (!window.Quill) {
    // Editor could not load (offline or blocked): fall back to a plain text box.
    document.querySelectorAll('[data-rich-editor]').forEach(function (wrap) {
      const input = wrap.querySelector('input[type=hidden]');
      const ta = document.createElement('textarea');
      ta.className = 'form-control'; ta.rows = 14; ta.name = input.name; ta.value = wrap.querySelector('.rich-editor').innerText;
      wrap.replaceChildren(ta);
    });
    return;
  }
  const toolbar = [
    [{ header: [2, 3, false] }],
    ['bold', 'italic', 'underline', 'strike'],
    [{ list: 'ordered' }, { list: 'bullet' }, { indent: '-1' }, { indent: '+1' }],
    [{ align: [] }],
    ['blockquote', 'link'],
    ['clean'],
  ];
  document.querySelectorAll('[data-rich-editor]').forEach(function (wrap) {
    const input = wrap.querySelector('input[type=hidden]');
    const q = new Quill(wrap.querySelector('.rich-editor'), {
      theme: 'snow', placeholder: wrap.dataset.placeholder, modules: { toolbar: toolbar },
    });
    const sync = () => { input.value = q.getText().trim() ? q.getSemanticHTML() : ''; };
    q.on('text-change', function (d, o, source) { sync(); if (source === 'user') wrap.dataset.dirty = '1'; });
    sync();
    wrap.quill = q;
  });
  // Toolbar buttons get readable names for screen readers and tooltips.
  const names = { bold: 'Bold', italic: 'Italic', underline: 'Underline', strike: 'Strikethrough', blockquote: 'Quote', link: 'Link', clean: 'Clear formatting' };
  document.querySelectorAll('.ql-toolbar button').forEach(function (b) {
    const k = [...b.classList].find(c => c.startsWith('ql-'))?.slice(3);
    let label = names[k] || (k === 'list' ? (b.value === 'ordered' ? 'Numbered list' : 'Bullet list') : k === 'indent' ? (b.value === '+1' ? 'Indent' : 'Outdent') : null);
    if (label) { b.title = label; b.setAttribute('aria-label', label); }
  });
})();
</script>
@endpush
@endonce
