<?php
$actif = $actif ?? '';
?>
  <a class="visually-hidden-focusable position-absolute top-0 start-0 m-2 btn btn-accent" href="#contenu">Aller au contenu</a>
  <nav class="navbar navbar-expand-md app-nav sticky-top" aria-label="Navigation principale">
    <div class="container">
      <a class="navbar-brand logo" href="<?= BASE_URL ?>/"><span class="logo-fob">R</span><span class="logo-name">Ravinala<small>Hôtel à Antananarivo</small></span></a>
      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-controls="menu" aria-expanded="false" aria-label="Ouvrir le menu"><i class="bi bi-list fs-2"></i></button>
      <div class="collapse navbar-collapse" id="menu">
        <ul class="navbar-nav mx-auto">
          <li class="nav-item"><a class="nav-link<?= $actif === 'chambres' ? ' active' : '' ?>" href="<?= BASE_URL ?>/chambres"<?= $actif === 'chambres' ? ' aria-current="page"' : '' ?>>Chambres</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/#hotel">L'hôtel</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/#contact">Contact</a></li>
        </ul>
        <div class="d-flex gap-2 py-2 py-md-0">
          <a href="<?= BASE_URL ?>/connexion" class="btn btn-ghost">Espace personnel</a>
          <a href="<?= BASE_URL ?>/#reserver" class="btn btn-primary">Réserver</a>
        </div>
      </div>
    </div>
  </nav>
