/* ============================================================
   MediRDV — validation.js
   Règles de validation spécifiques (formes complémentaires à app.js)
   ============================================================ */

'use strict';

// Validation email en temps réel
document.querySelectorAll('input[type="email"]').forEach(input => {
  input.addEventListener('blur', () => {
    const ok = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(input.value.trim());
    input.classList.toggle('valid', ok && input.value !== '');
    input.classList.toggle('error', !ok && input.value !== '');
  });
});

// Confirmation de mot de passe en temps réel
const confirmPwd = document.getElementById('confirm_password') || document.getElementById('password_confirm');
if (confirmPwd) {
  const refPwd = document.getElementById('new_password') || document.getElementById('password');
  confirmPwd.addEventListener('input', () => {
    const match = refPwd && confirmPwd.value === refPwd.value;
    confirmPwd.classList.toggle('valid', match && confirmPwd.value !== '');
    confirmPwd.classList.toggle('error', !match && confirmPwd.value !== '');
  });
}

// Téléphone : format camerounais
const phoneInput = document.getElementById('telephone');
if (phoneInput) {
  phoneInput.addEventListener('input', () => {
    const val = phoneInput.value.trim();
    const ok  = val === '' || /^(\+237|237)?[26]\d{8}$/.test(val.replace(/\s/g, ''));
    phoneInput.classList.toggle('error', !ok && val !== '');
    phoneInput.classList.toggle('valid', ok && val !== '');
  });
}
