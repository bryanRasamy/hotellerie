<?php

namespace app\utils;

class Navigation {

	const LISTES = ['chambres', 'clients', 'reservations', 'corbeille'];

	public static function memoriser($liste, $parametres) {
		if (!in_array($liste, self::LISTES, true)) {
			return;
		}
		$parametres=array_filter($parametres, function ($valeur) { return is_scalar($valeur) && (string) $valeur !== ''; });
		$_SESSION['listes'][$liste]=http_build_query($parametres);
	}

	public static function liste($liste) {
		$requete=$_SESSION['listes'][$liste] ?? '';
		return '/' . $liste . ($requete !== '' ? '?' . $requete : '');
	}

	public static function accueil($utilisateur) {
		if ($utilisateur === null) {
			return '/';
		}
		return ($utilisateur['niveau'] ?? 0) >= 3 ? '/tableau-de-bord' : '/reservations';
	}
}
