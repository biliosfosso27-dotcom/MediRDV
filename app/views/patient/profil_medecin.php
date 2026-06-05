<?php
$fmtTarif = fn(?float $t) => $t ? number_format($t, 0, ',', ' ') . ' FCFA' : 'Non communiqué';
$jours    = ['Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi','Dimanche'];

// Regrouper les dispos par jour
$disposByDay = [];
foreach ($dispos as $d) {
    $disposByDay[$d['jour_semaine']][] = $d['heure_debut'] . ' – ' . $d['heure_fin'];
}
?>

<div class="pm-wrap">
  <!-- ========== BACK ========== -->
  <a href="<?= APP_URL ?>/patient/recherche" class="back-link">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
    Retour à la recherche
  </a>

  <div class="pm-layout">

    <!-- ========== PROFIL ========== -->
    <div class="pm-left">
      <!-- Carte identité -->
      <div class="pm-card pm-identity">
        <div class="pm-avatar">
          <?php if ($medecin['photo']): ?>
            <img src="<?= APP_URL ?>/public/uploads/avatars/<?= htmlspecialchars($medecin['photo']) ?>" alt="">
          <?php else: ?>
            <?= strtoupper(substr($medecin['prenom'],0,1).substr($medecin['nom'],0,1)) ?>
          <?php endif; ?>
        </div>
        <div>
          <h1 class="pm-name">Dr. <?= htmlspecialchars($medecin['prenom'] . ' ' . $medecin['nom']) ?></h1>
          <div class="pm-spec"><?= htmlspecialchars($medecin['specialite_nom']) ?></div>
          <?php if ($medecin['ville']): ?>
          <div class="pm-location">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 13-8 13s-8-7-8-13a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/></svg>
            <?= htmlspecialchars($medecin['adresse_cabinet'] ?? '') ?> <?= htmlspecialchars($medecin['ville']) ?>
          </div>
          <?php endif; ?>
          <div class="pm-tarif">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>
            Consultation : <strong><?= $fmtTarif($medecin['tarif'] ? (float)$medecin['tarif'] : null) ?></strong>
            · <?= $medecin['duree_rdv'] ?> min
          </div>
          <?php if ($medecin['numero_ordre']): ?>
          <div class="pm-ordre">N° Ordre : <?= htmlspecialchars($medecin['numero_ordre']) ?></div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Bio -->
      <?php if ($medecin['bio']): ?>
      <div class="pm-card">
        <h3>À propos</h3>
        <p><?= nl2br(htmlspecialchars($medecin['bio'])) ?></p>
      </div>
      <?php endif; ?>

      <!-- Disponibilités hebdomadaires -->
      <div class="pm-card">
        <h3>Horaires habituels</h3>
        <?php if ($disposByDay): ?>
        <div class="dispo-table">
          <?php foreach ($disposByDay as $jour => $plages): ?>
          <div class="dt-row">
            <div class="dt-jour"><?= $jours[$jour] ?></div>
            <div class="dt-plages">
              <?php foreach ($plages as $p): ?>
              <span class="dt-plage"><?= htmlspecialchars($p) ?></span>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p class="empty-text">Aucune disponibilité renseignée.</p>
        <?php endif; ?>
      </div>
    </div>

    <!-- ========== FORMULAIRE PRISE DE RDV ========== -->
    <div class="pm-right">
      <div class="pm-card pm-rdv-card">
        <h2 class="rdv-card-title serif">Prendre rendez-vous</h2>
        <p class="rdv-card-sub">Sélectionnez une date et un créneau disponible</p>

        <!-- Sélecteur de date -->
        <div class="field">
          <label for="rdv-date">Date souhaitée</label>
          <input type="date" id="rdv-date" name="date"
                 min="<?= date('Y-m-d') ?>"
                 max="<?= date('Y-m-d', strtotime('+6 months')) ?>"
                 value="<?= date('Y-m-d') ?>">
        </div>

        <!-- Créneaux (chargés en AJAX) -->
        <div class="field">
          <label>Créneau disponible</label>
          <div id="slots-container" class="slot-grid">
            <span class="spinner"></span>
          </div>
          <input type="hidden" id="slot-input" name="date_heure">
        </div>

        <!-- Formulaire de confirmation -->
        <form id="rdv-form" method="POST" action="<?= APP_URL ?>/api/rdv/reserver"
              data-medecin-id="<?= $medecin['id'] ?>">
          <?= csrfField() ?>
          <input type="hidden" id="medecin-id" value="<?= $medecin['id'] ?>">
          <input type="hidden" name="medecin_id" value="<?= $medecin['id'] ?>">
          <input type="hidden" name="date_heure" id="rdv-datetime">

          <div class="field">
            <label for="rdv-motif">Motif de consultation <span class="hint">(optionnel)</span></label>
            <textarea id="rdv-motif" name="motif" rows="3" maxlength="500"
                      placeholder="Décrivez brièvement le motif de votre visite…"></textarea>
          </div>

          <!-- Récapitulatif avant confirmation -->
          <div class="rdv-recap" id="rdv-recap" style="display:none">
            <div class="recap-row">
              <span>Médecin</span>
              <strong>Dr. <?= htmlspecialchars($medecin['prenom'] . ' ' . $medecin['nom']) ?></strong>
            </div>
            <div class="recap-row">
              <span>Spécialité</span>
              <strong><?= htmlspecialchars($medecin['specialite_nom']) ?></strong>
            </div>
            <div class="recap-row">
              <span>Date & heure</span>
              <strong id="recap-datetime">—</strong>
            </div>
            <div class="recap-row">
              <span>Durée</span>
              <strong><?= $medecin['duree_rdv'] ?> min</strong>
            </div>
            <div class="recap-row">
              <span>Tarif</span>
              <strong><?= $fmtTarif($medecin['tarif'] ? (float)$medecin['tarif'] : null) ?></strong>
            </div>
          </div>

          <button type="submit" class="btn btn-primary btn-full" id="rdv-submit" disabled>
            Confirmer le rendez-vous
          </button>
          <p class="rdv-info">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/></svg>
            Vous recevrez une confirmation par email.
          </p>
        </form>
      </div><!-- /pm-rdv-card -->
    </div>
  </div>
</div>

<script src="<?= APP_URL ?>/public/js/rdv.js"></script>
<script>
// Gestion des slots et soumission AJAX du formulaire RDV
(function(){
  const form       = document.getElementById('rdv-form');
  const dateInput  = document.getElementById('rdv-date');
  const submitBtn  = document.getElementById('rdv-submit');
  const recap      = document.getElementById('rdv-recap');
  const recapDT    = document.getElementById('recap-datetime');
  const medecinId  = document.getElementById('medecin-id').value;
  const BASE_URL   = document.documentElement.dataset.appUrl || '';
  let   selectedSlot = null;

  // ---- Charger les créneaux AJAX ----------------------------------------
  async function loadSlots(date) {
    const container = document.getElementById('slots-container');
    container.innerHTML = '<span class="spinner"></span>';
    selectedSlot = null;
    document.getElementById('rdv-datetime').value = '';
    submitBtn.disabled = true;
    recap.style.display = 'none';

    const res = await fetch(`${BASE_URL}/api/medecin/${medecinId}/creneaux?date=${date}`);
    const json = await res.json();

    if (!json.success || !json.data.length) {
      container.innerHTML = '<p class="empty-slots">Aucun créneau disponible ce jour.</p>';
      return;
    }

    container.innerHTML = json.data.map(s =>
      `<button type="button" class="slot-btn" data-datetime="${s.datetime}">${s.label}</button>`
    ).join('');

    container.querySelectorAll('.slot-btn').forEach(btn => {
      btn.addEventListener('click', () => selectSlot(btn));
    });
  }

  function selectSlot(btn) {
    document.querySelectorAll('.slot-btn').forEach(b => b.classList.remove('sel'));
    btn.classList.add('sel');
    selectedSlot = btn.dataset.datetime;
    document.getElementById('rdv-datetime').value = selectedSlot;
    submitBtn.disabled = false;

    // Afficher le récap
    const dt = new Date(selectedSlot);
    recapDT.textContent = dt.toLocaleDateString('fr-FR', {weekday:'long',day:'numeric',month:'long'})
                        + ' à ' + dt.toLocaleTimeString('fr-FR',{hour:'2-digit',minute:'2-digit'});
    recap.style.display = 'block';
  }

  // ---- Changement de date -----------------------------------------------
  if (dateInput) {
    dateInput.addEventListener('change', () => loadSlots(dateInput.value));
    loadSlots(dateInput.value); // chargement initial
  }

  // ---- Soumission du formulaire (AJAX) ----------------------------------
  if (form) {
    form.addEventListener('submit', async e => {
      e.preventDefault();
      if (!selectedSlot) return;
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<span class="spinner"></span>';

      const data = new FormData(form);
      data.set('date_heure', selectedSlot);

      const res  = await fetch(`${BASE_URL}/api/rdv/reserver`, { method: 'POST', body: data });
      const json = await res.json();

      if (json.success) {
        showToast('Rendez-vous réservé avec succès ! 🎉');
        setTimeout(() => { window.location.href = `${BASE_URL}/patient/rdv`; }, 1800);
      } else {
        showToast(json.message || 'Erreur lors de la réservation.', 'error');
        submitBtn.disabled = false;
        submitBtn.textContent = 'Confirmer le rendez-vous';
      }
    });
  }
})();
</script>
