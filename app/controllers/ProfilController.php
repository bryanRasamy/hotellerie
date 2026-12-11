<?php

namespace app\controllers;

use app\models\JournalModel;
use app\models\UtilisateurModel;

use Flight;
use flight\Engine;

class ProfilController {

	protected Engine $app;

	public function __construct($app) {
		$this->app = $app;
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

	private function utilisateur() {
		$model=new UtilisateurModel($this->app->db());
		return $model->getutilisateurparid($_SESSION['utilisateur']['id']);
	}

	private function renderprofil($erreurs = [], $valeurs = [], $succes = null, $erreurflash = null) {
		Flight::render('profil',[
			'profil' => $this->utilisateur(),
			'erreurs' => $erreurs,
			'valeurs' => $valeurs,
			'succes' => $succes,
			'erreurflash' => $erreurflash,
			'jeton' => $this->jetoncsrf()
		]);
	}

	private function lireflash() {
		$message=$_SESSION['succes'] ?? null;
		unset($_SESSION['succes']);
		return $message;
	}

	private function lireerreurflash() {
		$message=$_SESSION['erreur'] ?? null;
		unset($_SESSION['erreur']);
		return $message;
	}

	private function invaliderjeton() {
		if (!$this->jetonvalide(Flight::request()->data->jeton)) {
			$_SESSION['erreur']='La demande a expiré. Réessayez.';
			Flight::redirect('/profil');
			return true;
		}
		return false;
	}

	public function afficher() {
		$this->renderprofil([], [], $this->lireflash(), $this->lireerreurflash());
	}

	public function modifier() {
		if ($this->invaliderjeton()) {
			return;
		}

		$donnees=Flight::request()->data;
		$id=$_SESSION['utilisateur']['id'];
		$profil=$this->utilisateur();
		$valeurs=[
			'prenom' => trim((string) $donnees->prenom),
			'nom' => trim((string) $donnees->nom),
			'telephone' => preg_replace('/\s+/', ' ', trim((string) $donnees->telephone))
		];
		$erreurs=[];

		if ($valeurs['prenom'] === '') {
			$erreurs['prenom']='Le prénom est obligatoire.';
		} elseif (mb_strlen($valeurs['prenom']) > 80) {
			$erreurs['prenom']='Le prénom ne doit pas dépasser 80 caractères.';
		}
		if ($valeurs['nom'] === '') {
			$erreurs['nom']='Le nom est obligatoire.';
		} elseif (mb_strlen($valeurs['nom']) > 80) {
			$erreurs['nom']='Le nom ne doit pas dépasser 80 caractères.';
		}
		if ($valeurs['telephone'] !== '' && !preg_match('/^\+?[0-9 ]{8,20}$/', $valeurs['telephone'])) {
			$erreurs['telephone']='Format attendu : +261 34 12 345 67.';
		}

		if (!empty($erreurs)) {
			$this->renderprofil($erreurs, $valeurs);
			return;
		}

		$model=new UtilisateurModel($this->app->db());
		$model->modifierprofil($id, $valeurs['nom'], $valeurs['prenom'], $valeurs['telephone']);
		$journal=new JournalModel($this->app->db());
		$journal->ajouter($id, 'modification', 'utilisateur', $id, trim($valeurs['prenom'] . ' ' . $valeurs['nom']), 'Informations personnelles modifiées');

		$_SESSION['succes']='Vos informations ont été enregistrées.';
		Flight::redirect('/profil');
	}

	public function modifieremail() {
		if ($this->invaliderjeton()) {
			return;
		}

		$donnees=Flight::request()->data;
		$id=$_SESSION['utilisateur']['id'];
		$email=strtolower(trim((string) $donnees->email));
		$motdepasse=(string) $donnees->motdepasse;
		$erreurs=[];
		$model=new UtilisateurModel($this->app->db());

		if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
			$erreurs['email']='Saisissez une adresse e-mail valide.';
		} elseif ($model->emailexistepourautreutilisateur($email, $id)) {
			$erreurs['email']='Un compte utilise déjà cette adresse e-mail.';
		}
		if (!$model->verifiermotdepasse($id, $motdepasse)) {
			$erreurs['motdepasse']='Le mot de passe actuel est incorrect.';
		}

		if (!empty($erreurs)) {
			$this->renderprofil($erreurs, ['email' => $email]);
			return;
		}

		$profil=$this->utilisateur();
		if ($email !== $profil['email']) {
			$model->modifieremail($id, $email);
			$journal=new JournalModel($this->app->db());
			$journal->ajouter($id, 'modification', 'utilisateur', $id, $email, 'Adresse e-mail modifiée');
			$_SESSION['succes']='Votre adresse e-mail a été modifiée. Elle est maintenant non vérifiée.';
		} else {
			$_SESSION['succes']='Cette adresse e-mail est déjà associée à votre compte.';
		}

		Flight::redirect('/profil');
	}

	public function changermotdepasse() {
		if ($this->invaliderjeton()) {
			return;
		}

		$donnees=Flight::request()->data;
		$id=$_SESSION['utilisateur']['id'];
		$motdepasseactuel=(string) $donnees->motdepasse_actuel;
		$nouveaumotdepasse=(string) $donnees->nouveau_motdepasse;
		$confirmation=(string) $donnees->confirmation;
		$model=new UtilisateurModel($this->app->db());
		$erreurs=[];

		if (!$model->verifiermotdepasse($id, $motdepasseactuel)) {
			$erreurs['motdepasse_actuel']='Le mot de passe actuel est incorrect.';
		}
		if (strlen($nouveaumotdepasse) < 8 || !preg_match('/[0-9]/', $nouveaumotdepasse) || !preg_match('/[A-Z]/', $nouveaumotdepasse)) {
			$erreurs['nouveau_motdepasse']='Au moins 8 caractères, avec au moins un chiffre et une majuscule.';
		}
		if ($confirmation === '' || $confirmation !== $nouveaumotdepasse) {
			$erreurs['confirmation']='Les deux mots de passe ne sont pas identiques.';
		}

		if (!empty($erreurs)) {
			$this->renderprofil($erreurs);
			return;
		}

		$model->changermotdepasse($id, $nouveaumotdepasse);
		session_regenerate_id(true);
		$journal=new JournalModel($this->app->db());
		$journal->ajouter($id, 'modification', 'utilisateur', $id, trim($_SESSION['utilisateur']['prenom'] . ' ' . $_SESSION['utilisateur']['nom']), 'Mot de passe modifié');

		$_SESSION['succes']='Votre mot de passe a été modifié.';
		Flight::redirect('/profil');
	}
}
