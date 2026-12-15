<?php

namespace app\api\v2;

use app\api\Reponse;
use app\api\ReservationControllerApi;
use app\models\ReservationModel;
use Flight;

class ReservationControllerV2 extends ReservationControllerApi {

	protected const VERSION = 'v2';
	private const LIMITE_DEFAUT = 10;
	private const LIMITE_MAX = 100;
	private const PAGE_MAX = 1000000;

	public function lister() {
		$requete=Flight::request()->query;
		$page=min(self::PAGE_MAX, max(1, (int) ($requete['page'] ?? 1)));
		$limite=min(self::LIMITE_MAX, max(1, (int) ($requete['limite'] ?? self::LIMITE_DEFAUT)));
		$statut=$requete['statut'] ?? '';

		if ($statut !== '' && !in_array($statut, ReservationModel::STATUTS, true)) {
			$this->erreurvalidation(['statut' => 'Valeurs possibles : ' . implode(', ', ReservationModel::STATUTS) . '.']);
			return;
		}

		$filtres=['statut' => $statut, 'q' => '', 'mois' => '', 'type' => ''];
		$reservationmodel=new ReservationModel($this->app->db());
		$reservations=$reservationmodel->lister($filtres, 'sejour', 'desc', $limite, ($page - 1) * $limite);

		Reponse::ok([
			'data' => array_map([ReservationPresenterV2::class,'presenter'], $reservations),
			'meta' => ['page' => $page, 'limite' => $limite, 'total' => $reservationmodel->compter($filtres)]
		]);
	}

	protected function repondre($reservation, $code = 200) {
		Reponse::ok(['data' => ReservationPresenterV2::presenter($reservation)], $code);
	}

	protected function erreur($type, $message, $code) {
		Reponse::erreurdetaillee($type, $message, $code);
	}

	protected function erreurvalidation($erreurs) {
		Reponse::erreurdetaillee('VALIDATION', 'Données invalides', 400, $erreurs);
	}
}
