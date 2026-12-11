<?php

namespace app\controllers;

use app\models\JetonModel;
use app\models\JournalModel;
use app\models\UtilisateurModel;
use app\utils\JetonFormulaire;

use Flight;
use flight\Engine;

class AuthController {

	protected Engine $app;

	const MAX_TENTATIVES = 5;
	const MINUTES_BLOCAGE = 15;
	const MINUTES_LIEN_REINITIALISATION = 30;
	const MAX_DEMANDES_REINITIALISATION = 3;
	const MINUTES_PERIODE_DEMANDES = 15;

	public function __construct($app) {
		$this->app = $app;
	}

	private function pagedaccueil($role) {
		return $role === 'admin' ? '/tableau-de-bord' : '/reservations';
	}

	private function lireflash() {
		$message=$_SESSION['succes'] ?? null;
		unset($_SESSION['succes']);
		return $message;
	}

	private function erreurmotdepasse($motdepasse) {
		if (strlen($motdepasse) < 8 || !preg_match('/[0-9]/', $motdepasse) || !preg_match('/[A-Z]/', $motdepasse)) {
			return 'Au moins 8 caractères, avec au moins un chiffre et une majuscule.';
		}
		return null;
	}

	public function afficherconnexion() {
		if (isset($_SESSION['utilisateur'])) {
			Flight::redirect($this->pagedaccueil($_SESSION['utilisateur']['role']));
			return;
		}

		Flight::render('connexion',['erreur' => null, 'bloque' => false, 'email' => '', 'succes' => $this->lireflash()]);
	}

	public function connexion() {
		$email=strtolower(trim((string) Flight::request()->data->email));
		$motdepasse=(string) Flight::request()->data->password;

		$utilisateur=new UtilisateurModel($this->app->db());
		$journal=new JournalModel($this->app->db());

		$compte=$email !== '' ? $utilisateur->getutilisateurparemail($email) : false;

		if ($compte && $compte['bloque']) {
			$journal->ajouter($compte['id'], 'echec_connexion', 'utilisateur', $compte['id'], $email, 'Compte bloqué');
			Flight::render('connexion',['erreur' => null, 'bloque' => true, 'email' => $email, 'succes' => null]);
			return;
		}

		if (!$compte || !password_verify($motdepasse, $compte['mot_de_passe'])) {
			$bloque=false;
			if ($compte) {
				$bloque=$utilisateur->enregistrerechec($compte['id'], self::MAX_TENTATIVES, self::MINUTES_BLOCAGE);
			}
			$journal->ajouter($compte ? $compte['id'] : null, 'echec_connexion', 'utilisateur', $compte ? $compte['id'] : null, $email);
			Flight::render('connexion',[
				'erreur' => $bloque ? null : 'Adresse e-mail ou mot de passe incorrect.',
				'bloque' => $bloque,
				'email' => $email,
				'succes' => null
			]);
			return;
		}

		if (!$compte['actif']) {
			$message=$compte['derniere_connexion'] === null
				? 'Votre compte est en attente de validation par un administrateur. Vous pourrez vous connecter dès qu\'il sera activé.'
				: 'Ce compte est désactivé. Contactez un administrateur.';
			Flight::render('connexion',['erreur' => $message, 'bloque' => false, 'email' => $email, 'succes' => null]);
			return;
		}

		$utilisateur->enregistrerconnexion($compte['id']);
		session_regenerate_id(true);
		$_SESSION['utilisateur']=[
			'id' => $compte['id'],
			'nom' => $compte['nom'],
			'prenom' => $compte['prenom'],
			'email' => $compte['email'],
			'role' => $compte['role_code'],
			'role_libelle' => $compte['role_libelle'],
			'niveau' => $compte['role_niveau']
		];
		$journal->ajouter($compte['id'], 'connexion', 'utilisateur', $compte['id'], $compte['email']);

		$destination=$_SESSION['apres_connexion'] ?? $this->pagedaccueil($compte['role_code']);
		unset($_SESSION['apres_connexion']);
		if (strpos($destination, '/') !== 0 || strpos($destination, '//') === 0) {
			$destination=$this->pagedaccueil($compte['role_code']);
		}
		Flight::redirect($destination);
	}

	public function deconnexion() {
		if (isset($_SESSION['utilisateur'])) {
			$journal=new JournalModel($this->app->db());
			$journal->ajouter($_SESSION['utilisateur']['id'], 'deconnexion', 'utilisateur', $_SESSION['utilisateur']['id'], $_SESSION['utilisateur']['email']);
		}

		$_SESSION=[];
		session_regenerate_id(true);
		$_SESSION['succes']='Vous êtes déconnecté.';
		Flight::redirect('/connexion');
	}

	public function afficherinscription() {
		Flight::render('inscription',['erreurs' => [], 'valeurs' => [], 'jetonformulaire' => JetonFormulaire::creer()]);
	}

	public function inscription() {
		$jetonformulaire=(string) Flight::request()->data->jeton_formulaire;
		$etatjeton=JetonFormulaire::etat($jetonformulaire);
		if ($etatjeton === 'utilise') {
			$_SESSION['succes']='Votre demande de compte a déjà été envoyée. Un administrateur doit l\'activer avant votre première connexion.';
			Flight::redirect(JetonFormulaire::destination($jetonformulaire));
			return;
		}
		$prenom=trim((string) Flight::request()->data->prenom);
		$nom=trim((string) Flight::request()->data->nom);
		$email=strtolower(trim((string) Flight::request()->data->email));
		$motdepasse=(string) Flight::request()->data->password;
		$confirmation=(string) Flight::request()->data->password2;
		$cgu=Flight::request()->data->cgu;

		$utilisateur=new UtilisateurModel($this->app->db());

		$erreurs=[];
		if ($etatjeton === 'inconnu') {
			$erreurs['jeton']='Le formulaire a expiré. Vérifiez vos saisies puis envoyez à nouveau.';
			$jetonformulaire=JetonFormulaire::creer();
		}
		if ($prenom === '') {
			$erreurs['prenom']='Le prénom est obligatoire.';
		}
		if ($nom === '') {
			$erreurs['nom']='Le nom est obligatoire.';
		}
		if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
			$erreurs['email']='Saisissez une adresse e-mail valide, par exemple nom@exemple.mg.';
		} elseif ($utilisateur->emailexiste($email)) {
			$erreurs['email']='Un compte existe déjà avec cette adresse e-mail.';
		}
		if ($this->erreurmotdepasse($motdepasse)) {
			$erreurs['password']=$this->erreurmotdepasse($motdepasse);
		}
		if ($confirmation === '' || $confirmation !== $motdepasse) {
			$erreurs['password2']='Les deux mots de passe ne sont pas identiques.';
		}
		if (empty($cgu)) {
			$erreurs['cgu']='Vous devez accepter les conditions.';
		}

		if (!empty($erreurs)) {
			Flight::render('inscription',[
				'erreurs' => $erreurs,
				'valeurs' => ['prenom' => $prenom, 'nom' => $nom, 'email' => $email],
				'jetonformulaire' => $jetonformulaire
			]);
			return;
		}

		$id=$utilisateur->inserer($nom, $prenom, $email, $motdepasse);

		$jeton=new JetonModel($this->app->db());
		$jeton->creer($id, 'verification_email', 24 * 60, $email);

		$journal=new JournalModel($this->app->db());
		$journal->ajouter($id, 'creation', 'utilisateur', $id, $email, 'Inscription, en attente d\'activation');

		JetonFormulaire::utiliser($jetonformulaire, '/connexion');
		$_SESSION['succes']='Votre demande de compte a été envoyée. Un administrateur doit l\'activer avant votre première connexion.';
		Flight::redirect('/connexion');
	}

	public function affichermotdepasseoublie() {
		Flight::render('mot-de-passe-oublie',['erreur' => null, 'envoye' => false, 'lien' => null, 'email' => '']);
	}

	public function motdepasseoublie() {
		$email=strtolower(trim((string) Flight::request()->data->email));

		if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
			Flight::render('mot-de-passe-oublie',['erreur' => 'Saisissez une adresse e-mail valide.', 'envoye' => false, 'lien' => null, 'email' => $email]);
			return;
		}

		$utilisateur=new UtilisateurModel($this->app->db());
		$compte=$utilisateur->getutilisateurparemail($email);

		$lien=null;
		$jeton=new JetonModel($this->app->db());

		if ($compte && $compte['actif'] && $jeton->compterrecents($compte['id'], 'reinitialisation', self::MINUTES_PERIODE_DEMANDES) < self::MAX_DEMANDES_REINITIALISATION) {
			$jeton->invaliderjetons($compte['id'], 'reinitialisation');
			$valeur=$jeton->creer($compte['id'], 'reinitialisation', self::MINUTES_LIEN_REINITIALISATION, $email);

			if ($this->app->get('demo')) {
				$lien=BASE_URL . '/reinitialiser/' . $valeur;
			}
		}

		Flight::render('mot-de-passe-oublie',['erreur' => null, 'envoye' => true, 'lien' => $lien, 'email' => '']);
	}

	public function afficherreinitialisation($valeur) {
		$jeton=new JetonModel($this->app->db());

		Flight::render('reinitialiser-mot-de-passe',[
			'jeton' => $jeton->getjetonvalide($valeur, 'reinitialisation'),
			'valeur' => $valeur,
			'erreurs' => []
		]);
	}

	public function reinitialisation($valeur) {
		$jeton=new JetonModel($this->app->db());
		$infos=$jeton->getjetonvalide($valeur, 'reinitialisation');

		if (!$infos) {
			Flight::render('reinitialiser-mot-de-passe',['jeton' => false, 'valeur' => $valeur, 'erreurs' => []]);
			return;
		}

		$motdepasse=(string) Flight::request()->data->password;
		$confirmation=(string) Flight::request()->data->password2;

		$erreurs=[];
		if ($this->erreurmotdepasse($motdepasse)) {
			$erreurs['password']=$this->erreurmotdepasse($motdepasse);
		}
		if ($confirmation === '' || $confirmation !== $motdepasse) {
			$erreurs['password2']='Les deux mots de passe ne sont pas identiques.';
		}

		if (!empty($erreurs)) {
			Flight::render('reinitialiser-mot-de-passe',['jeton' => $infos, 'valeur' => $valeur, 'erreurs' => $erreurs]);
			return;
		}

		$utilisateur=new UtilisateurModel($this->app->db());
		$utilisateur->changermotdepasse($infos['id_utilisateur'], $motdepasse);
		$jeton->utiliser($infos['id']);

		$journal=new JournalModel($this->app->db());
		$journal->ajouter($infos['id_utilisateur'], 'modification', 'utilisateur', $infos['id_utilisateur'], $infos['email'], 'Réinitialisation du mot de passe');

		$_SESSION['succes']='Votre mot de passe a été modifié. Vous pouvez vous connecter.';
		Flight::redirect('/connexion');
	}
}
