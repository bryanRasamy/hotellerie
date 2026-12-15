<?php

namespace app\api;

use Flight;

class Reponse {

	public static function ok($data, $code = 200) {
		Flight::json($data, $code);
	}

	public static function vide() {
		Flight::response()->status(204);
	}

	public static function erreur($message, $code) {
		Flight::json(['erreur' => $message], $code);
	}

	public static function erreurdetaillee($type, $message, $code, $champs = []) {
		$erreur=['code' => $type, 'message' => $message];
		if (!empty($champs)) {
			$erreur['champs']=$champs;
		}
		Flight::json(['erreur' => $erreur], $code);
	}
}
