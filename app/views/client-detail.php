<?php
$c = $client;
$moislong = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$nomclient = trim($c['prenom'] . ' ' . $c['nom']);
$initialesclient = mb_strtoupper(mb_substr($c['prenom'] !== '' ? $c['prenom'] : $c['nom'], 0, 1) . mb_substr($c['nom'], 0, 1));
$ar = function ($montant) { return number_format((int) $montant, 0, ',', ' ') . ' Ar'; };
$jj_mm = function ($date) { return substr($date, 8, 2) . '/' . substr($date, 5, 2); };
$dateheure = function ($date) {
    $t = strtotime($date);
    return date('d/m/Y', $t) . ' à ' . date('H:i', $t);
};
$total = (int) $c['total_depense'];
$totalcourt = $total >= 1000000 ? number_format($total / 1000000, 2, ',', ' ') . ' M' : number_format($total, 0, ',', ' ');
$adresse = implode(', ', array_filter([$c['adresse'], $c['ville']], function ($v) { return $v !== ''; }));
$actions = [
    'creation' => ['Fiche créée', 'success'],
    'modification' => ['Fiche modifiée', 'warning'],
    'suppression' => ['Fiche supprimée', 'danger'],
    'restauration' => ['Fiche restaurée', 'success'],
    'suppression_definitive' => ['Fiche supprimée définitivement', 'danger']
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($nomclient) ?> – Hôtel Ravinala</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/base.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/components.css">
</head>
<body>
  <?php $actif = 'clients'; include __DIR__ . '/inc/navigation.php'; ?>
  <main class="container-xl py-4" id="contenu">
    <div class="page-header">
      <div>
        <nav aria-label="Fil d'Ariane"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= BASE_URL . $navaccueil ?>">Accueil</a></li><li class="breadcrumb-item"><a href="<?= BASE_URL . htmlspecialchars(\app\utils\Navigation::liste('clients')) ?>">Clients</a></li><li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($nomclient) ?></li></ol></nav>
        <div class="d-flex align-items-center gap-3 flex-wrap">
          <span class="avatar avatar-lg"><?= htmlspecialchars($initialesclient) ?></span>
          <div>
            <h1><?= htmlspecialchars($nomclient) ?></h1>
            <p class="mb-0">Client depuis <?= $moislong[(int) date('n', strtotime($c['cree_le'])) - 1] ?> <?= date('Y', strtotime($c['cree_le'])) ?><?php if ($regulier) { ?> <span class="badge text-bg-primary"><i class="bi bi-star"></i>Client régulier</span><?php } ?></p>
          </div>
        </div>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a href="<?= BASE_URL . htmlspecialchars(\app\utils\Navigation::liste('clients')) ?>" class="btn btn-light"><i class="bi bi-arrow-left"></i>Retour</a>
        <?php if ($gestionnaire) { ?>
        <form method="post" action="<?= BASE_URL ?>/clients/<?= (int) $c['id'] ?>">
          <input type="hidden" name="_method" value="DELETE">
          <input type="hidden" name="jeton" value="<?= htmlspecialchars($jeton) ?>">
          <button class="btn btn-outline-danger btn-icon" type="button" data-confirm-delete data-type="client" data-name="<?= htmlspecialchars($nomclient) ?>" data-linked="<?= $reservationsactives > 0 ? $reservationsactives . ' réservation' . ($reservationsactives > 1 ? 's' : '') . ' en attente, confirmée' . ($reservationsactives > 1 ? 's' : '') . ' ou en cours. Terminez-les ou annulez-les avant de supprimer ce client.' : 'Ses réservations passées et annulées sont conservées.' ?>"<?= $reservationsactives > 0 ? ' data-blocked' : '' ?> aria-label="Supprimer le client"><i class="bi bi-trash3"></i></button>
        </form>
        <?php } ?>
        <a href="<?= BASE_URL ?>/reservations/ajouter?client=<?= $c['id'] ?>" class="btn btn-primary"><i class="bi bi-calendar-plus"></i>Nouvelle réservation</a>
      </div>
    </div>

    <?php if (!empty($erreur)) { ?>
    <div class="alert alert-danger" role="alert">
      <i class="bi bi-exclamation-octagon"></i>
      <div><?= htmlspecialchars($erreur) ?></div>
    </div>
    <?php } ?>

    <?php if (!empty($succes)) { ?>
    <div class="alert alert-success" role="status">
      <i class="bi bi-check-circle"></i>
      <div><?= htmlspecialchars($succes) ?></div>
    </div>
    <?php } ?>

    <div class="row g-4">
      <div class="col-xl-4 order-xl-2">
        <div class="card mb-4">
          <div class="card-body row g-0 text-center">
            <div class="col border-end"><div class="h2 mb-0"><?= $c['nbr_sejours'] ?></div><div class="small text-body-secondary">Séjour<?= $c['nbr_sejours'] > 1 ? 's' : '' ?></div></div>
            <div class="col border-end"><div class="h2 mb-0"><?= $c['nuits'] ?></div><div class="small text-body-secondary">Nuit<?= $c['nuits'] > 1 ? 's' : '' ?></div></div>
            <div class="col"><div class="h2 mb-0"><?= $totalcourt ?></div><div class="small text-body-secondary">Ar dépensés</div></div>
          </div>
        </div>
        <div class="card mb-4">
          <div class="card-header"><h2 class="card-title">Coordonnées</h2></div>
          <div class="card-body">
            <ul class="list-unstyled d-grid gap-2 mb-0">
              <li><i class="bi bi-envelope text-primary me-2"></i><a href="mailto:<?= htmlspecialchars($c['email']) ?>"><?= htmlspecialchars($c['email']) ?></a></li>
              <li><i class="bi bi-telephone text-primary me-2"></i><?= htmlspecialchars($c['telephone']) ?></li>
              <?php if ($adresse !== '') { ?>
              <li><i class="bi bi-geo-alt text-primary me-2"></i><?= htmlspecialchars($adresse) ?></li>
              <?php } ?>
              <li><i class="bi bi-globe2 text-primary me-2"></i><?= htmlspecialchars($c['pays']) ?></li>
            </ul>
          </div>
        </div>
        <div class="card mb-4">
          <div class="card-header"><h2 class="card-title">Identité</h2></div>
          <div class="card-body">
            <dl class="dl-grid">
              <div><dt>Civilité</dt><dd><?= htmlspecialchars($c['civilite']) ?></dd></div>
              <div><dt>Date de naissance</dt><dd><?= $c['date_naissance'] ? date('d/m/Y', strtotime($c['date_naissance'])) : '<span class="text-body-secondary fw-normal">Non renseignée</span>' ?></dd></div>
              <div><dt>Nationalité</dt><dd><?= $c['nationalite'] !== '' ? htmlspecialchars($c['nationalite']) : '<span class="text-body-secondary fw-normal">Non renseignée</span>' ?></dd></div>
              <div><dt>Pièce d'identité</dt><dd><?= $piece !== '' ? htmlspecialchars(trim($libellepiece . ' ' . $piece)) : '<span class="text-body-secondary fw-normal">Non renseignée</span>' ?></dd></div>
            </dl>
            <?php if ($piecemasquee) { ?>
            <p class="text-xs text-muted mt-3 mb-0"><i class="bi bi-lock"></i> Numéro complet visible par l'administrateur uniquement.</p>
            <?php } ?>
          </div>
        </div>
        <?php if ($c['notes'] !== '') { ?>
        <div class="card">
          <div class="card-header"><h2 class="card-title">Notes internes</h2></div>
          <div class="card-body">
            <p class="small mb-0"><?= nl2br(htmlspecialchars($c['notes'])) ?></p>
          </div>
        </div>
        <?php } ?>
      </div>

      <div class="col-xl-8 order-xl-1">
        <div class="card overflow-hidden mb-4">
          <div class="card-header"><h2 class="card-title">Réservations</h2><span class="text-muted small"><?= count($reservations) ?> au total</span></div>
          <?php if (empty($reservations)) { ?>
          <div class="empty-state">
            <span class="fob fob-lg fob-libre"><i class="bi bi-calendar"></i></span>
            <h3 class="h4">Aucune réservation</h3>
            <p>Ce client n'a encore jamais réservé.</p>
            <a href="<?= BASE_URL ?>/reservations/ajouter?client=<?= $c['id'] ?>" class="btn btn-primary"><i class="bi bi-calendar-plus"></i>Nouvelle réservation</a>
          </div>
          <?php } else { ?>
          <div class="table-responsive">
            <table class="table table-hover">
              <thead><tr><th scope="col">Référence</th><th scope="col">Chambre(s)</th><th scope="col">Séjour</th><th scope="col" class="text-end">Montant</th><th scope="col">Statut</th></tr></thead>
              <tbody>
                <?php foreach ($reservations as $r) { ?>
                <?php
                $chambres = $r['chambres'] ? array_map(function ($ch) { return explode('|', $ch, 2); }, explode(';', $r['chambres'])) : [];
                $s = $statuts[$r['statut']];
                $annulee = $r['statut'] === 'annulee';
                ?>
                <tr>
                  <td><a href="<?= BASE_URL ?>/reservations/<?= $r['id'] ?>" class="cell-main"><?= htmlspecialchars($r['reference']) ?></a></td>
                  <td>
                    <span class="d-inline-flex align-items-center gap-2">
                      <?php foreach ($chambres as $ch) { ?>
                      <span class="fob" title="<?= htmlspecialchars($ch[1]) ?>"><?= htmlspecialchars($ch[0]) ?></span>
                      <?php } ?>
                      <?php if (count($chambres) === 1) { ?>
                      <span><?= htmlspecialchars(preg_replace('/^(Chambre|Suite) /', '', $chambres[0][1])) ?></span>
                      <?php } ?>
                    </span>
                  </td>
                  <td><?= $jj_mm($r['date_arrivee']) ?> → <?= $jj_mm($r['date_depart']) ?>/<?= substr($r['date_depart'], 0, 4) ?></td>
                  <td class="text-end tabular <?= $annulee ? 'text-muted text-decoration-line-through' : 'fw-semibold' ?>"><?= $ar($r['montant']) ?></td>
                  <td><span class="badge <?= $s['classe'] ?>"><i class="bi <?= $s['icone'] ?>"></i><?= $s['libelle'] ?></span></td>
                </tr>
                <?php } ?>
              </tbody>
            </table>
          </div>
          <?php } ?>
        </div>
        <div class="card">
          <div class="card-header"><h2 class="card-title">Historique de la fiche</h2></div>
          <div class="card-body">
            <?php if (empty($historique)) { ?>
            <p class="small text-body-secondary mb-0">Aucune action enregistrée pour cette fiche.</p>
            <?php } else { ?>
            <ul class="timeline">
              <?php foreach ($historique as $h) { ?>
              <?php $a = $actions[$h['action']] ?? [ucfirst($h['action']), '']; ?>
              <li<?= $a[1] !== '' ? ' class="' . $a[1] . '"' : '' ?>>
                <div class="fw-semibold small"><?= $h['action'] === 'modification' && $h['detail'] !== '' ? htmlspecialchars($h['detail']) : $a[0] ?></div>
                <div class="text-xs text-body-secondary"><?= htmlspecialchars(trim(($h['prenom'] ?? '') . ' ' . ($h['nom'] ?? '')) ?: 'Compte supprimé') ?>, <?= $dateheure($h['cree_le']) ?></div>
              </li>
              <?php } ?>
            </ul>
            <?php } ?>
          </div>
        </div>
      </div>
    </div>
  </main>
  <footer class="app-footer">
    <div class="container-xl py-3 d-flex flex-wrap justify-content-between gap-2">
      <span><strong>Hôtel Ravinala</strong>, rue Rainandriamampandry, Antananarivo</span>
      <span>Version 1.0</span>
    </div>
  </footer>
  <?php if ($gestionnaire) { include __DIR__ . '/inc/confirmation-suppression.php'; } ?>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
