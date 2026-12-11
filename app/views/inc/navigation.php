<?php
$navniveau = (int) ($utilisateur['niveau'] ?? 0);
$navinitiales = mb_strtoupper(mb_substr($utilisateur['prenom'] ?? '', 0, 1) . mb_substr($utilisateur['nom'] ?? '', 0, 1));
$navaccueil = $navniveau >= 3 ? '/tableau-de-bord' : '/reservations';
$actif = $actif ?? '';
?>
  <a class="visually-hidden-focusable position-absolute top-0 start-0 m-2 btn btn-accent" href="#contenu">Aller au contenu</a>
  <nav class="navbar navbar-expand-lg app-nav sticky-top" aria-label="Menu principal">
    <div class="container-xl">
      <a class="navbar-brand logo" href="<?= BASE_URL . $navaccueil ?>"><span class="logo-fob">R</span><span class="logo-name">Ravinala</span></a>
      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-controls="menu" aria-expanded="false" aria-label="Ouvrir le menu"><i class="bi bi-list fs-2"></i></button>
      <div class="collapse navbar-collapse" id="menu">
        <ul class="navbar-nav me-auto ms-lg-3 gap-lg-1">
          <?php if ($navniveau >= 3) { ?>
          <li class="nav-item"><a class="nav-link<?= $actif === 'tableau-de-bord' ? ' active' : '' ?>" href="<?= BASE_URL ?>/tableau-de-bord">Tableau de bord</a></li>
          <?php } ?>
          <li class="nav-item"><a class="nav-link<?= $actif === 'reservations' ? ' active' : '' ?>" href="<?= BASE_URL ?>/reservations">Réservations</a></li>
          <li class="nav-item"><a class="nav-link<?= $actif === 'clients' ? ' active' : '' ?>" href="<?= BASE_URL ?>/clients">Clients</a></li>
          <li class="nav-item"><a class="nav-link<?= $actif === 'chambres' ? ' active' : '' ?>" href="<?= BASE_URL ?>/chambres">Chambres</a></li>
          <?php if ($navniveau >= 2) { ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle<?= in_array($actif, ['types', 'utilisateurs', 'journal', 'corbeille'], true) ? ' active' : '' ?>" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Administration</a>
            <ul class="dropdown-menu">
              <li><a class="dropdown-item" href="<?= BASE_URL ?>/types"><i class="bi bi-tags"></i>Types de chambre</a></li>
              <?php if ($navniveau >= 3) { ?>
              <li><a class="dropdown-item" href="<?= BASE_URL ?>/utilisateurs"><i class="bi bi-person-gear"></i>Utilisateurs et droits</a></li>
              <li><a class="dropdown-item" href="<?= BASE_URL ?>/journal"><i class="bi bi-journal-text"></i>Journal des actions</a></li>
              <?php } ?>
              <li><a class="dropdown-item<?= $actif === 'corbeille' ? ' active' : '' ?>" href="<?= BASE_URL ?>/corbeille"><i class="bi bi-trash3"></i>Corbeille</a></li>
            </ul>
          </li>
          <?php } ?>
        </ul>
        <div class="d-flex align-items-center gap-2 py-2 py-lg-0">
          <a href="<?= BASE_URL ?>/reservations/ajouter" class="btn btn-primary"><i class="bi bi-plus-lg"></i>Nouvelle réservation</a>
          <div class="dropdown">
            <button class="btn btn-ghost d-flex align-items-center gap-2 px-2" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu du compte">
              <span class="avatar"><?= htmlspecialchars($navinitiales) ?></span>
              <span class="d-none d-xl-block text-start lh-sm"><span class="d-block fw-semibold text-body small"><?= htmlspecialchars(($utilisateur['prenom'] ?? '') . ' ' . ($utilisateur['nom'] ?? '')) ?></span><span class="d-block text-xs"><?= htmlspecialchars($utilisateur['role_libelle'] ?? '') ?></span></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
              <li class="px-3 py-2"><div class="fw-bold"><?= htmlspecialchars(($utilisateur['prenom'] ?? '') . ' ' . ($utilisateur['nom'] ?? '')) ?></div><div class="text-xs text-body-secondary"><?= htmlspecialchars($utilisateur['email'] ?? '') ?></div></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="<?= BASE_URL ?>/profil"><i class="bi bi-person"></i>Mon profil</a></li>
              <li><hr class="dropdown-divider"></li>
              <li>
                <form method="post" action="<?= BASE_URL ?>/deconnexion">
                  <button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right"></i>Se déconnecter</button>
                </form>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </nav>
