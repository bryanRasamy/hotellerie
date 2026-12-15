<?php

namespace app\api\v2;

class ReservationPresenterV2 {

	public static function presenter($reservation) {
		return [
			'id' => (int) $reservation['id'],
			'reference' => $reservation['reference'],
			'client' => trim($reservation['client_prenom'] . ' ' . $reservation['client_nom']),
			'montant' => ['valeur' => (int) $reservation['montant'], 'devise' => 'MGA'],
			'statut' => $reservation['statut'],
			'date_creation' => $reservation['date_reservation'],
			'date_arrivee' => $reservation['date_arrivee'],
			'date_depart' => $reservation['date_depart']
		];
	}
}
