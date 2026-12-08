<?php

namespace app\controllers;

use app\models\ChambreModel;

use Flight;
use flight\Engine;

class AccueilController {

	protected Engine $app;

	public function __construct($app) {
		$this->app = $app;
	}

	public function accueil() {
		$chambre=new ChambreModel($this->app->db());
		$chambres=$chambre->getchambresvitrine();
		$total=$chambre->compterchambresouvertes();

		Flight::render('accueil',[
			'chambres' => $chambres,
			'total' => $total,
			'arrivee' => date('Y-m-d'),
			'depart' => date('Y-m-d', strtotime('+1 day'))
		]);
	}
}
