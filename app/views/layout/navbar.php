<?php $user = currentUser(); $role = currentRole(); ?>
<header class="navbar">
  <div class="navbar-inner">
    <a href="<?= APP_URL ?>/" class="logo">Medi<b>RDV</b></a>

    <!-- Navigation principale selon le rôle -->
    <nav class="topnav" id="topnav">
      <?php if (!$user): ?>
        <a href="<?= APP_URL ?>/">Accueil</a>
        <a href="<?= APP_URL ?>/connexion" class="btn-nav-outline">Connexion</a>
        <a href="<?= APP_URL ?>/inscription" class="btn-nav-primary">Inscription</a>

      <?php elseif ($role === 'patient'): ?>
        <a href="<?= APP_URL ?>/patient/dashboard">Tableau de bord</a>
        <a href="<?= APP_URL ?>/patient/recherche">Rechercher un médecin</a>
        <a href="<?= APP_URL ?>/patient/rdv">Mes RDV</a>

      <?php elseif ($role === 'medecin'): ?>
        <a href="<?= APP_URL ?>/medecin/dashboard">Tableau de bord</a>
        <a href="<?= APP_URL ?>/medecin/agenda">Agenda</a>
        <a href="<?= APP_URL ?>/medecin/disponibilites">Disponibilités</a>

      <?php elseif ($role === 'admin'): ?>
        <a href="<?= APP_URL ?>/admin/dashboard">Dashboard</a>
        <a href="<?= APP_URL ?>/admin/medecins">Médecins</a>
        <a href="<?= APP_URL ?>/admin/patients">Patients</a>
        <a href="<?= APP_URL ?>/admin/statistiques">Statistiques</a>
      <?php endif; ?>
    </nav>

    <?php if ($user): ?>
    <div class="navbar-user">
      <span class="user-name"><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></span>
      <a href="<?= APP_URL ?>/<?= $role ?>/profil" class="avatar-pill">
        <?php if ($user['photo']): ?>
          <img src="<?= htmlspecialchars(APP_URL . '/public/uploads/avatars/' . $user['photo']) ?>" alt="Photo">
        <?php else: ?>
          <?= strtoupper(substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1)) ?>
        <?php endif; ?>
      </a>
      <a href="<?= APP_URL ?>/deconnexion" class="btn-nav-ghost">Déconnexion</a>
    </div>
    <?php endif; ?>

    <button class="hamburger" id="hamburger" aria-label="Menu" aria-expanded="false">
      <span></span><span></span><span></span>
    </button>
  </div>
</header>
