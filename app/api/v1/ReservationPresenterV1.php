<?php

namespace app\api\v1;

class ReservationPresenterV1 {

	public static function presenter($reservation) {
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
}
