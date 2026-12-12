{{-- Site-wide confirmation dialog. Add data-confirm="Question?" to a form or a
     submit button (optional: data-confirm-title, data-confirm-ok, data-confirm-variant). --}}
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title" id="confirmModalTitle">Please confirm</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body pt-2" id="confirmModalBody"></div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" id="confirmModalOk">Confirm</button>
      </div>
    </div>
  </div>
</div>
<script>
(function () {
  const el = document.getElementById('confirmModal');
  if (!el || !window.bootstrap) return;
  const modal = bootstrap.Modal.getOrCreateInstance(el);
  const ok = document.getElementById('confirmModalOk');
  const danger = /delete|remove|reject|deactivate|anonymi|disable|cancel|close voting|reset/i;
  let pending = null;

  function ask(source, onYes) {
    const msg = source.dataset.confirm;
    document.getElementById('confirmModalTitle').textContent = source.dataset.confirmTitle || 'Please confirm';
    document.getElementById('confirmModalBody').textContent = msg;
    const variant = source.dataset.confirmVariant || (danger.test(msg) ? 'danger' : 'primary');
    ok.className = 'btn btn-' + variant;
    ok.textContent = source.dataset.confirmOk || (variant === 'danger' ? 'Yes, continue' : 'Confirm');
    pending = onYes;
    modal.show();
  }

  ok.addEventListener('click', function () {
    const run = pending; pending = null; modal.hide();
    if (run) run();
  });

  document.addEventListener('submit', function (e) {
    const form = e.target;
    const btn = e.submitter;
    const source = (btn && btn.dataset.confirm) ? btn : (form.dataset.confirm ? form : null);
    if (!source || form.dataset.confirmed === '1') { delete form.dataset.confirmed; return; }
    e.preventDefault();
    ask(source, function () {
      form.dataset.confirmed = '1';
      form.requestSubmit(btn || undefined);
    });
  }, true);

  // Re-open a modal form after a validation error.
  document.querySelectorAll('.modal[data-open-on-load]').forEach(function (m) {
    bootstrap.Modal.getOrCreateInstance(m).show();
  });

  document.addEventListener('click', function (e) {
    const a = e.target.closest('a[data-confirm]');
    if (!a) return;
    e.preventDefault();
    ask(a, function () { window.location.href = a.href; });
  });
})();
</script>
