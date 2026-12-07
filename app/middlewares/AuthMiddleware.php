<?php
declare(strict_types=1);

namespace app\middlewares;

use app\models\UtilisateurModel;
use flight\Engine;

class AuthMiddleware
{
	protected Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function before(array $params): void
	{
		if (!isset($_SESSION['utilisateur'])) {
			$this->versconnexion();
		}

		$utilisateur = new UtilisateurModel($this->app->db());
		$compte = $utilisateur->getutilisateurparid($_SESSION['utilisateur']['id']);

		if (!$compte || !$compte['actif']) {
			$_SESSION = [];
			session_regenerate_id(true);
			$this->versconnexion();
		}

		$_SESSION['utilisateur']['nom'] = $compte['nom'];
		$_SESSION['utilisateur']['prenom'] = $compte['prenom'];
		$_SESSION['utilisateur']['email'] = $compte['email'];
		$_SESSION['utilisateur']['role'] = $compte['role_code'];
		$_SESSION['utilisateur']['role_libelle'] = $compte['role_libelle'];
		$_SESSION['utilisateur']['niveau'] = (int) $compte['role_niveau'];

		$this->app->view()->set('utilisateur', $_SESSION['utilisateur']);
	}

	private function versconnexion(): void
	{
		if ($this->app->request()->method === 'GET') {
			$_SESSION['apres_connexion'] = $this->app->request()->url;
		}
		$this->app->redirect('/connexion');
		exit();
	}
}
