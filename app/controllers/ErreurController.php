<?php

namespace app\controllers;

use flight\Engine;

class ErreurController {

	protected Engine $app;

	public function __construct($app) {
		$this->app = $app;
	}

	public function pageintrouvable() {
		$utilisateur = $_SESSION['utilisateur'] ?? null;
		$accueil = '/';
		if ($utilisateur !== null) {
			$accueil = $utilisateur['role'] === 'utilisateur' ? '/reservations' : '/tableau-de-bord';
		}

		$page = $this->app->view()->fetch('404', [
			'utilisateur' => $utilisateur,
			'accueil' => $accueil,
			'adresse' => $this->app->request()->url
		]);
		$this->app->halt(404, $page);
	}
}
