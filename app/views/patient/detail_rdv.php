<?php
$dt = new DateTime($rdv['date_heure']);
$statutBadge = [
    'en_attente' => ['badge-orange', 'En attente de confirmation'],
    'confirme'   => ['badge-green',  'Confirmé'],
    'annule'     => ['badge-red',    'Annulé'],
    'termine'    => ['badge-blue',   'Consultation terminée'],
    'absent'     => ['badge-gray',   'Patient absent'],
];
[$badgeClass, $badgeLabel] = $statutBadge[$rdv['statut']] ?? ['badge-gray', ucfirst($rdv['statut'])];

$canCancel = in_array($rdv['statut'], ['en_attente','confirme'])
             && strtotime($rdv['date_heure']) > time() + 24 * 3600;
?>

<div class="detail-wrap">
  <!-- Back -->
  <a href="<?= APP_URL ?>/patient/rdv" class="back-link">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
    Retour à mes rendez-vous
  </a>

  <div class="detail-layout">
    <!-- ========== CARTE PRINCIPALE ========== -->
    <div class="detail-main">

      <!-- Statut header -->
      <div class="detail-card detail-status-card">
        <div class="ds-left">
          <span class="badge <?= $badgeClass ?> badge-lg"><?= $badgeLabel ?></span>
          <h1 class="serif ds-title">Rendez-vous #<?= $rdv['id'] ?></h1>
          <p class="ds-date">
            <?= $dt->format('l d F Y') ?> à <?= $dt->format('H\hi') ?>
          </p>
        </div>
        <div class="ds-actions">
          <a href="<?= APP_URL ?>/patient/rdv/<?= $rdv['id'] ?>/pdf" class="btn btn-outline">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14,2 14,8 20,8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            Télécharger PDF
          </a>
          <?php if ($canCancel): ?>
          <button class="btn btn-danger" data-open-modal="cancel-overlay">Annuler ce RDV</button>
          <?php endif; ?>
          <?php if ($rdv['statut'] === 'termine'): ?>
          <a href="<?= APP_URL ?>/patient/medecin/<?= $rdv['medecin_id'] ?>" class="btn btn-primary">Re-consulter</a>
          <?php endif; ?>
        </div>
      </div>

      <!-- Infos médecin -->
      <div class="detail-card">
        <h3>Médecin</h3>
        <div class="dmed-row">
          <div class="dmed-avatar">
            <?php if ($rdv['medecin_photo'] ?? false): ?>
              <img src="<?= APP_URL ?>/public/uploads/avatars/<?= htmlspecialchars($rdv['medecin_photo']) ?>" alt="">
            <?php else: ?>
              <?= strtoupper(substr($rdv['medecin_prenom'],0,1).substr($rdv['medecin_nom'],0,1)) ?>
            <?php endif; ?>
          </div>
          <div>
            <div class="dmed-name">Dr. <?= htmlspecialchars($rdv['medecin_prenom'] . ' ' . $rdv['medecin_nom']) ?></div>
            <div class="dmed-spec"><?= htmlspecialchars($rdv['specialite_nom']) ?></div>
          </div>
          <a href="<?= APP_URL ?>/patient/medecin/<?= $rdv['medecin_id'] ?>" class="btn btn-secondary btn-sm" style="margin-left:auto;">Voir le profil</a>
        </div>
      </div>

      <!-- Détails consultation -->
      <div class="detail-card">
        <h3>Détails de la consultation</h3>
        <div class="info-grid">
          <div class="ig-item">
            <div class="ig-label">Date</div>
            <div class="ig-value"><?= $dt->format('d/m/Y') ?></div>
          </div>
          <div class="ig-item">
            <div class="ig-label">Heure</div>
            <div class="ig-value"><?= $dt->format('H\hi') ?></div>
          </div>
          <div class="ig-item">
            <div class="ig-label">Durée</div>
            <div class="ig-value"><?= $rdv['duree'] ?> min</div>
          </div>
          <div class="ig-item">
            <div class="ig-label">Tarif</div>
            <div class="ig-value">
              <?= $rdv['tarif'] ? number_format((float)$rdv['tarif'], 0, ',', ' ') . ' FCFA' : 'NC' ?>
            </div>
          </div>
        </div>

        <?php if ($rdv['motif']): ?>
        <div class="ig-full">
          <div class="ig-label">Motif de consultation</div>
          <div class="ig-value ig-motif"><?= htmlspecialchars($rdv['motif']) ?></div>
        </div>
        <?php endif; ?>
      </div>

      <!-- Timeline des statuts -->
      <div class="detail-card">
        <h3>Historique du rendez-vous</h3>
        <div class="status-timeline">
          <div class="st-step <?= in_array($rdv['statut'], ['en_attente','confirme','termine','absent']) ? 'done' : '' ?>">
            <div class="st-dot"></div>
            <div class="st-label">Demande enregistrée</div>
            <div class="st-date"><?= (new DateTime($rdv['created_at']))->format('d/m/Y à H\hi') ?></div>
          </div>
          <div class="st-step <?= in_array($rdv['statut'], ['confirme','termine','absent']) ? 'done' : ($rdv['statut']==='annule' ? 'cancelled' : '') ?>">
            <div class="st-dot"></div>
            <div class="st-label">Confirmation</div>
          </div>
          <?php if ($rdv['statut'] === 'annule'): ?>
          <div class="st-step cancelled">
            <div class="st-dot"></div>
            <div class="st-label">Annulé</div>
          </div>
          <?php elseif (in_array($rdv['statut'], ['termine','absent'])): ?>
          <div class="st-step done">
            <div class="st-dot"></div>
            <div class="st-label"><?= $rdv['statut'] === 'termine' ? 'Consultation effectuée' : 'Patient absent' ?></div>
            <div class="st-date"><?= $dt->format('d/m/Y') ?></div>
          </div>
          <?php else: ?>
          <div class="st-step pending">
            <div class="st-dot"></div>
            <div class="st-label">Consultation prévue</div>
            <div class="st-date"><?= $dt->format('d/m/Y à H\hi') ?></div>
          </div>
          <?php endif; ?>
        </div>
      </div>

    </div><!-- /detail-main -->

    <!-- ========== SIDEBAR ========== -->
    <aside class="detail-side">
      <!-- Rappel annulation -->
      <?php if ($canCancel): ?>
      <div class="info-alert">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/></svg>
        <div>
          <strong>Annulation possible</strong>
          <p>Vous pouvez annuler ce RDV jusqu'à 24h avant.</p>
        </div>
      </div>
      <?php elseif (in_array($rdv['statut'], ['en_attente','confirme']) && strtotime($rdv['date_heure']) < time() + 24 * 3600): ?>
      <div class="info-alert info-warn">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
        <div>
          <strong>Annulation impossible</strong>
          <p>Le délai de 24h avant le RDV est dépassé.</p>
        </div>
      </div>
      <?php endif; ?>

      <!-- Récapitulatif rapide -->
      <div class="detail-card">
        <h3>Récapitulatif</h3>
        <div class="recap-list">
          <div class="recap-row"><span>Médecin</span><strong>Dr. <?= htmlspecialchars($rdv['medecin_prenom'] . ' ' . $rdv['medecin_nom']) ?></strong></div>
          <div class="recap-row"><span>Spécialité</span><strong><?= htmlspecialchars($rdv['specialite_nom']) ?></strong></div>
          <div class="recap-row"><span>Date</span><strong><?= $dt->format('d/m/Y') ?></strong></div>
          <div class="recap-row"><span>Heure</span><strong><?= $dt->format('H\hi') ?></strong></div>
          <div class="recap-row"><span>Tarif</span><strong><?= $rdv['tarif'] ? number_format((float)$rdv['tarif'], 0, ',', ' ') . ' FCFA' : 'NC' ?></strong></div>
          <div class="recap-row"><span>Statut</span><strong><span class="badge <?= $badgeClass ?>"><?= $badgeLabel ?></span></strong></div>
        </div>
      </div>

      <!-- Action secondaire -->
      <a href="<?= APP_URL ?>/patient/recherche" class="btn btn-outline btn-full">
        Chercher un autre médecin
      </a>
    </aside>
  </div>

</div>

<!-- Modale annulation -->
<div class="overlay" id="cancel-overlay">
  <div class="modal">
    <h3>Confirmer l'annulation</h3>
    <p style="color:var(--muted);font-size:14.5px;margin:10px 0 0;">
      Êtes-vous sûr(e) de vouloir annuler ce rendez-vous avec Dr.&nbsp;<?= htmlspecialchars($rdv['medecin_prenom'] . ' ' . $rdv['medecin_nom']) ?> le <?= $dt->format('d/m/Y') ?> à <?= $dt->format('H\hi') ?>&nbsp;?
    </p>
    <div class="modal-actions">
      <button class="btn btn-outline" data-close-modal="cancel-overlay">Retour</button>
      <button class="btn btn-danger" id="confirm-cancel">Annuler le RDV</button>
    </div>
  </div>
</div>

<?= csrfField() ?>

<script>
document.getElementById('confirm-cancel')?.addEventListener('click', async () => {
  const btn       = document.getElementById('confirm-cancel');
  const csrfToken = document.querySelector('[name="csrf_token"]')?.value ?? '';
  const BASE_URL  = document.documentElement.dataset.appUrl || '';
  btn.disabled = true;

  const res  = await fetch(`${BASE_URL}/api/rdv/<?= $rdv['id'] ?>/annuler`, {
    method: 'POST',
    body: new URLSearchParams({ csrf_token: csrfToken }),
  });
  const json = await res.json();
  closeModal('cancel-overlay');

  if (json.success) {
    showToast('Rendez-vous annulé.');
    setTimeout(() => window.location.href = `${BASE_URL}/patient/rdv`, 1500);
  } else {
    showToast(json.message || 'Erreur.', 'error');
    btn.disabled = false;
  }
});
</script>
