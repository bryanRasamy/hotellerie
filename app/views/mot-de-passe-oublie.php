<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mot de passe oublié – Hôtel Ravinala</title>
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
        <p class="small fw-semibold text-primary mb-1">Étape 1 sur 2</p>
        <h1>Mot de passe oublié ?</h1>
        <p class="text-body-secondary mb-4">Saisissez votre adresse e-mail. Si un compte y est associé, vous recevrez un lien de réinitialisation valable 30 minutes.</p>
        <?php if ($envoye) { ?>
        <div class="alert alert-success" role="status">
          <i class="bi bi-envelope-check"></i>
          <div><span class="d-block fw-bold">Demande envoyée</span>Si un compte existe pour cette adresse, un e-mail vient d'être envoyé.</div>
        </div>
        <?php if ($lien) { ?>
        <div class="alert alert-warning" role="status">
          <i class="bi bi-cone-striped"></i>
          <div><span class="d-block fw-bold">Mode démo : aucun e-mail n'est envoyé</span><a href="<?= htmlspecialchars($lien) ?>">Ouvrir le lien de réinitialisation</a></div>
        </div>
        <?php } ?>
        <?php } else { ?>
        <form method="post" action="<?= BASE_URL ?>/mot-de-passe-oublie" novalidate>
          <div class="mb-4">
            <label class="form-label" for="email">Adresse e-mail</label>
            <input class="form-control<?= $erreur ? ' is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" autocomplete="email" required>
            <div class="invalid-feedback"><?= htmlspecialchars($erreur ?? '') ?></div>
          </div>
          <button class="btn btn-primary btn-lg w-100" type="submit">Envoyer le lien</button>
        </form>
        <?php } ?>
        <div class="alert alert-info mt-4 mb-0">
          <i class="bi bi-info-circle"></i>
          <div>Le message est le même que l'adresse existe ou non : on ne révèle pas quels e-mails sont inscrits.</div>
        </div>
        <p class="text-center small text-body-secondary mt-4"><a href="<?= BASE_URL ?>/connexion"><i class="bi bi-arrow-left me-1"></i>Retour à la connexion</a></p>
      </div>
    </main>
  </div>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
