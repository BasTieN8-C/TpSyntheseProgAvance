<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Une seule route par action. L'auto-routing est désactivé (Config/Routing.php).
 * L'accès est contrôlé par les filtres (Config/Filters.php) :
 *  - filtreAuth     : enseignant connecté ;
 *  - filtreRole:XX  : enseignant connecté ayant la fonction XX (DE ou ENS).
 *
 * @var RouteCollection $routes
 */

// Une option 'filter' donnée à une route remplace celle de son groupe :
// on répète donc filtreAuth avec filtreRole.
$filtreDE  = ['filter' => ['filtreAuth', 'filtreRole:DE']];
$filtreENS = ['filter' => ['filtreAuth', 'filtreRole:ENS']];

// -------------------------------------------------------------------
//  Authentification
// -------------------------------------------------------------------
$routes->get('/', 'Auth::login');
$routes->get('connecter', 'Auth::login');
$routes->post('connecter', 'Auth::doLogin');
$routes->post('deconnecter', 'Auth::logout', ['filter' => 'filtreAuth']);

// Mot de passe oublié
$routes->get('mot-de-passe-oublie', 'Auth::forgotPassword');
$routes->post('mot-de-passe-oublie', 'Auth::doForgotPassword');
$routes->get('reinitialiser/(:segment)', 'Auth::resetPassword/$1');
$routes->post('reinitialiser/(:segment)', 'Auth::doResetPassword/$1');

// -------------------------------------------------------------------
//  Profil de l'utilisateur connecté
// -------------------------------------------------------------------
$routes->group('profil', ['filter' => 'filtreAuth'], static function ($routes) use ($filtreENS) {
    $routes->get('/', 'Profil::index');
    $routes->get('modifier', 'Profil::edit');
    $routes->post('mettre-a-jour', 'Profil::update');
    $routes->post('supprimer-photo', 'Profil::supprimerPhoto');
    $routes->get('modifier-mot-de-passe', 'Profil::change_password');
    $routes->post('sauvegarder', 'Profil::save_password');
    $routes->get('gestion-ressources', 'Profil::gestionRessources', $filtreENS);
    $routes->post('update-ressources', 'Profil::updateRessources', $filtreENS);
});

// -------------------------------------------------------------------
//  DS
// -------------------------------------------------------------------
$routes->group('ds', ['filter' => 'filtreAuth'], static function ($routes) use ($filtreDE, $filtreENS) {
    $routes->get('/', 'DS::index');
    $routes->get('ajouter', 'DS::ajout', $filtreDE);
    $routes->post('sauvegarder', 'DS::save', $filtreDE);
    $routes->get('detail/(:num)', 'DS::detail/$1');
    $routes->post('refuser/(:num)', 'DS::refuserRattrapage/$1', $filtreENS);
    $routes->get('modifier/(:num)', 'DS::modifier/$1', $filtreDE);
    $routes->post('modifier/(:num)', 'DS::update/$1', $filtreDE);

    // Routes JSON (listes déroulantes dynamiques)
    $routes->get('getResourcesBySemester', 'DS::getResourcesBySemester');
    $routes->get('getTeachersByResource', 'DS::getTeachersByResource');
    $routes->get('getStudentsBySemester', 'DS::getStudentsBySemester');
});

// -------------------------------------------------------------------
//  Rattrapages
// -------------------------------------------------------------------
$routes->group('rattrapage', ['filter' => 'filtreAuth'], static function ($routes) use ($filtreENS) {
    $routes->get('/', 'Rattrapage::index');
    $routes->get('ajouter/(:num)', 'Rattrapage::ajout/$1', $filtreENS);
    $routes->post('sauvegarder/(:num)', 'Rattrapage::save/$1', $filtreENS);
    $routes->get('detail/(:num)', 'Rattrapage::detail/$1');
    $routes->get('modifier/(:num)', 'Rattrapage::modifier/$1', $filtreENS);
    $routes->post('modifier/(:num)', 'Rattrapage::update/$1', $filtreENS);
    $routes->post('refuser/(:num)', 'Rattrapage::refuser/$1', $filtreENS);
});

// -------------------------------------------------------------------
//  Gestion (DE)
// -------------------------------------------------------------------
$routes->group('gestion', $filtreDE, static function ($routes) {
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
