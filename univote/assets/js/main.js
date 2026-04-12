document.addEventListener('DOMContentLoaded', function () {
  // ── OTP inputs ───────────────────────────────────────────────────────────
  var otpInputs = document.querySelectorAll('.otp-inputs input');
  otpInputs.forEach(function (inp, i) {
    inp.addEventListener('input', function () {
      if (this.value.length === 1 && i < otpInputs.length - 1) otpInputs[i + 1].focus();
      assembleOTP();
    });
    inp.addEventListener('keydown', function (e) {
      if (e.key === 'Backspace' && !this.value && i > 0) otpInputs[i - 1].focus();
    });
    inp.addEventListener('paste', function (e) {
      e.preventDefault();
      var pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '');
      otpInputs.forEach(function (el, j) { el.value = pasted[j] || ''; });
      assembleOTP();
      otpInputs[Math.min(pasted.length, otpInputs.length - 1)].focus();
    });
  });
  function assembleOTP() {
    var el = document.getElementById('otp_combined');
    if (el) el.value = Array.from(otpInputs).map(function (i) { return i.value; }).join('');
  }

  // ── Candidate card selection ─────────────────────────────────────────────
  document.querySelectorAll('.candidate-card').forEach(function (card) {
    card.addEventListener('click', function () {
      var radio = this.querySelector('input[type="radio"]');
      if (!radio) return;
      document.querySelectorAll('input[name="' + radio.name + '"]').forEach(function (r) {
        r.closest('.candidate-card').classList.remove('selected');
      });
      radio.checked = true;
      this.classList.add('selected');
    });
  });

  // ── Manifesto toggle ─────────────────────────────────────────────────────
  document.querySelectorAll('.manifesto-toggle').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var txt = this.closest('.candidate-card').querySelector('.manifesto-text');
      if (txt) {
        txt.style.display = txt.style.display === 'block' ? 'none' : 'block';
        this.textContent  = txt.style.display === 'block' ? 'Hide manifesto' : 'View manifesto';
      }
    });
  });

  // ── Modals ───────────────────────────────────────────────────────────────
  document.querySelectorAll('[data-modal]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var t = document.getElementById(this.dataset.modal);
      if (t) t.classList.add('open');
    });
  });
  document.querySelectorAll('.modal-close,[data-dismiss="modal"]').forEach(function (el) {
    el.addEventListener('click', function () { this.closest('.modal-backdrop').classList.remove('open'); });
  });
  document.querySelectorAll('.modal-backdrop').forEach(function (b) {
    b.addEventListener('click', function (e) { if (e.target === this) this.classList.remove('open'); });
  });

  // ── Vote form validation ─────────────────────────────────────────────────
  var voteForm = document.getElementById('voteForm');
  if (voteForm) {
    voteForm.addEventListener('submit', function (e) {
      var ok = true;
      document.querySelectorAll('[data-position]').forEach(function (pos) {
        var name = pos.dataset.position;
        if (!voteForm.querySelector('input[name="' + name + '"]:checked')) {
          ok = false; pos.style.outline = '2px solid #DC2626';
          pos.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } else { pos.style.outline = 'none'; }
      });
      if (!ok) { e.preventDefault(); return; }
      if (!confirm('Submit your ballot? This action is final and cannot be undone.')) e.preventDefault();
    });
  }

  // ── Confirm dialogs ──────────────────────────────────────────────────────
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      if (!confirm(this.dataset.confirm || 'Are you sure?')) e.preventDefault();
    });
  });

  // ── Animate result bars ──────────────────────────────────────────────────
  document.querySelectorAll('.result-bar-fill').forEach(function (bar) {
    bar.style.width = '0';
    setTimeout(function () { bar.style.width = (bar.dataset.pct || '0') + '%'; }, 200);
  });

  // ── Auto-dismiss alerts ──────────────────────────────────────────────────
  document.querySelectorAll('.alert').forEach(function (a) {
    setTimeout(function () { a.style.opacity = '0'; a.style.transition = 'opacity .5s';
      setTimeout(function () { a.remove(); }, 500); }, 5000);
  });

  // ── Countdown timers ─────────────────────────────────────────────────────
  document.querySelectorAll('.countdown').forEach(function (el) {
    var end = new Date(el.dataset.end).getTime();
    var iv  = setInterval(function () {
      var d = end - Date.now();
      if (d <= 0) { el.textContent = 'Ended'; clearInterval(iv); return; }
      var h = Math.floor(d / 3600000), m = Math.floor((d % 3600000) / 60000), s = Math.floor((d % 60000) / 1000);
      el.textContent = h + 'h ' + m + 'm ' + s + 's';
    }, 1000);
  });
});
