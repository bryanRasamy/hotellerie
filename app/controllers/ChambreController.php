<?php

namespace app\controllers;

use app\middlewares\RoleMiddleware;
use app\models\ChambreModel;
use app\models\JournalModel;
use app\models\ReservationModel;
use app\utils\JetonFormulaire;
use app\utils\Navigation;

use Flight;
use flight\Engine;

class ChambreController {

	protected Engine $app;

	const PRIX_MIN = 1000;
	const PRIX_MAX = 10000000;
	const TAILLE_MAX_PHOTO = 2 * 1024 * 1024;
	const DOSSIER_PHOTOS = 'chambres';
	const PAR_PAGE = 12;
	const STATUTS = [
		'libre' => 'Libre ce soir',
		'occupee' => 'Occupée ce soir',
		'maintenance' => 'En maintenance',
		'fermee' => 'Fermée'
	];
	const TRIS = [
		'numero' => 'Trier par numéro',
		'prix_asc' => 'Prix croissant',
		'prix_desc' => 'Prix décroissant',
		'capacite' => 'Capacité (la plus grande d\'abord)',
		'nom' => 'Nom (A à Z)'
	];
	const PROCHAINES = 4;
	const MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

	public function __construct($app) {
		$this->app = $app;
	}

	private function lireflash($cle) {
		$message=$_SESSION[$cle] ?? null;
		unset($_SESSION[$cle]);
		return $message;
	}

	private function gestionnaire() {
		return ($_SESSION['utilisateur']['niveau'] ?? 0) >= RoleMiddleware::GESTIONNAIRE;
	}

	private function jetoncsrf() {
		if (empty($_SESSION['jeton_csrf'])) {
			$_SESSION['jeton_csrf']=bin2hex(random_bytes(32));
		}
		return $_SESSION['jeton_csrf'];
	}

	private function jetonvalide($jeton) {
		return is_string($jeton) && !empty($_SESSION['jeton_csrf']) && hash_equals($_SESSION['jeton_csrf'], $jeton);
	}

	private function calendrier($occupations, $debut, $fin) {
		$nuits=[];
		foreach ($occupations as $occupation) {
			$jour=new \DateTimeImmutable(max($occupation['date_arrivee'], $debut->format('Y-m-d')));
			$limite=min($occupation['date_depart'], $fin->format('Y-m-d'));
			while ($jour->format('Y-m-d') < $limite) {
				$nuits[$jour->format('Y-m-d')]=true;
				$jour=$jour->modify('+1 day');
			}
		}

		$decalage=(int) $debut->format('N') - 1;
		$cases=(int) ceil(($decalage + (int) $debut->format('t')) / 7) * 7;
		$jour=$debut->modify('-' . $decalage . ' days');
		$jours=[];
		for ($i=0; $i < $cases; $i++) {
			$date=$jour->format('Y-m-d');
			$jours[]=[
				'numero' => $jour->format('j'),
				'dansmois' => $jour->format('Y-m') === $debut->format('Y-m'),
				'aujourdhui' => $date === date('Y-m-d'),
				'reservee' => isset($nuits[$date])
			];
			$jour=$jour->modify('+1 day');
		}

		return ['jours' => $jours, 'taux' => (int) round(count($nuits) / (int) $debut->format('t') * 100)];
	}

	private function lirefiltres($requete, $types) {
		$texte=function ($valeur) { return is_string($valeur) ? $valeur : ''; };
		$filtres=['q' => '', 'type' => '', 'statut' => '', 'arrivee' => '', 'depart' => '', 'personnes' => '', 'tri' => ''];
		$filtres['q']=mb_substr(trim($texte($requete->q)), 0, 60);
		$type=$texte($requete->type);
		if (ctype_digit($type) && isset($types[(int) $type])) {
			$filtres['type']=(string) (int) $type;
		}
		$statut=$texte($requete->statut);
		if (array_key_exists($statut, self::STATUTS)) {
			$filtres['statut']=$statut;
		}
		$tri=$texte($requete->tri);
		if (array_key_exists($tri, self::TRIS) && $tri !== 'numero') {
			$filtres['tri']=$tri;
		}
		$personnes=filter_var($texte($requete->personnes), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => ReservationModel::MAX_PERSONNES]]);
		if ($personnes !== false) {
			$filtres['personnes']=(string) $personnes;
		}

		$arrivee=$texte($requete->arrivee);
		$depart=$texte($requete->depart);
		if ($arrivee === '' && $depart === '') {
			return [$filtres, null];
		}

		$debut=\DateTimeImmutable::createFromFormat('!Y-m-d', $arrivee);
		$fin=\DateTimeImmutable::createFromFormat('!Y-m-d', $depart);
		if (!$debut || !$fin || $debut->format('Y-m-d') !== $arrivee || $fin->format('Y-m-d') !== $depart) {
			return [$filtres, 'Les dates choisies ne sont pas valides.'];
		}
		if ($arrivee < date('Y-m-d')) {
			return [$filtres, 'La date d\'arrivée ne peut pas être dans le passé.'];
		}
		if ($depart <= $arrivee) {
			return [$filtres, 'La date de départ doit être après la date d\'arrivée.'];
		}
		if ($debut->diff($fin)->days > ReservationModel::MAX_NUITS) {
			return [$filtres, 'Un séjour ne peut pas dépasser ' . ReservationModel::MAX_NUITS . ' nuits.'];
		}

		$filtres['arrivee']=$arrivee;
		$filtres['depart']=$depart;
		return [$filtres, null];
	}

	public function lister() {
		$requete=Flight::request()->query;
		$chambremodel=new ChambreModel($this->app->db());
		$types=array_column($chambremodel->gettypes(), 'nom', 'id');
		[$filtres, $erreurdates]=$this->lirefiltres($requete, $types);

		$total=$chambremodel->compter($filtres);
		$pages=max(1, (int) ceil($total / self::PAR_PAGE));
		$page=filter_var(is_string($requete->page) ? $requete->page : '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
		$page=min($page, $pages);
		Navigation::memoriser('chambres', $filtres + ['page' => $page === 1 ? '' : (string) $page]);

		Flight::render('chambres',[
			'chambres' => $chambremodel->lister($filtres, self::PAR_PAGE, ($page - 1) * self::PAR_PAGE),
			'types' => $types,
			'statuts' => self::STATUTS,
			'tris' => self::TRIS,
			'resume' => $chambremodel->compterchambres(),
			'total' => $total,
			'page' => $page,
			'pages' => $pages,
			'par' => self::PAR_PAGE,
			'filtres' => $filtres,
			'parametres' => array_filter($filtres, function ($valeur) { return $valeur !== ''; }),
			'erreurdates' => $erreurdates,
			'datemin' => date('Y-m-d'),
			'maxpersonnes' => 4,
			'utilisateur' => $_SESSION['utilisateur'] ?? null,
			'gestionnaire' => $this->gestionnaire(),
			'jeton' => $this->gestionnaire() ? $this->jetoncsrf() : '',
			'succes' => $this->lireflash('succes'),
			'erreur' => $this->lireflash('erreur')
		]);
	}

	public function detail($id) {
		$chambremodel=new ChambreModel($this->app->db());
		$chambre=$chambremodel->getchambre((int) $id);
		if (!$chambre) {
			Flight::notFound();
			return;
		}

		$mois=Flight::request()->query->mois;
		if (!is_string($mois) || !preg_match('/^[0-9]{4}-(0[1-9]|1[0-2])$/', $mois)) {
			$mois=date('Y-m');
		}
		$debut=new \DateTimeImmutable($mois . '-01');
		$fin=$debut->modify('first day of next month');
		$calendrier=$this->calendrier($chambremodel->getoccupations((int) $chambre['id'], $debut->format('Y-m-d'), $fin->format('Y-m-d')), $debut, $fin);

		$prochaines=$chambremodel->getprochainesreservations((int) $chambre['id'], self::PROCHAINES);
		$occupeejusqua=null;
		foreach ($prochaines as $reservation) {
			if ($reservation['date_arrivee'] <= date('Y-m-d')) {
				$occupeejusqua=$reservation['date_depart'];
			}
		}

		Flight::render('chambre-detail',[
			'chambre' => $chambre,
			'prochaines' => $prochaines,
			'occupeejusqua' => $occupeejusqua,
			'jours' => $calendrier['jours'],
			'taux' => $calendrier['taux'],
			'libellemois' => ucfirst(self::MOIS[(int) $debut->format('n') - 1]) . ' ' . $debut->format('Y'),
			'moisprecedent' => $debut->modify('-1 month')->format('Y-m'),
			'moissuivant' => $fin->format('Y-m'),
			'statuts' => ReservationController::STATUTS,
			'utilisateur' => $_SESSION['utilisateur'] ?? null,
			'gestionnaire' => $this->gestionnaire(),
			'jeton' => $this->gestionnaire() ? $this->jetoncsrf() : '',
			'succes' => $this->lireflash('succes')
		]);
	}

	public function supprimer($id) {
		if (!$this->jetonvalide(Flight::request()->data->jeton)) {
			$_SESSION['erreur']='La demande a expiré. Réessayez la suppression.';
			Flight::redirect(Navigation::liste('chambres'));
			return;
		}

		$chambremodel=new ChambreModel($this->app->db());
		$chambre=$chambremodel->getchambre((int) $id);
		if (!$chambre) {
			Flight::notFound();
			return;
		}

		if ((int) $chambre['reservations_actives'] > 0 || !$chambremodel->supprimer((int) $chambre['id'], $_SESSION['utilisateur']['id'])) {
			$_SESSION['erreur']='La chambre ' . $chambre['numero'] . ' « ' . $chambre['nom'] . ' » ne peut pas être supprimée : des réservations en cours ou à venir l\'utilisent. Déplacez-les ou annulez-les d\'abord.';
			Flight::redirect(Navigation::liste('chambres'));
			return;
		}

		$journal=new JournalModel($this->app->db());
		$journal->ajouter($_SESSION['utilisateur']['id'], 'suppression', 'chambre', (int) $chambre['id'], $chambre['numero'] . ' ' . $chambre['nom'], 'Déplacée dans la corbeille');

		$_SESSION['succes']='La chambre ' . $chambre['numero'] . ' « ' . $chambre['nom'] . ' » a été déplacée dans la corbeille.';
		Flight::redirect(Navigation::liste('chambres'));
	}

	private function entier($valeur, $min, $max) {
		return filter_var($valeur, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
	}

	private function photoenvoyee($photo) {
		return is_array($photo) && ($photo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
	}

	private function erreurphoto($photo) {
		if (!$this->photoenvoyee($photo)) {
			return 'Choisissez une photo de la chambre.';
		}
		if ($photo['error'] === UPLOAD_ERR_INI_SIZE || $photo['error'] === UPLOAD_ERR_FORM_SIZE || $photo['size'] > self::TAILLE_MAX_PHOTO) {
			return 'La photo dépasse 2 Mo.';
		}
		if ($photo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($photo['tmp_name'])) {
			return 'La photo n\'a pas pu être envoyée. Réessayez.';
		}
		if ($this->extensionphoto($photo['tmp_name']) === null) {
			return 'La photo doit être au format JPG ou PNG.';
		}
		return null;
	}

	private function extensionphoto($chemin) {
		$types=['image/jpeg' => 'jpg', 'image/png' => 'png'];
		$mime=(new \finfo(FILEINFO_MIME_TYPE))->file($chemin);
		return $types[$mime] ?? null;
	}

	private static function dossierphotos() {
		return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . self::DOSSIER_PHOTOS;
	}

	private function enregistrerphoto($photo, $numero) {
		$dossier=self::dossierphotos();
		if (!is_dir($dossier)) {
			mkdir($dossier, 0775, true);
		}

		$fichier='chambre-' . $numero . '-' . bin2hex(random_bytes(6)) . '.' . $this->extensionphoto($photo['tmp_name']);
		if (!move_uploaded_file($photo['tmp_name'], $dossier . DIRECTORY_SEPARATOR . $fichier)) {
			return null;
		}
		return self::DOSSIER_PHOTOS . '/' . $fichier;
	}

	public static function supprimerphoto($image) {
		if (strpos($image, self::DOSSIER_PHOTOS . '/') !== 0) {
			return;
		}
		$chemin=self::dossierphotos() . DIRECTORY_SEPARATOR . basename($image);
		if (is_file($chemin)) {
			unlink($chemin);
		}
	}

	private function afficherformulaire($erreurs, $valeurs, $chambre = null, $jetonformulaire = null) {
		$chambremodel=new ChambreModel($this->app->db());

		Flight::render('chambre-form',[
			'jetonformulaire' => $chambre ? '' : ($jetonformulaire ?? JetonFormulaire::creer()),
			'types' => $chambremodel->gettypes(),
			'erreurs' => $erreurs,
			'valeurs' => $valeurs,
			'chambre' => $chambre
		]);
	}

	private function lireformulaire() {
		$donnees=Flight::request()->data;
		return [
			'numero' => trim((string) $donnees->numero),
			'nom' => trim((string) $donnees->nom),
			'type' => (string) $donnees->type,
			'description' => trim((string) $donnees->description),
			'prix' => trim((string) $donnees->prix),
			'personnes' => trim((string) $donnees->personnes),
			'lits' => trim((string) $donnees->lits),
			'superficie' => trim((string) $donnees->superficie),
			'ouverte' => empty($donnees->ouverte) ? 0 : 1,
			'maintenance' => empty($donnees->maintenance) ? 0 : 1
		];
	}

	private function valider($valeurs, $photo, $id_exclu = 0) {
		$chambremodel=new ChambreModel($this->app->db());

		$erreurs=[];
		if (!preg_match('/^[0-9]{2}$/', $valeurs['numero'])) {
			$erreurs['numero']='Le numéro est composé de 2 chiffres, par exemple 14.';
		} elseif ($chambremodel->numeroexiste($valeurs['numero'], $id_exclu)) {
			$erreurs['numero']='Ce numéro est déjà attribué à une autre chambre.';
		}
		if ($valeurs['nom'] === '') {
			$erreurs['nom']='Le nom de la chambre est obligatoire.';
		} elseif (mb_strlen($valeurs['nom']) > 60) {
			$erreurs['nom']='Le nom ne doit pas dépasser 60 caractères.';
		} elseif ($chambremodel->nomexiste($valeurs['nom'], $id_exclu)) {
			$erreurs['nom']='Une chambre porte déjà ce nom.';
		}
		if ($this->entier($valeurs['type'], 1, PHP_INT_MAX) === false || !$chambremodel->typeexiste((int) $valeurs['type'])) {
			$erreurs['type']='Choisissez un type dans la liste.';
		}
		if (mb_strlen($valeurs['description']) > 600) {
			$erreurs['description']='La description ne doit pas dépasser 600 caractères.';
		}
		if ($this->entier($valeurs['prix'], self::PRIX_MIN, self::PRIX_MAX) === false) {
			$erreurs['prix']='Saisissez un prix entre 1 000 et 10 000 000 Ar.';
		}
		if ($this->entier($valeurs['personnes'], 1, 10) === false) {
			$erreurs['personnes']='Entre 1 et 10 personnes.';
		}
		if ($this->entier($valeurs['lits'], 1, 6) === false) {
			$erreurs['lits']='Entre 1 et 6 lits.';
		}
		if ($valeurs['superficie'] !== '' && $this->entier($valeurs['superficie'], 1, 500) === false) {
			$erreurs['superficie']='Entre 1 et 500 m².';
		}
		$photoobligatoire=$id_exclu === 0;
		if (($photoobligatoire || $this->photoenvoyee($photo)) && $this->erreurphoto($photo)) {
			$erreurs['photo']=$this->erreurphoto($photo);
		}

		return $erreurs;
	}

	private function champsmodifies($avant, $valeurs) {
		$chambremodel=new ChambreModel($this->app->db());
		$types=array_column($chambremodel->gettypes(), 'nom', 'id');
		$ouinon=function ($valeur) { return $valeur ? 'oui' : 'non'; };
		$prix=function ($valeur) { return number_format((int) $valeur, 0, ',', ' ') . ' Ar'; };
		$surface=function ($valeur) { return $valeur === '' ? 'non renseignée' : $valeur . ' m²'; };

		$comparaison=[
			'Numéro' => [$avant['numero'], $valeurs['numero']],
			'Nom' => [$avant['nom'], $valeurs['nom']],
			'Type' => [$types[$avant['id_type']] ?? '?', $types[(int) $valeurs['type']] ?? '?'],
			'Prix' => [$prix($avant['prix']), $prix($valeurs['prix'])],
			'Personnes' => [(string) $avant['nbr_personne'], $valeurs['personnes']],
			'Lits' => [(string) $avant['nbr_lit'], $valeurs['lits']],
			'Superficie' => [$surface((string) $avant['superficie']), $surface($valeurs['superficie'])],
			'Ouverte à la réservation' => [$ouinon($avant['ouverte']), $ouinon($valeurs['ouverte'])],
			'Maintenance' => [$ouinon($avant['maintenance']), $ouinon($valeurs['maintenance'])]
		];

		$changements=[];
		foreach ($comparaison as $champ => $paire) {
			if ($paire[0] !== $paire[1]) {
				$changements[]=$champ . ' : ' . $paire[0] . ' → ' . $paire[1];
			}
		}
		if ($avant['description'] !== $valeurs['description']) {
			$changements[]='Description modifiée';
		}
		return $changements;
	}

	public function afficherajout() {
		$this->afficherformulaire([], ['personnes' => 2, 'lits' => 1, 'ouverte' => 1, 'maintenance' => 0]);
	}

	public function ajouter() {
		$jetonformulaire=(string) Flight::request()->data->jeton_formulaire;
		$etatjeton=JetonFormulaire::etat($jetonformulaire);
		if ($etatjeton === 'utilise') {
			$_SESSION['succes']='Ce formulaire avait déjà été envoyé : rien n\'a été créé en double.';
			Flight::redirect(JetonFormulaire::destination($jetonformulaire));
			return;
		}
		$valeurs=$this->lireformulaire();
		if ($etatjeton === 'inconnu') {
			$this->afficherformulaire(['jeton' => 'Le formulaire a expiré. Vérifiez vos saisies puis enregistrez à nouveau.'], $valeurs);
			return;
		}
		$photo=$_FILES['photo'] ?? null;

		$erreurs=$this->valider($valeurs, $photo);

		if (empty($erreurs)) {
			$image=$this->enregistrerphoto($photo, $valeurs['numero']);
			if ($image === null) {
				$erreurs['photo']='La photo n\'a pas pu être enregistrée. Réessayez.';
			}
		}

		if (!empty($erreurs)) {
			$this->afficherformulaire($erreurs, $valeurs, null, $jetonformulaire);
			return;
		}

		$chambremodel=new ChambreModel($this->app->db());
		$id=$chambremodel->inserer(
			$valeurs['numero'],
			$valeurs['nom'],
			(int) $valeurs['prix'],
			$image,
			$valeurs['ouverte'],
			$valeurs['maintenance'],
			(int) $valeurs['type'],
			(int) $valeurs['personnes'],
			(int) $valeurs['lits'],
			$valeurs['superficie'] === '' ? null : (int) $valeurs['superficie'],
			(int) $valeurs['numero'][0],
			$valeurs['description']
		);

		$journal=new JournalModel($this->app->db());
		$journal->ajouter($_SESSION['utilisateur']['id'], 'creation', 'chambre', $id, $valeurs['numero'] . ' ' . $valeurs['nom']);

		JetonFormulaire::utiliser($jetonformulaire, Navigation::liste('chambres'));
		$_SESSION['succes']='La chambre ' . $valeurs['numero'] . ' « ' . $valeurs['nom'] . ' » a été ajoutée.';
		Flight::redirect(Navigation::liste('chambres'));
	}

	public function affichermodification($id) {
		$chambremodel=new ChambreModel($this->app->db());
		$chambre=$chambremodel->getchambre((int) $id);
		if (!$chambre) {
			Flight::notFound();
			return;
		}

		$this->afficherformulaire([], [
			'numero' => $chambre['numero'],
			'nom' => $chambre['nom'],
			'type' => (string) $chambre['id_type'],
			'description' => $chambre['description'],
			'prix' => (string) $chambre['prix'],
			'personnes' => (string) $chambre['nbr_personne'],
			'lits' => (string) $chambre['nbr_lit'],
			'superficie' => (string) $chambre['superficie'],
			'ouverte' => (int) $chambre['ouverte'],
			'maintenance' => (int) $chambre['maintenance']
		], $chambre);
	}

	public function modifier($id) {
		$chambremodel=new ChambreModel($this->app->db());
		$chambre=$chambremodel->getchambre((int) $id);
		if (!$chambre) {
			Flight::notFound();
			return;
		}

		$valeurs=$this->lireformulaire();
		$photo=$_FILES['photo'] ?? null;

		$erreurs=$this->valider($valeurs, $photo, (int) $chambre['id']);

		$image=$chambre['image'];
		if (empty($erreurs) && $this->photoenvoyee($photo)) {
			$image=$this->enregistrerphoto($photo, $valeurs['numero']);
			if ($image === null) {
				$erreurs['photo']='La photo n\'a pas pu être enregistrée. Réessayez.';
			}
		}

		if (!empty($erreurs)) {
			$this->afficherformulaire($erreurs, $valeurs, $chambre);
			return;
		}

		$champs=$this->champsmodifies($chambre, $valeurs);
		if ($image !== $chambre['image']) {
			$champs[]='Photo remplacée';
		}

		if (empty($champs)) {
			$_SESSION['succes']='Aucune modification : la chambre ' . $valeurs['numero'] . ' est restée identique.';
			Flight::redirect(Navigation::liste('chambres'));
			return;
		}

		$chambremodel->modifier(
			(int) $chambre['id'],
			$valeurs['numero'],
			$valeurs['nom'],
			(int) $valeurs['prix'],
			$image,
			$valeurs['ouverte'],
			$valeurs['maintenance'],
			(int) $valeurs['type'],
			(int) $valeurs['personnes'],
			(int) $valeurs['lits'],
			$valeurs['superficie'] === '' ? null : (int) $valeurs['superficie'],
			(int) $valeurs['numero'][0],
			$valeurs['description']
		);

		if ($image !== $chambre['image']) {
			self::supprimerphoto($chambre['image']);
		}

		$journal=new JournalModel($this->app->db());
		$journal->ajouter($_SESSION['utilisateur']['id'], 'modification', 'chambre', (int) $chambre['id'], $valeurs['numero'] . ' ' . $valeurs['nom'], implode(' ; ', $champs));

		$_SESSION['succes']='La chambre ' . $valeurs['numero'] . ' « ' . $valeurs['nom'] . ' » a été modifiée.';
		Flight::redirect(Navigation::liste('chambres'));
	}
}
