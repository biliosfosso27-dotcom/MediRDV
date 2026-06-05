<div class="auth-page">
  <div class="auth-card">
    <h1 class="auth-title serif">Connexion</h1>
    <p class="auth-sub">Accédez à votre espace MediRDV</p>

    <form method="POST" action="<?= APP_URL ?>/connexion" novalidate id="login-form">
      <?= csrfField() ?>

      <div class="field">
        <label for="email">Adresse email</label>
        <input type="email" id="email" name="email" required autocomplete="email"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
      </div>

      <div class="field">
        <label for="password">Mot de passe</label>
        <input type="password" id="password" name="password" required autocomplete="current-password">
      </div>

      <div class="field-row">
        <label class="checkbox-label">
          <input type="checkbox" name="remember" value="1"> Se souvenir de moi
        </label>
        <a href="<?= APP_URL ?>/mot-de-passe-oublie" class="link-muted">Mot de passe oublié ?</a>
      </div>

      <button type="submit" class="btn btn-primary btn-full">Se connecter</button>
    </form>

    <p class="auth-switch">Pas encore de compte ? <a href="<?= APP_URL ?>/inscription">S'inscrire</a></p>
  </div>
</div>
