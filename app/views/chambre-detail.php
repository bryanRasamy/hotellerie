<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($chambre['nom'], ENT_QUOTES, 'UTF-8') ?> – Hôtel Ravinala</title>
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
        <nav aria-label="Fil d'Ariane"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= BASE_URL ?>/">Accueil</a></li><li class="breadcrumb-item"><a href="<?= BASE_URL ?>/chambres">Chambres</a></li><li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($chambre['nom'], ENT_QUOTES, 'UTF-8') ?></li></ol></nav>
        <h1 class="d-flex align-items-center gap-3"><span class="fob fob-lg <?= $maintenance ? 'fob-maintenance' : 'fob-libre' ?>"><?= htmlspecialchars($chambre['numero'], ENT_QUOTES, 'UTF-8') ?></span><?= htmlspecialchars($chambre['nom'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p><?= htmlspecialchars($chambre['type'], ENT_QUOTES, 'UTF-8') ?>, <?= (int) $chambre['nbr_personne'] ?> personne<?= $chambre['nbr_personne'] > 1 ? 's' : '' ?><?= $chambre['superficie'] !== null ? ', ' . (int) $chambre['superficie'] . ' m²' : '' ?>, <?= (int) $chambre['etage'] === 0 ? 'rez-de-chaussée' : ((int) $chambre['etage'] === 1 ? '1er étage' : (int) $chambre['etage'] . 'e étage') ?></p>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a href="<?= BASE_URL ?>/chambres" class="btn btn-light"><i class="bi bi-arrow-left"></i>Retour</a>
        <a href="<?= BASE_URL ?>/connexion" class="btn btn-primary"><i class="bi bi-calendar-plus"></i>Réserver</a>
        <?php if ($peutSupprimerChambres) { ?>
        <form method="post" action="<?= BASE_URL ?>/chambres/<?= (int) $chambre['id'] ?>/suppression" data-confirm-delete-form>
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfChambre, ENT_QUOTES, 'UTF-8') ?>">
          <button class="btn btn-outline-danger btn-icon" type="button" data-confirm-delete data-type="chambre" data-name="<?= htmlspecialchars($chambre['nom'], ENT_QUOTES, 'UTF-8') ?>" <?= $reservationsActives > 0 ? 'data-blocked' : '' ?> data-linked="<?= $reservationsActives > 0 ? htmlspecialchars($reservationsActives . ' réservation(s) en cours ou à venir utilisent cette chambre. Déplacez-les ou annulez-les avant de la supprimer.', ENT_QUOTES, 'UTF-8') : '' ?>" aria-label="Supprimer la chambre">
            <i class="bi bi-trash3"></i>
          </button>
        </form>
        <?php } ?>
      </div>
    </div>

    <div class="row g-4">
      <div class="col-xl-7">
        <div class="position-relative mb-4">
          <?php if ($chambre['image'] !== '') { ?>
          <img src="<?= BASE_URL ?>/assets/img/<?= htmlspecialchars($chambre['image'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($chambre['nom'], ENT_QUOTES, 'UTF-8') ?>" class="w-100 rounded-4 object-fit-cover" height="340">
          <?php } ?>
          <?php if ($maintenance) { ?>
          <span class="badge <?= $chambre['maintenance'] ? 'text-bg-warning' : 'text-bg-secondary' ?> position-absolute top-0 start-0 m-3"><?= $chambre['maintenance'] ? 'En maintenance' : 'Fermée' ?></span>
          <?php } elseif ($occupeeJusqua) { ?>
          <span class="badge text-bg-primary position-absolute top-0 start-0 m-3"><i class="bi bi-person-fill"></i>Occupée jusqu'au <?= date('d/m', strtotime($occupeeJusqua)) ?></span>
          <?php } else { ?>
          <span class="badge text-bg-success position-absolute top-0 start-0 m-3"><i class="bi bi-check-circle"></i>Ouverte</span>
          <?php } ?>
        </div>

        <div class="card mb-4">
          <div class="card-header"><h2 class="card-title">Description</h2></div>
          <div class="card-body">
            <p><?= htmlspecialchars($chambre['description'], ENT_QUOTES, 'UTF-8') ?></p>
            <h3 class="h3 mb-3 mt-4">À propos de ce type</h3>
            <ul class="list-unstyled row row-cols-2 row-cols-md-3 g-2 mb-0">
              <li class="col"><i class="bi bi-door-open text-primary me-2"></i><?= htmlspecialchars($chambre['description_type'], ENT_QUOTES, 'UTF-8') ?></li>
              <li class="col"><i class="bi bi-people text-primary me-2"></i>Jusqu'à <?= (int) $chambre['nbr_personne'] ?> personne<?= $chambre['nbr_personne'] > 1 ? 's' : '' ?></li>
              <li class="col"><i class="bi bi-moon text-primary me-2"></i><?= (int) $chambre['nbr_lit'] ?> lit<?= $chambre['nbr_lit'] > 1 ? 's' : '' ?></li>
            </ul>
          </div>
        </div>

        <div class="card">
          <div class="card-header"><h2 class="card-title">Caractéristiques</h2></div>
          <div class="card-body">
            <dl class="dl-grid">
              <div><dt>Type</dt><dd><?= htmlspecialchars($chambre['type'], ENT_QUOTES, 'UTF-8') ?></dd></div>
              <div><dt>Prix par nuit</dt><dd><?= number_format((int) $chambre['prix'], 0, ',', ' ') ?> Ar</dd></div>
              <div><dt>Capacité</dt><dd><?= (int) $chambre['nbr_personne'] ?> personne<?= $chambre['nbr_personne'] > 1 ? 's' : '' ?></dd></div>
              <div><dt>Lits</dt><dd><?= (int) $chambre['nbr_lit'] ?> lit<?= $chambre['nbr_lit'] > 1 ? 's' : '' ?></dd></div>
              <div><dt>Superficie</dt><dd><?= $chambre['superficie'] !== null ? (int) $chambre['superficie'] . ' m²' : 'Non renseignée' ?></dd></div>
              <div><dt>Étage</dt><dd><?= (int) $chambre['etage'] === 0 ? 'Rez-de-chaussée' : ((int) $chambre['etage'] === 1 ? '1er étage' : (int) $chambre['etage'] . 'e étage') ?></dd></div>
              <div><dt>Dernière modification</dt><dd><?= $chambre['modifie_le'] ? date('d/m/Y', strtotime($chambre['modifie_le'])) : '—' ?></dd></div>
            </dl>
          </div>
        </div>
      </div>
      <div class="col-xl-5">
        <div class="card mb-4">
          <div class="card-header">
            <h2 class="card-title">Disponibilités</h2>
            <div class="d-flex align-items-center gap-1">
              <a class="btn btn-sm btn-ghost btn-icon" href="<?= BASE_URL ?>/chambres/<?= (int) $chambre['id'] ?>?mois=<?= $moisPrecedent ?>" aria-label="Mois précédent"><i class="bi bi-chevron-left"></i></a>
              <strong class="small"><?= htmlspecialchars($libelleMois, ENT_QUOTES, 'UTF-8') ?></strong>
              <a class="btn btn-sm btn-ghost btn-icon" href="<?= BASE_URL ?>/chambres/<?= (int) $chambre['id'] ?>?mois=<?= $moisSuivant ?>" aria-label="Mois suivant"><i class="bi bi-chevron-right"></i></a>
            </div>
          </div>
          <div class="card-body">
            <table class="table table-sm table-borderless text-center small mb-0" aria-label="Calendrier d'occupation de <?= htmlspecialchars($libelleMois, ENT_QUOTES, 'UTF-8') ?>">
              <thead><tr><th>Lu</th><th>Ma</th><th>Me</th><th>Je</th><th>Ve</th><th>Sa</th><th>Di</th></tr></thead>
              <tbody>
                <?php foreach (array_chunk($joursCalendrier, 7) as $semaine) { ?>
                <tr>
                  <?php foreach ($semaine as $jour) {
                    $classeJour='';
                    if ($jour['dans_mois'] && $maintenance) {
                      $classeJour='bg-danger-subtle text-danger-emphasis';
                    } elseif ($jour['dans_mois'] && $jour['reserve']) {
                      $classeJour='text-bg-primary';
                    }
                    if ($jour['aujourd_hui']) {
                      $classeJour .= ' border border-2 border-warning';
                    }
                  ?>
                  <td class="<?= $jour['dans_mois'] ? '' : 'text-body-tertiary' ?>">
                    <?php if ($classeJour !== '') { ?>
                    <span class="badge <?= $classeJour ?> w-100 py-2"><?= $jour['date']->format('j') ?></span>
                    <?php } else { ?>
                    <?= $jour['date']->format('j') ?>
                    <?php } ?>
                  </td>
                  <?php } ?>
                </tr>
                <?php } ?>
              </tbody>
            </table>
            <div class="d-flex gap-3 small text-body-secondary mt-2">
              <span><span class="badge text-bg-primary">&nbsp;</span> Réservée</span>
              <span><span class="badge bg-danger-subtle text-danger-emphasis">&nbsp;</span> Indisponible</span>
              <span><span class="badge border border-warning border-2 text-body">&nbsp;</span> Aujourd'hui</span>
            </div>
            <div class="d-flex justify-content-between small mt-3 pt-3 border-top"><span class="text-muted">Taux d'occupation du mois</span><strong><?= $tauxOccupation ?> %</strong></div>
          </div>
        </div>
        <div class="card overflow-hidden">
          <div class="card-header"><h2 class="card-title">Prochaines réservations</h2></div>
          <ul class="list-group list-group-flush">
            <?php if (empty($reservations)) { ?>
            <li class="list-group-item text-body-secondary py-3">Aucune réservation prévue pour cette période.</li>
            <?php } else { ?>
            <?php foreach ($reservations as $reservation) { ?>
            <li class="list-group-item d-flex justify-content-between align-items-center py-3">
              <div>
                <span class="cell-main">Séjour réservé</span>
                <span class="cell-sub"><?= date('d/m/Y', strtotime($reservation['date_arrivee'])) ?> → <?= date('d/m/Y', strtotime($reservation['date_depart'])) ?></span>
              </div>
              <span class="badge text-bg-primary">Réservée</span>
            </li>
            <?php } ?>
            <?php } ?>
          </ul>
        </div>
      </div>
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
      <a href="<?= BASE_URL ?>/chambres">Toutes les chambres</a>
    </div>
  </footer>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
