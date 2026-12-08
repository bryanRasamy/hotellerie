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

	public function afficherchambredetail($id) {
		if (!ctype_digit((string) $id) || (int) $id < 1) {
			Flight::halt(404, 'Cette chambre n’existe pas.');
			return;
		}

		$chambre=new ChambreModel($this->app->db());
		$detail=$chambre->getchambreparid((int) $id);
		if (!$detail) {
			Flight::halt(404, 'Cette chambre n’existe pas.');
			return;
		}

		$aujourdHui=new \DateTimeImmutable('today');
		$premierJourDuMois=$aujourdHui->modify('first day of this month');
		$moisDemande=$_GET['mois'] ?? $premierJourDuMois->format('Y-m');
		if (!is_string($moisDemande) || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $moisDemande)) {
			$moisDemande=$premierJourDuMois->format('Y-m');
		}
		$premierJour=\DateTimeImmutable::createFromFormat('!Y-m-d', $moisDemande . '-01');
		if (!$premierJour || $premierJour->format('Y-m') !== $moisDemande) {
			$premierJour=$premierJourDuMois;
			$moisDemande=$premierJour->format('Y-m');
		}

		$premierJourSuivant=$premierJour->modify('first day of next month');
		$reservations=$chambre->getreservationschambre(
			$detail['id'],
			$premierJour->format('Y-m-d'),
			$premierJourSuivant->format('Y-m-d')
		);
		$nuitsReservees=[];
		$occupeeJusqua=null;
		foreach ($reservations as $reservation) {
			if ($reservation['date_arrivee'] <= $aujourdHui->format('Y-m-d')
				&& $reservation['date_depart'] > $aujourdHui->format('Y-m-d')) {
				$occupeeJusqua=$reservation['date_depart'];
			}
			$dateCourante=max($reservation['date_arrivee'], $premierJour->format('Y-m-d'));
			$dateDepart=min($reservation['date_depart'], $premierJourSuivant->format('Y-m-d'));
			while ($dateCourante < $dateDepart) {
				$nuitsReservees[$dateCourante]=true;
				$dateCourante=(new \DateTimeImmutable($dateCourante))->modify('+1 day')->format('Y-m-d');
			}
		}

		$nombreJours=(int) $premierJour->format('t');
		$decalageCalendrier=(int) $premierJour->format('N') - 1;
		$nombreCases=(int) (ceil(($decalageCalendrier + $nombreJours) / 7) * 7);
		$premiereCase=$premierJour->modify('-' . $decalageCalendrier . ' days');
		$joursCalendrier=[];
		for ($i=0; $i<$nombreCases; $i++) {
			$date=$premiereCase->modify('+' . $i . ' days');
			$dateFormatee=$date->format('Y-m-d');
			$joursCalendrier[]=[
				'date' => $date,
				'dans_mois' => $date->format('Y-m') === $premierJour->format('Y-m'),
				'aujourd_hui' => $dateFormatee === $aujourdHui->format('Y-m-d'),
				'reserve' => isset($nuitsReservees[$dateFormatee])
			];
		}

		$prochainesReservations=array_values(array_filter($reservations, function($reservation) use ($aujourdHui) {
			return $reservation['date_depart'] > $aujourdHui->format('Y-m-d');
		}));
		$moisFrancais=[
			1 => 'janvier', 2 => 'février', 3 => 'mars', 4 => 'avril',
			5 => 'mai', 6 => 'juin', 7 => 'juillet', 8 => 'août',
			9 => 'septembre', 10 => 'octobre', 11 => 'novembre', 12 => 'décembre'
		];

		Flight::render('chambre-detail',[
			'chambre' => $detail,
			'reservations' => array_slice($prochainesReservations, 0, 4),
			'joursCalendrier' => $joursCalendrier,
			'mois' => $moisDemande,
			'moisPrecedent' => $premierJour->modify('first day of previous month')->format('Y-m'),
			'moisSuivant' => $premierJourSuivant->format('Y-m'),
			'libelleMois' => ucfirst($moisFrancais[(int) $premierJour->format('n')]) . ' ' . $premierJour->format('Y'),
			'tauxOccupation' => (int) round(count($nuitsReservees) / $nombreJours * 100),
			'maintenance' => (bool) $detail['maintenance'] || !(bool) $detail['ouverte'],
			'occupeeJusqua' => $occupeeJusqua,
			'aujourdHui' => $aujourdHui->format('Y-m-d')
		]);
	}
}
