<?php
$url = function (array $changements = []) use ($parametres, $sens) {
    $p = array_filter(array_merge($parametres, ['sens' => $sens === 'asc' ? 'asc' : ''], $changements), function ($valeur) { return $valeur !== '' && $valeur !== null; });
    return BASE_URL . '/corbeille' . (empty($p) ? '' : '?' . http_build_query($p));
};
$dateheure = function ($date) {
    $t = strtotime($date);
    return date('d/m/Y', $t) . ' à ' . date('H:i', $t);
};
$liens = function ($e) {
    $n = (int) $e['liens'];
    if ($n === 0) {
        return '';
    }
    return $n . ' réservation' . ($n > 1 ? 's' : '');
};
$filtrees = $filtres['q'] !== '' || $filtres['entite'] !== '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Corbeille – Hôtel Ravinala</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/base.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/components.css">
</head>
<body>
  <?php $actif = 'corbeille'; include __DIR__ . '/inc/navigation.php'; ?>
  <main class="container-xl py-4" id="contenu">
    <div class="page-header">
      <div>
        <nav aria-label="Fil d'Ariane"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= BASE_URL ?>/tableau-de-bord">Accueil</a></li><li class="breadcrumb-item active" aria-current="page">Corbeille</li></ol></nav>
        <h1>Corbeille</h1>
        <p>Clients, réservations et chambres supprimés.</p>
      </div>
    </div>

    <?php if (!empty($succes)) { ?>
    <div class="alert alert-success" role="status">
      <i class="bi bi-check-circle"></i>
      <div><?= htmlspecialchars($succes) ?></div>
    </div>
    <?php } ?>
    <?php if (!empty($erreur)) { ?>
    <div class="alert alert-danger" role="alert">
      <i class="bi bi-exclamation-octagon"></i>
      <div><?= htmlspecialchars($erreur) ?></div>
    </div>
    <?php } ?>

    <div class="alert alert-info">
      <i class="bi bi-info-circle"></i>
      <div>La suppression est <strong>logique</strong> : l'élément est masqué des listes et des recherches mais reste en base avec sa date de suppression. Un gestionnaire peut le restaurer<?= $admin ? ' ; vous pouvez aussi l\'effacer définitivement, sauf s\'il est lié à des réservations' : ' ; seul un administrateur peut l\'effacer définitivement' ?>.</div>
    </div>

    <div class="card overflow-hidden">
      <form class="d-flex flex-wrap gap-2 align-items-center p-3 border-bottom" role="search" method="get" action="<?= BASE_URL ?>/corbeille">
        <?php if ($sens === 'asc') { ?>
        <input type="hidden" name="sens" value="asc">
        <?php } ?>
        <div class="input-group w-auto flex-grow-1">
          <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
          <input class="form-control" type="search" name="q" placeholder="Nom, référence, e-mail" aria-label="Rechercher dans la corbeille" value="<?= htmlspecialchars($filtres['q']) ?>" maxlength="60" data-search-delay>
        </div>
        <label class="visually-hidden" for="fEntite">Type d'élément</label>
        <select class="form-select w-auto" id="fEntite" name="type" data-auto-submit>
          <option value="">Tous les éléments (<?= $total ?>)</option>
          <?php foreach ($entites as $code => $e) { ?>
          <option value="<?= $code ?>"<?= $filtres['entite'] === $code ? ' selected' : '' ?>><?= $e['onglet'] ?> (<?= (int) ($comptes[$code] ?? 0) ?>)</option>
          <?php } ?>
        </select>
        <button class="btn btn-light" type="submit"><i class="bi bi-search"></i>Rechercher</button>
      </form>

      <?php if (empty($elements)) { ?>
      <div class="empty-state">
        <span class="fob fob-lg fob-libre"><i class="bi <?= $filtrees ? 'bi-search' : 'bi-trash3' ?>"></i></span>
        <h2 class="h3"><?= $filtrees ? 'Aucun élément trouvé' : 'La corbeille est vide' ?></h2>
        <p><?= $filtrees ? 'Aucun élément supprimé ne correspond à ces critères. Modifiez la recherche ou changez de type.' : 'Les clients, réservations et chambres supprimés apparaîtront ici.' ?></p>
        <?php if ($filtrees) { ?>
        <a href="<?= BASE_URL ?>/corbeille" class="btn btn-light">Voir toute la corbeille</a>
        <?php } ?>
      </div>
      <?php } else { ?>
      <div class="table-responsive">
        <table class="table table-hover">
          <thead>
            <tr>
              <th scope="col">Élément</th>
              <th scope="col">Type</th>
              <th scope="col">Supprimé par</th>
              <th scope="col" aria-sort="<?= $sens === 'asc' ? 'ascending' : 'descending' ?>"><a href="<?= $url(['sens' => $sens === 'asc' ? '' : 'asc']) ?>" class="th-sort active">Supprimé le <i class="bi <?= $sens === 'asc' ? 'bi-arrow-up' : 'bi-arrow-down' ?>"></i></a></th>
              <th scope="col">Données liées</th>
              <th scope="col"><span class="visually-hidden">Actions</span></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($elements as $e) { ?>
            <?php
            $type = $entites[$e['entite']];
            $action = BASE_URL . '/corbeille/' . $e['entite'] . '/' . (int) $e['id'];
            $lie = $liens($e);
            $par = trim(($e['supprime_par_prenom'] ?? '') . ' ' . mb_substr($e['supprime_par_nom'] ?? '', 0, 1) . (($e['supprime_par_nom'] ?? '') !== '' ? '.' : ''));
            ?>
            <tr>
              <td><span class="cell-main"><?= htmlspecialchars($e['libelle']) ?></span><span class="cell-sub"><?= htmlspecialchars($e['complement']) ?></span></td>
              <td><span class="badge bg-secondary-subtle text-secondary-emphasis"><i class="bi <?= $type['icone'] ?>"></i><?= $type['libelle'] ?></span></td>
              <td><?= $par !== '' ? htmlspecialchars($par) : '<span class="text-body-secondary">Compte supprimé</span>' ?></td>
              <td><?= $dateheure($e['supprime_le']) ?></td>
              <td><?= $lie !== '' ? '<i class="bi bi-link-45deg"></i> ' . $lie : '<span class="text-body-secondary">Aucune</span>' ?></td>
              <td>
                <div class="row-actions">
                  <form method="post" action="<?= $action ?>">
                    <input type="hidden" name="_method" value="PUT">
                    <input type="hidden" name="jeton" value="<?= htmlspecialchars($jeton) ?>">
                    <button class="btn btn-sm btn-light" type="submit" data-loading="Restauration…"><i class="bi bi-arrow-counterclockwise"></i>Restaurer</button>
                  </form>
                  <?php if ($admin) { ?>
                  <form method="post" action="<?= $action ?>">
                    <input type="hidden" name="_method" value="DELETE">
                    <input type="hidden" name="jeton" value="<?= htmlspecialchars($jeton) ?>">
                    <button class="btn btn-sm btn-ghost btn-icon text-danger" type="button" data-confirm-delete data-definitive data-type="<?= mb_strtolower($type['libelle']) ?>" data-name="<?= htmlspecialchars($e['libelle']) ?>"<?= $lie !== '' ? ' data-blocked data-linked="' . $lie . ' ' . ((int) $e['liens'] > 1 ? 'utilisent' : 'utilise') . ' cet élément. Elles sont gardées pour l\'historique et la comptabilité : il ne peut pas être effacé, seulement restauré."' : ' data-linked="' . ($e['entite'] === 'reservation' ? 'Les lignes de la réservation (chambres et prix) seront effacées avec elle.' : 'Aucune réservation n\'est liée à cet élément.') . '"' ?> aria-label="Supprimer définitivement <?= htmlspecialchars($e['libelle']) ?>"><i class="bi bi-x-octagon"></i></button>
                  </form>
                  <?php } ?>
                </div>
              </td>
            </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-2 border-top small text-body-secondary"><span><?= count($elements) ?> élément<?= count($elements) > 1 ? 's' : '' ?><?= $filtrees ? ' trouvé' . (count($elements) > 1 ? 's' : '') . ' sur ' . $total : ' dans la corbeille' ?></span></div>
      <?php } ?>
    </div>
  </main>
  <footer class="app-footer">
    <div class="container-xl py-3 d-flex flex-wrap justify-content-between gap-2">
      <span><strong>Hôtel Ravinala</strong>, rue Rainandriamampandry, Antananarivo</span>
      <span>Version 1.0</span>
    </div>
  </footer>
  <?php if ($admin) { include __DIR__ . '/inc/confirmation-suppression.php'; } ?>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
