<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Service indisponible – Hôtel Ravinala</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/base.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/components.css">
</head>
<body>
  <main class="container min-vh-100 d-flex align-items-center py-5" id="contenu">
    <div class="row g-5 align-items-center w-100">
      <div class="col-md-5 text-center">
        <span class="fob fob-xl fob-occupee" aria-hidden="true">500</span>
      </div>
      <div class="col-md-7">
        <a class="logo mb-4" href="<?= BASE_URL ?>/"><span class="logo-fob">R</span><span class="logo-name">Ravinala<small>Hôtel à Antananarivo</small></span></a>
        <h1>Chambre 500 : en maintenance.</h1>
        <p class="text-body-secondary">Une erreur est survenue de notre côté et la page n'a pas pu s'afficher. Si vous veniez d'envoyer un formulaire, vérifiez dans la liste avant de recommencer : l'enregistrement a pu être fait ou non.</p>
        <div class="d-flex flex-wrap gap-2 mt-4">
          <?php if (($reessayer ?? '') !== '') { ?>
          <a href="<?= htmlspecialchars($reessayer) ?>" class="btn btn-light"><i class="bi bi-arrow-clockwise"></i>Réessayer</a>
          <?php } ?>
          <a href="<?= BASE_URL . htmlspecialchars($accueil ?? '/') ?>" class="btn btn-primary"><i class="bi bi-house"></i>Retour à l'accueil</a>
        </div>
        <?php if (($reference ?? '') !== '') { ?>
        <p class="text-xs text-body-secondary mt-4 mb-0">Référence de l'incident : <?= htmlspecialchars($reference) ?>, à communiquer à l'administrateur.</p>
        <?php } ?>
      </div>
    </div>
  </main>
</body>
</html>
