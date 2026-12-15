<?php

use app\api\DeprecationMiddleware;
use app\api\v1\ReservationControllerV1;
use app\api\v2\ReservationControllerV2;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

$router->group('/api/v1', function(Router $router) use ($app) {
	$reservation = new ReservationControllerV1($app);
	$router->get('/reservations', [$reservation,'lister']);
	$router->get('/reservations/@id:[0-9]+', [$reservation,'lire']);
	$router->post('/reservations', [$reservation,'creer']);
	$router->put('/reservations/@id:[0-9]+', [$reservation,'modifier']);
	$router->delete('/reservations/@id:[0-9]+', [$reservation,'supprimer']);
}, [ DeprecationMiddleware::class ]);

$router->group('/api/v2', function(Router $router) use ($app) {
	$reservation = new ReservationControllerV2($app);
	$router->get('/reservations', [$reservation,'lister']);
	$router->get('/reservations/@id:[0-9]+', [$reservation,'lire']);
	$router->post('/reservations', [$reservation,'creer']);
	$router->put('/reservations/@id:[0-9]+', [$reservation,'modifier']);
	$router->delete('/reservations/@id:[0-9]+', [$reservation,'supprimer']);
});
