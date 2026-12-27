/* HIASWANA pop-ups: small touches that make every dialog easier to use. */
(function () {
  if (!window.bootstrap) return;

  var FIELD = 'input:not([type=hidden]):not([type=checkbox]):not([type=radio]):not([type=file]):not([readonly]):not([disabled]):not([tabindex="-1"]), textarea:not([readonly]):not([disabled]), select:not([disabled])';

  function visible(el) { return !!(el.offsetWidth || el.offsetHeight || el.getClientRects().length); }

  // 1. Put the cursor in the first box when a dialog with a form opens.
  document.addEventListener('shown.bs.modal', function (e) {
    var modal = e.target;
    // The keyboard hint only shows where it fits in full.
    modal.querySelectorAll('.modal-kbd-hint').forEach(function (h) {
      h.style.visibility = h.scrollWidth > h.clientWidth + 1 ? 'hidden' : '';
    });
    if (modal.id === 'confirmModal' || modal.hasAttribute('data-no-autofocus')) return;
    if (modal.contains(document.activeElement) && document.activeElement.matches(FIELD)) return;
    var first = Array.prototype.find.call(modal.querySelectorAll('.modal-body ' + FIELD), visible);
    if (first) {
      first.focus({ preventScroll: true });
      if (first.select && first.value && first.type !== 'email') { try { first.setSelectionRange(first.value.length, first.value.length); } catch (_) {} }
    }
  });

  // 2. Don't lose typing: once a form in a dialog has changes, a stray click
  //    outside or the Esc key no longer closes it (the X and Cancel still do).
  document.addEventListener('input', markDirty, true);
  document.addEventListener('change', markDirty, true);
  function markDirty(e) {
    var modal = e.target.closest && e.target.closest('.modal');
    if (!modal || modal.id === 'confirmModal' || modal.dataset.dirty === '1') return;
    var inst = bootstrap.Modal.getInstance(modal);
    if (!inst || !inst._config) return;
    modal.dataset.dirty = '1';
    modal.dataset.prevBackdrop = String(inst._config.backdrop);
    modal.dataset.prevKeyboard = String(inst._config.keyboard);
    inst._config.backdrop = 'static';
    inst._config.keyboard = false;
  }
  document.addEventListener('hidden.bs.modal', function (e) {
    var modal = e.target, inst = bootstrap.Modal.getInstance(modal);
    if (modal.dataset.dirty === '1' && inst && inst._config) {
      inst._config.backdrop = modal.dataset.prevBackdrop === 'static' ? 'static' : modal.dataset.prevBackdrop !== 'false';
      inst._config.keyboard = modal.dataset.prevKeyboard !== 'false';
    }
    delete modal.dataset.dirty;
    // A dialog closed without sending gets its buttons back.
    modal.querySelectorAll('.btn.is-busy').forEach(unbusy);
  });

  // 3. Ctrl+Enter (Cmd+Enter on a Mac) sends the form from anywhere in the dialog.
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter' || !(e.ctrlKey || e.metaKey)) return;
    var modal = e.target.closest && e.target.closest('.modal.show');
    var form = modal && (e.target.form || modal.querySelector('form'));
    if (!form) return;
    e.preventDefault();
    var btn = form.querySelector('.modal-footer button:not([type=button]):not([data-bs-dismiss]), button[type=submit]');
    form.requestSubmit(btn || undefined);
  });

  // 4. Show progress and stop double-clicks while a dialog form is being sent.
  document.addEventListener('submit', function (e) {
    if (e.defaultPrevented) return;
    var form = e.target, modal = form.closest('.modal');
    if (!modal || form.target === '_blank') return;
    var btn = e.submitter || form.querySelector('button:not([type=button])');
    if (!btn || btn.formTarget === '_blank' || btn.hasAttribute('data-no-busy')) return;
    if (!form.checkValidity()) return;
    // Let the submit go out first, then mark the button busy.
    setTimeout(function () { busy(btn); }, 0);
    setTimeout(function () { unbusy(btn); }, 15000); // in case the page does not change (e.g. a download)
  });

  function busy(btn) {
    if (btn.classList.contains('is-busy')) return;
    btn.dataset.label = btn.innerHTML;
    btn.style.minWidth = btn.offsetWidth + 'px';
    btn.classList.add('is-busy');
    btn.setAttribute('aria-busy', 'true');
    btn.innerHTML = '<span class="spinner-border" role="status" aria-hidden="true"></span>' + (btn.dataset.busyText || 'Working…');
  }
  function unbusy(btn) {
    if (!btn.classList.contains('is-busy')) return;
    btn.classList.remove('is-busy');
    btn.removeAttribute('aria-busy');
    btn.innerHTML = btn.dataset.label;
    btn.style.minWidth = '';
  }
  // Coming back with the browser's Back button restores the buttons.
  window.addEventListener('pageshow', function () { document.querySelectorAll('.btn.is-busy').forEach(unbusy); });

  // 5. Keyboard hint in the footer of dialogs that have a text box.
  var isMac = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent);
  document.querySelectorAll('.modal form .modal-footer').forEach(function (footer) {
    if (footer.closest('#confirmModal') || !footer.closest('form').querySelector('textarea, input[type=text], input[type=email], input:not([type])')) return;
    if (footer.querySelector('.modal-kbd-hint')) return;
    var hint = document.createElement('span');
    hint.className = 'modal-kbd-hint d-none d-sm-inline';
    hint.innerHTML = '<kbd>' + (isMac ? '⌘' : 'Ctrl') + '</kbd> + <kbd>Enter</kbd> to send';
    footer.prepend(hint);
  });
})();
