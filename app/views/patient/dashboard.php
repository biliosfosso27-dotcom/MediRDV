<?php
$fmtDate = fn(string $dt) => (new DateTime($dt))->format('d/m/Y');
$fmtTime = fn(string $dt) => (new DateTime($dt))->format('H\hi');
$fmtDay  = fn(string $dt) => (new DateTime($dt))->format('d');
$fmtMon  = fn(string $dt) => strtoupper((new DateTime($dt))->format('M'));
$u = currentUser();

$statutBadge = [
    'en_attente' => ['badge-orange', 'En attente'],
    'confirme'   => ['badge-green',  'Confirmé'],
    'annule'     => ['badge-red',    'Annulé'],
    'termine'    => ['badge-blue',   'Terminé'],
    'absent'     => ['badge-gray',   'Absent'],
];
?>

<div class="dash-wrap">

  <!-- ========== PAGE HEADER ========== -->
  <div class="dash-header">
    <div>
      <p class="dash-greeting">Bonjour,</p>
      <h1 class="dash-name serif"><?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?></h1>
    </div>
    <a href="<?= APP_URL ?>/patient/recherche" class="btn btn-primary">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
      Prendre un RDV
    </a>
  </div>

  <!-- ========== STAT CARDS ========== -->
  <div class="stat-grid">
    <div class="stat-card">
      <div class="stat-icon stat-icon-green">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="5" width="16" height="16" rx="2"/><path d="M8 3v4M16 3v4M4 10h16"/></svg>
      </div>
      <div class="stat-value"><?= (int)($stats['a_venir'] ?? 0) ?></div>
      <div class="stat-label">RDV à venir</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon stat-icon-blue">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20.3 4.7 13a4.6 4.6 0 0 1 0-6.5 4.6 4.6 0 0 1 6.5 0l.8.8.8-.8a4.6 4.6 0 0 1 6.5 0 4.6 4.6 0 0 1 0 6.5z"/></svg>
      </div>
      <div class="stat-value"><?= (int)($stats['passes'] ?? 0) ?></div>
      <div class="stat-label">Consultations passées</div>
    </div>
    <div class="stat-card">
      <div class="stat-icon stat-icon-red">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M15 9 9 15M9 9l6 6"/></svg>
      </div>
      <div class="stat-value"><?= (int)($stats['annules'] ?? 0) ?></div>
      <div class="stat-label">Annulations</div>
    </div>
    <div class="stat-card stat-card-notif">
      <div class="stat-icon stat-icon-orange">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
      </div>
      <div class="stat-value"><?= count($notifs) ?></div>
      <div class="stat-label">Notifications</div>
    </div>
  </div>

  <div class="dash-cols">

    <!-- ========== PROCHAIN RDV ========== -->
    <section class="dash-section dash-main">
      <div class="section-head">
        <h2>Prochain rendez-vous</h2>
        <a href="<?= APP_URL ?>/patient/rdv" class="link-all">Tous mes RDV →</a>
      </div>

      <?php if ($prochains): $next = $prochains[0]; ?>
      <div class="next-rdv-card">
        <div class="next-rdv-date">
          <div class="nrd-day"><?= $fmtDay($next['date_heure']) ?></div>
          <div class="nrd-month"><?= $fmtMon($next['date_heure']) ?></div>
        </div>
        <div class="next-rdv-info">
          <div class="nrd-doctor">Dr. <?= htmlspecialchars($next['medecin_prenom'] . ' ' . $next['medecin_nom']) ?></div>
          <div class="nrd-spec"><?= htmlspecialchars($next['specialite_nom']) ?></div>
          <div class="nrd-time">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>
            <?= $fmtTime($next['date_heure']) ?> · <?= $next['duree'] ?> min
          </div>
          <?php if ($next['motif']): ?>
          <div class="nrd-motif">"<?= htmlspecialchars($next['motif']) ?>"</div>
          <?php endif; ?>
        </div>
        <div class="next-rdv-actions">
          <span class="badge <?= $statutBadge[$next['statut']][0] ?>"><?= $statutBadge[$next['statut']][1] ?></span>
          <a href="<?= APP_URL ?>/patient/rdv/<?= $next['id'] ?>" class="btn btn-secondary btn-sm">Détails</a>
        </div>
      </div>

      <!-- RDV suivants -->
      <?php if (count($prochains) > 1): ?>
      <div class="upcoming-list">
        <?php foreach (array_slice($prochains, 1) as $rdv): ?>
        <div class="upcoming-item">
          <div class="ui-date">
            <span class="uid-day"><?= $fmtDay($rdv['date_heure']) ?></span>
            <span class="uid-mon"><?= $fmtMon($rdv['date_heure']) ?></span>
          </div>
          <div class="ui-info">
            <div class="ui-doctor">Dr. <?= htmlspecialchars($rdv['medecin_prenom'] . ' ' . $rdv['medecin_nom']) ?></div>
            <div class="ui-spec"><?= htmlspecialchars($rdv['specialite_nom']) ?> · <?= $fmtTime($rdv['date_heure']) ?></div>
          </div>
          <span class="badge <?= $statutBadge[$rdv['statut']][0] ?>"><?= $statutBadge[$rdv['statut']][1] ?></span>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php else: ?>
      <div class="empty-state">
        <div class="es-icon">📅</div>
        <p>Aucun rendez-vous à venir.</p>
        <a href="<?= APP_URL ?>/patient/recherche" class="btn btn-primary btn-sm">Trouver un médecin</a>
      </div>
      <?php endif; ?>
    </section>

    <!-- ========== SIDEBAR ========== -->
    <aside class="dash-side">

      <!-- Notifications -->
      <?php if ($notifs): ?>
      <section class="dash-section">
        <div class="section-head"><h2>Notifications</h2></div>
        <div class="notif-list">
          <?php foreach (array_slice($notifs, 0, 4) as $n): ?>
          <div class="notif-item">
            <div class="notif-dot"></div>
            <div class="notif-body">
              <p><?= htmlspecialchars($n['contenu']) ?></p>
              <small><?= (new DateTime($n['created_at']))->format('d/m à H\hi') ?></small>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </section>
      <?php endif; ?>

      <!-- Historique récent -->
      <section class="dash-section">
        <div class="section-head">
          <h2>Historique récent</h2>
          <a href="<?= APP_URL ?>/patient/rdv" class="link-all">Voir tout →</a>
        </div>
        <?php if ($historique): ?>
        <div class="hist-list">
          <?php foreach (array_slice($historique, 0, 5) as $rdv): ?>
          <a href="<?= APP_URL ?>/patient/rdv/<?= $rdv['id'] ?>" class="hist-item">
            <div class="hi-doc">Dr. <?= htmlspecialchars($rdv['medecin_prenom'] . ' ' . $rdv['medecin_nom']) ?></div>
            <div class="hi-meta"><?= $fmtDate($rdv['date_heure']) ?> · <?= htmlspecialchars($rdv['specialite_nom']) ?></div>
            <span class="badge <?= $statutBadge[$rdv['statut']][0] ?>"><?= $statutBadge[$rdv['statut']][1] ?></span>
          </a>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p class="empty-text">Aucun historique pour l'instant.</p>
        <?php endif; ?>
      </section>

      <!-- CTA recherche rapide -->
      <div class="quick-search-cta">
        <div class="qs-icon">
          <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#0F6E56" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
        </div>
        <p>Besoin d'une consultation ?</p>
        <a href="<?= APP_URL ?>/patient/recherche" class="btn btn-primary btn-full">Rechercher un médecin</a>
      </div>

    </aside>
  </div>
</div>
