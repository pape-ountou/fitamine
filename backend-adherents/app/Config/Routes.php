<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Home::index');

$routes->post('adherents/importer', 'Adherent::importer');

$routes->get('invitation/accept', 'Invitation::verifier');
$routes->post('invitation/valider', 'Invitation::valider');

$routes->get('api/csrf', 'ApiAuth::csrf');
$routes->post('api/connexion', 'ApiAuth::connexion');
$routes->get('api/moi', 'ApiAuth::moi');
$routes->post('api/deconnexion', 'ApiAuth::deconnexion');
service('auth')->routes($routes);