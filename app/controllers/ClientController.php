<?php

namespace app\controllers;

use app\models\ClientModel;
use app\models\JournalModel;
use app\models\ReservationModel;
use app\middlewares\RoleMiddleware;
use app\utils\JetonFormulaire;
use app\utils\Navigation;

use Flight;
use flight\Engine;

class ClientController {

	protected Engine $app;

	const CIVILITES = ['M.', 'Mme'];
	const PIECES = ['CIN' => 'CIN', 'Passeport' => 'Passeport', 'Permis' => 'Permis de conduire'];
	const PAYS = ['Madagascar', 'France', 'Maurice', 'La Réunion', 'Comores', 'Seychelles', 'Autre'];
	const AGE_MIN = 18;
	const AGE_MAX = 120;
	const FIDELITES = ['reguliers' => 'Clients réguliers (3 séjours et +)', 'nouveaux' => 'Nouveaux clients (30 jours)', 'sans' => 'Sans réservation'];
	const TRIS = ['client', 'pays', 'sejours', 'dernier', 'total'];
	const PAR_PAGE = [10, 25, 50];
	const SEJOURS_REGULIER = 3;

	public function __construct($app) {
		$this->app = $app;
	}

	private function lireflash($cle = 'succes') {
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

	private function masquerpiece($numero) {
		$longueur=mb_strlen($numero);
		if ($longueur <= 8) {
			return $numero;
		}
		$milieu=preg_replace('/[0-9A-Z]/', '•', mb_substr($numero, 5, $longueur - 8));
		return mb_substr($numero, 0, 5) . $milieu . mb_substr($numero, -3);
	}

	private function datenaissancemax() {
		return date('Y-m-d', strtotime('-' . self::AGE_MIN . ' years'));
	}

	private function afficherformulaire($erreurs, $valeurs, $jetonformulaire = null) {
		Flight::render('client-form',[
			'jetonformulaire' => $jetonformulaire ?? JetonFormulaire::creer(),
			'civilites' => self::CIVILITES,
			'pieces' => self::PIECES,
			'pays' => self::PAYS,
			'naissancemax' => $this->datenaissancemax(),
			'erreurs' => $erreurs,
			'valeurs' => $valeurs
		]);
	}

	public function lister() {
		$requete=Flight::request()->query;
		$clientmodel=new ClientModel($this->app->db());
		$listepays=$clientmodel->getpays();

		$pays=(string) $requete->pays;
		$fidelite=(string) $requete->fidelite;
		$tri=(string) $requete->tri;
		$sens=(string) $requete->sens;
		$par=(int) $requete->par;

		$filtres=[
			'q' => mb_substr(trim((string) $requete->q), 0, 100),
			'pays' => in_array($pays, $listepays, true) ? $pays : '',
			'fidelite' => array_key_exists($fidelite, self::FIDELITES) ? $fidelite : ''
		];
		$tri=in_array($tri, self::TRIS, true) ? $tri : 'client';
		$sens=$sens === 'desc' ? 'desc' : 'asc';
		$par=in_array($par, self::PAR_PAGE, true) ? $par : self::PAR_PAGE[0];

		$total=$clientmodel->compter($filtres);
		$pages=max(1, (int) ceil($total / $par));
		$page=filter_var((string) $requete->page, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
		$page=min($page, $pages);

		$parametres=array_filter($filtres + [
			'tri' => $tri === 'client' ? '' : $tri,
			'sens' => $sens === 'asc' ? '' : $sens,
			'par' => $par === self::PAR_PAGE[0] ? '' : (string) $par,
			'page' => $page === 1 ? '' : (string) $page
		], function ($valeur) { return $valeur !== ''; });
		Navigation::memoriser('clients', $parametres);

		Flight::render('clients',[
			'clients' => $clientmodel->lister($filtres, $tri, $sens, $par, ($page - 1) * $par),
			'resume' => $clientmodel->compterclients(),
			'total' => $total,
			'page' => $page,
			'pages' => $pages,
			'par' => $par,
			'parpage' => self::PAR_PAGE,
			'filtres' => $filtres,
			'tri' => $tri,
			'sens' => $sens,
			'parametres' => $parametres,
			'listepays' => $listepays,
			'fidelites' => self::FIDELITES,
			'succes' => $this->lireflash()
		]);
	}

	public function detail($id) {
		$clientmodel=new ClientModel($this->app->db());
		$client=$clientmodel->getclient((int) $id);
		if (!$client) {
			Flight::notFound();
			return;
		}

		$reservationmodel=new ReservationModel($this->app->db());
		$journal=new JournalModel($this->app->db());
		$admin=($_SESSION['utilisateur']['niveau'] ?? 0) >= 3;

		Flight::render('client-detail',[
			'client' => $client,
			'piece' => $client['numero_piece'] === '' ? '' : ($admin ? $client['numero_piece'] : $this->masquerpiece($client['numero_piece'])),
			'piecemasquee' => !$admin && mb_strlen($client['numero_piece']) > 8,
			'libellepiece' => self::PIECES[$client['type_piece']] ?? '',
			'regulier' => (int) $client['nbr_sejours'] >= self::SEJOURS_REGULIER,
			'reservations' => $reservationmodel->getreservationsclient((int) $client['id']),
			'historique' => $journal->gethistorique('client', (int) $client['id']),
			'statuts' => ReservationController::STATUTS,
			'reservationsactives' => $clientmodel->compterreservationsactives((int) $client['id']),
			'gestionnaire' => $this->gestionnaire(),
			'jeton' => $this->gestionnaire() ? $this->jetoncsrf() : '',
			'succes' => $this->lireflash(),
			'erreur' => $this->lireflash('erreur')
		]);
	}

	public function supprimer($id) {
		$clientmodel=new ClientModel($this->app->db());
		$client=$clientmodel->getclient((int) $id);
		if (!$client) {
			Flight::notFound();
			return;
		}

		$nomclient=trim($client['prenom'] . ' ' . $client['nom']);
		if (!$this->jetonvalide(Flight::request()->data->jeton)) {
			$_SESSION['erreur']='La demande a expiré. Réessayez la suppression.';
			Flight::redirect('/clients/' . $client['id']);
			return;
		}

		if (!$clientmodel->supprimer((int) $client['id'], $_SESSION['utilisateur']['id'])) {
			$actives=$clientmodel->compterreservationsactives((int) $client['id']);
			$_SESSION['erreur']=$nomclient . ' ne peut pas être supprimé : ' . $actives . ' réservation' . ($actives > 1 ? 's' : '') . ' en attente, confirmée' . ($actives > 1 ? 's' : '') . ' ou en cours. Terminez-les ou annulez-les d\'abord.';
			Flight::redirect('/clients/' . $client['id']);
			return;
		}

		$journal=new JournalModel($this->app->db());
		$journal->ajouter($_SESSION['utilisateur']['id'], 'suppression', 'client', (int) $client['id'], $nomclient, 'Déplacé dans la corbeille');

		$_SESSION['succes']=$nomclient . ' a été déplacé dans la corbeille. Ses réservations passées sont conservées.';
		Flight::redirect(Navigation::liste('clients'));
	}

	public function afficherajout() {
		$this->afficherformulaire([], [
			'civilite' => 'M.',
			'pays' => 'Madagascar',
			'retour' => Flight::request()->query->retour === 'reservation' ? 'reservation' : ''
		]);
	}

	public function ajouter() {
		$jetonformulaire=(string) Flight::request()->data->jeton_formulaire;
		$etatjeton=JetonFormulaire::etat($jetonformulaire);
		if ($etatjeton === 'utilise') {
			$_SESSION['succes']='Ce formulaire avait déjà été envoyé : rien n\'a été créé en double.';
			Flight::redirect(JetonFormulaire::destination($jetonformulaire));
			return;
		}
		$donnees=Flight::request()->data;
		$client=[
			'civilite' => (string) $donnees->civilite,
			'prenom' => trim((string) $donnees->prenom),
			'nom' => trim((string) $donnees->nom),
			'naissance' => trim((string) $donnees->naissance),
			'nationalite' => trim((string) $donnees->nationalite),
			'piece' => (string) $donnees->piece,
			'numero_piece' => strtoupper(preg_replace('/\s+/', ' ', trim((string) $donnees->numero_piece))),
			'email' => strtolower(trim((string) $donnees->email)),
			'telephone' => preg_replace('/\s+/', ' ', trim((string) $donnees->telephone)),
			'adresse' => trim((string) $donnees->adresse),
			'ville' => trim((string) $donnees->ville),
			'pays' => (string) $donnees->pays,
			'notes' => trim((string) $donnees->notes)
		];
		$retour=$donnees->retour === 'reservation' ? 'reservation' : '';

		if ($etatjeton === 'inconnu') {
			$this->afficherformulaire(['jeton' => 'Le formulaire a expiré. Vérifiez vos saisies puis enregistrez à nouveau.'], $client + ['retour' => $retour]);
			return;
		}

		$clientmodel=new ClientModel($this->app->db());

		$erreurs=[];
		if (!in_array($client['civilite'], self::CIVILITES, true)) {
			$erreurs['civilite']='Choisissez une civilité.';
		}
		if (mb_strlen($client['prenom']) > 80) {
			$erreurs['prenom']='Le prénom ne doit pas dépasser 80 caractères.';
		}
		if ($client['nom'] === '') {
			$erreurs['nom']='Le nom est obligatoire.';
		} elseif (mb_strlen($client['nom']) > 80) {
			$erreurs['nom']='Le nom ne doit pas dépasser 80 caractères.';
		}
		if ($client['naissance'] !== '') {
			$date=\DateTime::createFromFormat('!Y-m-d', $client['naissance']);
			if (!$date || $date->format('Y-m-d') !== $client['naissance']) {
				$erreurs['naissance']='Saisissez une date de naissance valide.';
			} elseif ($client['naissance'] > $this->datenaissancemax()) {
				$erreurs['naissance']='Le client doit être majeur.';
			} elseif ($client['naissance'] < date('Y-m-d', strtotime('-' . self::AGE_MAX . ' years'))) {
				$erreurs['naissance']='Vérifiez l\'année de naissance.';
			}
		}
		if (mb_strlen($client['nationalite']) > 50) {
			$erreurs['nationalite']='La nationalité ne doit pas dépasser 50 caractères.';
		}
		if ($client['piece'] !== '' && !array_key_exists($client['piece'], self::PIECES)) {
			$erreurs['piece']='Choisissez un type de pièce dans la liste.';
		} elseif ($client['piece'] === '' && $client['numero_piece'] !== '') {
			$erreurs['piece']='Choisissez le type de la pièce d\'identité.';
		}
		if ($client['numero_piece'] !== '' && !preg_match('/^[0-9A-Z ]{6,20}$/', $client['numero_piece'])) {
			$erreurs['numero_piece']='De 6 à 20 chiffres ou lettres majuscules.';
		} elseif ($client['piece'] !== '' && $client['numero_piece'] === '') {
			$erreurs['numero_piece']='Saisissez le numéro de la pièce.';
		}
		if (!filter_var($client['email'], FILTER_VALIDATE_EMAIL)) {
			$erreurs['email']='Saisissez une adresse valide, par exemple nom@exemple.mg.';
		} elseif ($clientmodel->emailexiste($client['email'])) {
			$erreurs['email']='Un client utilise déjà cette adresse e-mail.';
		}
		if (!preg_match('/^\+?[0-9 ]{8,20}$/', $client['telephone'])) {
			$erreurs['telephone']='Format attendu : +261 34 12 345 67.';
		}
		if (mb_strlen($client['adresse']) > 150) {
			$erreurs['adresse']='L\'adresse ne doit pas dépasser 150 caractères.';
		}
		if (mb_strlen($client['ville']) > 80) {
			$erreurs['ville']='La ville ne doit pas dépasser 80 caractères.';
		}
		if (!in_array($client['pays'], self::PAYS, true)) {
			$erreurs['pays']='Choisissez un pays.';
		}
		if (mb_strlen($client['notes']) > 500) {
			$erreurs['notes']='Les notes ne doivent pas dépasser 500 caractères.';
		}

		if (!empty($erreurs)) {
			$this->afficherformulaire($erreurs, $client + ['retour' => $retour], $jetonformulaire);
			return;
		}

		$utilisateur=$_SESSION['utilisateur'];
		$id=$clientmodel->inserer($client, $utilisateur['id']);
		$nomcomplet=trim($client['prenom'] . ' ' . $client['nom']);

		$journal=new JournalModel($this->app->db());
		$journal->ajouter($utilisateur['id'], 'creation', 'client', $id, $nomcomplet);

		JetonFormulaire::utiliser($jetonformulaire, $retour === 'reservation' ? '/reservations/ajouter?client=' . $id : '/clients/' . $id);
		$_SESSION['succes']='Le client ' . $nomcomplet . ' a été ajouté.';
		if ($retour === 'reservation') {
			Flight::redirect('/reservations/ajouter?client=' . $id);
			return;
		}
		Flight::redirect('/clients/' . $id);
	}
}
