<?php

namespace app\controllers;

use app\models\ClientModel;
use app\models\JournalModel;

use Flight;
use flight\Engine;

class ClientController {

	protected Engine $app;

	const CIVILITES = ['M.', 'Mme'];
	const PIECES = ['CIN' => 'CIN', 'Passeport' => 'Passeport', 'Permis' => 'Permis de conduire'];
	const PAYS = ['Madagascar', 'France', 'Maurice', 'La Réunion', 'Comores', 'Seychelles', 'Autre'];
	const AGE_MIN = 18;
	const AGE_MAX = 120;

	public function __construct($app) {
		$this->app = $app;
	}

	private function datenaissancemax() {
		return date('Y-m-d', strtotime('-' . self::AGE_MIN . ' years'));
	}

	private function afficherformulaire($erreurs, $valeurs) {
		Flight::render('client-form',[
			'civilites' => self::CIVILITES,
			'pieces' => self::PIECES,
			'pays' => self::PAYS,
			'naissancemax' => $this->datenaissancemax(),
			'erreurs' => $erreurs,
			'valeurs' => $valeurs
		]);
	}

	public function afficherajout() {
		$this->afficherformulaire([], [
			'civilite' => 'M.',
			'pays' => 'Madagascar',
			'retour' => Flight::request()->query->retour === 'reservation' ? 'reservation' : ''
		]);
	}

	public function ajouter() {
		$donnees=Flight::request()->data;
		$client=[
			'civilite' => (string) $donnees->civilite,
			'prenom' => trim((string) $donnees->prenom),
			'nom' => trim((string) $donnees->nom),
			'naissance' => trim((string) $donnees->naissance),
			'nationalite' => trim((string) $donnees->nationalite),
			'piece' => (string) $donnees->piece,
			'numero_piece' => strtoupper(preg_replace('/\s+/', ' ', trim((string) $donnees->numero_piece))),
			'email' => strtolower(trim((string) $donnees->email)),
			'telephone' => preg_replace('/\s+/', ' ', trim((string) $donnees->telephone)),
			'adresse' => trim((string) $donnees->adresse),
			'ville' => trim((string) $donnees->ville),
			'pays' => (string) $donnees->pays,
			'notes' => trim((string) $donnees->notes)
		];
		$retour=$donnees->retour === 'reservation' ? 'reservation' : '';

		$clientmodel=new ClientModel($this->app->db());

		$erreurs=[];
		if (!in_array($client['civilite'], self::CIVILITES, true)) {
			$erreurs['civilite']='Choisissez une civilité.';
		}
		if (mb_strlen($client['prenom']) > 80) {
			$erreurs['prenom']='Le prénom ne doit pas dépasser 80 caractères.';
		}
		if ($client['nom'] === '') {
			$erreurs['nom']='Le nom est obligatoire.';
		} elseif (mb_strlen($client['nom']) > 80) {
			$erreurs['nom']='Le nom ne doit pas dépasser 80 caractères.';
		}
		if ($client['naissance'] !== '') {
			$date=\DateTime::createFromFormat('!Y-m-d', $client['naissance']);
			if (!$date || $date->format('Y-m-d') !== $client['naissance']) {
				$erreurs['naissance']='Saisissez une date de naissance valide.';
			} elseif ($client['naissance'] > $this->datenaissancemax()) {
				$erreurs['naissance']='Le client doit être majeur.';
			} elseif ($client['naissance'] < date('Y-m-d', strtotime('-' . self::AGE_MAX . ' years'))) {
				$erreurs['naissance']='Vérifiez l\'année de naissance.';
			}
		}
		if (mb_strlen($client['nationalite']) > 50) {
			$erreurs['nationalite']='La nationalité ne doit pas dépasser 50 caractères.';
		}
		if ($client['piece'] !== '' && !array_key_exists($client['piece'], self::PIECES)) {
			$erreurs['piece']='Choisissez un type de pièce dans la liste.';
		} elseif ($client['piece'] === '' && $client['numero_piece'] !== '') {
			$erreurs['piece']='Choisissez le type de la pièce d\'identité.';
		}
		if ($client['numero_piece'] !== '' && !preg_match('/^[0-9A-Z ]{6,20}$/', $client['numero_piece'])) {
			$erreurs['numero_piece']='De 6 à 20 chiffres ou lettres majuscules.';
		} elseif ($client['piece'] !== '' && $client['numero_piece'] === '') {
			$erreurs['numero_piece']='Saisissez le numéro de la pièce.';
		}
		if (!filter_var($client['email'], FILTER_VALIDATE_EMAIL)) {
			$erreurs['email']='Saisissez une adresse valide, par exemple nom@exemple.mg.';
		} elseif ($clientmodel->emailexiste($client['email'])) {
			$erreurs['email']='Un client utilise déjà cette adresse e-mail.';
		}
		if (!preg_match('/^\+?[0-9 ]{8,20}$/', $client['telephone'])) {
			$erreurs['telephone']='Format attendu : +261 34 12 345 67.';
		}
		if (mb_strlen($client['adresse']) > 150) {
			$erreurs['adresse']='L\'adresse ne doit pas dépasser 150 caractères.';
		}
		if (mb_strlen($client['ville']) > 80) {
			$erreurs['ville']='La ville ne doit pas dépasser 80 caractères.';
		}
		if (!in_array($client['pays'], self::PAYS, true)) {
			$erreurs['pays']='Choisissez un pays.';
		}
		if (mb_strlen($client['notes']) > 500) {
			$erreurs['notes']='Les notes ne doivent pas dépasser 500 caractères.';
		}

		if (!empty($erreurs)) {
			$this->afficherformulaire($erreurs, $client + ['retour' => $retour]);
			return;
		}

		$utilisateur=$_SESSION['utilisateur'];
		$id=$clientmodel->inserer($client, $utilisateur['id']);
		$nomcomplet=trim($client['prenom'] . ' ' . $client['nom']);

		$journal=new JournalModel($this->app->db());
		$journal->ajouter($utilisateur['id'], 'creation', 'client', $id, $nomcomplet);

		$_SESSION['succes']='Le client ' . $nomcomplet . ' a été ajouté.';
		if ($retour === 'reservation') {
			Flight::redirect('/reservations/ajouter?client=' . $id);
			return;
		}
		Flight::redirect('/clients');
	}
}
