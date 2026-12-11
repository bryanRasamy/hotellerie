<?php
$r = $reservation;
$jours = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
$mois = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
$moislong = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$datelongue = function ($date) use ($jours, $mois) {
    $t = strtotime($date);
    return ucfirst($jours[(int) date('w', $t)]) . ' ' . (int) date('j', $t) . ' ' . $mois[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
};
$dateheure = function ($date) {
    $t = strtotime($date);
    return date('d/m/Y', $t) . ' à ' . date('H:i', $t);
};
$ar = function ($montant) { return number_format((int) $montant, 0, ',', ' ') . ' Ar'; };
$nomclient = trim($r['client_prenom'] . ' ' . $r['client_nom']);
$initialesclient = mb_strtoupper(mb_substr($r['client_prenom'] !== '' ? $r['client_prenom'] : $r['client_nom'], 0, 1) . mb_substr($r['client_nom'], 0, 1));
$employe = trim($r['utilisateur_prenom'] . ' ' . $r['utilisateur_nom']);
$montant = (int) $r['montant'];
$acompte = (int) $r['acompte'];
$reste = max($montant - $acompte, 0);
$annulee = $r['statut'] === 'annulee';
if ($annulee) {
    $paiement = ['Annulée', 'bg-danger-subtle text-danger-emphasis', 'bi-x-circle'];
} elseif ($montant > 0 && $acompte >= $montant) {
    $paiement = ['Payée', 'bg-success-subtle text-success-emphasis', 'bi-check-circle'];
} elseif ($acompte >= $montant * $tauxacompte && $acompte > 0) {
    $paiement = ['Acompte versé', 'bg-warning-subtle text-warning-emphasis', 'bi-hourglass-split'];
} elseif ($acompte > 0) {
    $paiement = ['Acompte partiel', 'bg-warning-subtle text-warning-emphasis', 'bi-exclamation-circle'];
} else {
    $paiement = ['Aucun acompte', 'bg-secondary-subtle text-secondary-emphasis', 'bi-dash-circle'];
}
$actions = [
    'creation' => ['Réservation créée', ''],
    'modification' => ['Réservation modifiée', 'warning'],
    'suppression' => ['Réservation supprimée', 'danger'],
    'restauration' => ['Réservation restaurée', 'success'],
    'suppression_definitive' => ['Réservation supprimée définitivement', 'danger']
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($r['reference']) ?> – Hôtel Ravinala</title>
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
        <nav aria-label="Fil d'Ariane"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= BASE_URL . $navaccueil ?>">Accueil</a></li><li class="breadcrumb-item"><a href="<?= BASE_URL . htmlspecialchars(\app\utils\Navigation::liste('reservations')) ?>">Réservations</a></li><li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($r['reference']) ?></li></ol></nav>
        <div class="d-flex align-items-center gap-3 flex-wrap">
          <h1><?= htmlspecialchars($r['reference']) ?></h1>
          <span class="badge <?= $statut['classe'] ?>"><i class="bi <?= $statut['icone'] ?>"></i><?= $statut['libelle'] ?></span>
        </div>
        <p>Créée le <?= $dateheure($r['date_reservation']) ?> par <?= htmlspecialchars($employe) ?><?= $r['modifie_le'] ? ', modifiée le ' . $dateheure($r['modifie_le']) : '' ?></p>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a href="<?= BASE_URL . htmlspecialchars(\app\utils\Navigation::liste('reservations')) ?>" class="btn btn-light"><i class="bi bi-arrow-left"></i>Retour à la liste</a>
        <?php if ($modifiable) { ?>
        <a href="<?= BASE_URL ?>/reservations/<?= (int) $r['id'] ?>/modifier" class="btn btn-light"><i class="bi bi-pencil"></i>Modifier</a>
        <?php } ?>
        <?php if ($supprimable) { ?>
        <form method="post" action="<?= BASE_URL ?>/reservations/<?= (int) $r['id'] ?>">
          <input type="hidden" name="_method" value="DELETE">
          <input type="hidden" name="jeton" value="<?= htmlspecialchars($jeton) ?>">
          <button class="btn btn-outline-danger" type="button" data-confirm-delete data-type="réservation" data-name="<?= htmlspecialchars($r['reference']) ?>" data-linked="Les chambres et les prix de la réservation restent enregistrés avec elle."><i class="bi bi-trash3"></i>Supprimer</button>
        </form>
        <?php } ?>
        <?php foreach ($actionsstatut as $code => $a) { ?>
        <?php if ($code === 'annulee') { ?>
        <button type="button" class="btn <?= $a['classe'] ?>" data-bs-toggle="modal" data-bs-target="#confirmAnnulation"><i class="bi <?= $a['icone'] ?>"></i><?= $a['libelle'] ?></button>
        <?php } else { ?>
        <form method="post" action="<?= BASE_URL ?>/reservations/<?= (int) $r['id'] ?>/statut">
          <input type="hidden" name="_method" value="PUT">
          <input type="hidden" name="jeton" value="<?= htmlspecialchars($jeton) ?>">
          <input type="hidden" name="statut" value="<?= $code ?>">
          <button class="btn <?= $a['classe'] ?>" type="submit" data-loading="Enregistrement…"><i class="bi <?= $a['icone'] ?>"></i><?= $a['libelle'] ?></button>
        </form>
        <?php } ?>
        <?php } ?>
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
      <div class="col-xl-8">
        <div class="card mb-4">
          <div class="card-header"><h2 class="card-title">Séjour</h2></div>
          <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 p-3 bg-body-tertiary rounded-3">
              <div><div class="small text-body-secondary">Arrivée</div><div class="fs-5 fw-bold"><?= $datelongue($r['date_arrivee']) ?></div><div class="small text-body-secondary">à partir de 14:00</div></div>
              <span class="badge text-bg-primary fs-6"><?= $r['nuits'] ?> nuit<?= $r['nuits'] > 1 ? 's' : '' ?></span>
              <div class="text-end"><div class="small text-body-secondary">Départ</div><div class="fs-5 fw-bold"><?= $datelongue($r['date_depart']) ?></div><div class="small text-body-secondary">avant 11:00</div></div>
            </div>
            <dl class="dl-grid mt-4">
              <div><dt>Personnes</dt><dd><?= $r['nbr_personne'] ?></dd></div>
              <div><dt>Chambres</dt><dd><?= $r['nbr_chambres'] ?></dd></div>
              <div><dt>Canal</dt><dd><?= htmlspecialchars($canal) ?></dd></div>
              <div><dt>Saisie par</dt><dd><?= htmlspecialchars($employe) ?></dd></div>
            </dl>
          </div>
        </div>

        <div class="card overflow-hidden mb-4">
          <div class="card-header"><h2 class="card-title">Chambres réservées</h2><span class="text-muted small"><?= count($chambres) ?> ligne<?= count($chambres) > 1 ? 's' : '' ?></span></div>
          <div class="table-responsive">
            <table class="table">
              <thead><tr><th scope="col">Chambre</th><th scope="col">Type</th><th scope="col" class="text-end">Prix / nuit</th><th scope="col" class="text-center">Nuits</th><th scope="col" class="text-end">Sous-total</th></tr></thead>
              <tbody>
                <?php foreach ($chambres as $c) { ?>
                <tr>
                  <td><div class="d-flex align-items-center gap-2"><span class="fob"><?= htmlspecialchars($c['numero']) ?></span><span class="cell-main"><?= htmlspecialchars($c['nom']) ?></span></div></td>
                  <td><?= htmlspecialchars($c['type']) ?></td>
                  <td class="text-end tabular"><?= $ar($c['prix_nuit']) ?></td>
                  <td class="text-center"><?= $c['nuits'] ?></td>
                  <td class="text-end tabular"><?= $ar($c['sous_total']) ?></td>
                </tr>
                <?php } ?>
              </tbody>
              <tfoot><tr><td colspan="4" class="text-end">Total</td><td class="text-end tabular<?= $annulee ? ' text-muted text-decoration-line-through' : '' ?>"><?= $ar($montant) ?></td></tr></tfoot>
            </table>
          </div>
        </div>

        <div class="card">
          <div class="card-header"><h2 class="card-title">Historique</h2></div>
          <div class="card-body">
            <?php if (empty($historique)) { ?>
            <p class="small text-body-secondary mb-0">Aucune action enregistrée pour cette réservation.</p>
            <?php } else { ?>
            <ul class="timeline">
              <?php foreach ($historique as $h) { ?>
              <?php $a = $actions[$h['action']] ?? [ucfirst($h['action']), '']; ?>
              <li<?= $a[1] !== '' ? ' class="' . $a[1] . '"' : '' ?>>
                <div class="fw-semibold small"><?= $h['action'] === 'modification' && $h['detail'] !== '' ? htmlspecialchars($h['detail']) : $a[0] ?></div>
                <?php if ($h['action'] !== 'modification' && $h['detail'] !== '') { ?>
                <div class="small text-body-secondary"><?= htmlspecialchars($h['detail']) ?></div>
                <?php } ?>
                <div class="text-xs text-body-secondary"><?= htmlspecialchars(trim(($h['prenom'] ?? '') . ' ' . ($h['nom'] ?? '')) ?: 'Compte supprimé') ?>, <?= $dateheure($h['cree_le']) ?></div>
              </li>
              <?php } ?>
            </ul>
            <?php } ?>
          </div>
        </div>
      </div>

      <div class="col-xl-4">
        <div class="card mb-4">
          <div class="card-header"><h2 class="card-title">Client</h2><?php if ($r['client_supprime_le'] === null) { ?><a href="<?= BASE_URL ?>/clients/<?= $r['id_client'] ?>" class="small">Voir la fiche</a><?php } else { ?><span class="badge bg-secondary-subtle text-secondary-emphasis"><i class="bi bi-trash3"></i>Fiche supprimée</span><?php } ?></div>
          <div class="card-body">
            <div class="d-flex align-items-center gap-2 mb-3">
              <span class="avatar bg-warning-subtle text-warning-emphasis"><?= htmlspecialchars($initialesclient) ?></span>
              <div><strong class="d-block"><?= htmlspecialchars($nomclient) ?></strong><span class="text-muted small">Client depuis <?= $moislong[(int) date('n', strtotime($r['client_cree_le'])) - 1] ?> <?= date('Y', strtotime($r['client_cree_le'])) ?>, <?= $sejoursclient ?> séjour<?= $sejoursclient > 1 ? 's' : '' ?></span></div>
            </div>
            <ul class="list-unstyled d-grid gap-2 mb-0">
              <li><i class="bi bi-envelope text-primary me-2"></i><a href="mailto:<?= htmlspecialchars($r['client_email']) ?>"><?= htmlspecialchars($r['client_email']) ?></a></li>
              <li><i class="bi bi-telephone text-primary me-2"></i><?= htmlspecialchars($r['client_telephone']) ?></li>
              <li><i class="bi bi-globe2 text-primary me-2"></i><?= htmlspecialchars($r['client_pays']) ?></li>
            </ul>
          </div>
        </div>
        <div class="card mb-4">
          <div class="card-header"><h2 class="card-title">Paiement</h2><span class="badge <?= $paiement[1] ?>"><i class="bi <?= $paiement[2] ?>"></i><?= $paiement[0] ?></span></div>
          <div class="card-body">
            <div class="d-flex justify-content-between py-1"><span>Total du séjour</span><strong class="tabular"><?= $ar($montant) ?></strong></div>
            <div class="d-flex justify-content-between py-1"><span>Acompte reçu</span><span class="tabular<?= $acompte > 0 ? ' text-success' : '' ?>"><?= $acompte > 0 ? '− ' : '' ?><?= $ar($acompte) ?></span></div>
            <div class="d-flex justify-content-between align-items-baseline border-top mt-2 pt-2"><span class="fw-semibold">Reste à payer</span><span class="h3 mb-0 tabular"><?= $ar($annulee ? 0 : $reste) ?></span></div>
            <?php if (!$annulee && $reste > 0) { ?>
            <p class="text-xs text-muted mt-2 mb-0"><?= $acompte >= $montant * $tauxacompte ? 'Solde à régler à l\'arrivée.' : 'Un acompte de ' . $ar(ceil($montant * $tauxacompte)) . ' (30 %) confirme la réservation.' ?></p>
            <?php } ?>
          </div>
        </div>
        <div class="card">
          <div class="card-header"><h2 class="card-title">Notes internes</h2></div>
          <div class="card-body">
            <p class="small mb-0<?= $r['notes'] === '' ? ' text-body-secondary' : '' ?>"><?= $r['notes'] !== '' ? nl2br(htmlspecialchars($r['notes'])) : 'Aucune note.' ?></p>
          </div>
        </div>
      </div>
    </div>
  </main>
  <?php if ($supprimable) { include __DIR__ . '/inc/confirmation-suppression.php'; } ?>
  <?php if (isset($actionsstatut['annulee'])) { ?>
  <div class="modal fade" id="confirmAnnulation" tabindex="-1" aria-labelledby="confirmAnnulationTitre" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form class="modal-content" method="post" action="<?= BASE_URL ?>/reservations/<?= (int) $r['id'] ?>/statut">
        <input type="hidden" name="_method" value="PUT">
        <input type="hidden" name="jeton" value="<?= htmlspecialchars($jeton) ?>">
        <input type="hidden" name="statut" value="annulee">
        <div class="modal-body p-4">
          <h2 class="h3 mb-2" id="confirmAnnulationTitre">Annuler <?= htmlspecialchars($r['reference']) ?> ?</h2>
          <p class="mb-2">Les chambres redeviennent libres du <?= date('d/m/Y', strtotime($r['date_arrivee'])) ?> au <?= date('d/m/Y', strtotime($r['date_depart'])) ?>.</p>
          <p class="small text-body-secondary mb-0"><i class="bi bi-info-circle me-1"></i>Une réservation annulée ne peut plus être modifiée ni réactivée.<?= $acompte > 0 ? ' Pensez au remboursement de l\'acompte de ' . $ar($acompte) . ' si nécessaire.' : '' ?></p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Garder la réservation</button>
          <button type="submit" class="btn btn-danger" data-loading="Annulation…"><i class="bi bi-x-circle"></i>Annuler la réservation</button>
        </div>
      </form>
    </div>
  </div>
  <?php } ?>
  <footer class="app-footer">
    <div class="container-xl py-3 d-flex flex-wrap justify-content-between gap-2">
      <span><strong>Hôtel Ravinala</strong>, rue Rainandriamampandry, Antananarivo</span>
      <span>Version 1.0</span>
    </div>
  </footer>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
