<?php
$dt = new DateTime($rdv['date_heure']);
$canUpdate = in_array($rdv['statut'], ['en_attente','confirme']);

$statutOpts = [
    'en_attente' => 'En attente',
    'confirme'   => 'Confirmé',
    'termine'    => 'Consultation terminée',
    'absent'     => 'Patient absent',
    'annule'     => 'Annulé',
];
$statutBadge = [
    'en_attente' => 'badge-orange',
    'confirme'   => 'badge-green',
    'termine'    => 'badge-blue',
    'absent'     => 'badge-gray',
    'annule'     => 'badge-red',
];
?>

<div class="consult-wrap">
  <a href="<?= APP_URL ?>/medecin/dashboard" class="back-link">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
    Tableau de bord
  </a>

  <div class="consult-layout">

    <!-- ========== COLONNE PRINCIPALE ========== -->
    <div class="consult-main">

      <!-- Header consultation -->
      <div class="consult-card consult-header-card">
        <div class="chc-left">
          <span class="badge <?= $statutBadge[$rdv['statut']] ?? 'badge-gray' ?> badge-lg">
            <?= $statutOpts[$rdv['statut']] ?? $rdv['statut'] ?>
          </span>
          <h1 class="serif chc-title">
            <?= htmlspecialchars($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?>
          </h1>
          <p class="chc-date">
            <?= $dt->format('l d F Y') ?> à <?= $dt->format('H\hi') ?>
            · <?= $rdv['duree'] ?> min
          </p>
        </div>
        <div class="chc-avatar">
          <?php if ($rdv['patient_photo'] ?? false): ?>
            <img src="<?= APP_URL ?>/public/uploads/avatars/<?= htmlspecialchars($rdv['patient_photo']) ?>" alt="">
          <?php else: ?>
            <?= strtoupper(substr($rdv['patient_prenom'],0,1).substr($rdv['patient_nom'],0,1)) ?>
          <?php endif; ?>
        </div>
      </div>

      <!-- Motif de consultation -->
      <?php if ($rdv['motif']): ?>
      <div class="consult-card">
        <h3>Motif déclaré par le patient</h3>
        <div class="motif-box">
          "<?= htmlspecialchars($rdv['motif']) ?>"
        </div>
      </div>
      <?php endif; ?>

      <!-- Formulaire notes + statut -->
      <div class="consult-card">
        <h3>Notes de consultation</h3>
        <p class="consult-hint">Ces notes sont chiffrées et visibles uniquement par vous.</p>
        <form method="POST" action="<?= APP_URL ?>/medecin/rdv/<?= $rdv['id'] ?>/notes" novalidate>
          <?= csrfField() ?>
          <div class="field">
            <label for="statut">Statut de la consultation</label>
            <select id="statut" name="statut">
              <?php foreach ($statutOpts as $val => $lbl): ?>
              <option value="<?= $val ?>" <?= $rdv['statut'] === $val ? 'selected' : '' ?>>
                <?= $lbl ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="notes">
              Notes cliniques
              <span class="hint">(chiffrées AES-256)</span>
            </label>
            <textarea id="notes" name="notes" rows="6" maxlength="2000"
                      placeholder="Observations, diagnostic, traitement prescrit, suivi…"
            ><?= htmlspecialchars($rdv['notes_medecin'] ?? '') ?></textarea>
          </div>
          <div class="form-actions" style="justify-content:flex-start;gap:12px;">
            <button type="submit" class="btn btn-primary">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v14a2 2 0 0 1-2 2z"/><polyline points="17,21 17,13 7,13"/><polyline points="7,3 7,8 15,8"/></svg>
              Enregistrer
            </button>
            <a href="<?= APP_URL ?>/medecin/agenda" class="btn btn-outline">Retour à l'agenda</a>
          </div>
        </form>
      </div>

      <!-- Historique des consultations du patient -->
      <?php if ($historique): ?>
      <div class="consult-card">
        <h3>Historique des consultations — <?= htmlspecialchars($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?></h3>
        <div class="hist-consult-list">
          <?php foreach ($historique as $h):
            if ((int)$h['id'] === (int)$rdv['id']) continue; // skip current
            $hdt = new DateTime($h['date_heure']);
          ?>
          <div class="hcl-item <?= $h['statut'] === 'annule' || $h['statut'] === 'absent' ? 'hcl-faded' : '' ?>">
            <div class="hcl-date"><?= $hdt->format('d/m/Y') ?></div>
            <div class="hcl-info">
              <span class="hcl-spec"><?= htmlspecialchars($h['specialite_nom']) ?></span>
              <?php if ($h['motif']): ?>
              <span class="hcl-motif"> · <?= htmlspecialchars(mb_substr($h['motif'],0,60)) ?><?= mb_strlen($h['motif'])>60 ? '…' : '' ?></span>
              <?php endif; ?>
            </div>
            <span class="badge <?= $statutBadge[$h['statut']] ?? 'badge-gray' ?>">
              <?= $statutOpts[$h['statut']] ?? $h['statut'] ?>
            </span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

    </div><!-- /consult-main -->

    <!-- ========== SIDEBAR ========== -->
    <aside class="consult-side">

      <!-- Coordonnées patient -->
      <div class="consult-card">
        <h3>Patient</h3>
        <div class="patient-info-list">
          <div class="pil-item">
            <span class="pil-label">Nom complet</span>
            <span class="pil-val">
              <?= htmlspecialchars($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?>
            </span>
          </div>
          <div class="pil-item">
            <span class="pil-label">Email</span>
            <span class="pil-val">
              <a href="mailto:<?= htmlspecialchars($rdv['patient_email']) ?>">
                <?= htmlspecialchars($rdv['patient_email']) ?>
              </a>
            </span>
          </div>
        </div>
      </div>

      <!-- Récapitulatif RDV -->
      <div class="consult-card">
        <h3>Récapitulatif</h3>
        <div class="recap-list">
          <div class="recap-row">
            <span>Date</span>
            <strong><?= $dt->format('d/m/Y') ?></strong>
          </div>
          <div class="recap-row">
            <span>Heure</span>
            <strong><?= $dt->format('H\hi') ?></strong>
          </div>
          <div class="recap-row">
            <span>Durée</span>
            <strong><?= $rdv['duree'] ?> min</strong>
          </div>
          <?php if ($rdv['tarif']): ?>
          <div class="recap-row">
            <span>Tarif</span>
            <strong><?= number_format((float)$rdv['tarif'],0,',',' ') ?> FCFA</strong>
          </div>
          <?php endif; ?>
          <div class="recap-row">
            <span>Réservé le</span>
            <strong><?= (new DateTime($rdv['created_at']))->format('d/m/Y') ?></strong>
          </div>
        </div>
      </div>

      <!-- Actions rapides statut -->
      <div class="consult-card">
        <h3>Actions rapides</h3>
        <div class="quick-status">
          <?php foreach ([
            ['termine', 'btn-primary',   'Marquer terminé',
              '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>'],
            ['absent',  'btn-outline',   'Marquer absent',
              '<circle cx="12" cy="12" r="9"/><path d="M15 9 9 15M9 9l6 6"/>'],
            ['annule',  'btn-outline',   'Annuler',
              '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/>'],
          ] as [$statut, $cls, $label, $icon]): ?>
          <form method="POST" action="<?= APP_URL ?>/medecin/rdv/<?= $rdv['id'] ?>/notes">
            <?= csrfField() ?>
            <input type="hidden" name="statut" value="<?= $statut ?>">
            <input type="hidden" name="notes"  value="<?= htmlspecialchars($rdv['notes_medecin'] ?? '') ?>">
            <button type="submit" class="btn <?= $cls ?> btn-full qs-btn"
                    <?= $rdv['statut'] === $statut ? 'disabled' : '' ?>>
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?= $icon ?></svg>
              <?= $label ?>
            </button>
          </form>
          <?php endforeach; ?>
        </div>
      </div>

    </aside>
  </div>
</div>
