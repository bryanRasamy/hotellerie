<?php
$url = function (array $changements = []) use ($parametres) {
    $p = array_filter(array_merge($parametres, $changements), function ($valeur) { return $valeur !== '' && $valeur !== null; });
    return BASE_URL . '/clients' . (empty($p) ? '' : '?' . http_build_query($p));
};
$lientri = function ($colonne) use ($url, $tri, $sens) {
    $actif = $tri === $colonne;
    return $url(['tri' => $colonne === 'client' ? '' : $colonne, 'sens' => $actif && $sens === 'asc' ? 'desc' : '', 'page' => null]);
};
$icone = function ($colonne) use ($tri, $sens) {
    if ($tri !== $colonne) {
        return 'bi-arrow-down-up';
    }
    return $sens === 'asc' ? 'bi-arrow-up' : 'bi-arrow-down';
};
$ariasort = function ($colonne) use ($tri, $sens) {
    return $tri === $colonne ? ' aria-sort="' . ($sens === 'asc' ? 'ascending' : 'descending') . '"' : '';
};
$ar = function ($montant) { return number_format((int) $montant, 0, ',', ' ') . ' Ar'; };
$initialesde = function ($c) {
    return mb_strtoupper(mb_substr($c['prenom'] !== '' ? $c['prenom'] : $c['nom'], 0, 1) . mb_substr($c['nom'], 0, 1));
};
$filtresactifs = [];
if ($filtres['q'] !== '') {
    $filtresactifs[] = ['Recherche : « ' . $filtres['q'] . ' »', 'q'];
}
if ($filtres['pays'] !== '') {
    $filtresactifs[] = ['Pays : ' . $filtres['pays'], 'pays'];
}
if ($filtres['fidelite'] !== '') {
    $filtresactifs[] = [$fidelites[$filtres['fidelite']], 'fidelite'];
}
$debut = $total === 0 ? 0 : ($page - 1) * $par + 1;
$fin = min($page * $par, $total);
$premiere = max(1, min($page - 2, $pages - 4));
$derniere = min($pages, $premiere + 4);
$nouveaux = (int) $resume['nouveaux'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Clients – Hôtel Ravinala</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/base.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/components.css">
</head>
<body>
  <?php $actif = 'clients'; include __DIR__ . '/inc/navigation.php'; ?>
  <main class="container-xl py-4" id="contenu">
    <div class="page-header">
      <div>
        <nav aria-label="Fil d'Ariane"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= BASE_URL ?>/tableau-de-bord">Accueil</a></li><li class="breadcrumb-item active" aria-current="page">Clients</li></ol></nav>
        <h1>Clients</h1>
        <p><?= (int) $resume['total'] ?> client<?= $resume['total'] > 1 ? 's' : '' ?><?= $nouveaux > 0 ? ', dont ' . $nouveaux . ' nouveau' . ($nouveaux > 1 ? 'x' : '') . ' ce mois-ci' : '' ?></p>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a href="<?= BASE_URL ?>/clients/ajouter" class="btn btn-primary"><i class="bi bi-person-plus"></i>Nouveau client</a>
      </div>
    </div>

    <?php if (!empty($succes)) { ?>
    <div class="alert alert-success" role="status">
      <i class="bi bi-check-circle"></i>
      <div><?= htmlspecialchars($succes) ?></div>
    </div>
    <?php } ?>

    <div class="card overflow-hidden">
      <form class="d-flex flex-wrap gap-2 align-items-center p-3 border-bottom" role="search" method="get" action="<?= BASE_URL ?>/clients">
        <?php foreach (['tri', 'sens', 'par'] as $cle) { ?>
        <?php if (isset($parametres[$cle])) { ?>
        <input type="hidden" name="<?= $cle ?>" value="<?= htmlspecialchars($parametres[$cle]) ?>">
        <?php } ?>
        <?php } ?>
        <div class="input-group w-auto flex-grow-1">
          <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
          <input class="form-control" type="search" name="q" placeholder="Nom, e-mail ou téléphone" aria-label="Rechercher un client" value="<?= htmlspecialchars($filtres['q']) ?>" maxlength="100" id="fRecherche" data-search-delay>
        </div>
        <label class="visually-hidden" for="fPays">Pays</label>
        <select class="form-select w-auto" id="fPays" name="pays" data-auto-submit>
          <option value="">Tous les pays</option>
          <?php foreach ($listepays as $p) { ?>
          <option<?= $filtres['pays'] === $p ? ' selected' : '' ?>><?= htmlspecialchars($p) ?></option>
          <?php } ?>
        </select>
        <label class="visually-hidden" for="fFidelite">Fidélité</label>
        <select class="form-select w-auto" id="fFidelite" name="fidelite" data-auto-submit>
          <option value="">Tous les clients</option>
          <?php foreach ($fidelites as $code => $libelle) { ?>
          <option value="<?= $code ?>"<?= $filtres['fidelite'] === $code ? ' selected' : '' ?>><?= $libelle ?></option>
          <?php } ?>
        </select>
        <button class="btn btn-light" type="submit"><i class="bi bi-search"></i>Rechercher</button>
      </form>
      <?php if (!empty($filtresactifs)) { ?>
      <div class="d-flex flex-wrap gap-2 align-items-center px-3 py-2 border-bottom small">
        <span class="text-muted">Filtres actifs :</span>
        <?php foreach ($filtresactifs as $f) { ?>
        <span class="badge bg-primary-subtle text-primary-emphasis d-inline-flex align-items-center gap-1"><?= htmlspecialchars($f[0]) ?><a href="<?= $url([$f[1] => null, 'page' => null]) ?>" class="text-reset lh-1" aria-label="Retirer le filtre"><i class="bi bi-x"></i></a></span>
        <?php } ?>
        <a href="<?= $url(['q' => null, 'pays' => null, 'fidelite' => null, 'page' => null]) ?>" class="ms-1">Tout effacer</a>
      </div>
      <?php } ?>

      <?php if (empty($clients)) { ?>
      <div class="empty-state">
        <span class="fob fob-lg fob-libre"><i class="bi bi-search"></i></span>
        <h2 class="h3">Aucun client trouvé</h2>
        <p>Aucun client ne correspond à ces critères. Modifiez la recherche ou retirez un filtre.</p>
        <a href="<?= BASE_URL ?>/clients" class="btn btn-light">Voir tous les clients</a>
      </div>
      <?php } else { ?>
      <div class="table-responsive">
        <table class="table table-hover">
          <thead>
            <tr>
              <th scope="col"<?= $ariasort('client') ?>><a href="<?= $lientri('client') ?>" class="th-sort<?= $tri === 'client' ? ' active' : '' ?>">Client <i class="bi <?= $icone('client') ?>"></i></a></th>
              <th scope="col">Téléphone</th>
              <th scope="col"<?= $ariasort('pays') ?>><a href="<?= $lientri('pays') ?>" class="th-sort<?= $tri === 'pays' ? ' active' : '' ?>">Pays <i class="bi <?= $icone('pays') ?>"></i></a></th>
              <th scope="col" class="text-center"<?= $ariasort('sejours') ?>><a href="<?= $lientri('sejours') ?>" class="th-sort<?= $tri === 'sejours' ? ' active' : '' ?>">Séjours <i class="bi <?= $icone('sejours') ?>"></i></a></th>
              <th scope="col"<?= $ariasort('dernier') ?>><a href="<?= $lientri('dernier') ?>" class="th-sort<?= $tri === 'dernier' ? ' active' : '' ?>">Dernier séjour <i class="bi <?= $icone('dernier') ?>"></i></a></th>
              <th scope="col" class="text-end"<?= $ariasort('total') ?>><a href="<?= $lientri('total') ?>" class="th-sort<?= $tri === 'total' ? ' active' : '' ?>">Total dépensé <i class="bi <?= $icone('total') ?>"></i></a></th>
              <th scope="col"><span class="visually-hidden">Actions</span></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($clients as $c) { ?>
            <?php $nomclient = trim($c['prenom'] . ' ' . $c['nom']); ?>
            <tr>
              <td><div class="d-flex align-items-center gap-2"><span class="avatar"><?= htmlspecialchars($initialesde($c)) ?></span><div><a href="<?= BASE_URL ?>/clients/<?= $c['id'] ?>" class="cell-main"><?= htmlspecialchars($nomclient) ?></a><span class="cell-sub"><?= htmlspecialchars($c['email']) ?></span></div></div></td>
              <td><?= htmlspecialchars($c['telephone']) ?></td>
              <td><?= htmlspecialchars($c['pays']) ?></td>
              <td class="text-center tabular"><?= $c['nbr_sejours'] ?></td>
              <td><?= $c['dernier_sejour'] ? date('d/m/Y', strtotime($c['dernier_sejour'])) : '<span class="text-body-secondary">—</span>' ?></td>
              <td class="text-end tabular fw-semibold"><?= $ar($c['total_depense']) ?></td>
              <td><div class="row-actions"><a href="<?= BASE_URL ?>/clients/<?= $c['id'] ?>" class="btn btn-sm btn-ghost btn-icon" aria-label="Voir <?= htmlspecialchars($nomclient) ?>" title="Voir"><i class="bi bi-eye"></i></a></div></td>
            </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
      <?php } ?>

      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-2 border-top small text-body-secondary">
        <form class="d-flex align-items-center gap-2" method="get" action="<?= BASE_URL ?>/clients">
          <?php foreach ($parametres as $cle => $valeur) { ?>
          <?php if ($cle !== 'par' && $cle !== 'page') { ?>
          <input type="hidden" name="<?= htmlspecialchars($cle) ?>" value="<?= htmlspecialchars($valeur) ?>">
          <?php } ?>
          <?php } ?>
          <span>Affichage de <strong><?= $debut ?></strong> à <strong><?= $fin ?></strong> sur <strong><?= $total ?></strong> client<?= $total > 1 ? 's' : '' ?></span>
          <label class="visually-hidden" for="perPage">Lignes par page</label>
          <select class="form-select form-select-sm w-auto" id="perPage" name="par" data-auto-submit>
            <?php foreach ($parpage as $n) { ?>
            <option value="<?= $n ?>"<?= $n === $par ? ' selected' : '' ?>><?= $n ?> par page</option>
            <?php } ?>
          </select>
          <noscript><button class="btn btn-light btn-sm" type="submit">OK</button></noscript>
        </form>
        <?php if ($pages > 1) { ?>
        <nav aria-label="Pagination">
          <ul class="pagination pagination-sm mb-0">
            <li class="page-item<?= $page === 1 ? ' disabled' : '' ?>"><a class="page-link" href="<?= $url(['page' => $page > 2 ? $page - 1 : null]) ?>" aria-label="Page précédente"><i class="bi bi-chevron-left"></i></a></li>
            <?php for ($i = $premiere; $i <= $derniere; $i++) { ?>
            <li class="page-item<?= $i === $page ? ' active' : '' ?>"><a class="page-link" href="<?= $url(['page' => $i > 1 ? $i : null]) ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a></li>
            <?php } ?>
            <li class="page-item<?= $page === $pages ? ' disabled' : '' ?>"><a class="page-link" href="<?= $url(['page' => min($page + 1, $pages)]) ?>" aria-label="Page suivante"><i class="bi bi-chevron-right"></i></a></li>
          </ul>
        </nav>
        <?php } ?>
      </div>
    </div>
  </main>
  <footer class="app-footer">
    <div class="container-xl py-3 d-flex flex-wrap justify-content-between gap-2">
      <span><strong>Hôtel Ravinala</strong>, rue Rainandriamampandry, Antananarivo</span>
      <span>Version 1.0</span>
    </div>
  </footer>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
