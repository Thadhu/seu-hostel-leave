(function () {
  // Show / hide password
  document.querySelectorAll('[data-toggle-pass]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = btn.parentElement.querySelector('input');
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.textContent = show ? 'Hide' : 'Show';
    });
  });

  // Student IDs are always upper case
  document.querySelectorAll('input[data-upper]').forEach(function (i) {
    i.addEventListener('input', function () {
      var p = i.selectionStart; i.value = i.value.toUpperCase(); i.setSelectionRange(p, p);
    });
  });

  // Leave form: date sync, day count, reason counter
  var from = document.getElementById('from_date'), to = document.getElementById('to_date'), out = document.getElementById('dayCount');
  function updateDays() {
    if (!from || !to) return;
    if (from.value) to.min = from.value;
    if (from.value && to.value && to.value >= from.value) {
      var d = Math.round((new Date(to.value) - new Date(from.value)) / 86400000) + 1;
      out.textContent = 'You will be away for ' + d + (d === 1 ? ' day.' : ' days.');
    } else { out.textContent = ''; }
  }
  if (from && to) { from.addEventListener('change', updateDays); to.addEventListener('change', updateDays); updateDays(); }
  var reason = document.getElementById('reason'), rc = document.getElementById('reasonCount');
  if (reason && rc) { var upd = function () { rc.textContent = reason.value.length; }; reason.addEventListener('input', upd); upd(); }

  // Confirm prompts
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); });
  });
  document.querySelectorAll('[data-confirm-btn]').forEach(function (b) {
    b.addEventListener('click', function (e) { if (!confirm(b.dataset.confirmBtn)) e.preventDefault(); });
  });

  // Print one gate pass
  document.querySelectorAll('[data-print]').forEach(function (b) {
    b.addEventListener('click', function () {
      var pass = b.closest('.pass');
      pass.classList.add('print-target'); document.body.classList.add('printing');
      window.print();
      pass.classList.remove('print-target'); document.body.classList.remove('printing');
    });
  });

  // Warden decision dialog
  var dlg = document.getElementById('decideDialog');
  if (dlg) {
    var q = function (id) { return document.getElementById(id); };
    document.querySelectorAll('[data-decide]').forEach(function (b) {
      b.addEventListener('click', function () {
        var approve = b.dataset.decide === 'approve';
        q('dId').value = b.dataset.id; q('dDecision').value = b.dataset.decide;
        var requestType = dlg.querySelector('form').dataset.requestLabel || 'leave';
        q('dTitle').textContent = (approve ? 'Approve ' : 'Reject ') + requestType + ' for ' + b.dataset.name;
        q('dSub').textContent = approve
          ? (requestType === 'leave' ? 'The student will see the pass as approved right away.' : 'The student will see this approval under Special hours.')
          : 'Tell the student why, so they can fix it and apply again.';
        q('dLabel').textContent = approve ? 'Note to student (optional)' : 'Reason for rejecting (required)';
        q('dRemark').required = !approve; q('dRemark').value = '';
        var s = q('dSubmit'); s.textContent = (approve ? 'Approve ' : 'Reject ') + requestType;
        s.className = 'btn ' + (approve ? 'btn-ok' : 'btn-bad');
        dlg.showModal(); q('dRemark').focus();
      });
    });
    dlg.querySelector('[data-close]').addEventListener('click', function () { dlg.close(); });
    dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
  }
})();
