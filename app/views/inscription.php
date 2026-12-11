<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Créer un compte – Hôtel Ravinala</title>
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
        <h1>Créer un compte.</h1>
        <p class="text-body-secondary mb-4">Réservé au personnel de l'hôtel. Le compte est créé avec le rôle <strong>Utilisateur</strong> et doit être activé par un administrateur avant la première connexion.</p>
        <form method="post" action="<?= BASE_URL ?>/inscription" novalidate>
          <input type="hidden" name="jeton_formulaire" value="<?= htmlspecialchars($jetonformulaire) ?>">
          <?php if (isset($erreurs['jeton'])) { ?>
          <div class="alert alert-warning" role="alert"><i class="bi bi-clock-history"></i><div><?= htmlspecialchars($erreurs['jeton']) ?></div></div>
          <?php } ?>
          <?php if (!empty(array_diff_key($erreurs, ['jeton' => 1]))) { ?>
          <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-octagon"></i>
            <div><span class="d-block fw-bold">Le formulaire contient <?= count(array_diff_key($erreurs, ['jeton' => 1])) ?> erreur(s)</span>Corrigez les champs signalés en rouge.</div>
          </div>
          <?php } ?>
          <div class="row g-3">
            <div class="col-sm-6">
              <label class="form-label required" for="prenom">Prénom</label>
              <input class="form-control<?= isset($erreurs['prenom']) ? ' is-invalid' : '' ?>" id="prenom" name="prenom" value="<?= htmlspecialchars($valeurs['prenom'] ?? '') ?>" autocomplete="given-name" required>
              <div class="invalid-feedback"><?= htmlspecialchars($erreurs['prenom'] ?? '') ?></div>
            </div>
            <div class="col-sm-6">
              <label class="form-label required" for="nom">Nom</label>
              <input class="form-control<?= isset($erreurs['nom']) ? ' is-invalid' : '' ?>" id="nom" name="nom" value="<?= htmlspecialchars($valeurs['nom'] ?? '') ?>" autocomplete="family-name" required>
              <div class="invalid-feedback"><?= htmlspecialchars($erreurs['nom'] ?? '') ?></div>
            </div>
            <div class="col-12">
              <label class="form-label required" for="email">Adresse e-mail</label>
              <input class="form-control<?= isset($erreurs['email']) ? ' is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= htmlspecialchars($valeurs['email'] ?? '') ?>" autocomplete="email" required>
              <div class="invalid-feedback"><?= htmlspecialchars($erreurs['email'] ?? '') ?></div>
            </div>
            <div class="col-12">
              <label class="form-label required" for="password">Mot de passe</label>
              <div class="input-group has-validation">
                <input class="form-control<?= isset($erreurs['password']) ? ' is-invalid' : '' ?>" type="password" id="password" name="password" autocomplete="new-password" minlength="8" required data-pw-meter="pwMeter" aria-describedby="pwHelp">
                <button class="btn btn-light" type="button" data-toggle-password="password" aria-label="Afficher le mot de passe"><i class="bi bi-eye"></i></button>
                <div class="invalid-feedback"><?= htmlspecialchars($erreurs['password'] ?? '') ?></div>
              </div>
              <div class="pw-strength" id="pwMeter" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
              <div class="form-text d-flex justify-content-between" id="pwHelp"><span>8 caractères minimum, avec chiffres et majuscules.</span><span id="pwMeterLabel"></span></div>
            </div>
            <div class="col-12">
              <label class="form-label required" for="password2">Confirmer le mot de passe</label>
              <input class="form-control<?= isset($erreurs['password2']) ? ' is-invalid' : '' ?>" type="password" id="password2" name="password2" autocomplete="new-password" required>
              <div class="invalid-feedback"><?= htmlspecialchars($erreurs['password2'] ?? '') ?></div>
            </div>
            <div class="col-12">
              <div class="form-check">
                <input class="form-check-input<?= isset($erreurs['cgu']) ? ' is-invalid' : '' ?>" type="checkbox" id="cgu" name="cgu" value="1" required>
                <label class="form-check-label" for="cgu">J'accepte les conditions d'utilisation</label>
                <div class="invalid-feedback"><?= htmlspecialchars($erreurs['cgu'] ?? '') ?></div>
              </div>
            </div>
          </div>
          <button class="btn btn-primary btn-lg w-100 mt-4" type="submit">Créer mon compte</button>
        </form>
        <p class="text-center small text-body-secondary mt-4">Déjà inscrit ? <a href="<?= BASE_URL ?>/connexion">Se connecter</a></p>
      </div>
    </main>
  </div>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="assets/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="assets/js/app.js"></script>
</body>
</html>
