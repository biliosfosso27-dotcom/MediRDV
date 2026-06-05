<div class="auth-page">
  <div class="auth-card auth-card-wide">
    <h1 class="auth-title serif">Créer un compte</h1>

    <!-- Sélecteur de rôle -->
    <div class="role-tabs" id="role-tabs">
      <button type="button" class="role-tab active" data-role="patient">Je suis patient</button>
      <button type="button" class="role-tab" data-role="medecin">Je suis médecin</button>
    </div>

    <form method="POST" action="<?= APP_URL ?>/inscription" novalidate id="register-form">
      <?= csrfField() ?>
      <input type="hidden" name="role" id="role-field" value="patient">

      <div class="field-row-2">
        <div class="field">
          <label for="prenom">Prénom</label>
          <input type="text" id="prenom" name="prenom" required value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>">
        </div>
        <div class="field">
          <label for="nom">Nom</label>
          <input type="text" id="nom" name="nom" required value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">
        </div>
      </div>

      <div class="field">
        <label for="email">Adresse email</label>
        <input type="email" id="email" name="email" required autocomplete="email"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
      </div>

      <div class="field-row-2">
        <div class="field">
          <label for="password">Mot de passe <span class="hint">(8 car. min.)</span></label>
          <input type="password" id="password" name="password" required autocomplete="new-password">
        </div>
        <div class="field">
          <label for="password_confirm">Confirmer le mot de passe</label>
          <input type="password" id="password_confirm" name="password_confirm" required>
        </div>
      </div>

      <!-- Champs médecin (masqués par défaut) -->
      <div id="medecin-fields" style="display:none">
        <div class="field">
          <label for="specialite_id">Spécialité</label>
          <select id="specialite_id" name="specialite_id">
            <option value="">— Choisir —</option>
            <?php foreach ($specialites as $s): ?>
              <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nom']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field-row-2">
          <div class="field">
            <label for="numero_ordre">N° d'ordre médical</label>
            <input type="text" id="numero_ordre" name="numero_ordre">
          </div>
          <div class="field">
            <label for="ville">Ville du cabinet</label>
            <input type="text" id="ville" name="ville">
          </div>
        </div>
        <p class="info-box">Votre compte sera activé après validation par l'administrateur.</p>
      </div>

      <button type="submit" class="btn btn-primary btn-full">Créer mon compte</button>
    </form>

    <p class="auth-switch">Déjà inscrit ? <a href="<?= APP_URL ?>/connexion">Se connecter</a></p>
  </div>
</div>

<script>
(function(){
  const tabs     = document.querySelectorAll('.role-tab');
  const roleField= document.getElementById('role-field');
  const medFields= document.getElementById('medecin-fields');

  tabs.forEach(tab => {
    tab.addEventListener('click', () => {
      tabs.forEach(t => t.classList.remove('active'));
      tab.classList.add('active');
      const role = tab.dataset.role;
      roleField.value = role;
      medFields.style.display = role === 'medecin' ? 'block' : 'none';
    });
  });
})();
</script>
