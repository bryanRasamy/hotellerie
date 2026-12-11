<?php
$ar = function ($montant) { return number_format((int) $montant, 0, ',', ' ') . ' Ar'; };
$moisfr = ['01' => 'janvier', '02' => 'février', '03' => 'mars', '04' => 'avril', '05' => 'mai', '06' => 'juin', '07' => 'juillet', '08' => 'août', '09' => 'septembre', '10' => 'octobre', '11' => 'novembre', '12' => 'décembre'];
$libelleperiode = $moisfr[substr($periode, 5, 2)] . ' ' . substr($periode, 0, 4);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tableau de bord – Hôtel Ravinala</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/base.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/components.css">
</head>
<body>
  <?php $actif = 'tableau-de-bord'; include __DIR__ . '/inc/navigation.php'; ?>
  <main class="container-xl py-4" id="contenu">
    <div class="page-header">
      <div>
        <h1>Tableau de bord</h1>
        <p>Indicateurs de la période : <?= htmlspecialchars($libelleperiode) ?>.</p>
      </div>
      <a href="<?= BASE_URL ?>/reservations" class="btn btn-light">Toutes les réservations</a>
    </div>

    <form class="d-flex flex-wrap gap-2 align-items-center mb-4" method="get" action="<?= BASE_URL ?>/tableau-de-bord">
      <label class="form-label mb-0" for="periode">Choisir une période</label>
      <input class="form-control w-auto" type="month" id="periode" name="mois" value="<?= htmlspecialchars($periode) ?>" required>
      <button class="btn btn-light" type="submit"><i class="bi bi-calendar3"></i>Afficher</button>
    </form>

    <?php if ($succes) { ?>
    <div class="alert alert-success" role="status"><i class="bi bi-check-circle"></i><div><?= htmlspecialchars($succes) ?></div></div>
    <?php } ?>
    <?php if ($erreur) { ?>
    <div class="alert alert-danger" role="alert"><i class="bi bi-exclamation-octagon"></i><div><?= htmlspecialchars($erreur) ?></div></div>
    <?php } ?>
    <?php if (!empty($erreurs)) { ?>
    <div class="alert alert-danger" role="alert"><i class="bi bi-exclamation-octagon"></i><div>Corrigez les champs de la charge signalés ci-dessous.</div></div>
    <?php } ?>

    <div class="row g-3 mb-4">
      <div class="col-6 col-xl-3">
        <div class="card h-100"><div class="card-body">
          <div class="small text-body-secondary">Acomptes de la période</div>
          <div class="h2 mb-0"><?= $ar($encaissements) ?></div>
        </div></div>
      </div>
      <div class="col-6 col-xl-3">
        <div class="card h-100"><div class="card-body">
          <div class="small text-body-secondary">Charges de la période</div>
          <div class="h2 mb-0"><?= $ar($totalcharges) ?></div>
        </div></div>
      </div>
      <div class="col-6 col-xl-3">
        <div class="card h-100"><div class="card-body">
          <div class="small text-body-secondary">Bénéfice net estimé de la période</div>
          <div class="h2 mb-0<?= $benefice < 0 ? ' text-danger' : ' text-success' ?>"><?= $ar($benefice) ?></div>
        </div></div>
      </div>
      <div class="col-6 col-xl-3">
        <div class="card h-100"><div class="card-body">
          <div class="small text-body-secondary">Réservations en attente</div>
          <div class="h2 mb-0"><?= (int) $totalattente ?></div>
          <a class="small" href="<?= BASE_URL ?>/reservations?statut=en_attente">Voir la liste</a>
        </div></div>
      </div>
    </div>
    <p class="small text-body-secondary">Calcul : acomptes des réservations créées pendant cette période, moins les charges saisies pendant cette période. Les paiements ultérieurs ne sont pas suivis dans l'application. Le compteur des réservations en attente reste global.</p>

    <section class="card mb-4" aria-labelledby="evolutionFinanciere">
      <div class="card-header">
        <div>
          <h2 class="card-title" id="evolutionFinanciere">Évolution des acomptes et charges</h2>
          <p class="small text-body-secondary mb-0">Montants par jour en <?= htmlspecialchars($libelleperiode) ?>, en ariary</p>
        </div>
        <div class="btn-group btn-group-sm segmented" role="group" aria-label="Mesure du graphique" id="chartMode">
          <button type="button" class="btn btn-outline-primary active" aria-pressed="true" data-mode="acomptes">Acomptes</button>
          <button type="button" class="btn btn-outline-primary" aria-pressed="false" data-mode="charges">Charges</button>
        </div>
      </div>
      <div class="card-body">
        <div id="chartCa"
          data-periode="<?= htmlspecialchars($libelleperiode, ENT_QUOTES, 'UTF-8') ?>"
          data-label="Acomptes quotidiens en <?= htmlspecialchars($libelleperiode, ENT_QUOTES, 'UTF-8') ?>"
          data-labels="<?= htmlspecialchars(json_encode($joursgraphique), ENT_QUOTES, 'UTF-8') ?>"
          data-acomptes="<?= htmlspecialchars(json_encode($acomptesgraphique), ENT_QUOTES, 'UTF-8') ?>"
          data-charges="<?= htmlspecialchars(json_encode($chargesgraphique), ENT_QUOTES, 'UTF-8') ?>">
          <noscript>Activez JavaScript pour afficher le graphique.</noscript>
        </div>
      </div>
    </section>

    <div class="row g-4">
      <div class="col-xl-8">
        <section class="card overflow-hidden" aria-labelledby="commandesDuJour">
          <div class="card-header">
            <div>
              <h2 class="card-title" id="commandesDuJour">Commandes de la période</h2>
              <p class="small text-body-secondary mb-0"><?= count($reservations) ?> réservation<?= count($reservations) === 1 ? '' : 's' ?> enregistrée<?= count($reservations) === 1 ? '' : 's' ?></p>
              <p class="small mb-0"><a href="<?= BASE_URL ?>/reservations?mois=<?= rawurlencode($periode) ?>">Réservations avec arrivée en <?= htmlspecialchars($libelleperiode) ?> : <?= (int) $totalarriveesperiode ?></a></p>
            </div>
          </div>
          <?php if (empty($reservations)) { ?>
          <div class="empty-state">
            <span class="fob fob-lg fob-libre"><i class="bi bi-calendar-check"></i></span>
            <h2 class="h3">Aucune commande pour cette période</h2>
            <p>Aucune réservation n'a été enregistrée pendant cette période.</p>
          </div>
          <?php } else { ?>
          <div class="table-responsive">
            <table class="table table-hover mb-0">
              <thead>
                <tr>
                  <th scope="col">Heure</th>
                  <th scope="col">Référence</th>
                  <th scope="col">Client</th>
                  <th scope="col">Total du séjour</th>
                  <th scope="col">Statut</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($reservations as $reservation) { ?>
                <?php $statut = $statuts[$reservation['statut']]; ?>
                <tr>
                  <td><?= htmlspecialchars(date('H:i', strtotime($reservation['date_reservation']))) ?></td>
                  <td><a class="cell-main" href="<?= BASE_URL ?>/reservations/<?= (int) $reservation['id'] ?>"><?= htmlspecialchars($reservation['reference']) ?></a></td>
                  <td><?= htmlspecialchars(trim($reservation['client_prenom'] . ' ' . $reservation['client_nom'])) ?></td>
                  <td class="fw-semibold"><?= $ar($reservation['montant']) ?></td>
                  <td><span class="badge <?= htmlspecialchars($statut['classe']) ?>"><i class="bi <?= htmlspecialchars($statut['icone']) ?>"></i><?= htmlspecialchars($statut['libelle']) ?></span></td>
                </tr>
                <?php } ?>
              </tbody>
            </table>
          </div>
          <?php } ?>
        </section>
      </div>
      <div class="col-xl-4">
        <form class="card mb-4" method="post" action="<?= BASE_URL ?>/tableau-de-bord/charges" novalidate>
          <input type="hidden" name="jeton" value="<?= htmlspecialchars($jeton) ?>">
          <input type="hidden" name="mois" value="<?= htmlspecialchars($periode) ?>">
          <div class="card-header"><h2 class="card-title">Enregistrer une charge</h2></div>
          <div class="card-body">
            <div class="mb-3">
              <label class="form-label required" for="libelle">Description</label>
              <input class="form-control<?= isset($erreurs['libelle']) ? ' is-invalid' : '' ?>" id="libelle" name="libelle" value="<?= htmlspecialchars($valeurs['libelle'] ?? '') ?>" maxlength="120" required>
              <div class="invalid-feedback"><?= htmlspecialchars($erreurs['libelle'] ?? 'La description est obligatoire.') ?></div>
            </div>
            <div>
              <label class="form-label required" for="montant">Montant (Ar)</label>
              <input class="form-control<?= isset($erreurs['montant']) ? ' is-invalid' : '' ?>" type="number" id="montant" name="montant" value="<?= htmlspecialchars($valeurs['montant'] ?? '') ?>" min="1" max="1000000000" step="1" required>
              <div class="invalid-feedback"><?= htmlspecialchars($erreurs['montant'] ?? 'Saisissez un montant entier supérieur à zéro.') ?></div>
            </div>
          </div>
          <div class="card-footer d-flex justify-content-end"><button class="btn btn-primary" type="submit">Enregistrer la charge</button></div>
        </form>

        <section class="card" aria-labelledby="chargesDuJour">
          <div class="card-header"><h2 class="card-title" id="chargesDuJour">Charges enregistrées pendant la période</h2></div>
          <?php if (empty($charges)) { ?>
          <div class="card-body"><p class="small text-body-secondary mb-0">Aucune charge enregistrée pendant cette période.</p></div>
          <?php } else { ?>
          <ul class="list-group list-group-flush">
            <?php foreach ($charges as $charge) { ?>
            <li class="list-group-item d-flex justify-content-between gap-3">
              <span><strong class="d-block"><?= htmlspecialchars($charge['libelle']) ?></strong><span class="text-xs text-body-secondary"><?= htmlspecialchars(date('H:i', strtotime($charge['date_charge']))) ?></span></span>
              <span class="text-nowrap fw-semibold"><?= $ar($charge['montant']) ?></span>
            </li>
            <?php } ?>
          </ul>
          <?php } ?>
        </section>
      </div>
    </div>

    <section class="card overflow-hidden mt-4" aria-labelledby="reservationsEnAttente">
      <div class="card-header">
        <div>
          <h2 class="card-title" id="reservationsEnAttente">Réservations en attente</h2>
          <p class="small text-body-secondary mb-0"><?= (int) $totalattente ?> réservation<?= $totalattente === 1 ? '' : 's' ?> en attente</p>
        </div>
        <?php if ($totalattente > 0) { ?>
        <a class="small" href="<?= BASE_URL ?>/reservations?statut=en_attente">Toutes les réservations en attente</a>
        <?php } ?>
      </div>
      <?php if (empty($reservationsattente)) { ?>
      <div class="empty-state">
        <span class="fob fob-lg fob-libre"><i class="bi bi-check2-circle"></i></span>
        <h2 class="h3">Aucune réservation en attente</h2>
        <p>Toutes les réservations ont un statut à jour.</p>
      </div>
      <?php } else { ?>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th scope="col">Référence</th>
              <th scope="col">Client</th>
              <th scope="col">Arrivée</th>
              <th scope="col">Total du séjour</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($reservationsattente as $reservationattente) { ?>
            <tr>
              <td><a class="cell-main" href="<?= BASE_URL ?>/reservations/<?= (int) $reservationattente['id'] ?>"><?= htmlspecialchars($reservationattente['reference']) ?></a></td>
              <td><?= htmlspecialchars(trim($reservationattente['client_prenom'] . ' ' . $reservationattente['client_nom'])) ?></td>
              <td><?= htmlspecialchars(date('d/m/Y', strtotime($reservationattente['date_arrivee']))) ?></td>
              <td class="fw-semibold"><?= $ar($reservationattente['montant']) ?></td>
            </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
      <?php } ?>
    </section>
  </main>
  <footer class="app-footer">
    <div class="container-xl py-3 d-flex flex-wrap justify-content-between gap-2">
      <span><strong>Hôtel Ravinala</strong>, rue Rainandriamampandry, Antananarivo</span>
      <span>Version 1.0</span>
    </div>
  </footer>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/js/app.js"></script>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/js/pages/tableau-de-bord-live.js"></script>
</body>
</html>
