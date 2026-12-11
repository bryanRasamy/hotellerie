<?php
$url = function (array $changements = []) use ($parametres) {
    $p = array_filter(array_merge($parametres, $changements), function ($valeur) { return $valeur !== '' && $valeur !== null; });
    return BASE_URL . '/chambres' . (empty($p) ? '' : '?' . http_build_query($p));
};
$filtresactifs = [];
if ($filtres['q'] !== '') {
    $filtresactifs[] = ['« ' . $filtres['q'] . ' »', ['q' => null]];
}
if ($filtres['type'] !== '') {
    $filtresactifs[] = ['Type : ' . $types[(int) $filtres['type']], ['type' => null]];
}
if ($filtres['statut'] !== '') {
    $filtresactifs[] = [$statuts[$filtres['statut']], ['statut' => null]];
}
if ($filtres['arrivee'] !== '') {
    $filtresactifs[] = ['Libres du ' . date('d/m/Y', strtotime($filtres['arrivee'])) . ' au ' . date('d/m/Y', strtotime($filtres['depart'])), ['arrivee' => null, 'depart' => null]];
}
if ($filtres['personnes'] !== '') {
    $filtresactifs[] = [$filtres['personnes'] . ' personne' . ($filtres['personnes'] > 1 ? 's' : '') . ' et +', ['personnes' => null]];
}
$ar = function ($montant) { return number_format((int) $montant, 0, ',', ' ') . ' Ar'; };
$debut = $total === 0 ? 0 : ($page - 1) * $par + 1;
$fin = min($page * $par, $total);
$premiere = max(1, min($page - 2, $pages - 4));
$derniere = min($pages, $premiere + 4);
$disponibles = (int) $resume['disponibles'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Chambres – Hôtel Ravinala</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/base.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/components.css">
</head>
<body>
  <?php $actif = 'chambres'; include __DIR__ . ($utilisateur ? '/inc/navigation.php' : '/inc/navigation-visiteur.php'); ?>
  <main class="container-xl py-4" id="contenu">
    <div class="page-header">
      <div>
        <nav aria-label="Fil d'Ariane"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= BASE_URL ?><?= !$utilisateur ? '/' : ($gestionnaire ? '/tableau-de-bord' : '/reservations') ?>">Accueil</a></li><li class="breadcrumb-item active" aria-current="page">Chambres</li></ol></nav>
        <h1>Chambres</h1>
        <p><?= (int) $resume['total'] ?> chambre<?= $resume['total'] > 1 ? 's' : '' ?>, dont <?= $disponibles ?> disponible<?= $disponibles > 1 ? 's' : '' ?> ce soir</p>
      </div>
      <?php if ($gestionnaire) { ?>
      <div class="d-flex flex-wrap gap-2">
        <a href="<?= BASE_URL ?>/chambres/ajouter" class="btn btn-primary"><i class="bi bi-plus-lg"></i>Ajouter une chambre</a>
      </div>
      <?php } ?>
    </div>

    <?php if (!empty($succes)) { ?>
    <div class="alert alert-success" role="status">
      <i class="bi bi-check-circle-fill"></i>
      <div><?= htmlspecialchars($succes) ?></div>
    </div>
    <?php } ?>
    <?php if (!empty($erreur)) { ?>
    <div class="alert alert-danger" role="alert">
      <i class="bi bi-exclamation-triangle-fill"></i>
      <div><?= htmlspecialchars($erreur) ?></div>
    </div>
    <?php } ?>

    <div class="row g-3 mb-4">
      <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body"><div class="small text-body-secondary"><i class="bi bi-circle-fill text-success me-1 small"></i>Disponibles</div><div class="h2 mb-0 mt-1"><?= $disponibles ?></div></div></div></div>
      <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body"><div class="small text-body-secondary"><i class="bi bi-circle-fill text-primary me-1 small"></i>Occupées</div><div class="h2 mb-0 mt-1"><?= (int) $resume['occupees'] ?></div></div></div></div>
      <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body"><div class="small text-body-secondary"><i class="bi bi-circle-fill text-warning me-1 small"></i>En maintenance</div><div class="h2 mb-0 mt-1"><?= (int) $resume['maintenance'] ?></div></div></div></div>
      <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body"><div class="small text-body-secondary"><i class="bi bi-circle-fill text-info me-1 small"></i>Prix moyen / nuit</div><div class="h2 mb-0 mt-1"><?= $ar($resume['prix_moyen']) ?></div></div></div></div>
    </div>

    <div class="card mb-3">
      <form class="d-flex flex-wrap gap-2 align-items-center p-3" role="search" method="get" action="<?= BASE_URL ?>/chambres">
        <div class="input-group w-auto flex-grow-1">
          <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
          <input class="form-control" type="search" id="fRecherche" name="q" placeholder="Nom ou numéro de la chambre" aria-label="Rechercher une chambre" value="<?= htmlspecialchars($filtres['q']) ?>" maxlength="60" data-search-delay>
        </div>
        <label class="visually-hidden" for="fType">Type</label>
        <select class="form-select w-auto" id="fType" name="type" data-auto-submit>
          <option value="">Tous les types</option>
          <?php foreach ($types as $id => $nom) { ?>
          <option value="<?= $id ?>"<?= $filtres['type'] === (string) $id ? ' selected' : '' ?>><?= htmlspecialchars($nom) ?></option>
          <?php } ?>
        </select>
        <label class="visually-hidden" for="fCap">Capacité</label>
        <select class="form-select w-auto" id="fCap" name="personnes" data-auto-submit>
          <option value="">Toute capacité</option>
          <?php for ($n = 1; $n <= $maxpersonnes; $n++) { ?>
          <option value="<?= $n ?>"<?= $filtres['personnes'] === (string) $n ? ' selected' : '' ?>><?= $n ?> personne<?= $n > 1 ? 's' : '' ?> et +</option>
          <?php } ?>
        </select>
        <label class="visually-hidden" for="fStatut">Statut</label>
        <select class="form-select w-auto" id="fStatut" name="statut" data-auto-submit>
          <option value="">Tous les statuts</option>
          <?php foreach ($statuts as $code => $libelle) { ?>
          <option value="<?= $code ?>"<?= $filtres['statut'] === $code ? ' selected' : '' ?>><?= htmlspecialchars($libelle) ?></option>
          <?php } ?>
        </select>
        <label class="visually-hidden" for="fTri">Trier par</label>
        <select class="form-select w-auto" id="fTri" name="tri" data-auto-submit>
          <?php foreach ($tris as $code => $libelle) { ?>
          <?php $valeur = $code === 'numero' ? '' : $code; ?>
          <option value="<?= $valeur ?>"<?= $filtres['tri'] === $valeur ? ' selected' : '' ?>><?= htmlspecialchars($libelle) ?></option>
          <?php } ?>
        </select>
        <div class="ms-auto d-flex gap-2">
          <div class="input-group input-group-sm w-auto">
            <span class="input-group-text"><i class="bi bi-calendar-range"></i></span>
            <input class="form-control" type="date" name="arrivee" aria-label="Libre du" min="<?= $datemin ?>" value="<?= htmlspecialchars($filtres['arrivee']) ?>">
            <input class="form-control" type="date" name="depart" aria-label="Libre au" min="<?= $datemin ?>" value="<?= htmlspecialchars($filtres['depart']) ?>">
          </div>
          <button class="btn btn-light btn-sm" type="submit"><i class="bi bi-search"></i>Rechercher</button>
        </div>
      </form>
      <?php if ($erreurdates !== null) { ?>
      <div class="alert alert-danger mx-3 mb-3" role="alert">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <div><?= htmlspecialchars($erreurdates) ?> Toutes les chambres sont affichées.</div>
      </div>
      <?php } ?>
      <?php if (!empty($filtresactifs)) { ?>
      <div class="d-flex flex-wrap gap-2 align-items-center px-3 py-2 border-top small">
        <span class="text-muted">Filtres actifs :</span>
        <?php foreach ($filtresactifs as $f) { ?>
        <span class="badge bg-primary-subtle text-primary-emphasis d-inline-flex align-items-center gap-1"><?= htmlspecialchars($f[0]) ?><a href="<?= $url($f[1] + ['page' => null]) ?>" class="text-reset lh-1" aria-label="Retirer le filtre"><i class="bi bi-x"></i></a></span>
        <?php } ?>
        <a href="<?= BASE_URL ?>/chambres" class="ms-1">Tout effacer</a>
      </div>
      <?php } ?>
    </div>

    <div class="row g-4">
      <?php foreach ($chambres as $c) {
        if ($c['maintenance']) {
          $etat = ['text-bg-warning', 'bi-tools', 'En maintenance'];
        } elseif (!$c['ouverte']) {
          $etat = ['text-bg-secondary', 'bi-door-closed', 'Fermée'];
        } elseif ($c['occupee']) {
          $etat = ['text-bg-primary', 'bi-person-fill', 'Occupée ce soir'];
        } else {
          $etat = ['text-bg-success', 'bi-check-circle', 'Libre ce soir'];
        }
        $lien = BASE_URL . '/chambres/' . (int) $c['id'];
        $reservees = (int) $c['reservations_actives'];
      ?>
      <div class="col-sm-6 col-lg-3" data-row>
        <article class="card h-100 overflow-hidden">
          <div class="position-relative">
            <img src="<?= BASE_URL ?>/assets/img/<?= htmlspecialchars($c['image']) ?>" alt="<?= htmlspecialchars($c['nom']) ?>" class="card-img-top object-fit-cover" height="200">
            <span class="badge <?= $etat[0] ?> position-absolute top-0 start-0 m-3"><i class="bi <?= $etat[1] ?>"></i><?= $etat[2] ?></span>
          </div>
          <div class="card-body d-flex flex-column">
            <div class="d-flex align-items-center gap-2 mb-2"><span class="fob"><?= htmlspecialchars($c['numero']) ?></span><div><h3 class="mb-0"><a href="<?= $lien ?>" class="cell-main"><?= htmlspecialchars($c['nom']) ?></a></h3><div class="small text-body-secondary"><?= htmlspecialchars($c['type']) ?><?= $c['superficie'] !== null ? ', ' . (int) $c['superficie'] . ' m²' : '' ?>, <?= (int) $c['nbr_personne'] ?> personne<?= $c['nbr_personne'] > 1 ? 's' : '' ?></div></div></div>
            <p class="small flex-grow-1"><?= htmlspecialchars($c['description']) ?></p>
            <div class="d-flex justify-content-between align-items-center border-top pt-3">
              <span><strong class="font-display fs-5"><?= $ar($c['prix']) ?></strong> <span class="small text-body-secondary">la nuit</span></span>
              <div class="row-actions">
                <?php if ($gestionnaire) { ?>
                <a href="<?= $lien ?>/modifier" class="btn btn-sm btn-ghost btn-icon" aria-label="Modifier <?= htmlspecialchars($c['nom']) ?>"><i class="bi bi-pencil"></i></a>
                <form method="post" action="<?= $lien ?>">
                  <input type="hidden" name="_method" value="DELETE">
                  <input type="hidden" name="jeton" value="<?= htmlspecialchars($jeton) ?>">
                  <button class="btn btn-sm btn-ghost btn-icon text-danger" type="button" data-confirm-delete data-type="chambre" data-name="<?= htmlspecialchars($c['nom']) ?>" data-linked="<?= $reservees > 0 ? $reservees . ' réservation' . ($reservees > 1 ? 's' : '') . ' en cours ou à venir utilise' . ($reservees > 1 ? 'nt' : '') . ' cette chambre. Déplacez-les ou annulez-les avant de la supprimer.' : 'Les réservations passées de cette chambre sont conservées.' ?>"<?= $reservees > 0 ? ' data-blocked' : '' ?> aria-label="Supprimer <?= htmlspecialchars($c['nom']) ?>"><i class="bi bi-trash3"></i></button>
                </form>
                <?php } ?>
                <a href="<?= $lien ?>" class="btn btn-light btn-sm">Voir</a>
              </div>
            </div>
          </div>
        </article>
      </div>
      <?php } ?>
      <?php if (empty($chambres)) { ?>
      <div class="col-12">
        <div class="card">
          <div class="empty-state">
            <span class="fob fob-lg fob-libre"><i class="bi bi-door-closed"></i></span>
            <?php if (!empty($filtresactifs)) { ?>
            <h2 class="h3">Aucune chambre libre</h2>
            <p>Aucune chambre ne correspond à ces critères. Essayez d'autres dates ou retirez un filtre.</p>
            <a href="<?= BASE_URL ?>/chambres" class="btn btn-light">Voir toutes les chambres</a>
            <?php } else { ?>
            <h2 class="h3">Aucune chambre</h2>
            <p>Aucune chambre n'est encore enregistrée.</p>
            <?php } ?>
          </div>
        </div>
      </div>
      <?php } ?>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 small text-body-secondary">
      <span>Affichage de <strong><?= $debut ?></strong> à <strong><?= $fin ?></strong> sur <strong><?= $total ?></strong> chambre<?= $total > 1 ? 's' : '' ?></span>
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
  </main>
  <footer class="app-footer">
    <div class="container-xl py-3 d-flex flex-wrap justify-content-between gap-2">
      <span><strong>Hôtel Ravinala</strong>, rue Rainandriamampandry, Antananarivo</span>
      <span>Version 1.0</span>
    </div>
  </footer>
  <?php if ($gestionnaire) { include __DIR__ . '/inc/confirmation-suppression.php'; } ?>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
