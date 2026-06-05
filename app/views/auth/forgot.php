<div class="auth-page">
  <div class="auth-card">
    <h1 class="auth-title serif">Mot de passe oublié</h1>
    <p class="auth-sub">Entrez votre email, nous vous enverrons un lien de réinitialisation.</p>

    <form method="POST" action="<?= APP_URL ?>/mot-de-passe-oublie" novalidate>
      <?= csrfField() ?>
      <div class="field">
        <label for="email">Adresse email</label>
        <input type="email" id="email" name="email" required autocomplete="email">
      </div>
      <button type="submit" class="btn btn-primary btn-full">Envoyer le lien</button>
    </form>

    <p class="auth-switch"><a href="<?= APP_URL ?>/connexion">← Retour à la connexion</a></p>
  </div>
</div>
