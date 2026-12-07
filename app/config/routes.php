<?php

use app\controllers\AccueilController;
use app\controllers\AuthController;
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

	$auth = new AuthController($app);
	$router->get('/connexion', [$auth,'afficherconnexion']);
	$router->post('/connexion', [$auth,'connexion']);
	$router->post('/deconnexion', [$auth,'deconnexion']);
	$router->get('/inscription', [$auth,'afficherinscription']);
	$router->post('/inscription', [$auth,'inscription']);
	$router->get('/mot-de-passe-oublie', [$auth,'affichermotdepasseoublie']);
	$router->post('/mot-de-passe-oublie', [$auth,'motdepasseoublie']);
	$router->get('/reinitialiser/@jeton', [$auth,'afficherreinitialisation']);
	$router->post('/reinitialiser/@jeton', [$auth,'reinitialisation']);
	
}, [ SecurityHeadersMiddleware::class ]);