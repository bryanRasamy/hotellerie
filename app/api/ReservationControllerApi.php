<?php

namespace app\api;

use app\models\JournalModel;
use app\models\ReservationModel;
use Flight;
use flight\Engine;

abstract class ReservationControllerApi {

	protected const VERSION = '';
	private const ID_UTILISATEUR_API = 3;

	protected Engine $app;

	public function __construct($app) {
		$this->app = $app;
	}

	abstract public function lister();

	abstract protected function repondre($reservation, $code = 200);

	abstract protected function erreur($type, $message, $code);

	abstract protected function erreurvalidation($erreurs);

	public function lire($id) {
		$reservationmodel=new ReservationModel($this->app->db());
		$reservation=$reservationmodel->getreservation((int) $id);
		if (!$reservation) {
			$this->erreur('INTROUVABLE', 'Réservation introuvable', 404);
			return;
		}

		$this->repondre($reservation);
	}

	protected function lirecorps() {
		$donnees=json_decode(Flight::request()->getBody(), true);
		if (!is_array($donnees)) {
			$this->erreur('CORPS_INVALIDE', 'Corps JSON invalide', 400);
			return null;
		}
		return $donnees;
	}

	protected function lirevaleurs($donnees, $reservation = null) {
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

	protected function journaliser($action, $id, $reference) {
		(new JournalModel($this->app->db()))->ajouter(null, $action, 'reservation', $id, $reference, 'Par l\'API ' . static::VERSION);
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

		Flight::response()->header('Location', BASE_URL . '/api/' . static::VERSION . '/reservations/' . $resultat['id']);
		$this->repondre($reservationmodel->getreservation($resultat['id']), 201);
	}

	public function modifier($id) {
		$reservationmodel=new ReservationModel($this->app->db());
		$reservation=$reservationmodel->getreservation((int) $id);
		if (!$reservation) {
			$this->erreur('INTROUVABLE', 'Réservation introuvable', 404);
			return;
		}
		$donnees=$this->lirecorps();
		if ($donnees === null) {
			return;
		}
		if (!in_array($reservation['statut'], ReservationModel::MODIFIABLES, true)) {
			$this->erreur('CONFLIT', 'Seule une réservation en attente ou confirmée peut être modifiée', 409);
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

		$this->repondre($reservationmodel->getreservation((int) $reservation['id']));
	}

	public function supprimer($id) {
		$reservationmodel=new ReservationModel($this->app->db());
		$reservation=$reservationmodel->getreservation((int) $id);
		if (!$reservation) {
			$this->erreur('INTROUVABLE', 'Réservation introuvable', 404);
			return;
		}
		if (!$reservationmodel->supprimer((int) $reservation['id'], null)) {
			$this->erreur('CONFLIT', 'Seule une réservation annulée peut être supprimée', 409);
			return;
		}
		$this->journaliser('suppression', (int) $reservation['id'], $reservation['reference']);

		Reponse::vide();
	}
}
