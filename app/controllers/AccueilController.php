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

		Flight::render('accueil',['chambres' => $chambres, 'total' => $total]);
	}

	public function afficherchambres() {
		$chambre=new ChambreModel($this->app->db());
		$chambres=$chambre->gettoutesleschambres();
		$statistiques=[
			'ouvertes' => 0,
			'fermees' => 0,
			'maintenance' => 0,
			'prix_moyen' => 0
		];
		$types=[];

		foreach ($chambres as $ch) {
			if ($ch['maintenance']) {
				$statistiques['maintenance']++;
			} elseif ($ch['ouverte']) {
				$statistiques['ouvertes']++;
			} else {
				$statistiques['fermees']++;
			}
			$types[$ch['type']]=$ch['type'];
		}

		if (!empty($chambres)) {
			$statistiques['prix_moyen']=(int) round(array_sum(array_column($chambres, 'prix')) / count($chambres));
		}

		Flight::render('chambres',[
			'chambres' => $chambres,
			'statistiques' => $statistiques,
			'types' => array_values($types)
		]);
	}
}
