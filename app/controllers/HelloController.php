<?php

namespace app\controllers;

use Flight;
use flight\Engine;

class HelloController {

	protected Engine $app;

	public function __construct($app) {
		$this->app = $app;
	}

	

	public function getinfopourinsertion() {

		Flight::render('gestionlivraison');
	}
}