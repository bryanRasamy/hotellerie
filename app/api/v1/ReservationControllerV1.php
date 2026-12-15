<?php

namespace app\api\v1;

use app\api\Reponse;
use app\api\ReservationControllerApi;
use app\models\ReservationModel;

class ReservationControllerV1 extends ReservationControllerApi {

	protected const VERSION = 'v1';
	private const SANS_FILTRE = ['statut' => '', 'q' => '', 'mois' => '', 'type' => ''];
	private const SANS_LIMITE = -1;

	public function lister() {
		$reservationmodel=new ReservationModel($this->app->db());
		$reservations=$reservationmodel->lister(self::SANS_FILTRE, 'sejour', 'desc', self::SANS_LIMITE, 0);

		Reponse::ok(array_map([ReservationPresenterV1::class,'presenter'], $reservations));
	}

	protected function repondre($reservation, $code = 200) {
		Reponse::ok(ReservationPresenterV1::presenter($reservation), $code);
	}

	protected function erreur($type, $message, $code) {
		Reponse::erreur($message, $code);
	}

	protected function erreurvalidation($erreurs) {
		$champ=array_key_first($erreurs);
		Reponse::erreur($champ . ' : ' . $erreurs[$champ], 400);
	}
}
