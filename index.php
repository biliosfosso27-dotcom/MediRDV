<?php
declare(strict_types=1);

// ============================================================
//  MediRDV — Front Controller
//  Toutes les requêtes HTTP passent par ce fichier via .htaccess
// ============================================================

define('ROOT',   __DIR__);
define('APP',    ROOT . '/app');
define('CONFIG', ROOT . '/config');

// ---- Bootstrap ----------------------------------------------------------
require CONFIG . '/config.php';
require CONFIG . '/database.php';
require CONFIG . '/auth.php';

// Activer le buffer de sortie dès le départ :
// garantit qu'aucun warning/notice ne casse les header() de redirection
ob_start();

// Erreurs vers le log fichier, jamais à l'écran (évite "headers already sent")
ini_set('display_errors', '0');
ini_set('log_errors',      '1');
ini_set('error_log', ROOT . '/storage/php_errors.log');
error_reporting(E_ALL);

date_default_timezone_set(APP_TIMEZONE);

// Démarrage session
startSession();

// Chargements anticipés (classes parentes nécessaires avant l'autoloader)
require_once APP . '/controllers/BaseController.php';

// ---- Autoloader simple --------------------------------------------------
// Certaines classes secondaires (Specialite, Notification, Indisponibilite)
// sont définies dans Disponibilite.php — on les mappe explicitement.
const CLASS_FILE_MAP = [
    'Specialite'     => 'models/Disponibilite.php',
    'Notification'   => 'models/Disponibilite.php',
    'Indisponibilite'=> 'models/Disponibilite.php',
];

spl_autoload_register(function (string $class): void {
    // Mapping explicite d'abord
    if (isset(CLASS_FILE_MAP[$class])) {
        require_once APP . '/' . CLASS_FILE_MAP[$class];
        return;
    }
    $map = [
        APP . '/controllers/' . $class . '.php',
        APP . '/models/'      . $class . '.php',
        ROOT . '/services/'   . $class . '.php',
    ];
    foreach ($map as $file) {
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// ---- Router -------------------------------------------------------------

/**
 * Définition des routes :
 *   'METHOD' => [ '/uri/pattern/{param}' => ['Controller', 'method', 'role_requis|null'] ]
 *
 * role_requis : 'patient' | 'medecin' | 'admin' | null (public)
 * Pour les rôles patient/medecin : l'admin a accès à tout.
 */
$routes = [
    'GET' => [
        // ---- Publiques
        '/'                           => ['HomeController',     'index',            null],
        '/connexion'                  => ['AuthController',     'loginForm',        null],
        '/inscription'                => ['AuthController',     'registerForm',     null],
        '/mot-de-passe-oublie'        => ['AuthController',     'forgotForm',       null],
        '/reinitialiser-mdp'          => ['AuthController',     'resetForm',        null],
        '/deconnexion'                => ['AuthController',     'logout',           null],
        // ---- Patient
        '/patient/dashboard'          => ['PatientController',  'dashboard',        'patient'],
        '/patient/recherche'          => ['PatientController',  'recherche',        'patient'],
        '/patient/medecin/{id}'       => ['PatientController',  'profilMedecin',    'patient'],
        '/patient/rdv'                => ['PatientController',  'mesRdv',           'patient'],
        '/patient/rdv/{id}'           => ['PatientController',  'detailRdv',        'patient'],
        '/patient/rdv/{id}/pdf'       => ['PatientController',  'downloadPdf',      'patient'],
        '/patient/profil'             => ['PatientController',  'profil',           'patient'],
        // ---- Médecin
        '/medecin/dashboard'          => ['MedecinController',  'dashboard',        'medecin'],
        '/medecin/agenda'             => ['MedecinController',  'agenda',           'medecin'],
        '/medecin/disponibilites'     => ['MedecinController',  'disponibilites',   'medecin'],
        '/medecin/rdv/{id}'           => ['MedecinController',  'consultation',     'medecin'],
        '/medecin/profil'             => ['MedecinController',  'profil',           'medecin'],
        // ---- Admin
        '/admin/dashboard'            => ['AdminController',    'dashboard',        'admin'],
        '/admin/medecins'             => ['AdminController',    'medecins',         'admin'],
        '/admin/patients'             => ['AdminController',    'patients',         'admin'],
        '/admin/statistiques'         => ['AdminController',    'statistiques',     'admin'],
        // ---- API (JSON)
        '/api/medecin/{id}/creneaux'  => ['ApiController',     'creneaux',         'patient'],
        '/api/medecin/{id}/agenda'    => ['ApiController',     'agendaData',       'medecin'],
    ],
    'POST' => [
        // ---- Auth
        '/connexion'                        => ['AuthController',    'login',               null],
        '/inscription'                      => ['AuthController',    'register',            null],
        '/mot-de-passe-oublie'              => ['AuthController',    'forgot',              null],
        '/reinitialiser-mdp'                => ['AuthController',    'reset',               null],
        // ---- Patient
        '/patient/profil'                   => ['PatientController', 'updateProfil',        'patient'],
        '/patient/profil/photo'             => ['PatientController', 'uploadPhoto',         'patient'],
        '/patient/profil/password'          => ['PatientController', 'changePassword',      'patient'],
        // ---- Médecin
        '/medecin/disponibilites'           => ['MedecinController', 'saveDisponibilites',  'medecin'],
        '/medecin/indisponibilite'             => ['MedecinController', 'addIndisponibilite',    'medecin'],
        '/medecin/indisponibilite/{id}/suppr'  => ['MedecinController', 'deleteIndisponibilite', 'medecin'],
        '/medecin/rdv/{id}/notes'           => ['MedecinController', 'saveNotes',           'medecin'],
        '/medecin/profil'                   => ['MedecinController', 'updateProfil',        'medecin'],
        // ---- Admin
        '/admin/medecins/{id}/toggle'       => ['AdminController',   'toggleMedecin',       'admin'],
        '/admin/patients/{id}/toggle'       => ['AdminController',   'togglePatient',       'admin'],
        '/admin/statistiques/export-csv'    => ['AdminController',   'exportCsv',           'admin'],
        '/admin/statistiques/export-pdf'    => ['AdminController',   'exportPdf',           'admin'],
        // ---- API (JSON)
        '/api/rdv/reserver'                 => ['ApiController',     'reserver',            'patient'],
        '/api/rdv/{id}/annuler'             => ['ApiController',     'annuler',             null],     // patient ou médecin
        '/api/rdv/{id}/statut'              => ['ApiController',     'updateStatut',        'medecin'],
        '/api/disponibilite/save'           => ['ApiController',     'saveDisponibilite',   'medecin'],
    ],
];

// ---- Résolution URI ------------------------------------------------------

$uri    = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$base   = rtrim(APP_BASE, '/');
$uri    = '/' . ltrim(substr($uri, strlen($base)), '/');
$uri    = ($uri === '') ? '/' : (rtrim($uri, '/') ?: '/');
$method = $_SERVER['REQUEST_METHOD'];

// Support _method override (PUT/PATCH/DELETE via POST)
if ($method === 'POST' && isset($_POST['_method'])) {
    $method = strtoupper($_POST['_method']);
}

$matched = routeMatch($uri, $routes[$method] ?? []);

if ($matched === null) {
    renderError(404, 'Page introuvable');
}

[$controllerClass, $action, $params, $requiredRole] = $matched;

// ---- Garde d'authentification -------------------------------------------
if ($requiredRole !== null) {
    requireAuth($requiredRole);
}

// ---- Vérification CSRF sur POST ----------------------------------------
if ($method === 'POST') {
    // Les endpoints API envoient le token en header ou en body
    verifyCsrf();
}

// ---- Dispatch -----------------------------------------------------------
if (!class_exists($controllerClass)) {
    renderError(500, "Contrôleur $controllerClass introuvable");
}

$controller = new $controllerClass();

if (!method_exists($controller, $action)) {
    renderError(500, "Action $action introuvable dans $controllerClass");
}

$controller->$action(...$params);

// ============================================================
//  Fonctions du routeur
// ============================================================

/**
 * Tente de faire correspondre l'URI à une route.
 *
 * @return array{0:string,1:string,2:string[],3:string|null}|null
 */
function routeMatch(string $uri, array $routes): ?array
{
    foreach ($routes as $pattern => $handler) {
        // Convertit {param} en groupe capturant
        $regex = preg_replace('/\{[^\/}]+\}/', '([^/]+)', $pattern);
        $regex = '#^' . $regex . '$#';

        if (preg_match($regex, $uri, $m)) {
            array_shift($m);                        // retire le match complet
            $requiredRole = $handler[2] ?? null;
            return [$handler[0], $handler[1], $m, $requiredRole];
        }
    }
    return null;
}

/**
 * Affiche une page d'erreur HTML ou JSON selon l'Accept header.
 */
function renderError(int $code, string $message): void
{
    http_response_code($code);

    $isApi = str_starts_with($_SERVER['REQUEST_URI'] ?? '', APP_BASE . '/api/');
    if ($isApi) {
        jsonResponse(false, null, $message);
    }

    $tpl = APP . '/views/errors/' . $code . '.php';
    if (file_exists($tpl)) {
        include $tpl;
    } else {
        echo "<h1>Erreur $code</h1><p>$message</p>";
    }
    exit;
}
