<?php

namespace app\controllers;

use app\models\ChambreModel;
use app\models\ClientModel;
use app\models\CorbeilleModel;
use app\models\JournalModel;
use app\models\ReservationModel;
use app\middlewares\RoleMiddleware;
use app\utils\Navigation;

use Flight;
use flight\Engine;

class CorbeilleController {

	protected Engine $app;

	const ENTITES = [
		'client' => ['libelle' => 'Client', 'onglet' => 'Clients', 'icone' => 'bi-person'],
		'reservation' => ['libelle' => 'Réservation', 'onglet' => 'Réservations', 'icone' => 'bi-calendar2-check'],
		'chambre' => ['libelle' => 'Chambre', 'onglet' => 'Chambres', 'icone' => 'bi-door-closed']
	];

	public function __construct($app) {
		$this->app = $app;
	}

	private function lireflash($cle) {
		$message=$_SESSION[$cle] ?? null;
		unset($_SESSION[$cle]);
		return $message;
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

	private function retour($message, $cle = 'succes') {
		$_SESSION[$cle]=$message;
		Flight::redirect(Navigation::liste('corbeille'));
	}

	private function element($entite, $id) {
		switch ($entite) {
			case 'client':
				$client=(new ClientModel($this->app->db()))->getclientsupprime($id);
				return $client ? $client + ['libelle' => trim($client['prenom'] . ' ' . $client['nom'])] : null;
			case 'chambre':
				$chambre=(new ChambreModel($this->app->db()))->getchambresupprimee($id);
				return $chambre ? $chambre + ['libelle' => 'la chambre ' . $chambre['numero'] . ' « ' . $chambre['nom'] . ' »'] : null;
			case 'reservation':
				$reservation=(new ReservationModel($this->app->db()))->getreservationsupprimee($id);
				return $reservation ? $reservation + ['libelle' => 'la réservation ' . $reservation['reference']] : null;
		}
		return null;
	}

	private function journaliser($action, $entite, $id, $element, $detail) {
		$libelles=[
			'client' => $element['libelle'],
			'chambre' => ($element['numero'] ?? '') . ' ' . ($element['nom'] ?? ''),
			'reservation' => $element['reference'] ?? ''
		];
		$journal=new JournalModel($this->app->db());
		$journal->ajouter($_SESSION['utilisateur']['id'], $action, $entite, $id, $libelles[$entite], $detail);
	}

	public function lister() {
		$requete=Flight::request()->query;
		$entite=(string) $requete->type;
		$filtres=[
			'q' => mb_substr(trim((string) $requete->q), 0, 60),
			'entite' => array_key_exists($entite, self::ENTITES) ? $entite : ''
		];
		$sens=(string) $requete->sens === 'asc' ? 'asc' : 'desc';

		$corbeillemodel=new CorbeilleModel($this->app->db());
		$comptes=$corbeillemodel->compterparentite($filtres);
		$parametres=array_filter(['q' => $filtres['q'], 'type' => $filtres['entite']], function ($valeur) { return $valeur !== ''; });
		Navigation::memoriser('corbeille', $parametres + ['sens' => $sens === 'asc' ? 'asc' : '']);

		Flight::render('corbeille',[
			'utilisateur' => $_SESSION['utilisateur'],
			'elements' => $corbeillemodel->lister($filtres, $sens),
			'comptes' => $comptes,
			'total' => array_sum($comptes),
			'filtres' => $filtres,
			'sens' => $sens,
			'parametres' => $parametres,
			'entites' => self::ENTITES,
			'admin' => ($_SESSION['utilisateur']['niveau'] ?? 0) >= RoleMiddleware::ADMIN,
			'jeton' => $this->jetoncsrf(),
			'succes' => $this->lireflash('succes'),
			'erreur' => $this->lireflash('erreur')
		]);
	}

	public function restaurer($entite, $id) {
		$id=(int) $id;
		$element=$this->element($entite, $id);
		if (!$element) {
			Flight::notFound();
			return;
		}
		if (!$this->jetonvalide(Flight::request()->data->jeton)) {
			$this->retour('La page a expiré. Recommencez la restauration.', 'erreur');
			return;
		}

		$db=$this->app->db();
		switch ($entite) {
			case 'client':
				if (!(new ClientModel($db))->restaurer($id)) {
					$this->retour('Impossible de restaurer ' . $element['libelle'] . ' : un autre client utilise déjà l\'adresse ' . $element['email'] . '.', 'erreur');
					return;
				}
				$message=$element['libelle'] . ' est de nouveau dans la liste des clients.';
				break;
			case 'chambre':
				if ($element['type_supprime_le'] !== null) {
					$this->retour('Impossible de restaurer ' . $element['libelle'] . ' : son type « ' . $element['type'] . ' » est supprimé.', 'erreur');
					return;
				}
				if (!(new ChambreModel($db))->restaurer($id)) {
					$this->retour('Impossible de restaurer ' . $element['libelle'] . ' : une autre chambre porte déjà ce numéro ou ce nom. Modifiez-la d\'abord.', 'erreur');
					return;
				}
				$message=ucfirst($element['libelle']) . ' est de nouveau dans la liste des chambres.';
				break;
			default:
				if ($element['client_supprime_le'] !== null) {
					$this->retour('Impossible de restaurer ' . $element['libelle'] . ' : le client ' . trim($element['client_prenom'] . ' ' . $element['client_nom']) . ' est dans la corbeille. Restaurez d\'abord le client.', 'erreur');
					return;
				}
				if (!(new ReservationModel($db))->restaurer($id)) {
					$this->retour(ucfirst($element['libelle']) . ' n\'a pas pu être restaurée. Réessayez.', 'erreur');
					return;
				}
				$message=ucfirst($element['libelle']) . ' est de nouveau dans la liste des réservations.';
		}

		$this->journaliser('restauration', $entite, $id, $element, 'Restauré depuis la corbeille');
		$this->retour($message);
	}

	public function supprimerdefinitivement($entite, $id) {
		$id=(int) $id;
		$element=$this->element($entite, $id);
		if (!$element) {
			Flight::notFound();
			return;
		}
		if (!$this->jetonvalide(Flight::request()->data->jeton)) {
			$this->retour('La page a expiré. Recommencez la suppression.', 'erreur');
			return;
		}

		$db=$this->app->db();
		switch ($entite) {
			case 'client':
				if (!(new ClientModel($db))->supprimerdefinitivement($id)) {
					$this->retour(ucfirst($element['libelle']) . ' ne peut pas être effacé : des réservations le concernent encore. Elles sont gardées pour l\'historique et la comptabilité.', 'erreur');
					return;
				}
				break;
			case 'chambre':
				if (!(new ChambreModel($db))->supprimerdefinitivement($id)) {
					$this->retour(ucfirst($element['libelle']) . ' ne peut pas être effacée : elle figure dans des réservations, gardées pour l\'historique.', 'erreur');
					return;
				}
				ChambreController::supprimerphoto($element['image']);
				break;
			default:
				if (!(new ReservationModel($db))->supprimerdefinitivement($id)) {
					$this->retour(ucfirst($element['libelle']) . ' n\'a pas pu être effacée. Réessayez.', 'erreur');
					return;
				}
		}

		$this->journaliser('suppression_definitive', $entite, $id, $element, 'Effacé de la base par un administrateur');
		$this->retour(ucfirst($element['libelle']) . ' a été effacé' . ($entite === 'client' ? '' : 'e') . ' définitivement.');
	}
}
