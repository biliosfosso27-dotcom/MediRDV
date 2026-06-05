<?php
$joursNoms = ['Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi','Dimanche'];
// Indexer les dispos par jour
$disposByDay = [];
foreach ($dispos as $d) {
    $disposByDay[(int)$d['jour_semaine']][] = $d;
}
$extraScripts = '<script src="' . APP_URL . '/public/js/disponibilites.js"></script>';
?>

<div class="dispo-wrap">
  <div class="dispo-header">
    <div>
      <h1 class="serif">Mes disponibilités</h1>
      <p>Définissez vos créneaux de consultation hebdomadaires</p>
    </div>
    <a href="<?= APP_URL ?>/medecin/dashboard" class="back-link">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
      Tableau de bord
    </a>
  </div>

  <div class="dispo-layout">

    <!-- ========== PLAGES HEBDOMADAIRES ========== -->
    <div class="dispo-main">

      <form method="POST" action="<?= APP_URL ?>/medecin/disponibilites" id="dispo-form">
        <?= csrfField() ?>

        <!-- Durée de consultation -->
        <div class="dispo-card">
          <h3>Durée d'une consultation</h3>
          <div class="duree-options">
            <?php foreach ([15,20,30,45,60] as $d): ?>
            <label class="duree-opt <?= (int)$medecin['duree_rdv'] === $d ? 'active' : '' ?>">
              <input type="radio" name="duree_rdv" value="<?= $d ?>"
                     <?= (int)$medecin['duree_rdv'] === $d ? 'checked' : '' ?>>
              <?= $d ?> min
            </label>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Grille hebdomadaire -->
        <div class="dispo-card">
          <div class="dispo-card-head">
            <h3>Créneaux hebdomadaires</h3>
            <button type="button" class="btn btn-secondary btn-sm" id="add-slot-btn">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
              Ajouter un créneau
            </button>
          </div>

          <!-- Tableau des créneaux existants -->
          <div class="slots-table" id="slots-table">
            <div class="slots-head">
              <span>Jour</span><span>Début</span><span>Fin</span><span></span>
            </div>
            <div id="slots-body">
              <?php foreach ($dispos as $i => $d): ?>
              <div class="slot-row" data-idx="<?= $i ?>">
                <select name="jours[]" class="slot-select">
                  <?php foreach ($joursNoms as $j => $nom): ?>
                  <option value="<?= $j ?>" <?= (int)$d['jour_semaine'] === $j ? 'selected' : '' ?>>
                    <?= $nom ?>
                  </option>
                  <?php endforeach; ?>
                </select>
                <input type="time" name="heure_debut[]" value="<?= htmlspecialchars($d['heure_debut']) ?>" class="slot-time" required>
                <input type="time" name="heure_fin[]"   value="<?= htmlspecialchars($d['heure_fin'])   ?>" class="slot-time" required>
                <button type="button" class="slot-del" onclick="this.closest('.slot-row').remove()">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
              </div>
              <?php endforeach; ?>
            </div>

            <?php if (!$dispos): ?>
            <p class="empty-text" id="slots-empty">
              Aucun créneau défini. Cliquez sur "Ajouter un créneau" pour commencer.
            </p>
            <?php endif; ?>
          </div>

          <!-- Template ligne (invisible) -->
          <template id="slot-tpl">
            <div class="slot-row">
              <select name="jours[]" class="slot-select">
                <?php foreach ($joursNoms as $j => $nom): ?>
                <option value="<?= $j ?>"><?= $nom ?></option>
                <?php endforeach; ?>
              </select>
              <input type="time" name="heure_debut[]" value="08:00" class="slot-time" required>
              <input type="time" name="heure_fin[]"   value="12:00" class="slot-time" required>
              <button type="button" class="slot-del" onclick="this.closest('.slot-row').remove()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
              </button>
            </div>
          </template>
        </div>

        <div class="form-actions">
          <button type="submit" class="btn btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v14a2 2 0 0 1-2 2z"/><polyline points="17,21 17,13 7,13"/><polyline points="7,3 7,8 15,8"/></svg>
            Enregistrer les disponibilités
          </button>
        </div>
      </form>

    </div><!-- /dispo-main -->

    <!-- ========== SIDEBAR : INDISPONIBILITÉS ========== -->
    <aside class="dispo-side">

      <!-- Ajouter une indisponibilité -->
      <div class="dispo-card">
        <h3>Ajouter une absence</h3>
        <p class="dispo-hint">Bloquez une période (congé, formation, absence ponctuelle).</p>
        <form method="POST" action="<?= APP_URL ?>/medecin/indisponibilite" id="indisp-form">
          <?= csrfField() ?>
          <div class="field">
            <label for="date_debut">Du</label>
            <input type="datetime-local" id="date_debut" name="date_debut" required
                   min="<?= date('Y-m-d\TH:i') ?>">
          </div>
          <div class="field">
            <label for="date_fin">Au</label>
            <input type="datetime-local" id="date_fin" name="date_fin" required
                   min="<?= date('Y-m-d\TH:i') ?>">
          </div>
          <div class="field">
            <label for="motif_indisp">Motif <span class="hint">(optionnel)</span></label>
            <input type="text" id="motif_indisp" name="motif" maxlength="100"
                   placeholder="Congé, formation…">
          </div>
          <button type="submit" class="btn btn-primary btn-full">
            Bloquer cette période
          </button>
        </form>
      </div>

      <!-- Liste des indisponibilités à venir -->
      <div class="dispo-card">
        <h3>Absences programmées</h3>
        <?php if ($indisponibilites): ?>
        <div class="indisp-list">
          <?php foreach ($indisponibilites as $ind):
            $deb = new DateTime($ind['date_debut']);
            $fin = new DateTime($ind['date_fin']);
          ?>
          <div class="indisp-item">
            <div class="indisp-dates">
              <span class="indisp-from"><?= $deb->format('d/m/Y') ?></span>
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
              <span class="indisp-to"><?= $fin->format('d/m/Y') ?></span>
            </div>
            <?php if ($ind['motif']): ?>
            <div class="indisp-motif"><?= htmlspecialchars($ind['motif']) ?></div>
            <?php endif; ?>
            <form method="POST" action="<?= APP_URL ?>/medecin/indisponibilite/<?= $ind['id'] ?>/suppr"
                  onsubmit="return confirm('Supprimer cette absence ?')">
              <?= csrfField() ?>
              <button type="submit" class="indisp-del">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                Supprimer
              </button>
            </form>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p class="empty-text">Aucune absence programmée.</p>
        <?php endif; ?>
      </div>

    </aside>
  </div>
</div>
