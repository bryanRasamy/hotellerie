<?php
$ar = function ($montant) { return number_format((int) $montant, 0, ',', ' ') . ' Ar'; };
$personnes = (int) $chambre['nbr_personne'] . ' personne' . ($chambre['nbr_personne'] > 1 ? 's' : '');
$lits = (int) $chambre['nbr_lit'] . ' lit' . ($chambre['nbr_lit'] > 1 ? 's' : '');
$etage = (int) $chambre['etage'] === 0 ? 'rez-de-chaussée' : ((int) $chambre['etage'] === 1 ? '1<sup>er</sup> étage' : (int) $chambre['etage'] . '<sup>e</sup> étage');
$reservees = (int) $chambre['reservations_actives'];
if ($chambre['maintenance']) {
    $fob = 'fob-maintenance';
    $etat = ['text-bg-warning', 'bi-tools', 'En maintenance'];
} elseif (!$chambre['ouverte']) {
    $fob = 'fob-maintenance';
    $etat = ['text-bg-secondary', 'bi-door-closed', 'Fermée'];
} elseif ($occupeejusqua !== null) {
    $fob = 'fob-occupee';
    $etat = ['text-bg-primary', 'bi-person-fill', 'Occupée jusqu\'au ' . date('d/m', strtotime($occupeejusqua))];
} else {
    $fob = 'fob-libre';
    $etat = ['text-bg-success', 'bi-check-circle', 'Libre ce soir'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($chambre['nom']) ?> – Hôtel Ravinala</title>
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
        <nav aria-label="Fil d'Ariane"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= BASE_URL ?><?= !$utilisateur ? '/' : $navaccueil ?>">Accueil</a></li><li class="breadcrumb-item"><a href="<?= BASE_URL . htmlspecialchars(\app\utils\Navigation::liste('chambres')) ?>">Chambres</a></li><li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($chambre['nom']) ?></li></ol></nav>
        <h1 class="d-flex align-items-center gap-3"><span class="fob fob-lg <?= $fob ?>"><?= htmlspecialchars($chambre['numero']) ?></span><?= htmlspecialchars($chambre['nom']) ?></h1>
        <p><?= htmlspecialchars($chambre['type']) ?>, <?= $personnes ?><?= $chambre['superficie'] !== null ? ', ' . (int) $chambre['superficie'] . ' m²' : '' ?>, <?= $etage ?></p>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a href="<?= BASE_URL . htmlspecialchars(\app\utils\Navigation::liste('chambres')) ?>" class="btn btn-light"><i class="bi bi-arrow-left"></i>Retour</a>
        <?php if ($gestionnaire) { ?>
        <a href="<?= BASE_URL ?>/chambres/<?= (int) $chambre['id'] ?>/modifier" class="btn btn-light"><i class="bi bi-pencil"></i>Modifier</a>
        <?php } ?>
        <?php if ($chambre['ouverte'] && !$chambre['maintenance']) { ?>
        <a href="<?= BASE_URL ?>/reservations/ajouter?chambre=<?= (int) $chambre['id'] ?>" class="btn btn-primary"><i class="bi bi-calendar-plus"></i>Réserver</a>
        <?php } ?>
        <?php if ($gestionnaire) { ?>
        <form method="post" action="<?= BASE_URL ?>/chambres/<?= (int) $chambre['id'] ?>">
          <input type="hidden" name="_method" value="DELETE">
          <input type="hidden" name="jeton" value="<?= htmlspecialchars($jeton) ?>">
          <button class="btn btn-outline-danger btn-icon" type="button" data-confirm-delete data-type="chambre" data-name="<?= htmlspecialchars($chambre['nom']) ?>" data-linked="<?= $reservees > 0 ? $reservees . ' réservation' . ($reservees > 1 ? 's' : '') . ' en cours ou à venir utilise' . ($reservees > 1 ? 'nt' : '') . ' cette chambre. Déplacez-les ou annulez-les avant de la supprimer.' : 'Les réservations passées de cette chambre sont conservées.' ?>"<?= $reservees > 0 ? ' data-blocked' : '' ?> aria-label="Supprimer la chambre"><i class="bi bi-trash3"></i></button>
        </form>
        <?php } ?>
      </div>
    </div>

    <?php if (!empty($succes)) { ?>
    <div class="alert alert-success" role="status">
      <i class="bi bi-check-circle-fill"></i>
      <div><?= htmlspecialchars($succes) ?></div>
    </div>
    <?php } ?>

    <div class="row g-4">
      <div class="col-xl-7">
        <div class="position-relative mb-4"><img src="<?= BASE_URL ?>/assets/img/<?= htmlspecialchars($chambre['image']) ?>" alt="<?= htmlspecialchars($chambre['nom']) ?>" class="w-100 rounded-4 object-fit-cover" height="340"><span class="badge <?= $etat[0] ?> position-absolute top-0 start-0 m-3"><i class="bi <?= $etat[1] ?>"></i><?= $etat[2] ?></span></div>
        <div class="card mb-4">
          <div class="card-header"><h2 class="card-title">Description</h2></div>
          <div class="card-body">
            <p<?= $chambre['type_description'] === '' ? ' class="mb-0"' : '' ?>><?= htmlspecialchars($chambre['description']) ?></p>
            <?php if ($chambre['type_description'] !== '') { ?>
            <h3 class="h3 mb-3 mt-4">Type <?= htmlspecialchars($chambre['type']) ?></h3>
            <p class="mb-0"><?= htmlspecialchars($chambre['type_description']) ?></p>
            <?php } ?>
          </div>
        </div>
        <div class="card">
          <div class="card-header"><h2 class="card-title">Caractéristiques</h2></div>
          <div class="card-body">
            <dl class="dl-grid">
              <div><dt>Type</dt><dd><?= htmlspecialchars($chambre['type']) ?></dd></div>
              <div><dt>Prix par nuit</dt><dd><?= $ar($chambre['prix']) ?></dd></div>
              <div><dt>Capacité</dt><dd><?= $personnes ?></dd></div>
              <div><dt>Lits</dt><dd><?= $lits ?></dd></div>
              <div><dt>Superficie</dt><dd><?= $chambre['superficie'] !== null ? (int) $chambre['superficie'] . ' m²' : 'Non renseignée' ?></dd></div>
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
              <a class="btn btn-sm btn-ghost btn-icon" href="<?= BASE_URL ?>/chambres/<?= (int) $chambre['id'] ?>?mois=<?= $moisprecedent ?>" aria-label="Mois précédent"><i class="bi bi-chevron-left"></i></a>
              <strong class="small"><?= $libellemois ?></strong>
              <a class="btn btn-sm btn-ghost btn-icon" href="<?= BASE_URL ?>/chambres/<?= (int) $chambre['id'] ?>?mois=<?= $moissuivant ?>" aria-label="Mois suivant"><i class="bi bi-chevron-right"></i></a>
            </div>
          </div>
          <div class="card-body">
            <table class="table table-sm table-borderless text-center small mb-0" aria-label="Calendrier d'occupation de <?= mb_strtolower($libellemois) ?>">
              <thead><tr><th>Lu</th><th>Ma</th><th>Me</th><th>Je</th><th>Ve</th><th>Sa</th><th>Di</th></tr></thead>
              <tbody>
                <?php foreach (array_chunk($jours, 7) as $semaine) { ?>
                <tr>
                  <?php foreach ($semaine as $jour) {
                    $classe = '';
                    $etats = [];
                    if ($jour['dansmois'] && $chambre['maintenance']) {
                        $classe = 'bg-danger-subtle text-danger-emphasis jour-maintenance';
                        $etats[] = 'maintenance';
                    } elseif ($jour['dansmois'] && $jour['reservee']) {
                        $classe = 'text-bg-primary';
                        $etats[] = 'réservée';
                    } elseif ($jour['aujourdhui']) {
                        $classe = 'text-body';
                    }
                    if ($jour['aujourdhui']) {
                        $classe .= ' border border-2 border-warning';
                        array_unshift($etats, 'aujourd\'hui');
                    }
                    $libelleetat = implode(', ', $etats);
                  ?>
                  <td<?= $jour['dansmois'] ? '' : ' class="text-body-tertiary"' ?>><?php if ($classe !== '') { ?><span class="badge <?= $classe ?> w-100 py-2" title="<?= htmlspecialchars(ucfirst($libelleetat)) ?>"><?= $jour['numero'] ?><span class="visually-hidden"> : <?= htmlspecialchars($libelleetat) ?></span></span><?php } else { ?><?= $jour['numero'] ?><?php } ?></td>
                  <?php } ?>
                </tr>
                <?php } ?>
              </tbody>
            </table>
            <div class="d-flex gap-3 small text-body-secondary mt-2"><span><span class="badge text-bg-primary" aria-hidden="true">12</span> Réservée (case pleine)</span><span><span class="badge bg-danger-subtle text-danger-emphasis jour-maintenance" aria-hidden="true">12</span> Maintenance (chiffre barré)</span><span><span class="badge border border-warning border-2 text-body" aria-hidden="true">12</span> Aujourd'hui (case encadrée)</span></div>
            <div class="d-flex justify-content-between small mt-3 pt-3 border-top"><span class="text-muted">Taux d'occupation en <?= mb_strtolower(strtok($libellemois, ' ')) ?></span><strong><?= $taux ?> %</strong></div>
          </div>
        </div>
        <?php if ($utilisateur) { ?>
        <div class="card overflow-hidden">
          <div class="card-header"><h2 class="card-title">Prochaines réservations</h2></div>
          <ul class="list-group list-group-flush">
            <?php foreach ($prochaines as $r) { $statut = $statuts[$r['statut']]; ?>
            <li class="list-group-item d-flex justify-content-between align-items-center py-3"><div><a href="<?= BASE_URL ?>/reservations/<?= (int) $r['id'] ?>" class="cell-main"><?= htmlspecialchars($r['reference']) ?></a><span class="cell-sub"><?= htmlspecialchars(trim($r['client_prenom'] . ' ' . $r['client_nom'])) ?>, <?= date('d/m', strtotime($r['date_arrivee'])) ?> → <?= date('d/m', strtotime($r['date_depart'])) ?></span></div><span class="badge <?= $statut['classe'] ?>"><?= $statut['libelle'] ?></span></li>
            <?php } ?>
            <?php if (empty($prochaines)) { ?>
            <li class="list-group-item text-body-secondary py-3">Aucune réservation en cours ou à venir.</li>
            <?php } ?>
          </ul>
        <?php } ?>
        </div>
      </div>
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
