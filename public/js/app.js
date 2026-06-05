/* ============================================================
   MediRDV — app.js
   Utilitaires globaux : toast, modal, validation, hamburger, AJAX
   ============================================================ */

'use strict';

// ---- Toast JS -----------------------------------------------------------
function showToast(msg, type = 'success') {
  const el = document.getElementById('js-toast');
  if (!el) return;
  el.textContent = msg;
  el.className = 'toast show toast-' + type;
  clearTimeout(el._t);
  el._t = setTimeout(() => el.classList.remove('show'), 3200);
}

// ---- Hamburger nav -------------------------------------------------------
const hamburger = document.getElementById('hamburger');
const topnav    = document.getElementById('topnav');
if (hamburger && topnav) {
  hamburger.addEventListener('click', () => {
    const open = topnav.classList.toggle('open');
    hamburger.setAttribute('aria-expanded', String(open));
  });
}

// ---- Flash messages auto-dismiss ----------------------------------------
document.querySelectorAll('.toast-static').forEach(el => {
  setTimeout(() => { el.style.opacity = '0'; setTimeout(() => el.remove(), 400); }, 5000);
  el.style.transition = 'opacity .4s';
});

// ---- AJAX helper --------------------------------------------------------
async function apiFetch(url, options = {}) {
  const csrfMeta = document.querySelector('meta[name="csrf"]');
  const headers  = { 'X-Csrf-Token': csrfMeta?.content ?? '', ...options.headers };
  const res = await fetch(url, { ...options, headers });
  return res.json();
}

// ---- Validation temps réel ----------------------------------------------
document.querySelectorAll('form[novalidate]').forEach(form => {
  form.querySelectorAll('input[required], select[required], textarea[required]').forEach(field => {
    field.addEventListener('blur', () => validateField(field));
    field.addEventListener('input', () => {
      if (field.classList.contains('error')) validateField(field);
    });
  });

  form.addEventListener('submit', e => {
    let valid = true;
    form.querySelectorAll('[required]').forEach(f => {
      if (!validateField(f)) valid = false;
    });
    if (!valid) e.preventDefault();
  });
});

function validateField(field) {
  const val = field.value.trim();
  let ok = true;
  if (field.type === 'email') ok = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val);
  else if (field.type === 'password') ok = val.length >= 8;
  else ok = val.length > 0;

  // Confirmation password
  if (field.id === 'password_confirm') {
    const pwd = document.getElementById('password');
    ok = pwd && val === pwd.value;
  }

  field.classList.toggle('valid', ok);
  field.classList.toggle('error', !ok);
  return ok;
}

// ---- Caractère counter sur textarea ------------------------------------
document.querySelectorAll('textarea[maxlength]').forEach(ta => {
  const max     = parseInt(ta.getAttribute('maxlength'));
  const counter = document.createElement('small');
  counter.className = 'char-counter';
  ta.parentNode.appendChild(counter);
  const update = () => { counter.textContent = `${ta.value.length} / ${max}`; };
  ta.addEventListener('input', update);
  update();
});

// ---- Modal helpers ------------------------------------------------------
function openModal(id) {
  const overlay = document.getElementById(id);
  if (overlay) overlay.classList.add('show');
}
function closeModal(id) {
  const overlay = document.getElementById(id);
  if (overlay) overlay.classList.remove('show');
}

document.addEventListener('click', e => {
  if (e.target.matches('[data-close-modal]')) closeModal(e.target.dataset.closeModal);
  if (e.target.matches('[data-open-modal]'))  openModal(e.target.dataset.openModal);
  // Clic sur l'overlay lui-même ferme la modale
  if (e.target.classList.contains('overlay')) e.target.classList.remove('show');
});

// ---- Loader sur les boutons submit -------------------------------------
document.querySelectorAll('form').forEach(form => {
  form.addEventListener('submit', () => {
    form.querySelectorAll('[type="submit"]').forEach(btn => {
      btn.disabled = true;
      btn.dataset.originalText = btn.textContent;
      btn.innerHTML = '<span class="spinner"></span>';
    });
  });
});

// ---- Slot picker (RDV sheet) -------------------------------------------
document.querySelectorAll('.slot-group').forEach(group => {
  group.addEventListener('click', e => {
    const slot = e.target.closest('.slot-btn');
    if (!slot) return;
    group.querySelectorAll('.slot-btn').forEach(s => s.classList.remove('sel'));
    slot.classList.add('sel');
  });
});
