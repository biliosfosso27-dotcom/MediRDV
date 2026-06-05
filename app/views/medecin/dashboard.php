<?php
$u   = currentUser();
$now = new DateTime();

$joursNoms  = ['Dim','Lun','Mar','Mer','Jeu','Ven','Sam'];
$moisNoms   = ['','Jan','Fév','Mar','Avr','Mai','Jun','Jul','Aoû','Sep','Oct','Nov','Déc'];

$fmtHeure = fn(string $dt) => (new DateTime($dt))->format('H\hi');
$fmtDate  = fn(string $dt) => (new DateTime($dt))->format('d/m/Y');

$statutLabel = [
    'en_attente' => ['badge-orange', 'En attente'],
    'confirme'   => ['badge-green',  'Confirmé'],
    'annule'     => ['badge-red',    'Annulé'],
    'termine'    => ['badge-blue',   'Terminé'],
    'absent'     => ['badge-gray',   'Absent'],
];

$week = $statsWeek  ?: ['total'=>0,'termines'=>0,'absents'=>0];
$mon  = $statsMonth ?: ['total'=>0,'termines'=>0,'absents'=>0];
$tauxPresence = $week['total'] > 0
    ? round(100 - ($week['absents'] / $week['total'] * 100))
    : 100;
?>

<div class="med-wrap">

  <!-- ========== HEADER ========== -->
  <div class="med-header">
    <div>
      <p class="med-greeting">Bonjour Docteur,</p>
      <h1 class="serif med-name">
        <?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?>
      </h1>
      <p class="med-today">
        <?= $now->format('l d F Y') ?> · <?= count($rdvDuJour) ?> consultation<?= count($rdvDuJour) > 1 ? 's' : '' ?> aujourd'hui
      </p>
    </div>
    <div class="med-header-actions">
      <a href="<?= APP_URL ?>/medecin/agenda" class="btn btn-secondary">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="5" width="16" height="16" rx="2"/><path d="M8 3v4M16 3v4M4 10h16"/></svg>
        Voir l'agenda
      </a>
      <a href="<?= APP_URL ?>/medecin/disponibilites" class="btn btn-outline">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>
        Disponibilités
      </a>
    </div>
  </div>

  <!-- ========== STAT CARDS ========== -->
  <div class="med-stats">
    <div class="mstat-card">
      <div class="mstat-icon msi-green">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="5" width="16" height="16" rx="2"/><path d="M8 3v4M16 3v4M4 10h16"/></svg>
      </div>
      <div class="mstat-val"><?= count($rdvDuJour) ?></div>
      <div class="mstat-lbl">RDV aujourd'hui</div>
    </div>
    <div class="mstat-card">
      <div class="mstat-icon msi-blue">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      </div>
      <div class="mstat-val"><?= (int)$week['total'] ?></div>
      <div class="mstat-lbl">Consultations semaine</div>
    </div>
    <div class="mstat-card">
      <div class="mstat-icon msi-purple">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
      </div>
      <div class="mstat-val"><?= $tauxPresence ?>%</div>
      <div class="mstat-lbl">Taux de présence</div>
    </div>
    <div class="mstat-card">
      <div class="mstat-icon msi-orange">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
      </div>
      <div class="mstat-val"><?= (int)$mon['total'] ?></div>
      <div class="mstat-lbl">Consultations ce mois</div>
    </div>
  </div>

  <!-- ========== CONTENU PRINCIPAL ========== -->
  <div class="med-cols">

    <!-- TIMELINE RDV DU JOUR -->
    <div class="med-main">

      <?php if ($prochainRdv): ?>
      <!-- Prochain RDV mis en avant -->
      <div class="next-consult-card">
        <div class="ncc-label">Prochaine consultation</div>
        <div class="ncc-body">
          <div class="ncc-avatar">
            <?php if ($prochainRdv['patient_photo'] ?? false): ?>
              <img src="<?= APP_URL ?>/public/uploads/avatars/<?= htmlspecialchars($prochainRdv['patient_photo']) ?>" alt="">
            <?php else: ?>
              <?= strtoupper(substr($prochainRdv['patient_prenom'],0,1).substr($prochainRdv['patient_nom'],0,1)) ?>
            <?php endif; ?>
          </div>
          <div class="ncc-info">
            <div class="ncc-name">
              <?= htmlspecialchars($prochainRdv['patient_prenom'] . ' ' . $prochainRdv['patient_nom']) ?>
            </div>
            <div class="ncc-time">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>
              <?= $fmtHeure($prochainRdv['date_heure']) ?> · <?= $prochainRdv['duree'] ?> min
            </div>
            <?php if ($prochainRdv['motif']): ?>
            <div class="ncc-motif">"<?= htmlspecialchars($prochainRdv['motif']) ?>"</div>
            <?php endif; ?>
          </div>
          <a href="<?= APP_URL ?>/medecin/rdv/<?= $prochainRdv['id'] ?>" class="btn btn-primary btn-sm">
            Ouvrir
          </a>
        </div>
      </div>
      <?php endif; ?>

      <!-- Timeline du jour -->
      <div class="med-section">
        <div class="med-section-head">
          <h2>Agenda du jour — <?= $now->format('d') . ' ' . $moisNoms[(int)$now->format('n')] ?></h2>
          <a href="<?= APP_URL ?>/medecin/agenda" class="link-all">Agenda complet →</a>
        </div>

        <?php if ($rdvDuJour): ?>
        <div class="day-timeline">
          <?php foreach ($rdvDuJour as $rdv):
            [$badgeClass, $badgeLabel] = $statutLabel[$rdv['statut']] ?? ['badge-gray', $rdv['statut']];
            $isPast = strtotime($rdv['date_heure']) < time();
          ?>
          <div class="tl-item <?= $isPast ? 'tl-past' : '' ?>">
            <div class="tl-time"><?= $fmtHeure($rdv['date_heure']) ?></div>
            <div class="tl-dot <?= $rdv['statut'] === 'confirme' ? 'tl-dot-green' : ($rdv['statut'] === 'annule' ? 'tl-dot-red' : '') ?>"></div>
            <div class="tl-card">
              <div class="tlc-top">
                <span class="tlc-patient">
                  <?= htmlspecialchars($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?>
                </span>
                <span class="badge <?= $badgeClass ?>"><?= $badgeLabel ?></span>
              </div>
              <?php if ($rdv['motif']): ?>
              <div class="tlc-motif"><?= htmlspecialchars($rdv['motif']) ?></div>
              <?php endif; ?>
              <div class="tlc-actions">
                <span class="tlc-dur"><?= $rdv['duree'] ?> min</span>
                <a href="<?= APP_URL ?>/medecin/rdv/<?= $rdv['id'] ?>" class="btn btn-secondary btn-sm">
                  Consulter
                </a>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
          <div class="es-icon">🗓️</div>
          <p>Aucune consultation prévue aujourd'hui.</p>
          <a href="<?= APP_URL ?>/medecin/disponibilites" class="btn btn-outline btn-sm">
            Gérer mes disponibilités
          </a>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- SIDEBAR -->
    <aside class="med-side">

      <!-- Alertes annulations -->
      <?php if ($annulationsRecentes): ?>
      <div class="med-section alert-section">
        <div class="med-section-head">
          <h2>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            Annulations récentes
          </h2>
        </div>
        <?php foreach ($annulationsRecentes as $rdv): ?>
        <div class="alert-item">
          <div class="ai-patient">
            <?= htmlspecialchars($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?>
          </div>
          <div class="ai-date"><?= $fmtDate($rdv['date_heure']) ?> à <?= $fmtHeure($rdv['date_heure']) ?></div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <!-- Stats rapides semaine -->
      <div class="med-section">
        <div class="med-section-head"><h2>Cette semaine</h2></div>
        <div class="week-bars">
          <div class="wb-item">
            <div class="wb-label">Consultations</div>
            <div class="wb-bar">
              <div class="wb-fill wb-fill-green" style="width:<?= $week['total'] > 0 ? min(100,(int)$week['termines']/$week['total']*100) : 0 ?>%"></div>
            </div>
            <div class="wb-val"><?= (int)$week['termines'] ?> / <?= (int)$week['total'] ?></div>
          </div>
          <div class="wb-item">
            <div class="wb-label">Absences</div>
            <div class="wb-bar">
              <div class="wb-fill wb-fill-red" style="width:<?= $week['total'] > 0 ? min(100,(int)$week['absents']/$week['total']*100) : 0 ?>%"></div>
            </div>
            <div class="wb-val"><?= (int)$week['absents'] ?></div>
          </div>
          <div class="wb-item">
            <div class="wb-label">Taux de présence</div>
            <div class="wb-bar">
              <div class="wb-fill wb-fill-blue" style="width:<?= $tauxPresence ?>%"></div>
            </div>
            <div class="wb-val"><?= $tauxPresence ?>%</div>
          </div>
        </div>
      </div>

      <!-- Raccourcis -->
      <div class="med-section">
        <div class="med-section-head"><h2>Accès rapide</h2></div>
        <div class="quick-links">
          <a href="<?= APP_URL ?>/medecin/agenda"        class="ql-item">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="5" width="16" height="16" rx="2"/><path d="M8 3v4M16 3v4M4 10h16"/></svg>
            Mon agenda complet
          </a>
          <a href="<?= APP_URL ?>/medecin/disponibilites" class="ql-item">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>
            Gérer mes créneaux
          </a>
          <a href="<?= APP_URL ?>/medecin/profil"         class="ql-item">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.5"/><path d="M5.5 20a6.5 6.5 0 0 1 13 0"/></svg>
            Mon profil
          </a>
        </div>
      </div>

    </aside>
  </div>
</div>
