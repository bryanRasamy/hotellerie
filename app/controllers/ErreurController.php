<?php

namespace app\controllers;

use app\api\Reponse;
use app\utils\Navigation;
use flight\Engine;
use Tracy\Debugger;
use Tracy\ILogger;

class ErreurController {

	protected Engine $app;

	public function __construct($app) {
		$this->app = $app;
	}

	private function pageprecedente() {
		$referent = (string) $this->app->request()->referrer;
		$hote = parse_url($referent, PHP_URL_HOST);
		$chemin = (string) parse_url($referent, PHP_URL_PATH);
		if ($referent === '' || $hote !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) {
			return '';
		}
		if (BASE_URL !== '' && str_starts_with($chemin, BASE_URL)) {
			$chemin = substr($chemin, strlen(BASE_URL));
		}
		$requete = parse_url($referent, PHP_URL_QUERY);
		$adresse = $chemin . ($requete ? '?' . $requete : '');
		return $adresse === $this->app->request()->url ? '' : $adresse;
	}

	private function estapi() {
		return preg_match('#^/api(/|\?|$)#i', $this->app->request()->url) === 1;
	}

	private function erreurapi($type, $message, $code) {
		if (preg_match('#^/api/v2(/|\?|$)#i', $this->app->request()->url) === 1) {
			Reponse::erreurdetaillee($type, $message, $code);
			return;
		}
		Reponse::erreur($message, $code);
	}

	public function verbenonautorise() {
		if (!$this->estapi()) {
			$this->pageintrouvable();
			return;
		}

		$chemin = (string) parse_url($this->app->request()->url, PHP_URL_PATH);
		$verbes = [];
		foreach ($this->app->router()->getRoutes() as $route) {
			if ($route->matchUrl($chemin)) {
				$verbes = array_merge($verbes, $route->methods);
			}
		}
		$this->app->response()->header('Allow', implode(', ', array_unique($verbes)));
		$this->erreurapi('METHODE_NON_AUTORISEE', 'Méthode non autorisée', 405);
	}

	public function pageintrouvable() {
		if ($this->estapi()) {
			$this->erreurapi('INTROUVABLE', 'Route introuvable', 404);
			return;
		}

		$utilisateur = $_SESSION['utilisateur'] ?? null;

		$page = $this->app->view()->fetch('404', [
			'utilisateur' => $utilisateur,
			'accueil' => Navigation::accueil($utilisateur),
			'adresse' => $this->app->request()->url,
			'precedente' => $this->pageprecedente()
		]);
		$this->app->halt(404, $page);
	}

	public function erreurserveur($erreur) {
		$reference = 'ERR-' . date('Ymd-His') . '-' . strtoupper(bin2hex(random_bytes(2)));
		try {
			Debugger::log($reference . ' ' . get_class($erreur) . ' : ' . $erreur->getMessage() . ' (' . $erreur->getFile() . ':' . $erreur->getLine() . ')', ILogger::ERROR);
			Debugger::log($erreur, ILogger::EXCEPTION);
		} catch (\Throwable $echec) {
			error_log($reference . ' ' . $erreur->getMessage());
		}

		while (ob_get_level() > 0) {
			ob_end_clean();
		}

		if ($this->estapi()) {
			$this->app->response()->clearBody();
			$this->erreurapi('ERREUR_INTERNE', 'Erreur interne, référence ' . $reference, 500);
			$this->app->response()->send();
			return;
		}

		$requete = $this->app->request();
		$page = $this->app->view()->fetch('500', [
			'accueil' => Navigation::accueil($_SESSION['utilisateur'] ?? null),
			'reessayer' => $requete->method === 'GET' ? BASE_URL . $requete->url : '',
			'reference' => $reference
		]);
		$this->app->halt(500, $page);
	}
}
