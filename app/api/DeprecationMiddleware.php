<?php

namespace app\api;

use Flight;

class DeprecationMiddleware {

	private const DATE_RETRAIT = 'Wed, 30 Jun 2027 23:59:59 GMT';

	public function before() {
		$reponse=Flight::response();
		$reponse->header('Deprecation', 'true');
		$reponse->header('Sunset', self::DATE_RETRAIT);
		$reponse->header('Link', '<' . BASE_URL . '/api/v2/reservations>; rel="successor-version"');
	}
}
