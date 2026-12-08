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
  <a class="visually-hidden-focusable position-absolute top-0 start-0 m-2 btn btn-accent" href="#contenu">Aller au contenu</a>
  <nav class="navbar navbar-expand-lg app-nav sticky-top" aria-label="Menu principal">
    <div class="container-xl">
      <a class="navbar-brand logo" href="<?= BASE_URL ?>/"><span class="logo-fob">R</span><span class="logo-name">Ravinala</span></a>
      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-controls="menu" aria-expanded="false" aria-label="Ouvrir le menu"><i class="bi bi-list fs-2"></i></button>
      <div class="collapse navbar-collapse" id="menu">
        <ul class="navbar-nav me-auto ms-lg-3 gap-lg-1">
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/">Accueil</a></li>
          <li class="nav-item"><a class="nav-link active" aria-current="page" href="<?= BASE_URL ?>/chambres">Chambres</a></li>
        </ul>
        <div class="d-flex align-items-center gap-2 py-2 py-lg-0">
          <a href="<?= BASE_URL ?>/connexion" class="btn btn-primary">Espace personnel</a>
        </div>
      </div>
    </div>
  </nav>
  <main class="container-xl py-4" id="contenu">
    <div class="page-header">
      <div>
        <nav aria-label="Fil d'Ariane"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= BASE_URL ?>/">Accueil</a></li><li class="breadcrumb-item active" aria-current="page">Chambres</li></ol></nav>
        <h1>Chambres</h1>
        <p><?= $total ?> chambres dans notre hôtel</p>
      </div>
    </div>
    <?php if ($succes) { ?>
    <div class="alert alert-success" role="status"><?= htmlspecialchars($succes, ENT_QUOTES, 'UTF-8') ?></div>
    <?php } ?>
    <?php if ($erreur) { ?>
    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></div>
    <?php } ?>

    <div class="card mb-3">
      <form class="d-flex flex-wrap gap-2 align-items-center p-3" role="search">
        <div class="input-group flex-grow-1" style="max-width: 360px">
          <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
          <input class="form-control" type="search" placeholder="Nom de la chambre" aria-label="Rechercher une chambre">
        </div>
        <label class="visually-hidden" for="fType">Type</label>
        <select class="form-select w-auto" id="fType">
          <option>Tous les types</option>
          <?php foreach ($types as $type) { ?>
          <option><?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?></option>
          <?php } ?>
        </select>
        <label class="visually-hidden" for="fCap">Capacité</label>
        <select class="form-select w-auto" id="fCap"><option>Toute capacité</option><option>1 personne et +</option><option>2 personnes et +</option><option>4 personnes et +</option></select>
        <label class="visually-hidden" for="fStatut">État</label>
        <select class="form-select w-auto" id="fStatut"><option>Tous les états</option><option>Ouverte</option><option>Fermée</option><option>Maintenance</option></select>
        <label class="visually-hidden" for="fTri">Trier par</label>
        <select class="form-select w-auto" id="fTri"><option>Trier par numéro</option><option>Prix croissant</option><option>Prix décroissant</option><option>Capacité</option></select>
      </form>
    </div>

    <div class="row g-4">
      <?php foreach ($chambres as $chambre) {
        if ($chambre['maintenance']) {
          $etat='En maintenance';
          $classeEtat='text-bg-warning';
          $iconeEtat='bi-tools';
        } elseif ($chambre['ouverte']) {
          $etat='Ouverte';
          $classeEtat='text-bg-success';
          $iconeEtat='bi-check-circle';
        } else {
          $etat='Fermée';
          $classeEtat='text-bg-secondary';
          $iconeEtat='bi-door-closed';
        }
      ?>
      <div class="col-sm-6 col-lg-3" data-row>
        <article class="card h-100 overflow-hidden">
          <div class="position-relative">
            <?php if ($chambre['image'] !== '') { ?>
            <img src="<?= BASE_URL ?>/assets/img/<?= htmlspecialchars($chambre['image'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($chambre['nom'], ENT_QUOTES, 'UTF-8') ?>" class="card-img-top object-fit-cover" height="200">
            <?php } ?>
            <span class="badge <?= $classeEtat ?> position-absolute top-0 start-0 m-3"><i class="bi <?= $iconeEtat ?>"></i><?= $etat ?></span>
          </div>
          <div class="card-body d-flex flex-column">
            <div class="d-flex align-items-center gap-2 mb-2">
              <span class="fob"><?= htmlspecialchars($chambre['numero'], ENT_QUOTES, 'UTF-8') ?></span>
              <div>
                <h2 class="h3 mb-0"><?= htmlspecialchars($chambre['nom'], ENT_QUOTES, 'UTF-8') ?></h2>
                <div class="small text-body-secondary">
                  <?= htmlspecialchars($chambre['type'], ENT_QUOTES, 'UTF-8') ?>,
                  <?= (int) $chambre['superficie'] ?> m²,
                  <?= (int) $chambre['nbr_personne'] ?> personne<?= $chambre['nbr_personne'] > 1 ? 's' : '' ?>
                </div>
              </div>
            </div>
            <p class="small flex-grow-1"><?= htmlspecialchars($chambre['description'], ENT_QUOTES, 'UTF-8') ?></p>
            <div class="small text-body-secondary mb-3">
              <?= (int) $chambre['nbr_lit'] ?> lit<?= $chambre['nbr_lit'] > 1 ? 's' : '' ?> ·
              Étage <?= (int) $chambre['etage'] ?>
            </div>
            <div class="d-flex justify-content-between align-items-center border-top pt-3">
              <span><strong class="font-display fs-5"><?= number_format((int) $chambre['prix'], 0, ',', ' ') ?> Ar</strong> <span class="small text-body-secondary">la nuit</span></span>
              <div class="d-flex gap-2">
                <a href="<?= BASE_URL ?>/chambres/<?= (int) $chambre['id'] ?>" class="btn btn-light btn-sm">Voir</a>
                <?php if ($peutSupprimerChambres) { ?>
                <form method="post" action="<?= BASE_URL ?>/chambres/<?= (int) $chambre['id'] ?>/suppression" data-confirm-delete-form>
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfChambre, ENT_QUOTES, 'UTF-8') ?>">
                  <button class="btn btn-sm btn-outline-danger btn-icon" type="button" data-confirm-delete data-type="chambre" data-name="<?= htmlspecialchars($chambre['nom'], ENT_QUOTES, 'UTF-8') ?>" <?= (int) $chambre['reservations_actives'] > 0 ? 'data-blocked' : '' ?> data-linked="<?= (int) $chambre['reservations_actives'] > 0 ? htmlspecialchars($chambre['reservations_actives'] . ' réservation(s) en cours ou à venir utilisent cette chambre. Déplacez-les ou annulez-les avant de la supprimer.', ENT_QUOTES, 'UTF-8') : '' ?>" aria-label="Supprimer <?= htmlspecialchars($chambre['nom'], ENT_QUOTES, 'UTF-8') ?>">
                    <i class="bi bi-trash3"></i>
                  </button>
                </form>
                <?php } ?>
              </div>
            </div>
          </div>
        </article>
      </div>
      <?php } ?>
      <?php if (empty($chambres)) { ?>
      <div class="col-12"><div class="card"><div class="card-body text-center text-body-secondary">Aucune chambre n'est actuellement répertoriée.</div></div></div>
      <?php } ?>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 small text-body-secondary">
      <?php $premiereChambre = $total > 0 ? $decalage + 1 : 0; ?>
      <span>Affichage de <strong><?= $premiereChambre ?></strong> à <strong><?= min($decalage + count($chambres), $total) ?></strong> sur <strong><?= $total ?></strong> chambres</span>
      <nav aria-label="Pagination">
        <ul class="pagination pagination-sm mb-0">
          <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= BASE_URL ?>/chambres?page=<?= max(1, $page - 1) ?>" aria-label="Page précédente" <?= $page <= 1 ? 'aria-disabled="true"' : '' ?>><i class="bi bi-chevron-left"></i></a>
          </li>
          <?php for ($numeroPage = 1; $numeroPage <= $nombrePages; $numeroPage++) { ?>
          <li class="page-item <?= $numeroPage === $page ? 'active' : '' ?>">
            <a class="page-link" href="<?= BASE_URL ?>/chambres?page=<?= $numeroPage ?>" <?= $numeroPage === $page ? 'aria-current="page"' : '' ?>><?= $numeroPage ?></a>
          </li>
          <?php } ?>
          <li class="page-item <?= $page >= $nombrePages ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= BASE_URL ?>/chambres?page=<?= min($nombrePages, $page + 1) ?>" aria-label="Page suivante" <?= $page >= $nombrePages ? 'aria-disabled="true"' : '' ?>><i class="bi bi-chevron-right"></i></a>
          </li>
        </ul>
      </nav>
    </div>
  </main>
  <?php if ($peutSupprimerChambres) { ?>
  <div class="modal fade" id="confirmDelete" tabindex="-1" aria-labelledby="confirmDeleteTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-body d-flex gap-3 p-4">
          <span class="fob fob-lg fob-maintenance"><i class="bi bi-trash3"></i></span>
          <div>
            <h2 class="h3 mb-2" id="confirmDeleteTitle">Supprimer <span data-cd-name></span> ?</h2>
            <p class="text-body-secondary mb-3" data-cd-text></p>
            <div class="alert alert-warning py-2 mb-0 small" data-cd-linked hidden><i class="bi bi-link-45deg"></i><span></span></div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
          <button type="button" class="btn btn-danger" data-cd-ok><i class="bi bi-trash3"></i>Supprimer</button>
        </div>
      </div>
    </div>
  </div>
  <?php } ?>
  <footer class="app-footer">
    <div class="container-xl py-3 d-flex flex-wrap justify-content-between gap-2">
      <span><strong>Hôtel Ravinala</strong>, rue Rainandriamampandry, Antananarivo</span>
      <a href="<?= BASE_URL ?>/">Retour à l'accueil</a>
    </div>
  </footer>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
