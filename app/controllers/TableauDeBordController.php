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
		Flight::render('tableau-de-bord',$this->donnees(
			[],
			[],
			$this->lireflash('succes'),
			$this->lireflash('erreur')
		));
	}

	public function ajoutercharge() {
		if (!$this->jetonvalide(Flight::request()->data->jeton)) {
			$_SESSION['erreur']='La demande a expiré. Réessayez.';
			Flight::redirect('/tableau-de-bord');
			return;
		}

		$donnees=Flight::request()->data;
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
			$this->render($erreurs, ['libelle' => $libelle, 'montant' => (string) $donnees->montant]);
			return;
		}

		$utilisateur=$_SESSION['utilisateur'];
		$model=new ChargeModel($this->app->db());
		$id=$model->ajouter($libelle, $montant, $utilisateur['id']);
		$journal=new JournalModel($this->app->db());
		$journal->ajouter($utilisateur['id'], 'creation', 'charge', $id, $libelle, number_format($montant, 0, ',', ' ') . ' Ar');

		$_SESSION['succes']='La charge a été enregistrée.';
		Flight::redirect('/tableau-de-bord');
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

	private function render($erreurs, $valeurs) {
		Flight::render('tableau-de-bord',$this->donnees($erreurs, $valeurs));
	}

	private function donnees($erreurs, $valeurs, $succes = null, $erreur = null) {
		$reservation=new ReservationModel($this->app->db());
		$charge=new ChargeModel($this->app->db());
		$reservations=$reservation->getreservationsdujour();
		$filtresattente=['statut' => 'en_attente', 'q' => '', 'mois' => '', 'type' => ''];
		$totalattente=$reservation->compter($filtresattente);
		$encaissements=$reservation->getencaissementsdujour();
		$charges=$charge->getchargesdujour();
		$totalcharges=$charge->totaldujour();

		return [
			'reservations' => $reservations,
			'reservationsattente' => $reservation->lister($filtresattente, 'sejour', 'asc', 5, 0),
			'totalattente' => $totalattente,
			'encaissements' => $encaissements,
			'charges' => $charges,
			'totalcharges' => $totalcharges,
			'benefice' => $encaissements - $totalcharges,
			'statuts' => ReservationController::STATUTS,
			'aujourdhui' => date('d/m/Y'),
			'erreurs' => $erreurs,
			'valeurs' => $valeurs,
			'succes' => $succes,
			'erreur' => $erreur,
			'jeton' => $this->jetoncsrf()
		];
	}
}
