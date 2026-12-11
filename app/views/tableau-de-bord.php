<?php
$ar = function ($montant) { return number_format((int) $montant, 0, ',', ' ') . ' Ar'; };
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
        <p>Les commandes enregistrées aujourd'hui, le <?= htmlspecialchars($aujourdhui) ?>.</p>
      </div>
      <a href="<?= BASE_URL ?>/reservations" class="btn btn-light">Toutes les réservations</a>
    </div>

    <section class="card overflow-hidden" aria-labelledby="commandesDuJour">
      <div class="card-header">
        <div>
          <h2 class="card-title" id="commandesDuJour">Commandes du jour</h2>
          <p class="small text-body-secondary mb-0"><?= count($reservations) ?> réservation<?= count($reservations) === 1 ? '' : 's' ?> enregistrée<?= count($reservations) === 1 ? '' : 's' ?></p>
        </div>
      </div>
      <?php if (empty($reservations)) { ?>
      <div class="empty-state">
        <span class="fob fob-lg fob-libre"><i class="bi bi-calendar-check"></i></span>
        <h2 class="h3">Aucune commande aujourd'hui</h2>
        <p>Aucune réservation n'a été enregistrée à cette date.</p>
      </div>
      <?php } else { ?>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th scope="col">Heure</th>
              <th scope="col">Référence</th>
              <th scope="col">Client</th>
              <th scope="col">Montant</th>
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
