<?php
$fmtTarif = fn(?float $t) => $t ? number_format($t, 0, ',', ' ') . ' FCFA' : 'NC';
$perPage   = 10;
$nbPages   = $total > 0 ? (int)ceil($total / $perPage) : 1;
$page      = $filters['page'];

// Étoiles fictives : en prod, calculées via notes
$fakeStars = fn(string $nom) => ['★★★★★','★★★★☆'][(crc32($nom) % 2 == 0) ? 0 : 1];
$fakeRate  = fn(string $nom) => number_format(4.2 + (crc32($nom) % 8) / 10, 1);
?>

<div class="search-page">

  <!-- ========== HEADER RECHERCHE ========== -->
  <div class="sp-header">
    <h1 class="serif">Trouver un médecin</h1>
    <p><?= $total ?> médecin<?= $total > 1 ? 's' : '' ?> disponible<?= $total > 1 ? 's' : '' ?></p>
  </div>

  <!-- ========== LAYOUT DESKTOP : sidebar + résultats ========== -->
  <div class="sp-layout">

    <!-- ---- SIDEBAR FILTRES ---- -->
    <aside class="sp-sidebar">
      <form method="GET" action="<?= APP_URL ?>/patient/recherche" id="filter-form">

        <div class="filter-search-wrap">
          <div class="search-field">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="text" name="q" placeholder="Nom, spécialité…" value="<?= htmlspecialchars($filters['q']) ?>" id="search-q">
          </div>
        </div>

        <div class="filter-section">
          <h4>Spécialité</h4>
          <div class="filter-list">
            <button type="button" class="filter-item <?= !$filters['specialite_id'] ? 'active' : '' ?>"
                    data-filter="specialite_id" data-val="">
              Toutes les spécialités
            </button>
            <?php foreach ($specialites as $s): ?>
            <button type="button" class="filter-item <?= $filters['specialite_id'] == $s['id'] ? 'active' : '' ?>"
                    data-filter="specialite_id" data-val="<?= $s['id'] ?>">
              <?= htmlspecialchars($s['nom']) ?>
            </button>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="filter-section">
          <h4>Ville</h4>
          <div class="filter-list">
            <?php foreach (['', 'Yaoundé', 'Douala', 'Bafoussam', 'Garoua'] as $v): ?>
            <button type="button" class="filter-item <?= $filters['ville'] === $v ? 'active' : '' ?>"
                    data-filter="ville" data-val="<?= $v ?>">
              <?= $v ?: 'Toutes les villes' ?>
            </button>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="filter-section">
          <h4>Date souhaitée</h4>
          <input type="date" name="date" class="date-input" value="<?= htmlspecialchars($filters['date']) ?>"
                 min="<?= date('Y-m-d') ?>">
        </div>

        <!-- champs cachés synchronisés par JS -->
        <input type="hidden" name="specialite_id" id="f-specialite" value="<?= (int)$filters['specialite_id'] ?>">
        <input type="hidden" name="ville"          id="f-ville"      value="<?= htmlspecialchars($filters['ville']) ?>">
        <input type="hidden" name="page"           id="f-page"       value="1">

        <button type="submit" class="btn btn-primary btn-full" style="margin-top:12px;">Appliquer</button>
        <a href="<?= APP_URL ?>/patient/recherche" class="btn btn-outline btn-full" style="margin-top:8px;">Réinitialiser</a>
      </form>
    </aside>

    <!-- ---- RÉSULTATS ---- -->
    <div class="sp-results">

      <!-- Chips mobiles -->
      <div class="chips sp-chips">
        <button class="chip <?= !$filters['specialite_id'] ? 'active' : '' ?>"
                data-filter="specialite_id" data-val="">Toutes</button>
        <?php foreach ($specialites as $s): ?>
        <button class="chip <?= $filters['specialite_id'] == $s['id'] ? 'active' : '' ?>"
                data-filter="specialite_id" data-val="<?= $s['id'] ?>">
          <?= htmlspecialchars($s['nom']) ?>
        </button>
        <?php endforeach; ?>
      </div>

      <!-- Barre résumé + tri -->
      <div class="results-bar">
        <span class="rb-count"><b><?= $total ?></b> médecin<?= $total > 1 ? 's' : '' ?> trouvé<?= $total > 1 ? 's' : '' ?></span>
      </div>

      <!-- Liste médecins -->
      <?php if ($medecins): ?>
      <div class="medecin-list" id="medecin-list">
        <?php foreach ($medecins as $m): ?>
        <article class="doc-list-card">
          <!-- Avatar -->
          <div class="doc-avatar dlc-avatar">
            <?php if ($m['photo']): ?>
              <img src="<?= APP_URL ?>/public/uploads/avatars/<?= htmlspecialchars($m['photo']) ?>" alt="">
            <?php else: ?>
              <?= strtoupper(substr($m['prenom'],0,1).substr($m['nom'],0,1)) ?>
            <?php endif; ?>
          </div>

          <!-- Infos -->
          <div class="dlc-info">
            <div class="dlc-name">Dr. <?= htmlspecialchars($m['prenom'] . ' ' . $m['nom']) ?></div>
            <div class="dlc-spec"><?= htmlspecialchars($m['specialite_nom']) ?>
              <?php if ($m['ville']): ?> · <span class="dlc-city"><?= htmlspecialchars($m['ville']) ?></span><?php endif; ?>
            </div>
            <div class="doc-meta">
              <span class="stars"><?= $fakeStars($m['nom']) ?></span>
              <span class="rate"><?= $fakeRate($m['nom']) ?></span>
              <span class="sep">·</span>
              <span class="status-ok">Disponible</span>
            </div>
            <?php if ($m['adresse_cabinet']): ?>
            <div class="dlc-addr">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 13-8 13s-8-7-8-13a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/></svg>
              <?= htmlspecialchars($m['adresse_cabinet']) ?>
            </div>
            <?php endif; ?>
          </div>

          <!-- Tarif + CTA -->
          <div class="dlc-right">
            <?php if ($m['tarif']): ?>
            <div class="dlc-price"><?= $fmtTarif((float)$m['tarif']) ?></div>
            <?php endif; ?>
            <a href="<?= APP_URL ?>/patient/medecin/<?= $m['id'] ?>" class="btn btn-primary btn-sm">
              Prendre RDV
            </a>
          </div>
        </article>
        <?php endforeach; ?>
      </div>

      <!-- Pagination -->
      <?php if ($nbPages > 1): ?>
      <div class="pagination">
        <?php if ($page > 1): ?>
        <a href="?<?= http_build_query(array_merge($filters, ['page' => $page - 1])) ?>" class="page-btn">‹</a>
        <?php endif; ?>

        <?php for ($p = max(1, $page - 2); $p <= min($nbPages, $page + 2); $p++): ?>
        <a href="?<?= http_build_query(array_merge($filters, ['page' => $p])) ?>"
           class="page-btn <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
        <?php endfor; ?>

        <?php if ($page < $nbPages): ?>
        <a href="?<?= http_build_query(array_merge($filters, ['page' => $page + 1])) ?>" class="page-btn">›</a>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <?php else: ?>
      <div class="empty-state" style="padding:60px 20px;">
        <div class="es-icon">🔍</div>
        <p>Aucun médecin ne correspond à vos critères.</p>
        <a href="<?= APP_URL ?>/patient/recherche" class="btn btn-outline btn-sm">Réinitialiser les filtres</a>
      </div>
      <?php endif; ?>
    </div><!-- /sp-results -->
  </div><!-- /sp-layout -->
</div>

<script>
// Synchronisation des filtres sidebar ↔ chips mobiles
document.querySelectorAll('[data-filter]').forEach(btn => {
  btn.addEventListener('click', () => {
    const key = btn.dataset.filter;
    const val = btn.dataset.val;

    // Mettre à jour l'input caché
    const input = document.getElementById('f-' + key);
    if (input) input.value = val;

    // Mettre à jour l'état actif de TOUS les boutons du même groupe
    document.querySelectorAll(`[data-filter="${key}"]`).forEach(b => {
      b.classList.toggle('active', b.dataset.val === val);
    });

    // Soumettre le formulaire
    document.getElementById('filter-form').submit();
  });
});

// Recherche textuelle avec debounce
let searchTimer;
const searchQ = document.getElementById('search-q');
if (searchQ) {
  searchQ.addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => document.getElementById('filter-form').submit(), 500);
  });
}
</script>
