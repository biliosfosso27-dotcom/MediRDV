/* ============================================================
   MediRDV — rdv.js
   Prise de RDV côté patient : chargement des créneaux via AJAX,
   confirmation modale, annulation.
   ============================================================ */

'use strict';

const BASE_URL = document.documentElement.dataset.appUrl || '';

// ---- Chargement des créneaux libres ------------------------------------
async function loadSlots(medecinId, date) {
  const container = document.getElementById('slots-container');
  const input     = document.getElementById('slot-input');
  if (!container) return;

  container.innerHTML = '<span class="spinner"></span>';

  const res = await apiFetch(`${BASE_URL}/api/medecin/${medecinId}/creneaux?date=${date}`);

  if (!res.success) {
    container.innerHTML = `<p class="empty-slots">Aucun créneau disponible ce jour.</p>`;
    return;
  }

  if (!res.data.length) {
    container.innerHTML = `<p class="empty-slots">Aucun créneau disponible à cette date.</p>`;
    return;
  }

  container.innerHTML = res.data.map(slot =>
    `<button type="button" class="slot-btn" data-datetime="${slot.datetime}">${slot.label}</button>`
  ).join('');

  container.querySelectorAll('.slot-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      container.querySelectorAll('.slot-btn').forEach(b => b.classList.remove('sel'));
      btn.classList.add('sel');
      if (input) input.value = btn.dataset.datetime;
    });
  });
}

// ---- Init sur la page profil médecin -----------------------------------
const dateInput   = document.getElementById('rdv-date');
const medecinIdEl = document.getElementById('medecin-id');

if (dateInput && medecinIdEl) {
  const medecinId = medecinIdEl.value;

  dateInput.addEventListener('change', () => {
    if (dateInput.value) loadSlots(medecinId, dateInput.value);
  });

  // Charger aujourd'hui par défaut
  const today = new Date().toISOString().slice(0, 10);
  dateInput.value = today;
  loadSlots(medecinId, today);
}

// ---- Annulation d'un RDV -----------------------------------------------
document.querySelectorAll('[data-cancel-rdv]').forEach(btn => {
  btn.addEventListener('click', async () => {
    const rdvId = btn.dataset.cancelRdv;
    if (!confirm('Confirmer l\'annulation de ce rendez-vous ?')) return;

    btn.disabled = true;
    const res = await apiFetch(`${BASE_URL}/api/rdv/${rdvId}/annuler`, {
      method: 'POST',
      body: new URLSearchParams({ csrf_token: document.querySelector('[name="csrf_token"]')?.value ?? '' }),
    });

    if (res.success) {
      showToast('Rendez-vous annulé.');
      btn.closest('.rdv-card')?.remove();
    } else {
      showToast(res.message || 'Erreur lors de l\'annulation.', 'error');
      btn.disabled = false;
    }
  });
});
