<?php
$initiales = mb_strtoupper(mb_substr($profil['prenom'], 0, 1) . mb_substr($profil['nom'], 0, 1));
$dateMotDePasse = $profil['mot_de_passe_modifie_le']
    ? date('d/m/Y', strtotime($profil['mot_de_passe_modifie_le']))
    : 'Jamais modifié';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mon profil – Hôtel Ravinala</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/base.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/components.css">
</head>
<body>
  <?php include __DIR__ . '/inc/navigation.php'; ?>
  <main class="container-xl py-4" id="contenu">
    <div class="page-header">
      <div>
        <nav aria-label="Fil d'Ariane"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= BASE_URL . $navaccueil ?>">Accueil</a></li><li class="breadcrumb-item active" aria-current="page">Mon profil</li></ol></nav>
        <h1>Mon profil</h1>
        <p>Vos informations personnelles et votre mot de passe.</p>
      </div>
    </div>

    <?php if ($succes) { ?>
    <div class="alert alert-success" role="status"><i class="bi bi-check-circle"></i><div><?= htmlspecialchars($succes) ?></div></div>
    <?php } ?>
    <?php if ($erreurflash) { ?>
    <div class="alert alert-danger" role="alert"><i class="bi bi-exclamation-octagon"></i><div><?= htmlspecialchars($erreurflash) ?></div></div>
    <?php } ?>
    <?php if (!empty($erreurs)) { ?>
    <div class="alert alert-danger" role="alert">
      <i class="bi bi-exclamation-octagon"></i>
      <div><span class="d-block fw-bold">Le formulaire contient <?= count($erreurs) ?> erreur(s)</span>Corrigez les champs signalés.</div>
    </div>
    <?php } ?>

    <div class="row g-4">
      <div class="col-lg-3">
        <div class="card mb-3">
          <div class="card-body text-center">
            <span class="avatar avatar-lg mb-3"><?= htmlspecialchars($initiales) ?></span>
            <h2 class="h3 mb-1"><?= htmlspecialchars($profil['prenom'] . ' ' . $profil['nom']) ?></h2>
            <span class="badge bg-primary-subtle text-primary-emphasis"><?= htmlspecialchars($profil['role_libelle']) ?></span>
          </div>
        </div>
        <nav class="list-group" aria-label="Sections du profil">
          <a class="list-group-item list-group-item-action active" href="#informations" aria-current="true"><i class="bi bi-person me-2"></i>Informations</a>
          <a class="list-group-item list-group-item-action" href="#securite"><i class="bi bi-shield-lock me-2"></i>Sécurité</a>
        </nav>
      </div>
      <div class="col-lg-9">
        <form class="card mb-4" id="informations" method="post" action="<?= BASE_URL ?>/profil" novalidate>
          <input type="hidden" name="jeton" value="<?= htmlspecialchars($jeton) ?>">
          <div class="card-header"><div><h2 class="card-title">Informations personnelles</h2><p class="small text-body-secondary mb-0">Vos coordonnées utilisées dans l'application.</p></div></div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label required" for="prenom">Prénom</label>
                <input class="form-control<?= isset($erreurs['prenom']) ? ' is-invalid' : '' ?>" id="prenom" name="prenom" value="<?= htmlspecialchars($valeurs['prenom'] ?? $profil['prenom']) ?>" maxlength="80" autocomplete="given-name" required>
                <div class="invalid-feedback"><?= htmlspecialchars($erreurs['prenom'] ?? 'Le prénom est obligatoire.') ?></div>
              </div>
              <div class="col-md-6">
                <label class="form-label required" for="nom">Nom</label>
                <input class="form-control<?= isset($erreurs['nom']) ? ' is-invalid' : '' ?>" id="nom" name="nom" value="<?= htmlspecialchars($valeurs['nom'] ?? $profil['nom']) ?>" maxlength="80" autocomplete="family-name" required>
                <div class="invalid-feedback"><?= htmlspecialchars($erreurs['nom'] ?? 'Le nom est obligatoire.') ?></div>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="telephone">Téléphone</label>
                <input class="form-control<?= isset($erreurs['telephone']) ? ' is-invalid' : '' ?>" type="tel" id="telephone" name="telephone" value="<?= htmlspecialchars($valeurs['telephone'] ?? $profil['telephone']) ?>" maxlength="20" autocomplete="tel">
                <div class="invalid-feedback"><?= htmlspecialchars($erreurs['telephone'] ?? 'Format attendu : +261 34 12 345 67.') ?></div>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="role">Rôle</label>
                <input class="form-control" id="role" value="<?= htmlspecialchars($profil['role_libelle']) ?>" disabled readonly>
                <div class="form-text"><i class="bi bi-lock"></i> Le rôle est attribué par un administrateur.</div>
              </div>
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 p-3 mt-4 bg-body-tertiary border rounded-3">
              <div>
                <span class="form-label d-block mb-0">Adresse e-mail</span>
                <span><?= htmlspecialchars($profil['email']) ?></span>
                <?php if ($profil['email_verifie_le']) { ?>
                <span class="badge bg-success-subtle text-success-emphasis ms-2"><i class="bi bi-patch-check"></i>Vérifiée</span>
                <?php } else { ?>
                <span class="badge bg-warning-subtle text-warning-emphasis ms-2">Non vérifiée</span>
                <?php } ?>
              </div>
              <button type="button" class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#emailModal">Changer l'e-mail</button>
            </div>
          </div>
          <div class="card-footer d-flex justify-content-end"><button class="btn btn-primary" type="submit">Enregistrer</button></div>
        </form>

        <form class="card" id="securite" method="post" action="<?= BASE_URL ?>/profil/mot-de-passe" novalidate>
          <input type="hidden" name="jeton" value="<?= htmlspecialchars($jeton) ?>">
          <div class="card-header"><div><h2 class="card-title">Mot de passe</h2><p class="small text-body-secondary mb-0">Dernière modification : <?= htmlspecialchars($dateMotDePasse) ?>.</p></div></div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-md-12 col-xl-4">
                <label class="form-label required" for="motdepasse_actuel">Mot de passe actuel</label>
                <input class="form-control<?= isset($erreurs['motdepasse_actuel']) ? ' is-invalid' : '' ?>" type="password" id="motdepasse_actuel" name="motdepasse_actuel" autocomplete="current-password" required>
                <div class="invalid-feedback"><?= htmlspecialchars($erreurs['motdepasse_actuel'] ?? 'Saisissez votre mot de passe actuel.') ?></div>
              </div>
              <div class="col-md-6 col-xl-4">
                <label class="form-label required" for="nouveau_motdepasse">Nouveau mot de passe</label>
                <input class="form-control<?= isset($erreurs['nouveau_motdepasse']) ? ' is-invalid' : '' ?>" type="password" id="nouveau_motdepasse" name="nouveau_motdepasse" autocomplete="new-password" minlength="8" required data-pw-meter="pwMeter">
                <div class="invalid-feedback"><?= htmlspecialchars($erreurs['nouveau_motdepasse'] ?? 'Au moins 8 caractères, un chiffre et une majuscule.') ?></div>
                <div class="pw-strength" id="pwMeter" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
                <div class="form-text" id="pwMeterLabel"></div>
              </div>
              <div class="col-md-6 col-xl-4">
                <label class="form-label required" for="confirmation">Confirmer</label>
                <input class="form-control<?= isset($erreurs['confirmation']) ? ' is-invalid' : '' ?>" type="password" id="confirmation" name="confirmation" autocomplete="new-password" required>
                <div class="invalid-feedback"><?= htmlspecialchars($erreurs['confirmation'] ?? 'Confirmez le nouveau mot de passe.') ?></div>
              </div>
            </div>
            <div class="alert alert-info mt-4 mb-0 small"><i class="bi bi-info-circle"></i><div>La modification s'applique à votre compte. Vous restez connecté sur cette session.</div></div>
          </div>
          <div class="card-footer d-flex justify-content-end"><button class="btn btn-primary" type="submit">Changer le mot de passe</button></div>
        </form>
      </div>
    </div>

    <div class="modal fade" id="emailModal" tabindex="-1" aria-labelledby="emailModalTitle" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="<?= BASE_URL ?>/profil/email" novalidate>
          <input type="hidden" name="jeton" value="<?= htmlspecialchars($jeton) ?>">
          <div class="modal-header"><h2 class="h3 mb-0" id="emailModalTitle">Changer l'adresse e-mail</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label required" for="email">Nouvelle adresse</label>
              <input class="form-control<?= isset($erreurs['email']) ? ' is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= htmlspecialchars($valeurs['email'] ?? '') ?>" autocomplete="email" required>
              <div class="invalid-feedback"><?= htmlspecialchars($erreurs['email'] ?? 'Adresse e-mail invalide.') ?></div>
            </div>
            <div class="mb-3">
              <label class="form-label required" for="confirmation_motdepasse">Mot de passe actuel</label>
              <input class="form-control<?= isset($erreurs['motdepasse']) ? ' is-invalid' : '' ?>" type="password" id="confirmation_motdepasse" name="motdepasse" autocomplete="current-password" required>
              <div class="invalid-feedback"><?= htmlspecialchars($erreurs['motdepasse'] ?? 'Confirmez avec votre mot de passe.') ?></div>
            </div>
            <div class="alert alert-info mb-0 small"><i class="bi bi-info-circle"></i><div>L'adresse sera modifiée immédiatement et marquée comme non vérifiée.</div></div>
          </div>
          <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Enregistrer l'adresse</button></div>
        </form>
      </div>
    </div>
  </main>
  <footer class="app-footer">
    <div class="container-xl py-3 d-flex flex-wrap justify-content-between gap-2">
      <span><strong>Hôtel Ravinala</strong>, rue Rainandriamampandry, Antananarivo</span>
      <span>Version 1.0</span>
    </div>
  </footer>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/js/app.js"></script>
  <?php if (isset($erreurs['email']) || isset($erreurs['motdepasse'])) { ?>
  <script nonce="<?= Flight::get('csp_nonce') ?>">new bootstrap.Modal(document.getElementById('emailModal')).show();</script>
  <?php } ?>
</body>
</html>
