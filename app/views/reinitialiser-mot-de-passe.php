<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Nouveau mot de passe – Hôtel Ravinala</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/base.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/components.css">
</head>
<body class="bg-white">
  <a class="visually-hidden-focusable position-absolute top-0 start-0 m-2 btn btn-accent" href="#contenu">Aller au contenu</a>
  <div class="row g-0 min-vh-100">
    <aside class="col-lg-6 d-none d-lg-flex flex-column justify-content-between p-5 bg-primary text-white">
      <a class="logo text-white" href="<?= BASE_URL ?>/"><span class="logo-fob bg-warning text-dark">R</span><span class="logo-name">Ravinala<small class="text-white-50">Hôtel à Antananarivo</small></span></a>
      <div class="d-flex justify-content-center gap-4" aria-hidden="true">
        <span class="key fob-libre text-primary-emphasis"><strong>01</strong><span>Jacaranda</span></span>
        <span class="key fob-attendue"><strong>12</strong><span>Baobab</span></span>
        <span class="key bg-primary-subtle text-primary-emphasis"><strong>24</strong><span>Isalo</span></span>
      </div>
      <div>
        <p class="h2 text-white mb-2">La réception, le planning et les chiffres du jour, au même endroit.</p>
        <p class="text-white-50 mb-0">Chaque membre du personnel retrouve ce dont il a besoin selon son rôle : réception, gestion ou administration.</p>
      </div>
    </aside>
    <main class="col-lg-6 d-flex align-items-center justify-content-center p-4 p-md-5" id="contenu">
      <div class="col-12 col-sm-8 col-lg-10 col-xl-8">
        <a class="logo d-lg-none mb-4" href="<?= BASE_URL ?>/"><span class="logo-fob">R</span><span class="logo-name">Ravinala<small>Hôtel à Antananarivo</small></span></a>
        <p class="small fw-semibold text-primary mb-1">Étape 2 sur 2</p>
        <?php if (!$jeton) { ?>
        <h1>Ce lien n'est plus valable.</h1>
        <p class="text-body-secondary mb-4">Le lien a expiré, a déjà servi ou n'existe pas. Demandez-en un nouveau : il sera valable 30 minutes.</p>
        <a href="<?= BASE_URL ?>/mot-de-passe-oublie" class="btn btn-primary btn-lg w-100">Demander un nouveau lien</a>
        <?php } else { ?>
        <h1>Un nouveau mot de passe.</h1>
        <p class="text-body-secondary mb-4">Choisissez un nouveau mot de passe pour <strong><?= htmlspecialchars($jeton['email']) ?></strong>.</p>
        <form method="post" action="<?= BASE_URL ?>/reinitialiser/<?= htmlspecialchars($valeur) ?>" novalidate>
          <div class="mb-3">
            <label class="form-label required" for="password">Nouveau mot de passe</label>
            <div class="input-group has-validation">
              <input class="form-control<?= isset($erreurs['password']) ? ' is-invalid' : '' ?>" type="password" id="password" name="password" autocomplete="new-password" minlength="8" required data-pw-meter="pwMeter">
              <button class="btn btn-light" type="button" data-toggle-password="password" aria-label="Afficher le mot de passe"><i class="bi bi-eye"></i></button>
              <div class="invalid-feedback"><?= htmlspecialchars($erreurs['password'] ?? '') ?></div>
            </div>
            <div class="pw-strength" id="pwMeter" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
            <div class="form-text d-flex justify-content-between"><span>8 caractères minimum, avec chiffres et majuscules.</span><span id="pwMeterLabel"></span></div>
          </div>
          <div class="mb-4">
            <label class="form-label required" for="password2">Confirmer</label>
            <input class="form-control<?= isset($erreurs['password2']) ? ' is-invalid' : '' ?>" type="password" id="password2" name="password2" autocomplete="new-password" required>
            <div class="invalid-feedback"><?= htmlspecialchars($erreurs['password2'] ?? '') ?></div>
          </div>
          <button class="btn btn-primary btn-lg w-100" type="submit">Enregistrer le mot de passe</button>
        </form>
        <p class="text-xs text-body-secondary text-center mt-4 mb-0"><i class="bi bi-clock me-1"></i>Ce lien expire le <?= date('d/m/Y à H:i', strtotime($jeton['expire_le_local'])) ?>.</p>
        <?php } ?>
      </div>
    </main>
  </div>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
