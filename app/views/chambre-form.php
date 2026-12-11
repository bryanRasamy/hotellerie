<?php
$modification = !empty($chambre);
$titre = $modification ? 'Modifier la chambre ' . $chambre['numero'] : 'Ajouter une chambre';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($titre) ?> – Hôtel Ravinala</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/base.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/components.css">
</head>
<body>
  <?php $actif = 'chambres'; include __DIR__ . '/inc/navigation.php'; ?>
  <main class="container-xl py-4" id="contenu">
    <div class="page-header">
      <div>
        <nav aria-label="Fil d'Ariane"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= BASE_URL . $navaccueil ?>">Accueil</a></li><li class="breadcrumb-item"><a href="<?= BASE_URL . htmlspecialchars(\app\utils\Navigation::liste('chambres')) ?>">Chambres</a></li><li class="breadcrumb-item active" aria-current="page"><?= $modification ? 'Modifier' : 'Ajouter' ?></li></ol></nav>
        <h1><?= htmlspecialchars($titre) ?></h1>
        <p>Les champs marqués d'un <span class="text-danger">*</span> sont obligatoires.</p>
      </div>
    </div>

    <form method="post" action="<?= BASE_URL ?>/chambres<?= $modification ? '/' . $chambre['id'] : '' ?>" enctype="multipart/form-data" novalidate data-validate>
      <?php if ($modification) { ?>
      <input type="hidden" name="_method" value="PUT">
      <?php } else { ?>
      <input type="hidden" name="jeton_formulaire" value="<?= htmlspecialchars($jetonformulaire) ?>">
      <?php } ?>
      <?php if (isset($erreurs['jeton'])) { ?>
      <div class="alert alert-warning" role="alert"><i class="bi bi-clock-history"></i><div><?= htmlspecialchars($erreurs['jeton']) ?></div></div>
      <?php } ?>
      <div class="alert alert-danger" role="alert" data-error-summary<?= empty(array_diff_key($erreurs, ['jeton' => 1])) ? ' hidden' : '' ?>>
        <i class="bi bi-exclamation-octagon"></i>
        <div><span class="d-block fw-bold">Le formulaire contient <span data-error-count><?= count($erreurs) ?></span> erreur(s)</span>Corrigez les champs signalés en rouge.</div>
      </div>
      <div class="row g-4">
        <div class="col-xl-8">
          <div class="card">
            <div class="card-body">
              <h2 class="h3 mb-3">Informations générales</h2>
              <div class="row g-3">
                <div class="col-md-3">
                  <label class="form-label required" for="numero">Numéro</label>
                  <input class="form-control<?= isset($erreurs['numero']) ? ' is-invalid' : '' ?>" id="numero" name="numero" value="<?= htmlspecialchars($valeurs['numero'] ?? '') ?>" inputmode="numeric" pattern="[0-9]{2}" maxlength="2" placeholder="14" required aria-describedby="numeroAide">
                  <div class="invalid-feedback"><?= htmlspecialchars($erreurs['numero'] ?? 'Le numéro est composé de 2 chiffres, par exemple 14.') ?></div>
                  <div class="form-text" id="numeroAide">Le premier chiffre est l'étage.</div>
                </div>
                <div class="col-md-5">
                  <label class="form-label required" for="nom">Nom de la chambre</label>
                  <input class="form-control<?= isset($erreurs['nom']) ? ' is-invalid' : '' ?>" id="nom" name="nom" value="<?= htmlspecialchars($valeurs['nom'] ?? '') ?>" maxlength="60" placeholder="Chambre Nosy Be" required>
                  <div class="invalid-feedback"><?= htmlspecialchars($erreurs['nom'] ?? 'Le nom de la chambre est obligatoire.') ?></div>
                </div>
                <div class="col-md-4">
                  <label class="form-label required" for="type">Type</label>
                  <select class="form-select<?= isset($erreurs['type']) ? ' is-invalid' : '' ?>" id="type" name="type" required>
                    <option value="">Choisir un type…</option>
                    <?php foreach ($types as $t) { ?>
                    <option value="<?= $t['id'] ?>"<?= (string) ($valeurs['type'] ?? '') === (string) $t['id'] ? ' selected' : '' ?>><?= htmlspecialchars($t['nom']) ?></option>
                    <?php } ?>
                  </select>
                  <div class="invalid-feedback"><?= htmlspecialchars($erreurs['type'] ?? 'Choisissez un type dans la liste.') ?></div>
                </div>
                <div class="col-12">
                  <label class="form-label" for="description">Description</label>
                  <textarea class="form-control<?= isset($erreurs['description']) ? ' is-invalid' : '' ?>" id="description" name="description" rows="4" maxlength="600" aria-describedby="descriptionAide"><?= htmlspecialchars($valeurs['description'] ?? '') ?></textarea>
                  <div class="invalid-feedback"><?= htmlspecialchars($erreurs['description'] ?? 'La description ne doit pas dépasser 600 caractères.') ?></div>
                  <div class="form-text" id="descriptionAide">Affichée sur la fiche chambre. 600 caractères maximum.</div>
                </div>
              </div>
              <div class="border-top pt-4 mt-4">
                <h2 class="h3 mb-3">Capacité et tarif</h2>
                <div class="row g-3">
                  <div class="col-md-3">
                    <label class="form-label required" for="prix">Prix / nuit</label>
                    <div class="input-group has-validation">
                      <input class="form-control<?= isset($erreurs['prix']) ? ' is-invalid' : '' ?>" type="number" id="prix" name="prix" value="<?= htmlspecialchars($valeurs['prix'] ?? '') ?>" min="1000" max="10000000" step="1" placeholder="140000" required>
                      <span class="input-group-text">Ar</span>
                      <div class="invalid-feedback"><?= htmlspecialchars($erreurs['prix'] ?? 'Saisissez un prix entre 1 000 et 10 000 000 Ar.') ?></div>
                    </div>
                  </div>
                  <div class="col-md-3">
                    <label class="form-label required" for="personnes">Personnes</label>
                    <input class="form-control<?= isset($erreurs['personnes']) ? ' is-invalid' : '' ?>" type="number" id="personnes" name="personnes" value="<?= htmlspecialchars($valeurs['personnes'] ?? '') ?>" min="1" max="10" step="1" required>
                    <div class="invalid-feedback"><?= htmlspecialchars($erreurs['personnes'] ?? 'Entre 1 et 10 personnes.') ?></div>
                  </div>
                  <div class="col-md-3">
                    <label class="form-label required" for="lits">Lits</label>
                    <input class="form-control<?= isset($erreurs['lits']) ? ' is-invalid' : '' ?>" type="number" id="lits" name="lits" value="<?= htmlspecialchars($valeurs['lits'] ?? '') ?>" min="1" max="6" step="1" required>
                    <div class="invalid-feedback"><?= htmlspecialchars($erreurs['lits'] ?? 'Entre 1 et 6 lits.') ?></div>
                  </div>
                  <div class="col-md-3">
                    <label class="form-label" for="superficie">Superficie</label>
                    <div class="input-group has-validation">
                      <input class="form-control<?= isset($erreurs['superficie']) ? ' is-invalid' : '' ?>" type="number" id="superficie" name="superficie" value="<?= htmlspecialchars($valeurs['superficie'] ?? '') ?>" min="1" max="500" step="1">
                      <span class="input-group-text">m²</span>
                      <div class="invalid-feedback"><?= htmlspecialchars($erreurs['superficie'] ?? 'Entre 1 et 500 m².') ?></div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="card-footer d-flex justify-content-end gap-2 py-3">
              <a href="<?= BASE_URL . htmlspecialchars(\app\utils\Navigation::liste('chambres')) ?>" class="btn btn-light">Annuler</a>
              <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i><?= $modification ? 'Enregistrer les modifications' : 'Enregistrer la chambre' ?></button>
            </div>
          </div>
        </div>
        <div class="col-xl-4">
          <div class="card mb-4">
            <div class="card-header"><h2 class="card-title">Photo</h2></div>
            <div class="card-body">
              <?php if ($modification) { ?>
              <img src="<?= BASE_URL ?>/assets/img/<?= htmlspecialchars($chambre['image']) ?>" alt="Photo actuelle de la chambre" class="w-100 rounded-3 object-fit-cover mb-3" height="180" id="apercu">
              <?php } else { ?>
              <img alt="Aperçu de la photo choisie" class="w-100 rounded-3 object-fit-cover mb-3" height="180" id="apercu" hidden>
              <?php } ?>
              <input class="visually-hidden<?= isset($erreurs['photo']) ? ' is-invalid' : '' ?>" type="file" id="photo" name="photo" accept="image/png, image/jpeg"<?= $modification ? '' : ' required' ?> data-taille-max="2097152">
              <label class="d-block border rounded-3 p-4 text-center bg-body-tertiary text-body-secondary" for="photo">
                <i class="bi bi-cloud-arrow-up fs-2 text-primary d-block mb-1"></i>
                <strong class="d-block text-body" id="photoNom"><?= $modification ? 'Remplacer la photo' : 'Choisir une image' ?></strong>
                <span class="small">JPG ou PNG, 2 Mo maximum</span>
              </label>
              <div class="invalid-feedback" id="photoErreur"><?= htmlspecialchars($erreurs['photo'] ?? 'Choisissez une photo de la chambre.') ?></div>
              <?php if ($modification) { ?>
              <div class="form-text">Laissez vide pour garder la photo actuelle.</div>
              <?php } elseif (!empty($erreurs) && !isset($erreurs['photo'])) { ?>
              <div class="form-text">Choisissez à nouveau la photo : elle n'est pas conservée quand le formulaire contient une erreur.</div>
              <?php } ?>
            </div>
          </div>
          <div class="card">
            <div class="card-header"><h2 class="card-title">Statut</h2></div>
            <div class="card-body">
              <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" role="switch" id="ouverte" name="ouverte" value="1"<?= !empty($valeurs['ouverte']) ? ' checked' : '' ?>>
                <label class="form-check-label" for="ouverte">Ouverte à la réservation</label>
              </div>
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="maintenance" name="maintenance" value="1"<?= !empty($valeurs['maintenance']) ? ' checked' : '' ?>>
                <label class="form-check-label" for="maintenance">En maintenance</label>
              </div>
              <p class="form-text mb-0 mt-2">Une chambre en maintenance n'apparaît pas dans les disponibilités.</p>
            </div>
          </div>
        </div>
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
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/js/pages/chambre-form.js"></script>
</body>
</html>
