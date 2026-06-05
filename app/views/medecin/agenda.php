<?php
$extraHead = '
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.css">
';
$extraScripts = '
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.11/locales/fr.global.min.js"></script>
<script src="' . APP_URL . '/public/js/calendar.js"></script>
';
?>

<div class="agenda-wrap">
  <div class="agenda-header">
    <div>
      <h1 class="serif">Mon agenda</h1>
      <p>Gérez vos rendez-vous et consultations</p>
    </div>
    <div class="agenda-actions">
      <a href="<?= APP_URL ?>/medecin/disponibilites" class="btn btn-outline">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>
        Disponibilités
      </a>
    </div>
  </div>

  <!-- Légende statuts -->
  <div class="cal-legend">
    <span class="cleg-item"><span class="cleg-dot" style="background:#BA7517"></span> En attente</span>
    <span class="cleg-item"><span class="cleg-dot" style="background:#27500A"></span> Confirmé</span>
    <span class="cleg-item"><span class="cleg-dot" style="background:#A32D2D"></span> Annulé</span>
    <span class="cleg-item"><span class="cleg-dot" style="background:#185FA5"></span> Terminé</span>
    <span class="cleg-item"><span class="cleg-dot" style="background:#6c7872"></span> Absent</span>
  </div>

  <!-- Calendrier -->
  <div class="cal-container">
    <div id="calendar"></div>
    <input type="hidden" id="medecin-id" value="<?= htmlspecialchars((string)$medecinId) ?>">
  </div>
</div>

<!-- Popup RDV (modale) -->
<div class="overlay" id="rdv-popup">
  <div class="modal cal-modal">
    <div class="cal-modal-header">
      <h3 id="popup-title"></h3>
      <button class="modal-close" data-close-modal="rdv-popup">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
      </button>
    </div>
    <div class="cal-modal-body">
      <div class="popup-row">
        <span class="popup-label">Heure</span>
        <span id="popup-start" class="popup-val"></span>
      </div>
      <div class="popup-row">
        <span class="popup-label">Statut</span>
        <span id="popup-statut" class="popup-val badge"></span>
      </div>
      <div class="popup-row">
        <span class="popup-label">Motif</span>
        <span id="popup-motif" class="popup-val"></span>
      </div>
    </div>
    <div class="modal-actions">
      <button class="btn btn-outline" data-close-modal="rdv-popup">Fermer</button>
      <a id="popup-link" href="#" class="btn btn-primary">Ouvrir la consultation</a>
    </div>
  </div>
</div>
