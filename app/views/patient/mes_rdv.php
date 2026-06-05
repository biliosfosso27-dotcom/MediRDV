<?php
$fmtDate   = fn(string $dt) => (new DateTime($dt))->format('d/m/Y');
$fmtTime   = fn(string $dt) => (new DateTime($dt))->format('H\hi');
$fmtDay    = fn(string $dt) => (new DateTime($dt))->format('d');
$fmtMon    = fn(string $dt) => strtoupper((new DateTime($dt))->format('M'));

$statutBadge = [
    'en_attente' => ['badge-orange', 'En attente'],
    'confirme'   => ['badge-green',  'Confirmé'],
    'annule'     => ['badge-red',    'Annulé'],
    'termine'    => ['badge-blue',   'Terminé'],
    'absent'     => ['badge-gray',   'Absent'],
];

// Un RDV est annulable si : statut ok + date > 24h
$canCancel = function(array $rdv): bool {
    return in_array($rdv['statut'], ['en_attente', 'confirme'])
        && strtotime($rdv['date_heure']) > time() + 24 * 3600;
};
?>

<div class="rdv-page-wrap">

  <!-- ========== HEADER ========== -->
  <div class="rp-header">
    <h1 class="serif">Mes rendez-vous</h1>
    <a href="<?= APP_URL ?>/patient/recherche" class="btn btn-primary">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
      Nouveau RDV
    </a>
  </div>

  <!-- ========== ONGLETS ========== -->
  <div class="rp-tabs" id="rp-tabs">
    <button class="rp-tab active" data-tab="a-venir">
      À venir
      <?php if ($prochains): ?><span class="tab-count"><?= count($prochains) ?></span><?php endif; ?>
    </button>
    <button class="rp-tab" data-tab="passes">
      Historique
      <?php if ($passes): ?><span class="tab-count"><?= count($passes) ?></span><?php endif; ?>
    </button>
  </div>

  <!-- ========== SECTION : À VENIR ========== -->
  <div class="rp-section" id="tab-a-venir">
    <?php if ($prochains): ?>
    <div class="rdv-list">
      <?php foreach ($prochains as $rdv): ?>
      <div class="rdv-full-card" id="rdv-<?= $rdv['id'] ?>">
        <!-- Date bloc -->
        <div class="rfc-date">
          <div class="rfc-day"><?= $fmtDay($rdv['date_heure']) ?></div>
          <div class="rfc-mon"><?= $fmtMon($rdv['date_heure']) ?></div>
        </div>

        <!-- Info principale -->
        <div class="rfc-body">
          <div class="rfc-top">
            <div class="rfc-doc">Dr. <?= htmlspecialchars($rdv['medecin_prenom'] . ' ' . $rdv['medecin_nom']) ?></div>
            <span class="badge <?= $statutBadge[$rdv['statut']][0] ?>"><?= $statutBadge[$rdv['statut']][1] ?></span>
          </div>
          <div class="rfc-spec"><?= htmlspecialchars($rdv['specialite_nom']) ?></div>
          <div class="rfc-meta">
            <span class="rfc-meta-item">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>
              <?= $fmtTime($rdv['date_heure']) ?> · <?= $rdv['duree'] ?> min
            </span>
            <?php if ($rdv['tarif']): ?>
            <span class="rfc-meta-item">
              <?= number_format((float)$rdv['tarif'], 0, ',', ' ') ?> FCFA
            </span>
            <?php endif; ?>
          </div>
          <?php if ($rdv['motif']): ?>
          <div class="rfc-motif">"<?= htmlspecialchars($rdv['motif']) ?>"</div>
          <?php endif; ?>
        </div>

        <!-- Actions -->
        <div class="rfc-actions">
          <a href="<?= APP_URL ?>/patient/rdv/<?= $rdv['id'] ?>" class="btn btn-secondary btn-sm">Détails</a>
          <a href="<?= APP_URL ?>/patient/rdv/<?= $rdv['id'] ?>/pdf" class="btn btn-outline btn-sm">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14,2 14,8 20,8"/></svg>
            PDF
          </a>
          <?php if ($canCancel($rdv)): ?>
          <button class="btn btn-outline btn-sm cancel-btn" data-cancel-rdv="<?= $rdv['id'] ?>">
            Annuler
          </button>
          <?php endif; ?>
        </div>
      </div><!-- /rdv-full-card -->
      <?php endforeach; ?>
    </div>

    <?php else: ?>
    <div class="empty-state">
      <div class="es-icon">📅</div>
      <p>Vous n'avez aucun rendez-vous à venir.</p>
      <a href="<?= APP_URL ?>/patient/recherche" class="btn btn-primary btn-sm">Trouver un médecin</a>
    </div>
    <?php endif; ?>
  </div>

  <!-- ========== SECTION : HISTORIQUE ========== -->
  <div class="rp-section" id="tab-passes" style="display:none">
    <?php if ($passes): ?>
    <div class="rdv-list">
      <?php foreach ($passes as $rdv): ?>
      <div class="rdv-full-card rdv-past" id="rdv-<?= $rdv['id'] ?>">
        <div class="rfc-date rfc-date-past">
          <div class="rfc-day"><?= $fmtDay($rdv['date_heure']) ?></div>
          <div class="rfc-mon"><?= $fmtMon($rdv['date_heure']) ?></div>
        </div>
        <div class="rfc-body">
          <div class="rfc-top">
            <div class="rfc-doc">Dr. <?= htmlspecialchars($rdv['medecin_prenom'] . ' ' . $rdv['medecin_nom']) ?></div>
            <span class="badge <?= $statutBadge[$rdv['statut']][0] ?>"><?= $statutBadge[$rdv['statut']][1] ?></span>
          </div>
          <div class="rfc-spec"><?= htmlspecialchars($rdv['specialite_nom']) ?></div>
          <div class="rfc-meta">
            <span class="rfc-meta-item">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="5" width="16" height="16" rx="2"/><path d="M8 3v4M16 3v4M4 10h16"/></svg>
              <?= $fmtDate($rdv['date_heure']) ?> à <?= $fmtTime($rdv['date_heure']) ?>
            </span>
          </div>
        </div>
        <div class="rfc-actions">
          <a href="<?= APP_URL ?>/patient/rdv/<?= $rdv['id'] ?>" class="btn btn-outline btn-sm">Détails</a>
          <a href="<?= APP_URL ?>/patient/rdv/<?= $rdv['id'] ?>/pdf" class="btn btn-outline btn-sm">PDF</a>
          <?php if ($rdv['statut'] === 'termine'): ?>
          <a href="<?= APP_URL ?>/patient/medecin/<?= $rdv['medecin_id'] ?>" class="btn btn-secondary btn-sm">Re-consulter</a>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="empty-state"><div class="es-icon">🕐</div><p>Aucun historique de consultation.</p></div>
    <?php endif; ?>
  </div>

</div><!-- /rdv-page-wrap -->

<!-- Modale confirmation annulation -->
<div class="overlay" id="cancel-overlay">
  <div class="modal">
    <h3>Annuler ce rendez-vous ?</h3>
    <p style="color:var(--muted);font-size:14.5px;margin:8px 0 0;">Cette action est irréversible. Vous pourrez reprendre un rendez-vous avec ce médecin.</p>
    <div class="modal-actions">
      <button class="btn btn-outline" data-close-modal="cancel-overlay">Retour</button>
      <button class="btn btn-danger" id="confirm-cancel">Confirmer l'annulation</button>
    </div>
  </div>
</div>

<!-- CSRF pour AJAX annulation -->
<?= csrfField() ?>

<script>
// ---- Tabs
document.querySelectorAll('.rp-tab').forEach(tab => {
  tab.addEventListener('click', () => {
    document.querySelectorAll('.rp-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.rp-section').forEach(s => s.style.display = 'none');
    tab.classList.add('active');
    document.getElementById('tab-' + tab.dataset.tab).style.display = 'block';
  });
});

// ---- Annulation avec confirmation
let targetRdvId = null;
document.querySelectorAll('.cancel-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    targetRdvId = btn.dataset.cancelRdv;
    openModal('cancel-overlay');
  });
});

document.getElementById('confirm-cancel')?.addEventListener('click', async () => {
  if (!targetRdvId) return;
  const csrfToken = document.querySelector('[name="csrf_token"]')?.value ?? '';
  const BASE_URL  = document.documentElement.dataset.appUrl || '';

  document.getElementById('confirm-cancel').disabled = true;

  const res  = await fetch(`${BASE_URL}/api/rdv/${targetRdvId}/annuler`, {
    method: 'POST',
    body: new URLSearchParams({ csrf_token: csrfToken }),
  });
  const json = await res.json();
  closeModal('cancel-overlay');

  if (json.success) {
    showToast('Rendez-vous annulé.');
    document.getElementById('rdv-' + targetRdvId)?.remove();
  } else {
    showToast(json.message || 'Erreur lors de l\'annulation.', 'error');
  }
  document.getElementById('confirm-cancel').disabled = false;
});
</script>
