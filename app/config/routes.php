<?php

use app\controllers\GestionLivraisonController;
use app\controllers\HelloController;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/** 
 * @var Router $router 
 * @var Engine $app
 */

// This wraps all routes in the group with the SecurityHeadersMiddleware
$router->group('', function(Router $router) use ($app) {
	$controller = new HelloController($app);
	$router->get('/',function(){
		Flight::render('hello');
	});
	
}, [ SecurityHeadersMiddleware::class ]);