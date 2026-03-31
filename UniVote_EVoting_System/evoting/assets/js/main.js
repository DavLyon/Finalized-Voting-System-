// ── OTP Input Auto-advance ────────────────────────────────────
document.addEventListener('DOMContentLoaded', function () {

  const otpInputs = document.querySelectorAll('.otp-inputs input');
  otpInputs.forEach(function (input, i) {
    input.addEventListener('input', function () {
      if (this.value.length === 1 && i < otpInputs.length - 1) {
        otpInputs[i + 1].focus();
      }
      assembleOTP();
    });
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Backspace' && !this.value && i > 0) {
        otpInputs[i - 1].focus();
      }
    });
    input.addEventListener('paste', function (e) {
      e.preventDefault();
      var pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '');
      otpInputs.forEach(function (inp, j) {
        inp.value = pasted[j] || '';
      });
      assembleOTP();
      var last = Math.min(pasted.length, otpInputs.length - 1);
      otpInputs[last].focus();
    });
  });

  function assembleOTP() {
    var combined = document.getElementById('otp_combined');
    if (combined) {
      combined.value = Array.from(otpInputs).map(function (i) { return i.value; }).join('');
    }
  }

  // ── Candidate card selection ──────────────────────────────
  document.querySelectorAll('.candidate-card').forEach(function (card) {
    card.addEventListener('click', function () {
      var radio   = this.querySelector('input[type="radio"]');
      var posName = radio ? radio.name : null;
      if (!posName) return;
      // Deselect all in same group
      document.querySelectorAll('input[name="' + posName + '"]').forEach(function (r) {
        r.closest('.candidate-card').classList.remove('selected');
      });
      if (radio) {
        radio.checked = true;
        this.classList.add('selected');
      }
    });
  });

  // ── Manifesto toggle ─────────────────────────────────────
  document.querySelectorAll('.manifesto-toggle').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var text = this.closest('.candidate-card').querySelector('.manifesto-text');
      if (text) {
        text.style.display = text.style.display === 'block' ? 'none' : 'block';
        this.textContent   = text.style.display === 'block' ? 'Hide manifesto' : 'View manifesto';
      }
    });
  });

  // ── Modals ────────────────────────────────────────────────
  document.querySelectorAll('[data-modal]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var target = document.getElementById(this.dataset.modal);
      if (target) target.classList.add('open');
    });
  });
  document.querySelectorAll('.modal-close, [data-dismiss="modal"]').forEach(function (el) {
    el.addEventListener('click', function () {
      this.closest('.modal-backdrop').classList.remove('open');
    });
  });
  document.querySelectorAll('.modal-backdrop').forEach(function (backdrop) {
    backdrop.addEventListener('click', function (e) {
      if (e.target === this) this.classList.remove('open');
    });
  });

  // ── Vote form validation ──────────────────────────────────
  var voteForm = document.getElementById('voteForm');
  if (voteForm) {
    voteForm.addEventListener('submit', function (e) {
      var positions = voteForm.querySelectorAll('[data-position]');
      var allVoted  = true;
      positions.forEach(function (pos) {
        var name    = pos.dataset.position;
        var checked = voteForm.querySelector('input[name="' + name + '"]:checked');
        if (!checked) {
          allVoted = false;
          pos.style.outline = '2px solid #DC2626';
          pos.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } else {
          pos.style.outline = 'none';
        }
      });
      if (!allVoted) {
        e.preventDefault();
        showToast('Please select a candidate for every position.', 'danger');
      } else {
        if (!confirm('Confirm your votes? This action cannot be undone.')) {
          e.preventDefault();
        }
      }
    });
  }

  // ── Delete confirmation ───────────────────────────────────
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      if (!confirm(this.dataset.confirm || 'Are you sure?')) {
        e.preventDefault();
      }
    });
  });

  // ── Animate result bars ───────────────────────────────────
  document.querySelectorAll('.result-bar-fill').forEach(function (bar) {
    var pct = bar.dataset.pct || '0';
    bar.style.width = '0';
    setTimeout(function () { bar.style.width = pct + '%'; }, 200);
  });

  // ── Toast notification ────────────────────────────────────
  function showToast(msg, type) {
    var existing = document.querySelector('.toast-msg');
    if (existing) existing.remove();
    var t = document.createElement('div');
    t.className = 'toast-msg alert alert-' + (type || 'info');
    t.style.cssText = 'position:fixed;bottom:1.5rem;right:1.5rem;z-index:9999;max-width:360px;box-shadow:0 8px 24px rgba(0,0,0,.2);';
    t.innerHTML = msg;
    document.body.appendChild(t);
    setTimeout(function () { t.remove(); }, 4000);
  }

  // ── Auto-close alerts ─────────────────────────────────────
  document.querySelectorAll('.alert').forEach(function (alert) {
    setTimeout(function () {
      alert.style.opacity = '0';
      alert.style.transition = 'opacity .5s';
      setTimeout(function () { alert.remove(); }, 500);
    }, 5000);
  });

  // ── Admin: election status auto-sync display ──────────────
  document.querySelectorAll('.countdown').forEach(function (el) {
    var end = new Date(el.dataset.end).getTime();
    var interval = setInterval(function () {
      var now  = Date.now();
      var diff = end - now;
      if (diff <= 0) { el.textContent = 'Ended'; clearInterval(interval); return; }
      var h    = Math.floor(diff / 3600000);
      var m    = Math.floor((diff % 3600000) / 60000);
      var s    = Math.floor((diff % 60000) / 1000);
      el.textContent = h + 'h ' + m + 'm ' + s + 's';
    }, 1000);
  });

});
