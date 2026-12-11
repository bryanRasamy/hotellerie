<?php
$url = function (array $changements = []) use ($parametres) {
    $p = array_filter(array_merge($parametres, $changements), function ($valeur) { return $valeur !== '' && $valeur !== null; });
    return BASE_URL . '/reservations' . (empty($p) ? '' : '?' . http_build_query($p));
};
$lientri = function ($colonne) use ($url, $tri, $sens) {
    $actif = $tri === $colonne;
    return $url(['tri' => $colonne === 'sejour' ? '' : $colonne, 'sens' => $actif && $sens === 'asc' ? '' : 'asc', 'page' => null]);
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
$jj_mm = function ($date) { return substr($date, 8, 2) . '/' . substr($date, 5, 2); };
$ar = function ($montant) { return number_format((int) $montant, 0, ',', ' ') . ' Ar'; };
$moisfr = ['01' => 'janvier', '02' => 'février', '03' => 'mars', '04' => 'avril', '05' => 'mai', '06' => 'juin', '07' => 'juillet', '08' => 'août', '09' => 'septembre', '10' => 'octobre', '11' => 'novembre', '12' => 'décembre'];
$filtresactifs = [];
if ($filtres['q'] !== '') {
    $filtresactifs[] = ['Recherche : « ' . $filtres['q'] . ' »', 'q'];
}
if ($filtres['mois'] !== '') {
    $filtresactifs[] = ['Arrivée : ' . $moisfr[substr($filtres['mois'], 5, 2)] . ' ' . substr($filtres['mois'], 0, 4), 'mois'];
}
if ($filtres['type'] !== '') {
    $filtresactifs[] = ['Type : ' . $types[(int) $filtres['type']], 'type'];
}
$debut = $total === 0 ? 0 : ($page - 1) * $par + 1;
$fin = min($page * $par, $total);
$premiere = max(1, min($page - 2, $pages - 4));
$derniere = min($pages, $premiere + 4);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Réservations – Hôtel Ravinala</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/base.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/components.css">
</head>
<body>
  <?php $actif = 'reservations'; include __DIR__ . '/inc/navigation.php'; ?>
  <main class="container-xl py-4" id="contenu">
    <div class="page-header">
      <div>
        <nav aria-label="Fil d'Ariane"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= BASE_URL ?>/tableau-de-bord">Accueil</a></li><li class="breadcrumb-item active" aria-current="page">Réservations</li></ol></nav>
        <h1>Réservations</h1>
        <p><?= $totalreservations ?> réservation<?= $totalreservations > 1 ? 's' : '' ?> enregistrée<?= $totalreservations > 1 ? 's' : '' ?></p>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a href="<?= BASE_URL ?>/reservations/ajouter" class="btn btn-primary"><i class="bi bi-plus-lg"></i>Nouvelle réservation</a>
      </div>
    </div>

    <?php if (!empty($succes)) { ?>
    <div class="alert alert-success" role="status">
      <i class="bi bi-check-circle"></i>
      <div><?= htmlspecialchars($succes) ?></div>
    </div>
    <?php } ?>

    <div class="card overflow-hidden">
      <ul class="nav nav-tabs px-3 pt-2">
        <li class="nav-item"><a class="nav-link<?= $filtres['statut'] === '' ? ' active' : '' ?>"<?= $filtres['statut'] === '' ? ' aria-current="page"' : '' ?> href="<?= $url(['statut' => null, 'page' => null]) ?>">Toutes <span class="badge bg-secondary-subtle text-secondary-emphasis"><?= array_sum($comptes) ?></span></a></li>
        <?php foreach ($statuts as $code => $s) { ?>
        <li class="nav-item"><a class="nav-link<?= $filtres['statut'] === $code ? ' active' : '' ?>"<?= $filtres['statut'] === $code ? ' aria-current="page"' : '' ?> href="<?= $url(['statut' => $code, 'page' => null]) ?>"><?= $s['onglet'] ?> <span class="badge bg-secondary-subtle text-secondary-emphasis"><?= (int) ($comptes[$code] ?? 0) ?></span></a></li>
        <?php } ?>
      </ul>
      <form class="d-flex flex-wrap gap-2 align-items-center p-3 border-bottom" role="search" method="get" action="<?= BASE_URL ?>/reservations">
        <?php foreach (['statut', 'tri', 'sens', 'par'] as $cle) { ?>
        <?php if (isset($parametres[$cle])) { ?>
        <input type="hidden" name="<?= $cle ?>" value="<?= htmlspecialchars($parametres[$cle]) ?>">
        <?php } ?>
        <?php } ?>
        <div class="input-group w-auto flex-grow-1">
          <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
          <input class="form-control" type="search" name="q" placeholder="Référence ou nom du client" aria-label="Rechercher une réservation" value="<?= htmlspecialchars($filtres['q']) ?>" maxlength="100" id="fRecherche" data-search-delay>
        </div>
        <label class="visually-hidden" for="fArrivee">Mois d'arrivée</label>
        <input class="form-control w-auto" type="month" id="fArrivee" name="mois" value="<?= htmlspecialchars($filtres['mois']) ?>" data-auto-submit>
        <label class="visually-hidden" for="fType">Type de chambre</label>
        <select class="form-select w-auto" id="fType" name="type" data-auto-submit>
          <option value="">Tous les types</option>
          <?php foreach ($types as $id => $nom) { ?>
          <option value="<?= $id ?>"<?= $filtres['type'] === (string) $id ? ' selected' : '' ?>><?= htmlspecialchars($nom) ?></option>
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
        <a href="<?= $url(['q' => null, 'mois' => null, 'type' => null, 'page' => null]) ?>" class="ms-1">Tout effacer</a>
      </div>
      <?php } ?>

      <?php if (empty($reservations)) { ?>
      <div class="empty-state">
        <span class="fob fob-lg fob-libre"><i class="bi bi-search"></i></span>
        <h2 class="h3">Aucune réservation trouvée</h2>
        <p>Aucune réservation ne correspond à ces critères. Modifiez la recherche ou retirez un filtre.</p>
        <a href="<?= BASE_URL ?>/reservations" class="btn btn-light">Voir toutes les réservations</a>
      </div>
      <?php } else { ?>
      <div class="table-responsive">
        <table class="table table-hover">
          <thead>
            <tr>
              <th scope="col"<?= $ariasort('reference') ?>><a href="<?= $lientri('reference') ?>" class="th-sort<?= $tri === 'reference' ? ' active' : '' ?>">Référence <i class="bi <?= $icone('reference') ?>"></i></a></th>
              <th scope="col"<?= $ariasort('client') ?>><a href="<?= $lientri('client') ?>" class="th-sort<?= $tri === 'client' ? ' active' : '' ?>">Client <i class="bi <?= $icone('client') ?>"></i></a></th>
              <th scope="col">Chambre(s)</th>
              <th scope="col"<?= $ariasort('sejour') ?>><a href="<?= $lientri('sejour') ?>" class="th-sort<?= $tri === 'sejour' ? ' active' : '' ?>">Séjour <i class="bi <?= $icone('sejour') ?>"></i></a></th>
              <th scope="col" class="text-end"<?= $ariasort('montant') ?>><a href="<?= $lientri('montant') ?>" class="th-sort<?= $tri === 'montant' ? ' active' : '' ?>">Montant <i class="bi <?= $icone('montant') ?>"></i></a></th>
              <th scope="col">Statut</th>
              <th scope="col"><span class="visually-hidden">Actions</span></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($reservations as $r) { ?>
            <?php
            $chambres = $r['chambres'] ? array_map(function ($c) { return explode('|', $c, 2); }, explode(';', $r['chambres'])) : [];
            $s = $statuts[$r['statut']];
            $annulee = $r['statut'] === 'annulee';
            $nomclient = trim($r['client_prenom'] . ' ' . $r['client_nom']);
            ?>
            <tr>
              <td><a href="<?= BASE_URL ?>/reservations/<?= $r['id'] ?>" class="cell-main"><?= htmlspecialchars($r['reference']) ?></a><span class="cell-sub">créée le <?= $jj_mm($r['date_reservation']) ?>/<?= substr($r['date_reservation'], 2, 2) ?></span></td>
              <td><?php if ($r['client_supprime_le'] === null) { ?><a href="<?= BASE_URL ?>/clients/<?= $r['id_client'] ?>" class="cell-main"><?= htmlspecialchars($nomclient) ?></a><?php } else { ?><span class="cell-main"><?= htmlspecialchars($nomclient) ?> <i class="bi bi-trash3 text-body-secondary" title="Fiche client supprimée" aria-label="Fiche client supprimée"></i></span><?php } ?><span class="cell-sub"><?= htmlspecialchars($r['client_telephone'] !== '' ? $r['client_telephone'] : $r['client_email']) ?></span></td>
              <td>
                <span class="d-inline-flex align-items-center gap-2">
                  <?php foreach ($chambres as $c) { ?>
                  <span class="fob" title="<?= htmlspecialchars($c[1]) ?>"><?= htmlspecialchars($c[0]) ?></span>
                  <?php } ?>
                  <?php if (count($chambres) === 1) { ?>
                  <span><?= htmlspecialchars(preg_replace('/^(Chambre|Suite) /', '', $chambres[0][1])) ?></span>
                  <?php } ?>
                </span>
              </td>
              <td><?= $jj_mm($r['date_arrivee']) ?> → <?= $jj_mm($r['date_depart']) ?><?= substr($r['date_arrivee'], 0, 4) !== date('Y') ? ' ' . substr($r['date_arrivee'], 0, 4) : '' ?><span class="cell-sub"><?= $r['nuits'] ?> nuit<?= $r['nuits'] > 1 ? 's' : '' ?>, <?= $r['nbr_personne'] ?> pers.</span></td>
              <td class="text-end tabular <?= $annulee ? 'text-muted text-decoration-line-through' : 'fw-semibold' ?>"><?= $ar($r['montant']) ?></td>
              <td><span class="badge <?= $s['classe'] ?>"><i class="bi <?= $s['icone'] ?>"></i><?= $s['libelle'] ?></span></td>
              <td><div class="row-actions"><a href="<?= BASE_URL ?>/reservations/<?= $r['id'] ?>" class="btn btn-sm btn-ghost btn-icon" aria-label="Voir <?= htmlspecialchars($r['reference']) ?>" title="Voir"><i class="bi bi-eye"></i></a></div></td>
            </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
      <?php } ?>

      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-2 border-top small text-body-secondary">
        <form class="d-flex align-items-center gap-2" method="get" action="<?= BASE_URL ?>/reservations">
          <?php foreach ($parametres as $cle => $valeur) { ?>
          <?php if ($cle !== 'par' && $cle !== 'page') { ?>
          <input type="hidden" name="<?= htmlspecialchars($cle) ?>" value="<?= htmlspecialchars($valeur) ?>">
          <?php } ?>
          <?php } ?>
          <span>Affichage de <strong><?= $debut ?></strong> à <strong><?= $fin ?></strong> sur <strong><?= $total ?></strong> résultat<?= $total > 1 ? 's' : '' ?></span>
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
