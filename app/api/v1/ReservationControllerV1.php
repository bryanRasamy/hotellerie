<?php

namespace app\api\v1;

use app\api\Reponse;
use app\controllers\ReservationController;
use app\models\ChambreModel;
use app\models\ClientModel;
use app\models\JournalModel;
use app\models\ReservationModel;
use Flight;
use flight\Engine;

class ReservationControllerV1 {

	private const SANS_FILTRE = ['statut' => '', 'q' => '', 'mois' => '', 'type' => ''];
	private const SANS_LIMITE = -1;
	private const ID_UTILISATEUR_API = 3;

	protected Engine $app;

	public function __construct($app) {
		$this->app = $app;
	}

	private function champs($reservation) {
		return [
			'id' => (int) $reservation['id'],
			'reference' => $reservation['reference'],
			'client' => trim($reservation['client_prenom'] . ' ' . $reservation['client_nom']),
			'montant' => (int) $reservation['montant'],
			'statut' => $reservation['statut'],
			'date_reservation' => $reservation['date_reservation'],
			'date_arrivee' => $reservation['date_arrivee'],
			'date_depart' => $reservation['date_depart']
		];
	}

	public function lister() {
		$reservationmodel=new ReservationModel($this->app->db());
		$reservations=$reservationmodel->lister(self::SANS_FILTRE, 'sejour', 'desc', self::SANS_LIMITE, 0);

		Reponse::ok(array_map([$this,'champs'], $reservations));
	}

	public function lire($id) {
		$reservationmodel=new ReservationModel($this->app->db());
		$reservation=$reservationmodel->getreservation((int) $id);
		if (!$reservation) {
			Reponse::erreur('Réservation introuvable', 404);
			return;
		}

		Reponse::ok($this->champs($reservation));
	}

	private function lirecorps() {
		$donnees=json_decode(Flight::request()->getBody(), true);
		if (!is_array($donnees)) {
			Reponse::erreur('Corps JSON invalide', 400);
			return null;
		}
		return $donnees;
	}

	private function entier($valeur, $min) {
		return filter_var($valeur, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min]]) !== false;
	}

	private function datevalide($valeur) {
		$date=is_string($valeur) ? \DateTime::createFromFormat('!Y-m-d', $valeur) : false;
		return $date && $date->format('Y-m-d') === $valeur;
	}

	private function lirevaleurs($donnees, $reservation = null) {
		return [
			'id_client' => $donnees['id_client'] ?? null,
			'date_arrivee' => $donnees['date_arrivee'] ?? null,
			'date_depart' => $donnees['date_depart'] ?? null,
			'nbr_personne' => $donnees['nbr_personne'] ?? null,
			'chambres' => $donnees['chambres'] ?? null,
			'canal' => $donnees['canal'] ?? $reservation['canal'] ?? 'email',
			'acompte' => $donnees['acompte'] ?? $reservation['acompte'] ?? 0,
			'notes' => $donnees['notes'] ?? $reservation['notes'] ?? ''
		];
	}

	private function verifier($valeurs, $id_exclu = 0) {
		if (!$this->entier($valeurs['id_client'], 1) || !(new ClientModel($this->app->db()))->clientexiste((int) $valeurs['id_client'])) {
			return ['id_client : client existant attendu', []];
		}
		if (!$this->datevalide($valeurs['date_arrivee'])) {
			return ['date_arrivee : date AAAA-MM-JJ attendue', []];
		}
		if (!$this->datevalide($valeurs['date_depart']) || $valeurs['date_depart'] <= $valeurs['date_arrivee']) {
			return ['date_depart : date AAAA-MM-JJ après l\'arrivée attendue', []];
		}
		if (!$this->entier($valeurs['nbr_personne'], 1)) {
			return ['nbr_personne : entier positif attendu', []];
		}
		if (!is_string($valeurs['canal']) || !array_key_exists($valeurs['canal'], ReservationController::CANAUX)) {
			return ['canal : ' . implode(', ', array_keys(ReservationController::CANAUX)) . ' attendu', []];
		}
		if (!$this->entier($valeurs['acompte'], 0)) {
			return ['acompte : entier positif attendu', []];
		}
		if (!is_string($valeurs['notes'])) {
			return ['notes : texte attendu', []];
		}

		$ids=is_array($valeurs['chambres']) ? array_values($valeurs['chambres']) : [];
		foreach ($ids as $id) {
			if (!$this->entier($id, 1)) {
				return ['chambres : liste d\'identifiants attendue', []];
			}
		}
		$ids=array_values(array_unique(array_map('intval', $ids)));
		$chambres=(new ChambreModel($this->app->db()))->getchambresreservablesparids($ids);
		if (empty($ids) || count($chambres) !== count($ids)) {
			return ['chambres : au moins une chambre réservable attendue', []];
		}
		$reservationmodel=new ReservationModel($this->app->db());
		$indisponibles=$reservationmodel->getchambresindisponibles($ids, $valeurs['date_arrivee'], $valeurs['date_depart'], $id_exclu);
		if (!empty($indisponibles)) {
			return ['chambres : déjà réservée(s) sur ces dates (' . implode(', ', $indisponibles) . ')', []];
		}

		$prixconserves=$id_exclu ? $reservationmodel->getprixlignes($id_exclu) : [];
		foreach ($chambres as $i => $chambre) {
			$chambres[$i]['prix']=$prixconserves[$chambre['id']] ?? $chambre['prix'];
		}
		return [null, $chambres];
	}

	private function statut($valeurs, $chambres) {
		$nuits=(int) (new \DateTime($valeurs['date_arrivee']))->diff(new \DateTime($valeurs['date_depart']))->days;
		$total=array_sum(array_column($chambres, 'prix')) * $nuits;
		return (int) $valeurs['acompte'] >= $total * ReservationController::TAUX_ACOMPTE ? 'confirmee' : 'en_attente';
	}

	private function journaliser($action, $id, $reference) {
		(new JournalModel($this->app->db()))->ajouter(null, $action, 'reservation', $id, $reference, 'Par l\'API v1');
	}

	public function creer() {
		$donnees=$this->lirecorps();
		if ($donnees === null) {
			return;
		}
		$valeurs=$this->lirevaleurs($donnees);
		[$erreur, $chambres]=$this->verifier($valeurs);
		if ($erreur !== null) {
			Reponse::erreur($erreur, 400);
			return;
		}

		$reservationmodel=new ReservationModel($this->app->db());
		$resultat=$reservationmodel->inserer(
			(int) $valeurs['id_client'],
			self::ID_UTILISATEUR_API,
			$valeurs['date_arrivee'],
			$valeurs['date_depart'],
			(int) $valeurs['nbr_personne'],
			$this->statut($valeurs, $chambres),
			$valeurs['canal'],
			(int) $valeurs['acompte'],
			$valeurs['notes'],
			$chambres
		);
		$this->journaliser('creation', $resultat['id'], $resultat['reference']);

		Flight::response()->header('Location', BASE_URL . '/api/v1/reservations/' . $resultat['id']);
		Reponse::ok($this->champs($reservationmodel->getreservation($resultat['id'])), 201);
	}

	public function modifier($id) {
		$reservationmodel=new ReservationModel($this->app->db());
		$reservation=$reservationmodel->getreservation((int) $id);
		if (!$reservation) {
			Reponse::erreur('Réservation introuvable', 404);
			return;
		}
		$donnees=$this->lirecorps();
		if ($donnees === null) {
			return;
		}
		if (!in_array($reservation['statut'], ReservationController::MODIFIABLES, true)) {
			Reponse::erreur('Seule une réservation en attente ou confirmée peut être modifiée', 409);
			return;
		}
		$valeurs=$this->lirevaleurs($donnees, $reservation);
		[$erreur, $chambres]=$this->verifier($valeurs, (int) $reservation['id']);
		if ($erreur !== null) {
			Reponse::erreur($erreur, 400);
			return;
		}

		$reservationmodel->modifier(
			(int) $reservation['id'],
			(int) $valeurs['id_client'],
			$valeurs['date_arrivee'],
			$valeurs['date_depart'],
			(int) $valeurs['nbr_personne'],
			$reservation['statut'] === 'confirmee' ? 'confirmee' : $this->statut($valeurs, $chambres),
			$valeurs['canal'],
			(int) $valeurs['acompte'],
			$valeurs['notes'],
			$chambres
		);
		$this->journaliser('modification', (int) $reservation['id'], $reservation['reference']);

		Reponse::ok($this->champs($reservationmodel->getreservation((int) $reservation['id'])));
	}

	public function supprimer($id) {
		$reservationmodel=new ReservationModel($this->app->db());
		$reservation=$reservationmodel->getreservation((int) $id);
		if (!$reservation) {
			Reponse::erreur('Réservation introuvable', 404);
			return;
		}
		if (!$reservationmodel->supprimer((int) $reservation['id'], null)) {
			Reponse::erreur('Seule une réservation annulée peut être supprimée', 409);
			return;
		}
		$this->journaliser('suppression', (int) $reservation['id'], $reservation['reference']);

		Reponse::vide();
	}
}
