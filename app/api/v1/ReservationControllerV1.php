<?php

namespace app\api\v1;

use app\models\ReservationModel;
use Flight;
use flight\Engine;

class ReservationControllerV1 {

	private const SANS_FILTRE = ['statut' => '', 'q' => '', 'mois' => '', 'type' => ''];
	private const SANS_LIMITE = -1;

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

		Flight::json(array_map([$this,'champs'], $reservations));
	}

	public function lire($id) {
		$reservationmodel=new ReservationModel($this->app->db());
		$reservation=$reservationmodel->getreservation((int) $id);
		if (!$reservation) {
			Flight::json(['erreur' => 'Réservation introuvable'], 404);
			return;
		}

		Flight::json($this->champs($reservation));
	}
}
