<?php
$initials = strtoupper(substr($user['prenom'],0,1).substr($user['nom'],0,1));
?>

<div class="med-profil-wrap">

  <!-- Header -->
  <div class="mp-header">
    <div class="mp-avatar-big">
      <?php if ($user['photo']): ?>
        <img src="<?= APP_URL ?>/public/uploads/avatars/<?= htmlspecialchars($user['photo']) ?>" alt="">
      <?php else: ?>
        <span class="mp-initials"><?= $initials ?></span>
      <?php endif; ?>
    </div>
    <div>
      <h1 class="mp-name">Dr. <?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></h1>
      <p class="mp-spec">
        <?php
          foreach ($specs as $s) {
              if ((int)$s['id'] === (int)$medecin['specialite_id']) {
                  echo htmlspecialchars($s['nom']);
                  break;
              }
          }
        ?>
      </p>
      <p class="mp-email"><?= htmlspecialchars($user['email']) ?></p>
    </div>
  </div>

  <div class="mp-layout">

    <!-- ========== INFORMATIONS ========== -->
    <section class="mp-card">
      <div class="prc-head"><h2>Informations personnelles</h2></div>
      <form method="POST" action="<?= APP_URL ?>/medecin/profil" novalidate>
        <?= csrfField() ?>

        <div class="field-row-2">
          <div class="field">
            <label for="prenom">Prénom</label>
            <input type="text" id="prenom" name="prenom" required
                   value="<?= htmlspecialchars($user['prenom']) ?>">
          </div>
          <div class="field">
            <label for="nom">Nom</label>
            <input type="text" id="nom" name="nom" required
                   value="<?= htmlspecialchars($user['nom']) ?>">
          </div>
        </div>

        <div class="field">
          <label>Email</label>
          <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled class="input-disabled">
        </div>

        <div class="field-row-2">
          <div class="field">
            <label for="specialite_id">Spécialité</label>
            <select id="specialite_id" name="specialite_id">
              <?php foreach ($specs as $s): ?>
              <option value="<?= $s['id'] ?>" <?= (int)$medecin['specialite_id'] === (int)$s['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($s['nom']) ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="numero_ordre">N° d'ordre médical</label>
            <input type="text" id="numero_ordre" name="numero_ordre"
                   value="<?= htmlspecialchars($medecin['numero_ordre'] ?? '') ?>">
          </div>
        </div>

        <div class="field">
          <label for="bio">Biographie professionnelle</label>
          <textarea id="bio" name="bio" rows="4" maxlength="1000"
                    placeholder="Décrivez votre parcours, votre expertise, votre approche…"
          ><?= htmlspecialchars($medecin['bio'] ?? '') ?></textarea>
        </div>

        <div class="field-row-2">
          <div class="field">
            <label for="adresse_cabinet">Adresse du cabinet</label>
            <input type="text" id="adresse_cabinet" name="adresse_cabinet"
                   value="<?= htmlspecialchars($medecin['adresse_cabinet'] ?? '') ?>">
          </div>
          <div class="field">
            <label for="ville">Ville</label>
            <input type="text" id="ville" name="ville"
                   value="<?= htmlspecialchars($medecin['ville'] ?? '') ?>">
          </div>
        </div>

        <div class="field-row-2">
          <div class="field">
            <label for="tarif">Tarif de consultation (FCFA)</label>
            <input type="number" id="tarif" name="tarif" min="0" step="500"
                   value="<?= htmlspecialchars((string)($medecin['tarif'] ?? '')) ?>">
          </div>
          <div class="field">
            <label>Durée par défaut</label>
            <input type="text" value="<?= (int)$medecin['duree_rdv'] ?> min" disabled class="input-disabled">
            <small class="field-hint">Modifiable dans <a href="<?= APP_URL ?>/medecin/disponibilites">Disponibilités</a>.</small>
          </div>
        </div>

        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
        </div>
      </form>
    </section>

    <!-- ========== SÉCURITÉ ========== -->
    <section class="mp-card">
      <div class="prc-head"><h2>Sécurité</h2></div>
      <div class="security-links">
        <div class="sl-item">
          <div>
            <strong>Mot de passe</strong>
            <p>Vous pouvez changer votre mot de passe depuis la page de connexion via "Mot de passe oublié".</p>
          </div>
          <a href="<?= APP_URL ?>/mot-de-passe-oublie" class="btn btn-outline btn-sm">Changer</a>
        </div>
        <div class="sl-item">
          <div>
            <strong>Session active</strong>
            <p>Connecté en tant que médecin depuis cette session.</p>
          </div>
          <a href="<?= APP_URL ?>/deconnexion" class="btn btn-outline btn-sm">Se déconnecter</a>
        </div>
      </div>
    </section>

  </div>
</div>
