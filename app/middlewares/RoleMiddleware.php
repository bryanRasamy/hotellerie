<?php
declare(strict_types=1);

namespace app\middlewares;

use flight\Engine;

class RoleMiddleware
{
	const UTILISATEUR = 1;
	const GESTIONNAIRE = 2;
	const ADMIN = 3;

	protected Engine $app;
	protected int $niveau;

	public function __construct(Engine $app, int $niveau)
	{
		$this->app = $app;
		$this->niveau = $niveau;
	}

	public function before(array $params): void
	{
		$utilisateur = $_SESSION['utilisateur'] ?? null;

		if ($utilisateur === null || $utilisateur['niveau'] < $this->niveau) {
			$page = $this->app->view()->fetch('403', [
				'utilisateur' => $utilisateur,
				'accueil' => ($utilisateur['role'] ?? '') === 'utilisateur' ? '/reservations' : '/tableau-de-bord'
			]);
			$this->app->halt(403, $page);
		}
	}
}
