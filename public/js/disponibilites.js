/* ============================================================
   MediRDV — disponibilites.js
   Gestion dynamique des créneaux hebdomadaires
   ============================================================ */
'use strict';

// ---- Ajouter un créneau ------------------------------------------------
const addBtn   = document.getElementById('add-slot-btn');
const tpl      = document.getElementById('slot-tpl');
const body     = document.getElementById('slots-body');
const emptyMsg = document.getElementById('slots-empty');

if (addBtn && tpl && body) {
  addBtn.addEventListener('click', () => {
    const clone = tpl.content.cloneNode(true);
    body.appendChild(clone);
    if (emptyMsg) emptyMsg.style.display = 'none';
    // Focus sur le premier select du nouveau créneau
    body.lastElementChild?.querySelector('select')?.focus();
  });
}

// ---- Style actif sur les options durée ---------------------------------
document.querySelectorAll('.duree-opt input').forEach(radio => {
  radio.addEventListener('change', () => {
    document.querySelectorAll('.duree-opt').forEach(o => o.classList.remove('active'));
    radio.closest('.duree-opt').classList.add('active');
  });
});

// ---- Validation avant soumission ---------------------------------------
const dispoForm = document.getElementById('dispo-form');
if (dispoForm) {
  dispoForm.addEventListener('submit', e => {
    const rows = body.querySelectorAll('.slot-row');
    let valid = true;
    rows.forEach(row => {
      const debut = row.querySelector('[name="heure_debut[]"]')?.value;
      const fin   = row.querySelector('[name="heure_fin[]"]')?.value;
      if (debut && fin && debut >= fin) {
        valid = false;
        row.querySelector('[name="heure_fin[]"]').style.borderColor = 'var(--danger)';
      }
    });
    if (!valid) {
      e.preventDefault();
      showToast('L\'heure de fin doit être après l\'heure de début.', 'error');
    }
  });
}

// ---- Validation formulaire indisponibilité -----------------------------
const indispForm = document.getElementById('indisp-form');
if (indispForm) {
  indispForm.addEventListener('submit', e => {
    const debut = indispForm.querySelector('[name="date_debut"]')?.value;
    const fin   = indispForm.querySelector('[name="date_fin"]')?.value;
    if (debut && fin && debut >= fin) {
      e.preventDefault();
      showToast('La date de fin doit être après la date de début.', 'error');
    }
  });
}
