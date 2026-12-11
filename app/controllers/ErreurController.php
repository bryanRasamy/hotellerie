<?php

namespace app\controllers;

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

	public function pageintrouvable() {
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

		$requete = $this->app->request();
		$page = $this->app->view()->fetch('500', [
			'accueil' => Navigation::accueil($_SESSION['utilisateur'] ?? null),
			'reessayer' => $requete->method === 'GET' ? BASE_URL . $requete->url : '',
			'reference' => $reference
		]);
		$this->app->halt(500, $page);
	}
}
