{{-- Site-wide confirmation dialog. Add data-confirm="Question?" to a form, a submit
     button or a link. Optional: data-confirm-title, data-confirm-ok, data-confirm-cancel,
     data-confirm-variant (primary, danger, warning, success) and data-confirm-icon (a Bootstrap icon name). --}}
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalTitle" aria-describedby="confirmModalBody" aria-hidden="true" data-variant="primary">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      <div class="modal-body">
        <div class="confirm-icon" aria-hidden="true"><i class="bi bi-question-lg" id="confirmModalIcon"></i></div>
        <div class="confirm-title" id="confirmModalTitle">Please confirm</div>
        <p class="confirm-text" id="confirmModalBody"></p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal" id="confirmModalCancel">Cancel</button>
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
  const cancel = document.getElementById('confirmModalCancel');
  const icon = document.getElementById('confirmModalIcon');
  const danger = /delete|remove|reject|deactivate|anonymi|disable|turn off|void|cancel|close voting|reset|withdraw/i;
  const icons = { danger: 'exclamation-triangle', warning: 'exclamation-circle', success: 'check2-circle', primary: 'question-lg' };
  let pending = null;

  function ask(source, onYes) {
    const msg = source.dataset.confirm;
    const variant = source.dataset.confirmVariant || (danger.test(msg + ' ' + (source.dataset.confirmTitle || '')) ? 'danger' : 'primary');
    el.dataset.variant = variant;
    icon.className = 'bi bi-' + (source.dataset.confirmIcon || icons[variant] || icons.primary);
    document.getElementById('confirmModalTitle').textContent = source.dataset.confirmTitle || (variant === 'danger' ? 'Are you sure?' : 'Please confirm');
    document.getElementById('confirmModalBody').textContent = msg;
    ok.className = 'btn btn-' + variant;
    ok.textContent = source.dataset.confirmOk || (variant === 'danger' ? 'Yes, continue' : 'Confirm');
    cancel.textContent = source.dataset.confirmCancel || 'Cancel';
    pending = onYes;
    modal.show();
  }

  // Safer default for risky actions: the cursor starts on Cancel.
  el.addEventListener('shown.bs.modal', function () {
    (el.dataset.variant === 'danger' ? cancel : ok).focus();
  });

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
