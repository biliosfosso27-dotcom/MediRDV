/* ============================================================
   MediRDV — calendar.js
   Initialisation FullCalendar v6 pour l'agenda médecin.
   Chargé UNIQUEMENT sur les pages agenda (medecin/agenda.php).
   ============================================================ */

'use strict';

document.addEventListener('DOMContentLoaded', () => {
  const calEl     = document.getElementById('calendar');
  const medecinId = document.getElementById('medecin-id')?.value;
  if (!calEl || !medecinId) return;

  const BASE_URL = document.documentElement.dataset.appUrl || '';

  const calendar = new FullCalendar.Calendar(calEl, {
    locale: 'fr',
    initialView: 'timeGridWeek',
    headerToolbar: {
      left:   'prev,next today',
      center: 'title',
      right:  'dayGridMonth,timeGridWeek,timeGridDay',
    },
    slotMinTime:  '07:00:00',
    slotMaxTime:  '20:00:00',
    allDaySlot:   false,
    nowIndicator: true,
    editable:     true,         // drag & drop
    eventResizableFromStart: false,

    // Source de données
    events: {
      url:         `${BASE_URL}/api/medecin/${medecinId}/agenda`,
      method:      'GET',
      extraParams: {},
      failure: () => showToast('Erreur lors du chargement de l\'agenda.', 'error'),
    },

    // Clic sur un événement : affiche un popup
    eventClick: ({ event }) => {
      const ep      = event.extendedProps;
      const rdvId   = event.id;
      const statutLabels = {
        en_attente:'En attente', confirme:'Confirmé', annule:'Annulé',
        termine:'Terminé', absent:'Absent'
      };
      document.getElementById('popup-title').textContent  = event.title;
      const statutEl = document.getElementById('popup-statut');
      statutEl.textContent  = statutLabels[ep.statut] ?? ep.statut ?? '';
      statutEl.className    = 'popup-val badge ' + ({
        en_attente:'badge-orange', confirme:'badge-green', annule:'badge-red',
        termine:'badge-blue', absent:'badge-gray'
      }[ep.statut] ?? 'badge-gray');
      document.getElementById('popup-motif').textContent  = ep.motif || '—';
      document.getElementById('popup-start').textContent  =
        event.start ? event.start.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }) : '';
      const link = document.getElementById('popup-link');
      if (link && rdvId) {
        link.href = `${BASE_URL}/medecin/rdv/${rdvId}`;
      }
      openModal('rdv-popup');
    },

    // Drag & drop : confirmation avant sauvegarde
    eventDrop: ({ event, revert }) => {
      if (!confirm(`Reprogrammer ce RDV au ${event.start.toLocaleString('fr-FR')} ?`)) {
        revert();
        return;
      }
      // API call pour mettre à jour la date/heure (endpoint à implémenter)
      showToast('Rendez-vous déplacé.');
    },
  });

  calendar.render();
});
