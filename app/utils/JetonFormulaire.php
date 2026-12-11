<?php

namespace app\utils;

class JetonFormulaire {

	const MAX = 30;

	public static function creer() {
		$jeton=bin2hex(random_bytes(16));
		$liste=$_SESSION['formulaires'] ?? [];
		$liste[$jeton]=null;
		if (count($liste) > self::MAX) {
			$liste=array_slice($liste, -self::MAX, null, true);
		}
		$_SESSION['formulaires']=$liste;
		return $jeton;
	}

	public static function etat($jeton) {
		if (!is_string($jeton) || !array_key_exists($jeton, $_SESSION['formulaires'] ?? [])) {
			return 'inconnu';
		}
		return $_SESSION['formulaires'][$jeton] === null ? 'libre' : 'utilise';
	}

	public static function destination($jeton) {
		return $_SESSION['formulaires'][$jeton];
	}

	public static function utiliser($jeton, $destination) {
		$_SESSION['formulaires'][$jeton]=$destination;
	}
}
