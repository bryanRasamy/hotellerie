<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Hôtel Ravinala – Antananarivo</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/base.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/components.css">
</head>
<body class="bg-white">
  <a class="visually-hidden-focusable position-absolute top-0 start-0 m-2 btn btn-accent" href="#contenu">Aller au contenu</a>
  <nav class="navbar navbar-expand-md app-nav sticky-top" aria-label="Navigation principale">
    <div class="container">
      <a class="navbar-brand logo" href="<?= BASE_URL ?>/"><span class="logo-fob">R</span><span class="logo-name">Ravinala<small>Hôtel à Antananarivo</small></span></a>
      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-controls="menu" aria-expanded="false" aria-label="Ouvrir le menu"><i class="bi bi-list fs-2"></i></button>
      <div class="collapse navbar-collapse" id="menu">
        <ul class="navbar-nav mx-auto">
          <li class="nav-item"><a class="nav-link" href="#chambres">Chambres</a></li>
          <li class="nav-item"><a class="nav-link" href="#hotel">L'hôtel</a></li>
          <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>
        </ul>
        <div class="d-flex gap-2 py-2 py-md-0">
          <a href="<?= BASE_URL ?>/connexion" class="btn btn-ghost">Espace personnel</a>
          <a href="#reserver" class="btn btn-primary">Réserver</a>
        </div>
      </div>
    </div>
  </nav>

  <main id="contenu">
    <section class="container py-5">
      <div class="row g-5 align-items-center">
        <div class="col-lg-6">
          <h1 class="display-4 fw-bold mb-3"><?= $total ?> chambres sous les jacarandas de Tana.</h1>
          <p class="lead text-body-secondary mb-4">Un hôtel familial à Faravohitra, à deux pas du lac Anosy. Petit-déjeuner malgache, jardin et navette vers Ivato, avec un accueil jour et nuit.</p>
          <form class="card bg-body-tertiary" id="reserver" action="<?= BASE_URL ?>/connexion">
            <div class="card-body">
              <h2 class="h3 mb-3">Vérifier les disponibilités</h2>
              <div class="row g-3">
                <div class="col-sm-4"><label class="form-label" for="arrivee">Arrivée</label><input class="form-control" type="date" id="arrivee" value="2026-12-18"></div>
                <div class="col-sm-4"><label class="form-label" for="depart">Départ</label><input class="form-control" type="date" id="depart" value="2026-12-21"></div>
                <div class="col-sm-4"><label class="form-label" for="personnes">Voyageurs</label><select class="form-select" id="personnes"><option>1 personne</option><option selected>2 personnes</option><option>3 personnes</option><option>4 personnes</option></select></div>
              </div>
              <button class="btn btn-accent btn-lg w-100 mt-3" type="submit">Voir les chambres libres</button>
            </div>
          </form>
        </div>
        <div class="col-lg-6">
          <div class="position-relative">
            <img src="<?= BASE_URL ?>/assets/img/hero.jpg" alt="Terrasse de l'hôtel au bord de la piscine" class="w-100 rounded-4 object-fit-cover" height="520">
            <?php if (!empty($chambres)) { $vedette = $chambres[0]; ?>
            <a href="#chambres" class="key fob-attendue position-absolute top-0 end-0 m-3 shadow"><strong><?= htmlspecialchars($vedette['numero']) ?></strong><span><?= htmlspecialchars(preg_replace('/^(Chambre|Suite) /', '', $vedette['nom'])) ?></span><small><?= number_format($vedette['prix'], 0, ',', ' ') ?> Ar</small></a>
            <?php } ?>
          </div>
        </div>
      </div>
    </section>

    <section class="container py-5" id="chambres">
      <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
          <h2 class="display-6 fw-bold">Choisissez votre chambre</h2>
          <p class="text-body-secondary mb-0">Chaque chambre porte le nom d'un lieu de Madagascar. Le petit-déjeuner et le Wi-Fi sont inclus.</p>
        </div>
        <a href="<?= BASE_URL ?>/connexion" class="btn btn-light">Voir les <?= $total ?> chambres</a>
      </div>
      <div class="row g-4">
        <?php foreach ($chambres as $c) { ?>
        <div class="col-sm-6 col-lg-3">
          <article class="card h-100 overflow-hidden">
            <img src="<?= BASE_URL ?>/assets/img/<?= htmlspecialchars($c['image']) ?>" alt="<?= htmlspecialchars($c['nom']) ?>" class="card-img-top object-fit-cover" height="200">
            <div class="card-body d-flex flex-column">
              <div class="d-flex align-items-center gap-2 mb-2"><span class="fob"><?= htmlspecialchars($c['numero']) ?></span><div><h3 class="mb-0"><?= htmlspecialchars($c['nom']) ?></h3><div class="small text-body-secondary"><?= htmlspecialchars($c['type']) ?><?= $c['superficie'] ? ', ' . $c['superficie'] . ' m²' : '' ?>, <?= $c['nbr_personne'] ?> personne<?= $c['nbr_personne'] > 1 ? 's' : '' ?></div></div></div>
              <p class="small flex-grow-1"><?= htmlspecialchars($c['description']) ?></p>
              <div class="d-flex justify-content-between align-items-center border-top pt-3"><span><strong class="font-display fs-5"><?= number_format($c['prix'], 0, ',', ' ') ?> Ar</strong> <span class="small text-body-secondary">la nuit</span></span><a href="<?= BASE_URL ?>/connexion" class="btn btn-light btn-sm">Réserver</a></div>
            </div>
          </article>
        </div>
        <?php } ?>
      </div>
    </section>

    <section class="bg-dark text-white py-5" id="hotel">
      <div class="container py-lg-4">
        <div class="row g-5 align-items-center">
          <div class="col-lg-5"><img src="<?= BASE_URL ?>/assets/img/piscine.jpg" alt="Piscine de l'hôtel entourée de jardin" class="w-100 rounded-4 object-fit-cover" height="420"></div>
          <div class="col-lg-7">
            <h2 class="display-6 fw-bold text-white mb-3">Une maison de famille devenue hôtel en 1998.</h2>
            <p class="text-white-50 mb-4">L'ancienne demeure de Faravohitra a gardé ses parquets, ses vérandas et son jardin. Les voyageurs s'y posent avant la route vers l'Est ou le Sud, et beaucoup reviennent à chaque séjour.</p>
            <div class="row g-4">
              <div class="col-sm-6 d-flex gap-3"><i class="bi bi-cup-hot fs-3 text-warning"></i><div><strong class="d-block">Petit-déjeuner malgache</strong><span class="small text-white-50">Servi en terrasse de 6 h 30 à 10 h.</span></div></div>
              <div class="col-sm-6 d-flex gap-3"><i class="bi bi-airplane fs-3 text-warning"></i><div><strong class="d-block">Navette aéroport</strong><span class="small text-white-50">Ivato en 40 minutes, sur réservation.</span></div></div>
              <div class="col-sm-6 d-flex gap-3"><i class="bi bi-water fs-3 text-warning"></i><div><strong class="d-block">Piscine et jardin</strong><span class="small text-white-50">Ouverts de 7 h à 20 h.</span></div></div>
              <div class="col-sm-6 d-flex gap-3"><i class="bi bi-calendar2-x fs-3 text-warning"></i><div><strong class="d-block">Annulation gratuite</strong><span class="small text-white-50">Jusqu'à 48 h avant l'arrivée.</span></div></div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>

  <footer class="py-5" id="contact">
    <div class="container">
      <div class="row g-4">
        <div class="col-md-6"><a class="logo" href="<?= BASE_URL ?>/"><span class="logo-fob">R</span><span class="logo-name">Ravinala<small>Hôtel à Antananarivo</small></span></a><p class="small text-body-secondary mt-3 mb-0">Rue Rainandriamampandry, Faravohitra<br>101 Antananarivo, Madagascar</p></div>
        <div class="col-6 col-md-3"><h2 class="h3">Contact</h2><ul class="list-unstyled small mb-0"><li>+261 20 22 000 00</li><li>contact@hotel-ravinala.mg</li></ul></div>
        <div class="col-6 col-md-3"><h2 class="h3">Espace personnel</h2><ul class="list-unstyled small mb-0"><li><a href="<?= BASE_URL ?>/connexion">Se connecter</a></li><li><a href="<?= BASE_URL ?>/inscription">Compte du personnel</a></li></ul></div>
      </div>
      <p class="small text-body-secondary border-top pt-3 mt-4 mb-0">© 2026 Hôtel Ravinala. Tous droits réservés.</p>
    </div>
  </footer>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script nonce="<?= Flight::get('csp_nonce') ?>" src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
