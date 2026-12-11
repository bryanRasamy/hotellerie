<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Nouveau client – Hôtel Ravinala</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/base.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/components.css">
</head>
<body>
  <?php $actif = 'clients'; include __DIR__ . '/inc/navigation.php'; ?>
  <?php $annuler = ($valeurs['retour'] ?? '') === 'reservation' ? '/reservations/ajouter' : \app\utils\Navigation::liste('clients'); ?>
  <main class="container-xl py-4" id="contenu">
    <div class="page-header">
      <div>
        <nav aria-label="Fil d'Ariane"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= BASE_URL . $navaccueil ?>">Accueil</a></li><li class="breadcrumb-item"><a href="<?= BASE_URL . htmlspecialchars(\app\utils\Navigation::liste('clients')) ?>">Clients</a></li><li class="breadcrumb-item active" aria-current="page">Nouveau client</li></ol></nav>
        <h1>Nouveau client</h1>
        <p>Les champs marqués d'un <span class="text-danger">*</span> sont obligatoires.</p>
      </div>
    </div>

    <form class="card" method="post" action="<?= BASE_URL ?>/clients" novalidate data-validate>
      <input type="hidden" name="retour" value="<?= htmlspecialchars($valeurs['retour'] ?? '') ?>">
      <input type="hidden" name="jeton_formulaire" value="<?= htmlspecialchars($jetonformulaire) ?>">
      <div class="card-body">
        <?php if (isset($erreurs['jeton'])) { ?>
      <div class="alert alert-warning" role="alert"><i class="bi bi-clock-history"></i><div><?= htmlspecialchars($erreurs['jeton']) ?></div></div>
      <?php } ?>
        <div class="alert alert-danger" role="alert" data-error-summary<?= empty(array_diff_key($erreurs, ['jeton' => 1])) ? ' hidden' : '' ?>>
          <i class="bi bi-exclamation-octagon"></i>
          <div><span class="d-block fw-bold">Le formulaire contient <span data-error-count><?= count(array_diff_key($erreurs, ['jeton' => 1])) ?></span> erreur(s)</span>Corrigez les champs signalés. Les autres saisies sont conservées.</div>
        </div>
        <div class="row g-4">
          <div class="col-lg-3">
            <h2 class="h3">Identité</h2>
            <p class="text-muted small">Nom tel qu'il apparaît sur la pièce d'identité.</p>
          </div>
          <div class="col-lg-9">
            <div class="row g-3">
              <div class="col-md-2">
                <label class="form-label" for="civilite">Civilité</label>
                <select class="form-select<?= isset($erreurs['civilite']) ? ' is-invalid' : '' ?>" id="civilite" name="civilite">
                  <?php foreach ($civilites as $c) { ?>
                  <option<?= ($valeurs['civilite'] ?? '') === $c ? ' selected' : '' ?>><?= $c ?></option>
                  <?php } ?>
                </select>
                <div class="invalid-feedback"><?= htmlspecialchars($erreurs['civilite'] ?? 'Choisissez une civilité.') ?></div>
              </div>
              <div class="col-md-5">
                <label class="form-label" for="prenom">Prénom</label>
                <input class="form-control<?= isset($erreurs['prenom']) ? ' is-invalid' : '' ?>" id="prenom" name="prenom" value="<?= htmlspecialchars($valeurs['prenom'] ?? '') ?>" maxlength="80" autocomplete="off" aria-describedby="prenomAide">
                <div class="invalid-feedback"><?= htmlspecialchars($erreurs['prenom'] ?? 'Le prénom ne doit pas dépasser 80 caractères.') ?></div>
                <div class="form-text" id="prenomAide">Laisser vide pour une société.</div>
              </div>
              <div class="col-md-5">
                <label class="form-label required" for="nom">Nom</label>
                <input class="form-control<?= isset($erreurs['nom']) ? ' is-invalid' : '' ?>" id="nom" name="nom" value="<?= htmlspecialchars($valeurs['nom'] ?? '') ?>" maxlength="80" autocomplete="off" required>
                <div class="invalid-feedback"><?= htmlspecialchars($erreurs['nom'] ?? 'Le nom est obligatoire.') ?></div>
              </div>
              <div class="col-md-4">
                <label class="form-label" for="naissance">Date de naissance</label>
                <input class="form-control<?= isset($erreurs['naissance']) ? ' is-invalid' : '' ?>" type="date" id="naissance" name="naissance" value="<?= htmlspecialchars($valeurs['naissance'] ?? '') ?>" max="<?= $naissancemax ?>">
                <div class="invalid-feedback"><?= htmlspecialchars($erreurs['naissance'] ?? 'Le client doit être majeur.') ?></div>
              </div>
              <div class="col-md-8">
                <label class="form-label" for="nationalite">Nationalité</label>
                <input class="form-control<?= isset($erreurs['nationalite']) ? ' is-invalid' : '' ?>" id="nationalite" name="nationalite" value="<?= htmlspecialchars($valeurs['nationalite'] ?? '') ?>" maxlength="50" placeholder="Malagasy">
                <div class="invalid-feedback"><?= htmlspecialchars($erreurs['nationalite'] ?? 'La nationalité ne doit pas dépasser 50 caractères.') ?></div>
              </div>
              <div class="col-md-4">
                <label class="form-label" for="piece">Type de pièce</label>
                <select class="form-select<?= isset($erreurs['piece']) ? ' is-invalid' : '' ?>" id="piece" name="piece">
                  <option value="">Aucune</option>
                  <?php foreach ($pieces as $code => $libelle) { ?>
                  <option value="<?= $code ?>"<?= ($valeurs['piece'] ?? '') === $code ? ' selected' : '' ?>><?= $libelle ?></option>
                  <?php } ?>
                </select>
                <div class="invalid-feedback" id="pieceErreur"><?= htmlspecialchars($erreurs['piece'] ?? 'Choisissez le type de la pièce d\'identité.') ?></div>
              </div>
              <div class="col-md-8">
                <label class="form-label" for="numero_piece">Numéro de pièce</label>
                <input class="form-control text-uppercase<?= isset($erreurs['numero_piece']) ? ' is-invalid' : '' ?>" id="numero_piece" name="numero_piece" value="<?= htmlspecialchars($valeurs['numero_piece'] ?? '') ?>" pattern="[0-9A-Za-z ]{6,20}" maxlength="20" autocomplete="off">
                <div class="invalid-feedback" id="numeroPieceErreur"><?= htmlspecialchars($erreurs['numero_piece'] ?? 'De 6 à 20 chiffres ou lettres majuscules.') ?></div>
              </div>
            </div>
          </div>
        </div>
        <div class="row g-4 border-top pt-4 mt-4">
          <div class="col-lg-3">
            <h2 class="h3">Coordonnées</h2>
            <p class="text-muted small">Utilisées pour envoyer les confirmations de réservation.</p>
          </div>
          <div class="col-lg-9">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label required" for="email">Adresse e-mail</label>
                <input class="form-control<?= isset($erreurs['email']) ? ' is-invalid' : '' ?>" type="email" id="email" name="email" value="<?= htmlspecialchars($valeurs['email'] ?? '') ?>" autocomplete="off" required>
                <div class="invalid-feedback"><?= htmlspecialchars($erreurs['email'] ?? 'Saisissez une adresse valide, par exemple nom@exemple.mg.') ?></div>
              </div>
              <div class="col-md-6">
                <label class="form-label required" for="telephone">Téléphone</label>
                <input class="form-control<?= isset($erreurs['telephone']) ? ' is-invalid' : '' ?>" type="tel" id="telephone" name="telephone" value="<?= htmlspecialchars($valeurs['telephone'] ?? '') ?>" pattern="\+?[0-9 ]{8,20}" placeholder="+261 34 12 345 67" autocomplete="off" required>
                <div class="invalid-feedback"><?= htmlspecialchars($erreurs['telephone'] ?? 'Format attendu : +261 34 12 345 67.') ?></div>
              </div>
              <div class="col-12">
                <label class="form-label" for="adresse">Adresse</label>
                <input class="form-control<?= isset($erreurs['adresse']) ? ' is-invalid' : '' ?>" id="adresse" name="adresse" value="<?= htmlspecialchars($valeurs['adresse'] ?? '') ?>" maxlength="150" autocomplete="off">
                <div class="invalid-feedback"><?= htmlspecialchars($erreurs['adresse'] ?? 'L\'adresse ne doit pas dépasser 150 caractères.') ?></div>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="ville">Ville</label>
                <input class="form-control<?= isset($erreurs['ville']) ? ' is-invalid' : '' ?>" id="ville" name="ville" value="<?= htmlspecialchars($valeurs['ville'] ?? '') ?>" maxlength="80" autocomplete="off">
                <div class="invalid-feedback"><?= htmlspecialchars($erreurs['ville'] ?? 'La ville ne doit pas dépasser 80 caractères.') ?></div>
              </div>
              <div class="col-md-6">
                <label class="form-label required" for="pays">Pays</label>
                <select class="form-select<?= isset($erreurs['pays']) ? ' is-invalid' : '' ?>" id="pays" name="pays" required>
                  <option value="">Choisir…</option>
                  <?php foreach ($pays as $p) { ?>
                  <option<?= ($valeurs['pays'] ?? '') === $p ? ' selected' : '' ?>><?= htmlspecialchars($p) ?></option>
                  <?php } ?>
                </select>
                <div class="invalid-feedback"><?= htmlspecialchars($erreurs['pays'] ?? 'Choisissez un pays.') ?></div>
              </div>
            </div>
          </div>
        </div>
        <div class="row g-4 border-top pt-4 mt-4">
          <div class="col-lg-3">
            <h2 class="h3">Notes</h2>
            <p class="text-muted small">Remarques utiles sur le client, visibles par le personnel.</p>
          </div>
          <div class="col-lg-9">
            <label class="form-label" for="notes">Notes internes</label>
            <textarea class="form-control<?= isset($erreurs['notes']) ? ' is-invalid' : '' ?>" id="notes" name="notes" rows="3" maxlength="500" aria-describedby="notesAide"><?= htmlspecialchars($valeurs['notes'] ?? '') ?></textarea>
            <div class="invalid-feedback"><?= htmlspecialchars($erreurs['notes'] ?? 'Les notes ne doivent pas dépasser 500 caractères.') ?></div>
            <div class="form-text" id="notesAide">500 caractères maximum.</div>
          </div>
        </div>
      </div>
      <div class="card-footer d-flex justify-content-end gap-2 py-3">
        <a href="<?= BASE_URL . htmlspecialchars($annuler) ?>" class="btn btn-light">Annuler</a>
        <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i>Enregistrer le client</button>
      </div>
    </form>
  </main>
  <footer class="app-footer">
    <div class="container-xl py-3 d-flex flex-wrap justify-content-between gap-2">
      <span><strong>Hôtel Ravinala</strong>, rue Rainandriamampandry, Antananarivo</span>
      <span>Version 1.0</span>
    </div>
  </footer>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/js/app.js"></script>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/js/pages/client-form.js"></script>
</body>
</html>
