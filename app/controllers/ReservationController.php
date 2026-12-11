<?php

namespace app\controllers;

use app\models\ChambreModel;
use app\models\ClientModel;
use app\models\JournalModel;
use app\models\ReservationModel;
use app\middlewares\RoleMiddleware;
use app\utils\JetonFormulaire;
use app\utils\Navigation;

use Flight;
use flight\Engine;

class ReservationController {

	protected Engine $app;

	const CANAUX = ['comptoir' => 'Comptoir', 'telephone' => 'Téléphone', 'email' => 'E-mail', 'agence' => 'Agence'];
	const MAX_PERSONNES = 20;
	const MAX_NUITS = 90;
	const TAUX_ACOMPTE = 0.3;
	const STATUTS = [
		'en_attente' => ['libelle' => 'En attente', 'onglet' => 'En attente', 'classe' => 'bg-warning-subtle text-warning-emphasis', 'icone' => 'bi-hourglass-split'],
		'confirmee' => ['libelle' => 'Confirmée', 'onglet' => 'Confirmées', 'classe' => 'bg-success-subtle text-success-emphasis', 'icone' => 'bi-check-circle'],
		'en_cours' => ['libelle' => 'En cours', 'onglet' => 'En cours', 'classe' => 'text-bg-primary', 'icone' => 'bi-door-open'],
		'terminee' => ['libelle' => 'Terminée', 'onglet' => 'Terminées', 'classe' => 'bg-secondary-subtle text-secondary-emphasis', 'icone' => 'bi-flag'],
		'annulee' => ['libelle' => 'Annulée', 'onglet' => 'Annulées', 'classe' => 'bg-danger-subtle text-danger-emphasis', 'icone' => 'bi-x-circle']
	];
	const MODIFIABLES = ['en_attente', 'confirmee'];
	const TRANSITIONS = [
		'en_attente' => ['confirmee' => RoleMiddleware::UTILISATEUR, 'en_cours' => RoleMiddleware::UTILISATEUR, 'annulee' => RoleMiddleware::GESTIONNAIRE],
		'confirmee' => ['en_cours' => RoleMiddleware::UTILISATEUR, 'annulee' => RoleMiddleware::GESTIONNAIRE],
		'en_cours' => ['terminee' => RoleMiddleware::UTILISATEUR]
	];
	const ACTIONS_STATUT = [
		'confirmee' => ['libelle' => 'Confirmer', 'icone' => 'bi-check-circle', 'classe' => 'btn-light'],
		'en_cours' => ['libelle' => 'Enregistrer l\'arrivée', 'icone' => 'bi-door-open', 'classe' => 'btn-primary'],
		'terminee' => ['libelle' => 'Enregistrer le départ', 'icone' => 'bi-box-arrow-right', 'classe' => 'btn-primary'],
		'annulee' => ['libelle' => 'Annuler la réservation', 'icone' => 'bi-x-circle', 'classe' => 'btn-outline-danger']
	];
	const TRIS = ['reference', 'client', 'sejour', 'montant'];
	const PAR_PAGE = [10, 25, 50];

	public function __construct($app) {
		$this->app = $app;
	}

	private function entier($valeur, $min, $max) {
		return filter_var($valeur, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
	}

	private function date($valeur) {
		$date=\DateTime::createFromFormat('!Y-m-d', $valeur);
		if (!$date || $date->format('Y-m-d') !== $valeur) {
			return null;
		}
		return $date;
	}

	private function lireflash($cle = 'succes') {
		$message=$_SESSION[$cle] ?? null;
		unset($_SESSION[$cle]);
		return $message;
	}

	private function niveau() {
		return (int) ($_SESSION['utilisateur']['niveau'] ?? 0);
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

	private function estauteur($reservation) {
		return (int) $reservation['id_utilisateur'] === (int) $_SESSION['utilisateur']['id'];
	}

	private function peutmodifier($reservation) {
		return $this->niveau() >= RoleMiddleware::GESTIONNAIRE || $this->estauteur($reservation);
	}

	private function statutspossibles($reservation) {
		$possibles=[];
		foreach (self::TRANSITIONS[$reservation['statut']] ?? [] as $statut => $niveau) {
			if ($this->niveau() < $niveau) {
				continue;
			}
			if ($statut === 'en_cours' && $reservation['date_arrivee'] > date('Y-m-d')) {
				continue;
			}
			$possibles[]=$statut;
		}
		return $possibles;
	}

	private function interdit() {
		$utilisateur=$_SESSION['utilisateur'] ?? null;
		$page=$this->app->view()->fetch('403', [
			'utilisateur' => $utilisateur,
			'accueil' => Navigation::accueil($utilisateur)
		]);
		$this->app->halt(403, $page);
	}

	private function afficherformulaire($erreurs, $valeurs, $succes = null, $reservation = null, $jetonformulaire = null) {
		$client=new ClientModel($this->app->db());
		$chambre=new ChambreModel($this->app->db());
		$reservationmodel=new ReservationModel($this->app->db());
		$id_exclu=$reservation ? (int) $reservation['id'] : 0;
		$aujourdhui=date('Y-m-d');

		Flight::render('reservation-form',[
			'reservation' => $reservation,
			'clients' => $client->getclientspourselection(),
			'chambres' => $chambre->getchambresreservables(),
			'periodes' => $reservationmodel->getperiodesoccupees($id_exclu),
			'prixconserves' => $reservation ? $reservationmodel->getprixlignes($id_exclu) : [],
			'canaux' => self::CANAUX,
			'aujourdhui' => $aujourdhui,
			'arriveemin' => $reservation && $reservation['date_arrivee'] < $aujourdhui ? $reservation['date_arrivee'] : $aujourdhui,
			'jeton' => $this->jetoncsrf(),
			'jetonformulaire' => $reservation ? '' : ($jetonformulaire ?? JetonFormulaire::creer()),
			'erreurs' => $erreurs,
			'valeurs' => $valeurs,
			'succes' => $succes
		]);
	}

	private function lireformulaire() {
		$donnees=Flight::request()->data;
		$ids_chambre=is_array($donnees->chambres) ? $donnees->chambres : [];
		return [
			'client' => (string) $donnees->client,
			'arrivee' => trim((string) $donnees->arrivee),
			'depart' => trim((string) $donnees->depart),
			'personnes' => trim((string) $donnees->personnes),
			'canal' => (string) $donnees->canal,
			'acompte' => trim((string) $donnees->acompte),
			'notes' => trim((string) $donnees->notes),
			'chambres' => array_map('strval', $ids_chambre)
		];
	}

	private function valider($valeurs, $reservation = null) {
		$clientmodel=new ClientModel($this->app->db());
		$chambremodel=new ChambreModel($this->app->db());
		$reservationmodel=new ReservationModel($this->app->db());
		$id_exclu=$reservation ? (int) $reservation['id'] : 0;

		$erreurs=[];
		if ($this->entier($valeurs['client'], 1, PHP_INT_MAX) === false || !$clientmodel->clientexiste((int) $valeurs['client'])) {
			$erreurs['client']='Choisissez le client qui réserve.';
		}

		$datearrivee=$this->date($valeurs['arrivee']);
		$datedepart=$this->date($valeurs['depart']);
		$aujourdhui=new \DateTime('today');
		$arriveeinchangee=$reservation && $valeurs['arrivee'] === $reservation['date_arrivee'];
		if ($datearrivee === null) {
			$erreurs['arrivee']='Saisissez une date d\'arrivée valide.';
		} elseif ($datearrivee < $aujourdhui && !$arriveeinchangee) {
			$erreurs['arrivee']='La date d\'arrivée ne peut pas être dans le passé.';
		}
		$nuits=0;
		if ($datedepart === null) {
			$erreurs['depart']='Saisissez une date de départ valide.';
		} elseif ($datearrivee !== null) {
			$nuits=(int) $datearrivee->diff($datedepart)->format('%r%a');
			if ($nuits < 1) {
				$erreurs['depart']='Le départ doit être au moins un jour après l\'arrivée.';
			} elseif ($nuits > self::MAX_NUITS) {
				$erreurs['depart']='Un séjour ne peut pas dépasser ' . self::MAX_NUITS . ' nuits.';
			}
		}

		if ($this->entier($valeurs['personnes'], 1, self::MAX_PERSONNES) === false) {
			$erreurs['personnes']='Entre 1 et ' . self::MAX_PERSONNES . ' personnes.';
		}

		$ids=[];
		foreach ($valeurs['chambres'] as $id) {
			if ($this->entier($id, 1, PHP_INT_MAX) !== false) {
				$ids[(int) $id]=(int) $id;
			}
		}
		$chambres=$chambremodel->getchambresreservablesparids($ids);
		if (empty($ids)) {
			$erreurs['chambres']='Choisissez au moins une chambre.';
		} elseif (count($chambres) !== count($ids) || count($ids) !== count($valeurs['chambres'])) {
			$erreurs['chambres']='Une des chambres choisies n\'est plus proposée à la réservation.';
		} elseif (!isset($erreurs['arrivee']) && !isset($erreurs['depart'])) {
			$indisponibles=$reservationmodel->getchambresindisponibles(array_values($ids), $valeurs['arrivee'], $valeurs['depart'], $id_exclu);
			if (!empty($indisponibles)) {
				$erreurs['chambres']='Déjà réservée(s) sur ces dates : ' . implode(', ', $indisponibles) . '.';
			}
		}
		$capacite=array_sum(array_column($chambres, 'nbr_personne'));
		if (!isset($erreurs['chambres']) && !isset($erreurs['personnes']) && $capacite < (int) $valeurs['personnes']) {
			$erreurs['chambres']='Les chambres choisies accueillent ' . $capacite . ' personne(s), pour ' . (int) $valeurs['personnes'] . ' prévue(s). Ajoutez une chambre.';
		}

		if ($reservation) {
			$prixconserves=$reservationmodel->getprixlignes($id_exclu);
			foreach ($chambres as $i => $chambre) {
				if (isset($prixconserves[$chambre['id']])) {
					$chambres[$i]['prix']=$prixconserves[$chambre['id']];
				}
			}
		}

		if (!array_key_exists($valeurs['canal'], self::CANAUX)) {
			$erreurs['canal']='Choisissez un canal dans la liste.';
		}

		$total=array_sum(array_column($chambres, 'prix')) * max($nuits, 0);
		$acompte=$valeurs['acompte'] === '' ? '0' : $valeurs['acompte'];
		if ($this->entier($acompte, 0, PHP_INT_MAX) === false) {
			$erreurs['acompte']='L\'acompte est un montant positif en ariary.';
		} elseif ($total > 0 && (int) $acompte > $total) {
			$erreurs['acompte']='L\'acompte ne peut pas dépasser le total du séjour (' . number_format($total, 0, ',', ' ') . ' Ar).';
		}

		if (mb_strlen($valeurs['notes']) > 500) {
			$erreurs['notes']='Les notes ne doivent pas dépasser 500 caractères.';
		}

		return [$erreurs, $chambres, $total, (int) $acompte];
	}

	private function changements($reservation, $valeurs, $chambres, $statut) {
		$avant=(new ReservationModel($this->app->db()))->getchambresreservees((int) $reservation['id']);
		$nomsavant=array_column($avant, 'nom', 'id_chambre');
		$nomsapres=array_column($chambres, 'nom', 'id');
		ksort($nomsavant);
		ksort($nomsapres);
		$ar=function ($montant) { return number_format((int) $montant, 0, ',', ' ') . ' Ar'; };

		$champs=[];
		if ((int) $valeurs['client'] !== (int) $reservation['id_client']) {
			$champs[]='Client changé';
		}
		if ($valeurs['arrivee'] !== $reservation['date_arrivee'] || $valeurs['depart'] !== $reservation['date_depart']) {
			$champs[]='Séjour : ' . $reservation['date_arrivee'] . ' → ' . $reservation['date_depart'] . ' devient ' . $valeurs['arrivee'] . ' → ' . $valeurs['depart'];
		}
		if ((int) $valeurs['personnes'] !== (int) $reservation['nbr_personne']) {
			$champs[]='Personnes : ' . $reservation['nbr_personne'] . ' → ' . (int) $valeurs['personnes'];
		}
		if (array_keys($nomsavant) !== array_keys($nomsapres)) {
			$champs[]='Chambres : ' . implode(', ', $nomsavant) . ' → ' . implode(', ', $nomsapres);
		}
		if ($valeurs['canal'] !== $reservation['canal']) {
			$champs[]='Canal : ' . (self::CANAUX[$reservation['canal']] ?? $reservation['canal']) . ' → ' . self::CANAUX[$valeurs['canal']];
		}
		if ((int) $valeurs['acompte'] !== (int) $reservation['acompte']) {
			$champs[]='Acompte : ' . $ar($reservation['acompte']) . ' → ' . $ar($valeurs['acompte']);
		}
		if ($valeurs['notes'] !== $reservation['notes']) {
			$champs[]='Notes modifiées';
		}
		if ($statut !== $reservation['statut']) {
			$champs[]='Statut : ' . self::STATUTS[$reservation['statut']]['libelle'] . ' → ' . self::STATUTS[$statut]['libelle'];
		}
		return $champs;
	}

	public function lister() {
		$requete=Flight::request()->query;
		$chambremodel=new ChambreModel($this->app->db());
		$reservationmodel=new ReservationModel($this->app->db());
		$types=array_column($chambremodel->gettypes(), 'nom', 'id');

		$statut=(string) $requete->statut;
		$q=mb_substr(trim((string) $requete->q), 0, 100);
		$mois=(string) $requete->mois;
		$type=(string) $requete->type;
		$tri=(string) $requete->tri;
		$sens=(string) $requete->sens;
		$par=(int) $requete->par;

		$filtres=[
			'statut' => array_key_exists($statut, self::STATUTS) ? $statut : '',
			'q' => $q,
			'mois' => preg_match('/^[0-9]{4}-(0[1-9]|1[0-2])$/', $mois) ? $mois : '',
			'type' => isset($types[(int) $type]) ? (string) (int) $type : ''
		];
		$tri=in_array($tri, self::TRIS, true) ? $tri : 'sejour';
		$sens=$sens === 'asc' ? 'asc' : 'desc';
		$par=in_array($par, self::PAR_PAGE, true) ? $par : self::PAR_PAGE[0];

		$total=$reservationmodel->compter($filtres);
		$pages=max(1, (int) ceil($total / $par));
		$page=$this->entier((string) $requete->page, 1, PHP_INT_MAX) ?: 1;
		$page=min($page, $pages);

		$parametres=array_filter($filtres + [
			'tri' => $tri === 'sejour' ? '' : $tri,
			'sens' => $sens === 'desc' ? '' : $sens,
			'par' => $par === self::PAR_PAGE[0] ? '' : (string) $par,
			'page' => $page === 1 ? '' : (string) $page
		], function ($valeur) { return $valeur !== ''; });
		Navigation::memoriser('reservations', $parametres);

		Flight::render('reservations',[
			'reservations' => $reservationmodel->lister($filtres, $tri, $sens, $par, ($page - 1) * $par),
			'comptes' => $reservationmodel->compterparstatut($filtres),
			'totalreservations' => $reservationmodel->compterreservations(),
			'total' => $total,
			'page' => $page,
			'pages' => $pages,
			'par' => $par,
			'parpage' => self::PAR_PAGE,
			'filtres' => $filtres,
			'tri' => $tri,
			'sens' => $sens,
			'parametres' => $parametres,
			'types' => $types,
			'statuts' => self::STATUTS,
			'succes' => $this->lireflash()
		]);
	}

	public function detail($id) {
		$reservationmodel=new ReservationModel($this->app->db());
		$reservation=$reservationmodel->getreservation((int) $id);
		if (!$reservation) {
			Flight::notFound();
			return;
		}

		$journal=new JournalModel($this->app->db());

		Flight::render('reservation-detail',[
			'reservation' => $reservation,
			'chambres' => $reservationmodel->getchambresreservees((int) $reservation['id']),
			'sejoursclient' => $reservationmodel->compterreservationsclient((int) $reservation['id_client']),
			'historique' => $journal->gethistorique('reservation', (int) $reservation['id']),
			'statut' => self::STATUTS[$reservation['statut']],
			'canal' => self::CANAUX[$reservation['canal']] ?? $reservation['canal'],
			'tauxacompte' => self::TAUX_ACOMPTE,
			'modifiable' => in_array($reservation['statut'], self::MODIFIABLES, true) && $this->peutmodifier($reservation),
			'actionsstatut' => array_intersect_key(self::ACTIONS_STATUT, array_flip($this->statutspossibles($reservation))),
			'statuts' => self::STATUTS,
			'supprimable' => $reservation['statut'] === 'annulee' && $this->niveau() >= RoleMiddleware::GESTIONNAIRE,
			'jeton' => $this->jetoncsrf(),
			'succes' => $this->lireflash(),
			'erreur' => $this->lireflash('erreur')
		]);
	}

	public function afficherajout() {
		$chambre=(string) Flight::request()->query->chambre;
		$this->afficherformulaire([], [
			'client' => (string) Flight::request()->query->client,
			'arrivee' => date('Y-m-d'),
			'depart' => date('Y-m-d', strtotime('+1 day')),
			'personnes' => 1,
			'canal' => 'comptoir',
			'chambres' => ctype_digit($chambre) ? [$chambre] : []
		], $this->lireflash());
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

		[$erreurs, $chambres, $total, $acompte]=$this->valider($valeurs);
		if (!empty($erreurs)) {
			$this->afficherformulaire($erreurs, $valeurs, null, null, $jetonformulaire);
			return;
		}

		$statut=$acompte >= $total * self::TAUX_ACOMPTE ? 'confirmee' : 'en_attente';
		$utilisateur=$_SESSION['utilisateur'];

		$reservationmodel=new ReservationModel($this->app->db());
		$resultat=$reservationmodel->inserer(
			(int) $valeurs['client'],
			$utilisateur['id'],
			$valeurs['arrivee'],
			$valeurs['depart'],
			(int) $valeurs['personnes'],
			$statut,
			$valeurs['canal'],
			$acompte,
			$valeurs['notes'],
			$chambres
		);

		$journal=new JournalModel($this->app->db());
		$journal->ajouter($utilisateur['id'], 'creation', 'reservation', $resultat['id'], $resultat['reference'], $valeurs['arrivee'] . ' → ' . $valeurs['depart'] . ', ' . count($chambres) . ' chambre(s)');

		JetonFormulaire::utiliser($jetonformulaire, '/reservations/' . $resultat['id']);
		$_SESSION['succes']='La réservation ' . $resultat['reference'] . ' a été enregistrée' . ($statut === 'confirmee' ? ' et confirmée.' : '. Elle sera confirmée à réception d\'un acompte de 30 %.');
		Flight::redirect('/reservations/' . $resultat['id']);
	}

	private function reservationamodifier($id) {
		$reservationmodel=new ReservationModel($this->app->db());
		$reservation=$reservationmodel->getreservation((int) $id);
		if (!$reservation) {
			Flight::notFound();
			return null;
		}
		if (!$this->peutmodifier($reservation)) {
			$this->interdit();
			return null;
		}
		if (!in_array($reservation['statut'], self::MODIFIABLES, true)) {
			$_SESSION['erreur']='La réservation ' . $reservation['reference'] . ' est ' . mb_strtolower(self::STATUTS[$reservation['statut']]['libelle']) . ' : elle ne peut plus être modifiée.';
			Flight::redirect('/reservations/' . $reservation['id']);
			return null;
		}
		return $reservation;
	}

	public function affichermodification($id) {
		$reservation=$this->reservationamodifier($id);
		if (!$reservation) {
			return;
		}

		$reservationmodel=new ReservationModel($this->app->db());
		$chambremodel=new ChambreModel($this->app->db());
		$reservees=$reservationmodel->getchambresreservees((int) $reservation['id']);
		$reservables=array_column($chambremodel->getchambresreservables(), 'id');

		$erreurs=[];
		$horsservice=[];
		foreach ($reservees as $c) {
			if (!in_array($c['id_chambre'], $reservables)) {
				$horsservice[]=$c['nom'];
			}
		}
		if (!empty($horsservice)) {
			$erreurs['chambres']='Plus proposée(s) à la réservation (maintenance ou fermeture) : ' . implode(', ', $horsservice) . '. Choisissez une autre chambre.';
		}

		$this->afficherformulaire($erreurs, [
			'client' => (string) $reservation['id_client'],
			'arrivee' => $reservation['date_arrivee'],
			'depart' => $reservation['date_depart'],
			'personnes' => (string) $reservation['nbr_personne'],
			'canal' => $reservation['canal'],
			'acompte' => (int) $reservation['acompte'] > 0 ? (string) $reservation['acompte'] : '',
			'notes' => $reservation['notes'],
			'chambres' => array_map('strval', array_column($reservees, 'id_chambre'))
		], null, $reservation);
	}

	public function modifier($id) {
		$reservation=$this->reservationamodifier($id);
		if (!$reservation) {
			return;
		}

		$valeurs=$this->lireformulaire();
		if (!$this->jetonvalide(Flight::request()->data->jeton)) {
			$this->afficherformulaire(['jeton' => 'Le formulaire a expiré. Vérifiez vos saisies puis enregistrez à nouveau.'], $valeurs, null, $reservation);
			return;
		}

		[$erreurs, $chambres, $total, $acompte]=$this->valider($valeurs, $reservation);
		if (!empty($erreurs)) {
			$this->afficherformulaire($erreurs, $valeurs, null, $reservation);
			return;
		}

		$valeurs['acompte']=(string) $acompte;
		$statut=$reservation['statut'] === 'confirmee' || $acompte >= $total * self::TAUX_ACOMPTE ? 'confirmee' : 'en_attente';
		$champs=$this->changements($reservation, $valeurs, $chambres, $statut);

		if (empty($champs)) {
			$_SESSION['succes']='Aucune modification : la réservation ' . $reservation['reference'] . ' est restée identique.';
			Flight::redirect('/reservations/' . $reservation['id']);
			return;
		}

		$reservationmodel=new ReservationModel($this->app->db());
		$reservationmodel->modifier(
			(int) $reservation['id'],
			(int) $valeurs['client'],
			$valeurs['arrivee'],
			$valeurs['depart'],
			(int) $valeurs['personnes'],
			$statut,
			$valeurs['canal'],
			$acompte,
			$valeurs['notes'],
			$chambres
		);

		$journal=new JournalModel($this->app->db());
		$journal->ajouter($_SESSION['utilisateur']['id'], 'modification', 'reservation', (int) $reservation['id'], $reservation['reference'], implode(' ; ', $champs));

		$_SESSION['succes']='La réservation ' . $reservation['reference'] . ' a été modifiée.';
		Flight::redirect('/reservations/' . $reservation['id']);
	}

	public function changerstatut($id) {
		$reservationmodel=new ReservationModel($this->app->db());
		$reservation=$reservationmodel->getreservation((int) $id);
		if (!$reservation) {
			Flight::notFound();
			return;
		}

		$nouveau=(string) Flight::request()->data->statut;
		$ancien=$reservation['statut'];

		if ($nouveau === $ancien) {
			$_SESSION['succes']='La réservation ' . $reservation['reference'] . ' est déjà « ' . self::STATUTS[$ancien]['libelle'] . ' » : rien à changer.';
			Flight::redirect('/reservations/' . $reservation['id']);
			return;
		}

		if (!$this->jetonvalide(Flight::request()->data->jeton)) {
			$_SESSION['erreur']='La page a expiré. Recommencez l\'action.';
			Flight::redirect('/reservations/' . $reservation['id']);
			return;
		}

		$niveaurequis=self::TRANSITIONS[$ancien][$nouveau] ?? null;
		if ($niveaurequis === null) {
			$_SESSION['erreur']='Passage impossible de « ' . self::STATUTS[$ancien]['libelle'] . ' » à « ' . (self::STATUTS[$nouveau]['libelle'] ?? $nouveau) . ' ».';
			Flight::redirect('/reservations/' . $reservation['id']);
			return;
		}
		if ($this->niveau() < $niveaurequis) {
			$this->interdit();
			return;
		}
		if ($nouveau === 'en_cours' && $reservation['date_arrivee'] > date('Y-m-d')) {
			$_SESSION['erreur']='L\'arrivée ne peut pas être enregistrée avant le ' . date('d/m/Y', strtotime($reservation['date_arrivee'])) . '.';
			Flight::redirect('/reservations/' . $reservation['id']);
			return;
		}

		if (!$reservationmodel->changerstatut((int) $reservation['id'], $ancien, $nouveau)) {
			$_SESSION['erreur']='Le statut a été changé entre-temps par quelqu\'un d\'autre. Vérifiez la réservation.';
			Flight::redirect('/reservations/' . $reservation['id']);
			return;
		}

		$journal=new JournalModel($this->app->db());
		$journal->ajouter($_SESSION['utilisateur']['id'], 'modification', 'reservation', (int) $reservation['id'], $reservation['reference'], 'Statut : ' . self::STATUTS[$ancien]['libelle'] . ' → ' . self::STATUTS[$nouveau]['libelle']);

		$messages=[
			'confirmee' => 'La réservation ' . $reservation['reference'] . ' est confirmée.',
			'en_cours' => 'Arrivée enregistrée pour ' . $reservation['reference'] . '.',
			'terminee' => 'Départ enregistré pour ' . $reservation['reference'] . '.',
			'annulee' => 'La réservation ' . $reservation['reference'] . ' a été annulée.'
		];
		$_SESSION['succes']=$messages[$nouveau];
		Flight::redirect('/reservations/' . $reservation['id']);
	}

	public function supprimer($id) {
		$reservationmodel=new ReservationModel($this->app->db());
		$reservation=$reservationmodel->getreservation((int) $id);
		if (!$reservation) {
			Flight::notFound();
			return;
		}

		if (!$this->jetonvalide(Flight::request()->data->jeton)) {
			$_SESSION['erreur']='La page a expiré. Recommencez la suppression.';
			Flight::redirect('/reservations/' . $reservation['id']);
			return;
		}

		if (!$reservationmodel->supprimer((int) $reservation['id'], $_SESSION['utilisateur']['id'])) {
			$_SESSION['erreur']='Seule une réservation annulée peut être supprimée. Annulez d\'abord ' . $reservation['reference'] . '.';
			Flight::redirect('/reservations/' . $reservation['id']);
			return;
		}

		$journal=new JournalModel($this->app->db());
		$journal->ajouter($_SESSION['utilisateur']['id'], 'suppression', 'reservation', (int) $reservation['id'], $reservation['reference'], 'Déplacée dans la corbeille');

		$_SESSION['succes']='La réservation ' . $reservation['reference'] . ' a été déplacée dans la corbeille.';
		Flight::redirect(Navigation::liste('reservations'));
	}
}
