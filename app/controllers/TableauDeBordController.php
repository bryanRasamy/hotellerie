<?php

namespace app\controllers;

use app\models\ReservationModel;

use Flight;
use flight\Engine;

class TableauDeBordController {

	protected Engine $app;

	public function __construct($app) {
		$this->app = $app;
	}

	public function afficher() {
		$reservation=new ReservationModel($this->app->db());

		Flight::render('tableau-de-bord',[
			'reservations' => $reservation->getreservationsdujour(),
			'statuts' => ReservationController::STATUTS,
			'aujourdhui' => date('d/m/Y')
		]);
	}
}
