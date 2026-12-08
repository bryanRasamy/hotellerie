<?php

use app\controllers\AccueilController;
use app\controllers\AuthController;
use app\middlewares\AuthMiddleware;
use app\middlewares\RoleMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/** 
 * @var Router $router 
 * @var Engine $app
 */

// This wraps all routes in the group with the SecurityHeadersMiddleware
$router->group('', function(Router $router) use ($app) {
	$accueil = new AccueilController($app);
	$router->get('/', [$accueil,'accueil']);
	$router->get('/chambres', [$accueil,'afficherchambres']);
	$router->get('/chambres/@id', [$accueil,'afficherchambredetail']);

	$auth = new AuthController($app);
	$router->get('/connexion', [$auth,'afficherconnexion']);
	$router->post('/connexion', [$auth,'connexion']);
	$router->get('/inscription', [$auth,'afficherinscription']);
	$router->post('/inscription', [$auth,'inscription']);
	$router->get('/mot-de-passe-oublie', [$auth,'affichermotdepasseoublie']);
	$router->post('/mot-de-passe-oublie', [$auth,'motdepasseoublie']);
	$router->get('/reinitialiser/@jeton', [$auth,'afficherreinitialisation']);
	$router->post('/reinitialiser/@jeton', [$auth,'reinitialisation']);

	$router->group('', function(Router $router) use ($app, $auth, $accueil) {
		$router->post('/deconnexion', [$auth,'deconnexion']);

		$router->group('', function(Router $router) use ($app, $accueil) {
			$router->post('/chambres/@id/suppression', [$accueil,'supprimerchambre']);
		}, [ new RoleMiddleware($app, RoleMiddleware::GESTIONNAIRE) ]);

		$router->group('', function(Router $router) use ($app) {

		}, [ new RoleMiddleware($app, RoleMiddleware::ADMIN) ]);

	}, [ AuthMiddleware::class ]);

}, [ SecurityHeadersMiddleware::class ]);