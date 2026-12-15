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
}
