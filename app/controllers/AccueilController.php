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
		$parPage=12;
		$chambre=new ChambreModel($this->app->db());
		$total=$chambre->comptertoutesleschambres();
		$pageDemandee=$_GET['page'] ?? 1;
		$page=is_scalar($pageDemandee)
			? filter_var($pageDemandee, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
			: false;
		$page=$page ?: 1;
		$nombrePages=max(1, (int) ceil($total / $parPage));
		$page=min($page, $nombrePages);
		$decalage=($page - 1) * $parPage;
		$chambres=$chambre->gettoutesleschambres($parPage, $decalage);
		$types=[];

		foreach ($chambres as $ch) {
			$types[$ch['type']]=$ch['type'];
		}

		Flight::render('chambres',[
			'chambres' => $chambres,
			'types' => array_values($types),
			'total' => $total,
			'page' => $page,
			'nombrePages' => $nombrePages,
			'parPage' => $parPage,
			'decalage' => $decalage
		]);
	}
}
