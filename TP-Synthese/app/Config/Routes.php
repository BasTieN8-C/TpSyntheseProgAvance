<?php

use CodeIgniter\Router\RouteCollection;


/**
 * @var RouteCollection $routes
 */
// Auth (public)
$routes->get('/', 'Auth::login');
$routes->get('connecter', 'Auth::login');
$routes->post('connecter', 'Auth::doLogin');

$routes->get('deconnecter', 'Auth::logout');

// Mot de passe oublié (public)
$routes->get('mot-de-passe-oublie', 'Auth::forgotPassword');
$routes->post('mot-de-passe-oublie', 'Auth::doForgotPassword');

$routes->get('reinitialiser/(:segment)', 'Auth::resetPassword/$1');
$routes->post('reinitialiser/(:segment)', 'Auth::doResetPassword/$1');

// [v2] Toutes les routes ci-dessous passent par le filtre 'auth' (App\Filters\AuthFilter).
// 'auth:DE' / 'auth:ENS' restreignent en plus au rôle. Les contrôleurs ne font plus ces vérifications.

// Profile
$routes->group('profil', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Profil::index');
    // [v2] suppression du doublon "POST profil" → Profil::update (seul profil/mettre-a-jour est utilisé)

    $routes->get('modifier', 'Profil::edit');
    $routes->post('mettre-a-jour', 'Profil::update');

    $routes->get('modifier-mot-de-passe', 'Profil::change_password');
    $routes->post('sauvegarder', 'Profil::save_password');

    $routes->get('creer-enseignant', 'Profil::create_teacher', ['filter' => 'auth:DE']);
    $routes->post('sauvegarder-enseignant', 'Profil::store_teacher', ['filter' => 'auth:DE']);

    $routes->get('gestion-ressources', 'Profil::gestionRessources');
    $routes->post('update-ressources', 'Profil::updateRessources');
    $routes->get('getResourcesBySemester', 'Profil::getResourcesBySemester');
});

// DS
$routes->group('ds', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'DS::index');
    $routes->get('detail/(:num)', 'DS::detail/$1');

    // Directeur des études : création / modification des DS
    $routes->get('ajouter', 'DS::ajout', ['filter' => 'auth:DE']);
    $routes->post('sauvegarder', 'DS::save', ['filter' => 'auth:DE']);
    $routes->get('modifier/(:num)', 'DS::modifier/$1', ['filter' => 'auth:DE']);
    $routes->post('modifier/(:num)', 'DS::update/$1', ['filter' => 'auth:DE']);

    // Enseignant : pas de rattrapage (+ commentaire). [v2] POST au lieu de GET (action modifiante → CSRF)
    // [v2] route ds/valider supprimée : méthode vide (TODO) jamais appelée
    $routes->post('refuser/(:num)', 'DS::refuserRattrapage/$1', ['filter' => 'auth:ENS']);

    // [v2] export CSV (nouvelle fonctionnalité)
    $routes->get('export', 'DS::export');

    // AJAX
    $routes->get('getResourcesBySemester', 'DS::getResourcesBySemester');
    $routes->get('getTeachersByResource', 'DS::getTeachersByResource');
    $routes->get('getStudentsBySemester', 'DS::getStudentsBySemester');
});

// Rattrapage
$routes->group('rattrapage', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Rattrapage::index');
    $routes->get('detail/(:num)', 'Rattrapage::detail/$1');

    // Enseignant : modalités du rattrapage
    $routes->get('ajouter/(:num)', 'Rattrapage::ajout/$1', ['filter' => 'auth:ENS']);
    $routes->post('sauvegarder/(:num)', 'Rattrapage::save/$1', ['filter' => 'auth:ENS']);
    $routes->get('modifier/(:num)', 'Rattrapage::modifier/$1', ['filter' => 'auth:ENS']);
    $routes->post('modifier/(:num)', 'Rattrapage::update/$1', ['filter' => 'auth:ENS']);
    // [v2] POST au lieu de GET (action modifiante → CSRF)
    $routes->post('refuser/(:num)', 'Rattrapage::refuser/$1', ['filter' => 'auth:ENS']);
});
