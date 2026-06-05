<div class="auth-page">
  <div class="auth-card">
    <h1 class="auth-title serif">Nouveau mot de passe</h1>

    <form method="POST" action="<?= APP_URL ?>/reinitialiser-mdp" novalidate>
      <?= csrfField() ?>
      <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

      <div class="field">
        <label for="password">Nouveau mot de passe <span class="hint">(8 car. min.)</span></label>
        <input type="password" id="password" name="password" required autocomplete="new-password">
      </div>
      <div class="field">
        <label for="password_confirm">Confirmer le mot de passe</label>
        <input type="password" id="password_confirm" name="password_confirm" required>
      </div>
      <button type="submit" class="btn btn-primary btn-full">Réinitialiser</button>
    </form>
  </div>
</div>
