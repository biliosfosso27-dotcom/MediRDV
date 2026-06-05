<?php
// Créer le dossier si nécessaire (la vue sera dans app/views/home/)
?>
<!-- ============ HERO ============ -->
<section class="hero">
  <div class="hero-text">
    <h1 class="serif">Votre santé,<br>simplifiée.</h1>
    <p>Prenez rendez-vous avec un médecin en 2 minutes, depuis votre téléphone ou ordinateur.</p>
    <div class="hero-actions">
      <a href="<?= APP_URL ?>/inscription" class="btn btn-white">Prendre un RDV</a>
      <a href="<?= APP_URL ?>/connexion"   class="btn btn-ghost">Se connecter</a>
    </div>
  </div>
  <div class="hero-art"><span>// cabinet médical · Yaoundé · Douala</span></div>
</section>

<!-- ============ SPÉCIALITÉS ============ -->
<div class="section-label">Spécialités disponibles</div>
<div class="spec-rail">
  <?php foreach ($specialites as $s): ?>
  <a href="<?= APP_URL ?>/inscription" class="spec-card">
    <div class="spec-ico">
      <?= htmlspecialchars($s['icone'] ?? '🏥') ?>
    </div>
    <div class="spec-name"><?= htmlspecialchars($s['nom']) ?></div>
  </a>
  <?php endforeach; ?>
</div>

<!-- ============ MÉDECINS ============ -->
<div class="section-label">Médecins disponibles aujourd'hui</div>
<div class="doc-grid">
  <?php foreach ($medecins as $m): ?>
  <article class="doc-card">
    <div class="doc-avatar">
      <?php if ($m['photo']): ?>
        <img src="<?= APP_URL ?>/public/uploads/avatars/<?= htmlspecialchars($m['photo']) ?>" alt="">
      <?php else: ?>
        <?= strtoupper(substr($m['prenom'], 0, 1) . substr($m['nom'], 0, 1)) ?>
      <?php endif; ?>
    </div>
    <div class="doc-info">
      <div class="doc-name">Dr. <?= htmlspecialchars($m['prenom'] . ' ' . $m['nom']) ?></div>
      <div class="doc-spec"><?= htmlspecialchars($m['specialite_nom']) ?> · <?= htmlspecialchars($m['ville'] ?? '') ?></div>
      <?php if ($m['tarif']): ?>
        <div class="doc-price"><?= number_format((float)$m['tarif'], 0, ',', ' ') ?> FCFA</div>
      <?php endif; ?>
    </div>
    <a href="<?= APP_URL ?>/connexion" class="btn btn-primary btn-sm">RDV</a>
  </article>
  <?php endforeach; ?>
</div>

<!-- ============ CTA INSCRIPTION ============ -->
<section class="cta-band">
  <h2 class="serif">Rejoignez MediRDV aujourd'hui</h2>
  <p>Patients et médecins — créez votre compte gratuitement.</p>
  <a href="<?= APP_URL ?>/inscription" class="btn btn-white">Créer un compte</a>
</section>
