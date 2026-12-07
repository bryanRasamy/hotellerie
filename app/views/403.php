<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Accès refusé – Hôtel Ravinala</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/base.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/components.css">
</head>
<body>
  <main class="container min-vh-100 d-flex align-items-center py-5" id="contenu">
    <div class="row g-5 align-items-center w-100">
      <div class="col-md-5 text-center">
        <span class="fob fob-xl fob-occupee" aria-hidden="true">403</span>
      </div>
      <div class="col-md-7">
        <a class="logo mb-4" href="<?= BASE_URL ?>/"><span class="logo-fob">R</span><span class="logo-name">Ravinala<small>Hôtel à Antananarivo</small></span></a>
        <h1>Chambre 403 : accès réservé.</h1>
        <p class="text-body-secondary">Vous êtes connecté, mais votre rôle <strong><?= htmlspecialchars($utilisateur['role_libelle'] ?? '') ?></strong> ne permet pas d'ouvrir cette page. Contactez un administrateur si vous avez besoin de cet accès.</p>
        <div class="d-flex flex-wrap gap-2 mt-4">
          <a href="<?= BASE_URL . $accueil ?>" class="btn btn-primary"><i class="bi bi-house"></i>Retour à mon espace</a>
        </div>
      </div>
    </div>
  </main>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="assets/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="assets/js/app.js"></script>
</body>
</html>
