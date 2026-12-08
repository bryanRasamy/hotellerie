<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Connexion – Hôtel Ravinala</title>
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
        <h1>Bon retour parmi nous.</h1>
        <p class="text-body-secondary mb-4">Accédez à votre espace de travail.</p>
        <?php if ($succes) { ?>
        <div class="alert alert-success" role="status">
          <i class="bi bi-check-circle"></i>
          <div><?= htmlspecialchars($succes) ?></div>
        </div>
        <?php } ?>
        <?php if ($erreur) { ?>
        <div class="alert alert-danger" role="alert">
          <i class="bi bi-exclamation-octagon"></i>
          <div><span class="d-block fw-bold">Connexion impossible</span><?= htmlspecialchars($erreur) ?></div>
        </div>
        <?php } ?>
        <?php if ($bloque) { ?>
        <div class="alert alert-warning" role="alert">
          <i class="bi bi-lock"></i>
          <div><span class="d-block fw-bold">Trop de tentatives</span>Par sécurité, réessayez dans 15 minutes ou réinitialisez votre mot de passe.</div>
        </div>
        <?php } ?>
        <form method="post" action="<?= BASE_URL ?>/connexion">
          <div class="mb-3">
            <label class="form-label" for="email">Adresse e-mail</label>
            <input class="form-control" type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" autocomplete="email" required placeholder="prenom.nom@exemple.mg">
          </div>
          <div class="mb-4">
            <div class="d-flex justify-content-between">
              <label class="form-label" for="password">Mot de passe</label>
              <a href="<?= BASE_URL ?>/mot-de-passe-oublie" class="small">Mot de passe oublié ?</a>
            </div>
            <div class="input-group">
              <input class="form-control" type="password" id="password" name="password" autocomplete="current-password" required>
              <button class="btn btn-light" type="button" data-toggle-password="password" aria-label="Afficher le mot de passe"><i class="bi bi-eye"></i></button>
            </div>
          </div>
          <button class="btn btn-primary btn-lg w-100" type="submit">Se connecter</button>
        </form>
        <p class="text-center small text-body-secondary mt-4">Vous travaillez à l'hôtel ? <a href="<?= BASE_URL ?>/inscription">Demander un compte</a></p>
        <div class="small text-body-secondary bg-body-tertiary border rounded-3 p-3 mt-4">
          <strong class="d-block mb-1">Comptes de démonstration</strong>
          <ul class="list-unstyled my-2"><li><code>admin@hotel-ravinala.mg</code> administrateur</li><li><code>gestion@hotel-ravinala.mg</code> gestionnaire</li><li><code>reception@hotel-ravinala.mg</code> réception</li></ul><span>Mot de passe : <code>Hotel2026!</code></span>
        </div>
      </div>
    </main>
  </div>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
