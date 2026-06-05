<?php
$initials = strtoupper(substr($user['prenom'],0,1) . substr($user['nom'],0,1));
?>

<div class="profil-wrap">
  <!-- ========== HEADER ========== -->
  <div class="pr-header">
    <div class="pr-avatar-big">
      <?php if ($user['photo']): ?>
        <img src="<?= APP_URL ?>/public/uploads/avatars/<?= htmlspecialchars($user['photo']) ?>" alt="Photo de profil">
        <form method="POST" action="<?= APP_URL ?>/patient/profil/photo" enctype="multipart/form-data" id="photo-form">
          <?= csrfField() ?>
          <label class="avatar-edit-btn" title="Changer la photo">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17,8 12,3 7,8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
            <input type="file" name="photo" accept="image/jpeg,image/png" style="display:none" onchange="this.form.submit()">
          </label>
        </form>
      <?php else: ?>
        <span class="pr-initials"><?= $initials ?></span>
        <form method="POST" action="<?= APP_URL ?>/patient/profil/photo" enctype="multipart/form-data" id="photo-form">
          <?= csrfField() ?>
          <label class="avatar-edit-btn" title="Ajouter une photo">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
            <input type="file" name="photo" accept="image/jpeg,image/png" style="display:none" onchange="this.form.submit()">
          </label>
        </form>
      <?php endif; ?>
    </div>
    <div>
      <h1 class="pr-name"><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></h1>
      <p class="pr-email"><?= htmlspecialchars($user['email']) ?></p>
      <p class="pr-since">Membre depuis le <?= (new DateTime($user['created_at']))->format('d/m/Y') ?></p>
    </div>
  </div>

  <div class="pr-layout">

    <!-- ========== INFORMATIONS PERSONNELLES ========== -->
    <section class="pr-card">
      <div class="prc-head">
        <h2>Informations personnelles</h2>
      </div>
      <form method="POST" action="<?= APP_URL ?>/patient/profil" novalidate id="info-form">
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
          <label>Adresse email</label>
          <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled class="input-disabled">
          <small class="field-hint">L'adresse email ne peut pas être modifiée.</small>
        </div>

        <div class="field">
          <label for="telephone">Téléphone</label>
          <input type="tel" id="telephone" name="telephone"
                 placeholder="+237 6XX XXX XXX"
                 value="<?= htmlspecialchars($user['telephone'] ?? '') ?>">
        </div>

        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
        </div>
      </form>
    </section>

    <!-- ========== SÉCURITÉ / MDP ========== -->
    <section class="pr-card">
      <div class="prc-head">
        <h2>Sécurité</h2>
      </div>
      <form method="POST" action="<?= APP_URL ?>/patient/profil/password" novalidate id="pwd-form">
        <?= csrfField() ?>

        <div class="field">
          <label for="current_password">Mot de passe actuel</label>
          <div class="password-wrap">
            <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
            <button type="button" class="toggle-pwd" data-target="current_password">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.5"/></svg>
            </button>
          </div>
        </div>

        <div class="field-row-2">
          <div class="field">
            <label for="new_password">Nouveau mot de passe <span class="hint">(8 car. min.)</span></label>
            <div class="password-wrap">
              <input type="password" id="new_password" name="new_password" required autocomplete="new-password">
              <button type="button" class="toggle-pwd" data-target="new_password">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.5"/></svg>
              </button>
            </div>
          </div>
          <div class="field">
            <label for="confirm_password">Confirmer le nouveau mot de passe</label>
            <input type="password" id="confirm_password" name="confirm_password" required autocomplete="new-password">
          </div>
        </div>

        <!-- Indicateur de force -->
        <div class="pwd-strength" id="pwd-strength" style="display:none">
          <div class="pws-bar">
            <div class="pws-fill" id="pws-fill"></div>
          </div>
          <span class="pws-label" id="pws-label">Faible</span>
        </div>

        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Modifier le mot de passe</button>
        </div>
      </form>
    </section>

    <!-- ========== DANGER ZONE ========== -->
    <section class="pr-card pr-danger-card">
      <div class="prc-head">
        <h2>Zone sensible</h2>
      </div>
      <div class="danger-info">
        <div>
          <strong>Supprimer mon compte</strong>
          <p>Cette action est irréversible. Toutes vos données seront supprimées.</p>
        </div>
        <button class="btn btn-outline btn-danger-outline" disabled title="Fonctionnalité à venir">
          Supprimer mon compte
        </button>
      </div>
    </section>

  </div><!-- /pr-layout -->
</div>

<script>
// ---- Toggle affichage mdp
document.querySelectorAll('.toggle-pwd').forEach(btn => {
  btn.addEventListener('click', () => {
    const input = document.getElementById(btn.dataset.target);
    input.type = input.type === 'password' ? 'text' : 'password';
  });
});

// ---- Indicateur de force de mot de passe
const newPwd = document.getElementById('new_password');
const pwdStr = document.getElementById('pwd-strength');
const fill   = document.getElementById('pws-fill');
const label  = document.getElementById('pws-label');

function passwordStrength(p) {
  let score = 0;
  if (p.length >= 8)  score++;
  if (p.length >= 12) score++;
  if (/[A-Z]/.test(p)) score++;
  if (/[0-9]/.test(p)) score++;
  if (/[^A-Za-z0-9]/.test(p)) score++;
  return score;
}

if (newPwd) {
  newPwd.addEventListener('input', () => {
    const val = newPwd.value;
    if (!val) { pwdStr.style.display = 'none'; return; }
    pwdStr.style.display = 'flex';
    const s = passwordStrength(val);
    const pct = Math.min(100, s * 20) + '%';
    fill.style.width = pct;
    if (s <= 1) { fill.style.background = '#A32D2D'; label.textContent = 'Faible'; label.style.color = '#A32D2D'; }
    else if (s <= 3) { fill.style.background = '#BA7517'; label.textContent = 'Moyen'; label.style.color = '#BA7517'; }
    else { fill.style.background = '#27500A'; label.textContent = 'Fort'; label.style.color = '#27500A'; }
  });
}
</script>
