<?php

namespace app\api\v1;

use app\api\Reponse;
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

	private function erreurvalidation($erreurs) {
		$champ=array_key_first($erreurs);
		Reponse::erreur($champ . ' : ' . $erreurs[$champ], 400);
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
		$reservationmodel=new ReservationModel($this->app->db());
		[$erreurs, $chambres, $total, $acompte]=$reservationmodel->valider($valeurs);
		if (!empty($erreurs)) {
			$this->erreurvalidation($erreurs);
			return;
		}

		$resultat=$reservationmodel->inserer(
			(int) $valeurs['id_client'],
			self::ID_UTILISATEUR_API,
			$valeurs['date_arrivee'],
			$valeurs['date_depart'],
			(int) $valeurs['nbr_personne'],
			$reservationmodel->statutselonacompte($acompte, $total),
			$valeurs['canal'],
			$acompte,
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
		if (!in_array($reservation['statut'], ReservationModel::MODIFIABLES, true)) {
			Reponse::erreur('Seule une réservation en attente ou confirmée peut être modifiée', 409);
			return;
		}
		$valeurs=$this->lirevaleurs($donnees, $reservation);
		[$erreurs, $chambres, $total, $acompte]=$reservationmodel->valider($valeurs, $reservation);
		if (!empty($erreurs)) {
			$this->erreurvalidation($erreurs);
			return;
		}

		$reservationmodel->modifier(
			(int) $reservation['id'],
			(int) $valeurs['id_client'],
			$valeurs['date_arrivee'],
			$valeurs['date_depart'],
			(int) $valeurs['nbr_personne'],
			$reservationmodel->statutselonacompte($acompte, $total, $reservation),
			$valeurs['canal'],
			$acompte,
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
