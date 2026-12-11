<?php

namespace app\controllers;

use app\models\ChargeModel;
use app\models\JournalModel;
use app\models\ReservationModel;

use Flight;
use flight\Engine;

class TableauDeBordController {

	protected Engine $app;

	public function __construct($app) {
		$this->app = $app;
	}

	public function afficher() {
		$mois=$this->liremois(Flight::request()->query->mois);
		Flight::render('tableau-de-bord',$this->donnees(
			[],
			[],
			$this->lireflash('succes'),
			$this->lireflash('erreur'),
			$mois
		));
	}

	public function ajoutercharge() {
		$donnees=Flight::request()->data;
		$mois=$this->liremois($donnees->mois);
		if (!$this->jetonvalide(Flight::request()->data->jeton)) {
			$_SESSION['erreur']='La demande a expiré. Réessayez.';
			Flight::redirect($this->urltableaudebord($mois));
			return;
		}

		$libelle=trim((string) $donnees->libelle);
		$montant=filter_var((string) $donnees->montant, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000000]]);
		$erreurs=[];

		if ($libelle === '') {
			$erreurs['libelle']='La description de la charge est obligatoire.';
		} elseif (mb_strlen($libelle) > 120) {
			$erreurs['libelle']='La description ne doit pas dépasser 120 caractères.';
		}
		if ($montant === false) {
			$erreurs['montant']='Saisissez un montant entier supérieur à zéro.';
		}

		if (!empty($erreurs)) {
			$this->render($erreurs, ['libelle' => $libelle, 'montant' => (string) $donnees->montant], $mois);
			return;
		}

		$utilisateur=$_SESSION['utilisateur'];
		$model=new ChargeModel($this->app->db());
		$id=$model->ajouter($libelle, $montant, $utilisateur['id']);
		$journal=new JournalModel($this->app->db());
		$journal->ajouter($utilisateur['id'], 'creation', 'charge', $id, $libelle, number_format($montant, 0, ',', ' ') . ' Ar');

		$_SESSION['succes']='La charge a été enregistrée.';
		Flight::redirect($this->urltableaudebord($mois));
	}

	private function liremois($valeur) {
		return is_string($valeur) && preg_match('/^[0-9]{4}-(0[1-9]|1[0-2])$/', $valeur) ? $valeur : date('Y-m');
	}

	private function urltableaudebord($mois) {
		return '/tableau-de-bord?mois=' . rawurlencode($mois);
	}

	private function lireflash($cle) {
		$message=$_SESSION[$cle] ?? null;
		unset($_SESSION[$cle]);
		return $message;
	}

	private function jetoncsrf() {
		if (empty($_SESSION['jeton_csrf'])) {
			$_SESSION['jeton_csrf']=bin2hex(random_bytes(32));
		}
		return $_SESSION['jeton_csrf'];
	}

	private function jetonvalide($jeton) {
		return is_string($jeton) && !empty($_SESSION['jeton_csrf']) && hash_equals($_SESSION['jeton_csrf'], $jeton);
	}

	private function render($erreurs, $valeurs, $mois) {
		Flight::render('tableau-de-bord',$this->donnees($erreurs, $valeurs, null, null, $mois));
	}

	private function donnees($erreurs, $valeurs, $succes = null, $erreur = null, $mois = null) {
		$mois=$this->liremois($mois ?? date('Y-m'));
		$reservation=new ReservationModel($this->app->db());
		$charge=new ChargeModel($this->app->db());
		$reservations=$reservation->getreservationsdumois($mois);
		$filtresattente=['statut' => 'en_attente', 'q' => '', 'mois' => '', 'type' => ''];
		$filtresarriveesperiode=['statut' => '', 'q' => '', 'mois' => $mois, 'type' => ''];
		$totalattente=$reservation->compter($filtresattente);
		$totalarriveesperiode=$reservation->compter($filtresarriveesperiode);
		$encaissements=$reservation->getencaissementsdumois($mois);
		$charges=$charge->getchargesdumois($mois);
		$totalcharges=$charge->totaldumois($mois);
		$acomptesparjour=array_column($reservation->getencaissementsparjourdumois($mois), 'total', 'jour');
		$chargesparjour=array_column($charge->getchargesparjourdumois($mois), 'total', 'jour');
		$nombredejours=(int) (new \DateTimeImmutable($mois . '-01'))->format('t');
		$joursgraphique=[];
		$acomptesgraphique=[];
		$chargesgraphique=[];
		for ($jour=1; $jour <= $nombredejours; $jour++) {
			$date=$mois . '-' . str_pad((string) $jour, 2, '0', STR_PAD_LEFT);
			$joursgraphique[]=str_pad((string) $jour, 2, '0', STR_PAD_LEFT);
			$acomptesgraphique[]=(int) ($acomptesparjour[$date] ?? 0);
			$chargesgraphique[]=(int) ($chargesparjour[$date] ?? 0);
		}

		return [
			'reservations' => $reservations,
			'reservationsattente' => $reservation->lister($filtresattente, 'sejour', 'asc', 5, 0),
			'totalattente' => $totalattente,
			'totalarriveesperiode' => $totalarriveesperiode,
			'periode' => $mois,
			'joursgraphique' => $joursgraphique,
			'acomptesgraphique' => $acomptesgraphique,
			'chargesgraphique' => $chargesgraphique,
			'encaissements' => $encaissements,
			'charges' => $charges,
			'totalcharges' => $totalcharges,
			'benefice' => $encaissements - $totalcharges,
			'statuts' => ReservationController::STATUTS,
			'erreurs' => $erreurs,
			'valeurs' => $valeurs,
			'succes' => $succes,
			'erreur' => $erreur,
			'jeton' => $this->jetoncsrf()
		];
	}
}
