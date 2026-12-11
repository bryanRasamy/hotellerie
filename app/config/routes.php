<?php

use app\controllers\AccueilController;
use app\controllers\AuthController;
use app\controllers\ChambreController;
use app\controllers\ClientController;
use app\controllers\CorbeilleController;
use app\controllers\ErreurController;
use app\controllers\ProfilController;
use app\controllers\ReservationController;
use app\controllers\TableauDeBordController;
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

	$chambre = new ChambreController($app);
	$router->get('/chambres', [$chambre,'lister']);
	$router->get('/chambres/@id:[0-9]+', [$chambre,'detail']);

	$auth = new AuthController($app);
	$router->get('/connexion', [$auth,'afficherconnexion']);
	$router->post('/connexion', [$auth,'connexion']);
	$router->get('/inscription', [$auth,'afficherinscription']);
	$router->post('/inscription', [$auth,'inscription']);
	$router->get('/mot-de-passe-oublie', [$auth,'affichermotdepasseoublie']);
	$router->post('/mot-de-passe-oublie', [$auth,'motdepasseoublie']);
	$router->get('/reinitialiser/@jeton', [$auth,'afficherreinitialisation']);
	$router->post('/reinitialiser/@jeton', [$auth,'reinitialisation']);

	$router->group('', function(Router $router) use ($app, $auth, $chambre) {
		$router->post('/deconnexion', [$auth,'deconnexion']);

		$profil = new ProfilController($app);
		$router->get('/profil', [$profil,'afficher']);
		$router->post('/profil', [$profil,'modifier']);
		$router->post('/profil/email', [$profil,'modifieremail']);
		$router->post('/profil/mot-de-passe', [$profil,'changermotdepasse']);

		$reservation = new ReservationController($app);
		$router->get('/reservations', [$reservation,'lister']);
		$router->get('/reservations/ajouter', [$reservation,'afficherajout']);
		$router->post('/reservations', [$reservation,'ajouter']);
		$router->get('/reservations/@id:[0-9]+', [$reservation,'detail']);
		$router->get('/reservations/@id:[0-9]+/modifier', [$reservation,'affichermodification']);
		$router->put('/reservations/@id:[0-9]+', [$reservation,'modifier']);
		$router->put('/reservations/@id:[0-9]+/statut', [$reservation,'changerstatut']);

		$client = new ClientController($app);
		$router->get('/clients', [$client,'lister']);
		$router->get('/clients/ajouter', [$client,'afficherajout']);
		$router->post('/clients', [$client,'ajouter']);
		$router->get('/clients/@id:[0-9]+', [$client,'detail']);

		$corbeille = new CorbeilleController($app);

		$router->group('', function(Router $router) use ($chambre, $client, $reservation, $corbeille) {
			$router->get('/chambres/ajouter', [$chambre,'afficherajout']);
			$router->post('/chambres', [$chambre,'ajouter']);
			$router->get('/chambres/@id:[0-9]+/modifier', [$chambre,'affichermodification']);
			$router->put('/chambres/@id:[0-9]+', [$chambre,'modifier']);
			$router->delete('/chambres/@id:[0-9]+', [$chambre,'supprimer']);
			$router->delete('/clients/@id:[0-9]+', [$client,'supprimer']);
			$router->delete('/reservations/@id:[0-9]+', [$reservation,'supprimer']);
			$router->get('/corbeille', [$corbeille,'lister']);
			$router->put('/corbeille/@entite:[a-z]+/@id:[0-9]+', [$corbeille,'restaurer']);
		}, [ new RoleMiddleware($app, RoleMiddleware::GESTIONNAIRE) ]);

		$router->group('', function(Router $router) use ($app) {
			$tableaudebord = new TableauDeBordController($app);
			$router->get('/tableau-de-bord', [$tableaudebord,'afficher']);
			$router->post('/tableau-de-bord/charges', [$tableaudebord,'ajoutercharge']);
		$router->group('', function(Router $router) use ($corbeille) {
			$router->delete('/corbeille/@entite:[a-z]+/@id:[0-9]+', [$corbeille,'supprimerdefinitivement']);
		}, [ new RoleMiddleware($app, RoleMiddleware::ADMIN) ]);

	}, [ AuthMiddleware::class ]);

}, [ SecurityHeadersMiddleware::class ]);

$erreur = new ErreurController($app);
$app->map('notFound', [$erreur,'pageintrouvable']);
$app->map('methodNotFound', [$erreur,'pageintrouvable']);
