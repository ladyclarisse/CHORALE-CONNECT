<?php
/**
 * index.php — Contrôleur Frontal et Routeur Principal de ChoraleConnect
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

use App\Core\Router;

$router = new Router();

// Route principale (redirection selon le rôle)
$router->get('/', 'App\Controllers\DashboardController@index');
$router->get('/index', 'App\Controllers\DashboardController@index');

// Routes d'authentification (login, logout, register)
$router->get('/auth/login', 'App\Controllers\AuthController@loginForm');
$router->post('/auth/login', 'App\Controllers\AuthController@login');
$router->get('/auth/logout', 'App\Controllers\AuthController@logout');
$router->get('/auth/register', 'App\Controllers\AuthController@registerForm');
$router->post('/auth/register', 'App\Controllers\AuthController@register');

// Routes Espace Membre (consultation et profil)
$router->get('/membre/dashboard', 'App\Controllers\MemberController@dashboard');
$router->get('/membre/bibliotheque', 'App\Controllers\MemberController@bibliotheque');
$router->get('/membre/calendrier', 'App\Controllers\MemberController@calendrier');
$router->get('/membre/finances', 'App\Controllers\MemberController@finances');
$router->get('/membre/profil', 'App\Controllers\MemberController@profil');
$router->post('/membre/profil', 'App\Controllers\MemberController@updateProfil');
$router->get('/membre/annonces', 'App\Controllers\MemberController@annonces');
$router->post('/membre/annonces', 'App\Controllers\MemberController@annonces');
$router->get('/membre/annuaire', 'App\Controllers\MemberController@annuaire');

// Routes Espace Musicien (gestion contenu et pupitres)
$router->get('/musicien/dashboard', 'App\Controllers\MusicianController@dashboard');
$router->get('/musicien/bibliotheque', 'App\Controllers\MusicianController@bibliotheque');
$router->post('/musicien/bibliotheque', 'App\Controllers\MusicianController@handleLibraryPost');
$router->get('/musicien/pupitres', 'App\Controllers\MusicianController@pupitres');
$router->post('/musicien/pupitres', 'App\Controllers\MusicianController@savePupitreValidation');

// Routes Espace Bureau (administration générale, finances et planification)
$router->get('/bureau/dashboard', 'App\Controllers\BureauController@dashboard');
$router->get('/bureau/membres', 'App\Controllers\BureauController@membres');
$router->post('/bureau/membres', 'App\Controllers\BureauController@handleMembresPost');
$router->get('/bureau/finances', 'App\Controllers\BureauController@finances');
$router->post('/bureau/finances', 'App\Controllers\BureauController@handleFinancesPost');
$router->get('/bureau/evenements', 'App\Controllers\BureauController@evenements');
$router->post('/bureau/evenements', 'App\Controllers\BureauController@handleEvenementsPost');
$router->get('/bureau/annonces', 'App\Controllers\BureauController@annonces');
$router->post('/bureau/annonces', 'App\Controllers\BureauController@handleAnnoncesPost');
$router->get('/bureau/rapport', 'App\Controllers\BureauController@rapport');
$router->get('/bureau/documents', 'App\Controllers\BureauController@documents');
$router->get('/bureau/gamification', 'App\Controllers\BureauController@gamification');
$router->get('/bureau/communication', 'App\Controllers\BureauController@communication');
$router->get('/bureau/modules', 'App\Controllers\BureauController@modules');
$router->get('/bureau/anniversaires', 'App\Controllers\BureauController@anniversaires');

// Routes API
$router->post('/api/presence', 'App\Controllers\PresenceApiController@update');
$router->get('/api/notifications/unread', 'App\Controllers\NotificationController@unreadCount');
$router->get('/api/annonces/unread', 'App\Controllers\MemberController@annoncesUnreadCount');

// Route recherche globale
$router->get('/recherche', 'App\Controllers\SearchController@search');

// Routes notifications
$router->get('/notifications', 'App\Controllers\NotificationController@index');
$router->post('/notifications/mark-read', 'App\Controllers\NotificationController@markRead');

// Exécute le routage
$router->dispatch();
