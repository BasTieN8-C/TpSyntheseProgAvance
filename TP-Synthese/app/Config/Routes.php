<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Une seule route par action. L'auto-routing est désactivé (Config/Routing.php).
 *
 * @var RouteCollection $routes
 */

// -------------------------------------------------------------------
//  Authentification
// -------------------------------------------------------------------
$routes->get('/', 'Auth::login');
$routes->get('connecter', 'Auth::login');
$routes->post('connecter', 'Auth::doLogin');
$routes->post('deconnecter', 'Auth::logout');

// Mot de passe oublié
$routes->get('mot-de-passe-oublie', 'Auth::forgotPassword');
$routes->post('mot-de-passe-oublie', 'Auth::doForgotPassword');
$routes->get('reinitialiser/(:segment)', 'Auth::resetPassword/$1');
$routes->post('reinitialiser/(:segment)', 'Auth::doResetPassword/$1');

// -------------------------------------------------------------------
//  Profil de l'utilisateur connecté
// -------------------------------------------------------------------
$routes->group('profil', static function ($routes) {
    $routes->get('/', 'Profil::index');
    $routes->get('modifier', 'Profil::edit');
    $routes->post('mettre-a-jour', 'Profil::update');
    $routes->get('modifier-mot-de-passe', 'Profil::change_password');
    $routes->post('sauvegarder', 'Profil::save_password');
    $routes->get('gestion-ressources', 'Profil::gestionRessources');
    $routes->post('update-ressources', 'Profil::updateRessources');
});

// -------------------------------------------------------------------
//  DS
// -------------------------------------------------------------------
$routes->group('ds', static function ($routes) {
    $routes->get('/', 'DS::index');
    $routes->get('ajouter', 'DS::ajout');
    $routes->post('sauvegarder', 'DS::save');
    $routes->get('detail/(:num)', 'DS::detail/$1');
    $routes->post('refuser/(:num)', 'DS::refuserRattrapage/$1');
    $routes->get('modifier/(:num)', 'DS::modifier/$1');
    $routes->post('modifier/(:num)', 'DS::update/$1');

    // Routes JSON (listes déroulantes dynamiques)
    $routes->get('getResourcesBySemester', 'DS::getResourcesBySemester');
    $routes->get('getTeachersByResource', 'DS::getTeachersByResource');
    $routes->get('getStudentsBySemester', 'DS::getStudentsBySemester');
});

// -------------------------------------------------------------------
//  Rattrapages
// -------------------------------------------------------------------
$routes->group('rattrapage', static function ($routes) {
    $routes->get('/', 'Rattrapage::index');
    $routes->get('ajouter/(:num)', 'Rattrapage::ajout/$1');
    $routes->post('sauvegarder/(:num)', 'Rattrapage::save/$1');
    $routes->get('detail/(:num)', 'Rattrapage::detail/$1');
    $routes->get('modifier/(:num)', 'Rattrapage::modifier/$1');
    $routes->post('modifier/(:num)', 'Rattrapage::update/$1');
    $routes->post('refuser/(:num)', 'Rattrapage::refuser/$1');
});

// -------------------------------------------------------------------
//  Gestion (DE)
// -------------------------------------------------------------------
$routes->group('gestion', static function ($routes) {
    $routes->get('/', 'Gestion::index');

    $routes->get('enseignants', 'Gestion::enseignants');
    $routes->get('enseignants/ajouter', 'Gestion::ajouterEnseignant');
    $routes->post('enseignants/sauvegarder', 'Gestion::saveEnseignant');
    $routes->get('enseignants/modifier/(:segment)', 'Gestion::modifierEnseignant/$1');
    $routes->post('enseignants/modifier/(:segment)', 'Gestion::updateEnseignant/$1');
    $routes->post('enseignants/supprimer/(:segment)', 'Gestion::supprimerEnseignant/$1');
    $routes->get('enseignants/ressources/(:segment)', 'Gestion::ressourcesEnseignant/$1');
    $routes->post('enseignants/ressources/(:segment)', 'Gestion::saveRessourcesEnseignant/$1');

    $routes->get('ressources', 'Gestion::ressources');
    $routes->post('ressources/sauvegarder', 'Gestion::saveRessources');

    $routes->get('ds', 'Gestion::ds');
    $routes->post('ds/affecter/(:num)', 'Gestion::affecterDs/$1');

    $routes->get('etudiants', 'Gestion::etudiants');
    $routes->get('etudiants/modifier/(:segment)', 'Gestion::modifierEtudiant/$1');
    $routes->post('etudiants/modifier/(:segment)', 'Gestion::updateEtudiant/$1');
});
