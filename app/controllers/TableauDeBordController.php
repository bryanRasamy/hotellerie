<?php

namespace app\controllers;

use app\models\ReservationModel;

use Flight;
use flight\Engine;

class TableauDeBordController {

	protected Engine $app;

	const TAUX_CHARGES = 35;

	public function __construct($app) {
		$this->app = $app;
	}

	public function afficher() {
		$mois=$this->liremois(Flight::request()->query->mois);
		Flight::render('tableau-de-bord',$this->donnees($mois));
	}

	private function liremois($valeur) {
		return is_string($valeur) && preg_match('/^[0-9]{4}-(0[1-9]|1[0-2])$/', $valeur) ? $valeur : date('Y-m');
	}

	private function donnees($mois) {
		$reservation=new ReservationModel($this->app->db());
		$filtresattente=['statut' => 'en_attente', 'q' => '', 'mois' => '', 'type' => ''];
		$filtresarriveesperiode=['statut' => '', 'q' => '', 'mois' => $mois, 'type' => ''];
		$totalattente=$reservation->compter($filtresattente);
		$chiffres=$reservation->getchiffresdumois($mois);
		$chiffresparjour=[];
		foreach ($reservation->getchiffresparjourdumois($mois) as $ligne) {
			$chiffresparjour[$ligne['jour']]=$ligne;
		}
		$nombredejours=(int) (new \DateTimeImmutable($mois . '-01'))->format('t');
		$joursgraphique=[];
		$cagraphique=[];
		$acomptesgraphique=[];
		for ($jour=1; $jour <= $nombredejours; $jour++) {
			$date=$mois . '-' . str_pad((string) $jour, 2, '0', STR_PAD_LEFT);
			$joursgraphique[]=str_pad((string) $jour, 2, '0', STR_PAD_LEFT);
			$cagraphique[]=(int) ($chiffresparjour[$date]['chiffre_affaires'] ?? 0);
			$acomptesgraphique[]=(int) ($chiffresparjour[$date]['acomptes'] ?? 0);
		}
		$chiffreaffaires=(int) $chiffres['chiffre_affaires'];

		return [
			'reservations' => $reservation->getreservationsdumois($mois),
			'reservationsattente' => $reservation->lister($filtresattente, 'sejour', 'asc', 5, 0),
			'totalattente' => $totalattente,
			'totalarriveesperiode' => $reservation->compter($filtresarriveesperiode),
			'sejours' => (int) $chiffres['sejours'],
			'periode' => $mois,
			'joursgraphique' => $joursgraphique,
			'cagraphique' => $cagraphique,
			'acomptesgraphique' => $acomptesgraphique,
			'chiffreaffaires' => $chiffreaffaires,
			'acomptes' => (int) $chiffres['acomptes'],
			'tauxcharges' => self::TAUX_CHARGES,
			'benefice' => intdiv($chiffreaffaires * (100 - self::TAUX_CHARGES), 100),
			'statuts' => ReservationController::STATUTS
		];
	}
}
