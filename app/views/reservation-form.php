<?php
$modification = !empty($reservation);
$titre = $modification ? 'Modifier ' . $reservation['reference'] : 'Nouvelle réservation';
$retour = $modification ? '/reservations/' . (int) $reservation['id'] : '/reservations';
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
  <?php $actif = 'reservations'; include __DIR__ . '/inc/navigation.php'; ?>
  <main class="container-xl py-4" id="contenu">
    <div class="page-header">
      <div>
        <nav aria-label="Fil d'Ariane"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= BASE_URL . $navaccueil ?>">Accueil</a></li><li class="breadcrumb-item"><a href="<?= BASE_URL ?>/reservations">Réservations</a></li><li class="breadcrumb-item active" aria-current="page">Nouvelle réservation</li></ol></nav>
        <h1>Nouvelle réservation</h1>
        <nav aria-label="Fil d'Ariane"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= BASE_URL ?>/tableau-de-bord">Accueil</a></li><li class="breadcrumb-item"><a href="<?= BASE_URL ?>/reservations">Réservations</a></li><?php if ($modification) { ?><li class="breadcrumb-item"><a href="<?= BASE_URL . $retour ?>"><?= htmlspecialchars($reservation['reference']) ?></a></li><?php } ?><li class="breadcrumb-item active" aria-current="page"><?= $modification ? 'Modifier' : 'Nouvelle réservation' ?></li></ol></nav>
        <h1><?= htmlspecialchars($titre) ?></h1>
        <p>Les champs marqués d'un <span class="text-danger">*</span> sont obligatoires.</p>
      </div>
    </div>

    <?php if (!empty($succes)) { ?>
    <div class="alert alert-success" role="status">
      <i class="bi bi-check-circle"></i>
      <div><?= htmlspecialchars($succes) ?></div>
    </div>
    <?php } ?>
    <form method="post" action="<?= BASE_URL . ($modification ? $retour : '/reservations') ?>" novalidate data-validate id="resaForm">
      <?php if ($modification) { ?>
      <input type="hidden" name="_method" value="PUT">
      <input type="hidden" name="jeton" value="<?= htmlspecialchars($jeton) ?>">
      <?php } else { ?>
      <input type="hidden" name="jeton_formulaire" value="<?= htmlspecialchars($jetonformulaire) ?>">
      <?php } ?>
      <?php if (isset($erreurs['jeton'])) { ?>
      <div class="alert alert-warning" role="alert"><i class="bi bi-clock-history"></i><div><?= htmlspecialchars($erreurs['jeton']) ?></div></div>
      <?php } ?>
      <div class="alert alert-danger" role="alert" data-error-summary tabindex="-1"<?= empty(array_diff_key($erreurs, ['jeton' => 1])) ? ' hidden' : '' ?>>
        <i class="bi bi-exclamation-octagon"></i>
        <div><span class="d-block fw-bold">La réservation n'a pas été enregistrée</span><span data-error-count><?= count(array_diff_key($erreurs, ['jeton' => 1])) ?></span> champ(s) à corriger. Vos saisies ont été conservées.</div>
      </div>
      <div class="row g-4">
        <div class="col-xl-8">
          <div class="card mb-4">
            <div class="card-header"><h2 class="card-title"><span class="badge text-bg-primary me-2">1</span>Client</h2></div>
            <div class="card-body">
              <div class="row g-3 align-items-start">
                <div class="col-md-8">
                  <label class="form-label required" for="client">Client</label>
                  <select class="form-select<?= isset($erreurs['client']) ? ' is-invalid' : '' ?>" id="client" name="client" required>
                    <option value="">Choisir un client…</option>
                    <?php foreach ($clients as $c) { ?>
                    <option value="<?= $c['id'] ?>"<?= (string) ($valeurs['client'] ?? '') === (string) $c['id'] ? ' selected' : '' ?>><?= htmlspecialchars(trim($c['nom'] . ' ' . $c['prenom']) . ', ' . ($c['telephone'] !== '' ? $c['telephone'] : $c['email'])) ?></option>
                    <?php } ?>
                  </select>
                  <div class="invalid-feedback"><?= htmlspecialchars($erreurs['client'] ?? 'Choisissez le client qui réserve.') ?></div>
                </div>
                <div class="col-md-4">
                  <span class="form-label d-none d-md-block">&nbsp;</span>
                  <a href="<?= BASE_URL ?>/clients/ajouter?retour=reservation" class="btn btn-light w-100"<?= $modification ? ' target="_blank" rel="noopener"' : '' ?>><i class="bi bi-person-plus"></i>Nouveau client</a>
                </div>
              </div>
            </div>
          </div>

          <div class="card mb-4">
            <div class="card-header"><h2 class="card-title"><span class="badge text-bg-primary me-2">2</span>Dates du séjour</h2></div>
            <div class="card-body">
              <div class="row g-3">
                <div class="col-md-4">
                  <label class="form-label required" for="arrivee">Arrivée</label>
                  <input class="form-control<?= isset($erreurs['arrivee']) ? ' is-invalid' : '' ?>" type="date" id="arrivee" name="arrivee" value="<?= htmlspecialchars($valeurs['arrivee'] ?? '') ?>" min="<?= $arriveemin ?>" required>
                  <div class="invalid-feedback"><?= htmlspecialchars($erreurs['arrivee'] ?? 'Date d\'arrivée obligatoire, à partir d\'aujourd\'hui.') ?></div>
                </div>
                <div class="col-md-4">
                  <label class="form-label required" for="depart">Départ</label>
                  <input class="form-control<?= isset($erreurs['depart']) ? ' is-invalid' : '' ?>" type="date" id="depart" name="depart" value="<?= htmlspecialchars($valeurs['depart'] ?? '') ?>" required data-max-nuits="90">
                  <div class="invalid-feedback" id="departErreur"><?= htmlspecialchars($erreurs['depart'] ?? 'Le départ doit être au moins un jour après l\'arrivée.') ?></div>
                </div>
                <div class="col-md-4">
                  <label class="form-label required" for="personnes">Personnes</label>
                  <input class="form-control<?= isset($erreurs['personnes']) ? ' is-invalid' : '' ?>" type="number" id="personnes" name="personnes" value="<?= htmlspecialchars($valeurs['personnes'] ?? '') ?>" min="1" max="20" step="1" required>
                  <div class="invalid-feedback"><?= htmlspecialchars($erreurs['personnes'] ?? 'Entre 1 et 20 personnes.') ?></div>
                </div>
              </div>
            </div>
          </div>

          <div class="card mb-4">
            <div class="card-header">
              <h2 class="card-title"><span class="badge text-bg-primary me-2">3</span>Chambres</h2>
              <span class="text-muted small" id="chambresLibres"></span>
            </div>
            <div class="card-body">
              <fieldset>
                <legend class="visually-hidden">Choisir une ou plusieurs chambres</legend>
                <div class="list-group">
                  <?php foreach ($chambres as $c) { ?>
                  <?php $prix = $prixconserves[$c['id']] ?? $c['prix']; ?>
                  <label class="list-group-item d-flex align-items-center gap-3 py-3">
                    <input class="form-check-input" type="checkbox" name="chambres[]" value="<?= $c['id'] ?>" data-prix="<?= $prix ?>" data-capacite="<?= $c['nbr_personne'] ?>" data-nom="<?= htmlspecialchars($c['nom']) ?>" data-occupe="<?= htmlspecialchars(implode(';', $periodes[$c['id']] ?? [])) ?>"<?= in_array((string) $c['id'], $valeurs['chambres'] ?? [], true) ? ' checked' : '' ?>>
                    <img src="<?= BASE_URL ?>/assets/img/<?= htmlspecialchars($c['image']) ?>" alt="" width="56" height="42" class="rounded object-fit-cover">
                    <span class="flex-grow-1">
                      <strong class="d-block"><?= htmlspecialchars($c['nom']) ?> <span class="fw-normal small text-body-secondary">n° <?= htmlspecialchars($c['numero']) ?></span></strong>
                      <span class="small text-body-secondary" data-detail><?= htmlspecialchars($c['type']) ?>, <?= $c['nbr_personne'] ?> pers.<?= $c['superficie'] ? ', ' . $c['superficie'] . ' m²' : '' ?></span>
                    </span>
                    <span class="fw-semibold tabular text-nowrap" data-prix-affiche><?= number_format($prix, 0, ',', ' ') ?> Ar<?php if ((int) $prix !== (int) $c['prix']) { ?><span class="d-block small fw-normal text-body-secondary">prix réservé</span><?php } ?></span>
                  </label>
                  <?php } ?>
                </div>
              </fieldset>
              <div class="text-danger small mt-2" id="chambresErreur" role="alert"<?= isset($erreurs['chambres']) ? '' : ' hidden' ?>><?= htmlspecialchars($erreurs['chambres'] ?? '') ?></div>
            </div>
          </div>

          <div class="card">
            <div class="card-header"><h2 class="card-title"><span class="badge text-bg-primary me-2">4</span>Informations complémentaires</h2></div>
            <div class="card-body">
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label" for="canal">Canal de réservation</label>
                  <select class="form-select<?= isset($erreurs['canal']) ? ' is-invalid' : '' ?>" id="canal" name="canal">
                    <?php foreach ($canaux as $code => $libelle) { ?>
                    <option value="<?= $code ?>"<?= ($valeurs['canal'] ?? '') === $code ? ' selected' : '' ?>><?= $libelle ?></option>
                    <?php } ?>
                  </select>
                  <div class="invalid-feedback"><?= htmlspecialchars($erreurs['canal'] ?? 'Choisissez un canal dans la liste.') ?></div>
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="acompte">Acompte reçu (Ar)</label>
                  <input class="form-control<?= isset($erreurs['acompte']) ? ' is-invalid' : '' ?>" type="number" id="acompte" name="acompte" value="<?= htmlspecialchars($valeurs['acompte'] ?? '') ?>" min="0" step="1" placeholder="0" aria-describedby="acompteAide">
                  <div class="invalid-feedback"><?= htmlspecialchars($erreurs['acompte'] ?? 'L\'acompte ne peut pas dépasser le total du séjour.') ?></div>
                  <div class="form-text" id="acompteAide"><?= $modification && $reservation['statut'] === 'confirmee' ? 'La réservation est déjà confirmée : elle le reste.' : 'À partir de 30 % du total, la réservation est enregistrée comme confirmée.' ?></div>
                </div>
                <div class="col-12">
                  <label class="form-label" for="notes">Notes internes</label>
                  <textarea class="form-control<?= isset($erreurs['notes']) ? ' is-invalid' : '' ?>" id="notes" name="notes" rows="3" maxlength="500" aria-describedby="notesAide"><?= htmlspecialchars($valeurs['notes'] ?? '') ?></textarea>
                  <div class="invalid-feedback"><?= htmlspecialchars($erreurs['notes'] ?? 'Les notes ne doivent pas dépasser 500 caractères.') ?></div>
                  <div class="form-text" id="notesAide">Visible uniquement par le personnel. 500 caractères maximum.</div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="col-xl-4">
          <div class="card">
            <div class="card-header"><h2 class="card-title">Récapitulatif</h2></div>
            <div class="card-body">
              <div class="d-flex justify-content-between py-1"><span>Séjour</span><strong id="sumNuits">—</strong></div>
              <div class="d-flex justify-content-between py-1"><span>Dates</span><span id="sumDates">—</span></div>
              <div id="sumLignes"></div>
              <div class="d-flex justify-content-between align-items-baseline border-top mt-2 pt-2"><span class="fw-semibold">Total</span><span id="sumTotal" class="h3 mb-0 tabular">0 Ar</span></div>
              <div class="d-flex justify-content-between py-1"><span class="text-muted">Acompte conseillé (30 %)</span><span id="sumAcompte" class="tabular text-muted">0 Ar</span></div>
              <div class="alert alert-warning small mt-3 mb-0" id="sumWarn" hidden><i class="bi bi-exclamation-triangle"></i><div>La capacité des chambres choisies est inférieure au nombre de personnes.</div></div>
            </div>
            <div class="card-footer d-grid gap-2">
              <button class="btn btn-primary btn-lg" type="submit" data-loading="Enregistrement…"><i class="bi bi-check2"></i><?= $modification ? 'Enregistrer les modifications' : 'Enregistrer la réservation' ?></button>
              <a href="<?= BASE_URL . $retour ?>" class="btn btn-light"><?= $modification ? 'Revenir sans modifier' : 'Annuler' ?></a>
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
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/js/pages/reservation-form.js"></script>
</body>
</html>
