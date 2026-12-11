<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Page introuvable – Hôtel Ravinala</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/base.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/components.css">
</head>
<body>
  <main class="container min-vh-100 d-flex align-items-center py-5" id="contenu">
    <div class="row g-5 align-items-center w-100">
      <div class="col-md-5 text-center">
        <span class="fob fob-xl fob-occupee" aria-hidden="true">404</span>
      </div>
      <div class="col-md-7">
        <a class="logo mb-4" href="<?= BASE_URL ?>/"><span class="logo-fob">R</span><span class="logo-name">Ravinala<small>Hôtel à Antananarivo</small></span></a>
        <h1>La chambre 404 n'existe pas.</h1>
        <p class="text-body-secondary">L'adresse <code><?= htmlspecialchars($adresse) ?></code> ne correspond à aucune page. Elle a peut-être été déplacée ou supprimée.</p>
        <div class="d-flex flex-wrap gap-2 mt-4">
          <?php if ($precedente !== '') { ?>
          <a href="<?= BASE_URL . htmlspecialchars($precedente) ?>" class="btn btn-light"><i class="bi bi-arrow-left"></i>Page précédente</a>
          <?php } ?>
          <a href="<?= BASE_URL . $accueil ?>" class="btn btn-primary"><i class="bi bi-house"></i>Retour à l'accueil</a>
        </div>
        <?php if ($utilisateur !== null) { ?>
        <div class="d-flex flex-wrap gap-3 small text-body-secondary border-top pt-3 mt-4">
          <span>Pages utiles :</span>
          <a href="<?= BASE_URL ?>/reservations">Réservations</a>
          <a href="<?= BASE_URL ?>/clients">Clients</a>
          <a href="<?= BASE_URL ?>/chambres">Chambres</a>
        </div>
        <?php } ?>
      </div>
    </div>
  </main>
</body>
</html>
