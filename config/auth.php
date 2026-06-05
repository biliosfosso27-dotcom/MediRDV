<?php
declare(strict_types=1);

// ============================================================
//  Helpers session, authentification, CSRF
// ============================================================

function startSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        // Path '/' pour que le cookie soit valide sur tout le domaine
        // (sous WAMP localhost, un path restrictif casse la continuité de session)
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => false,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
    // Expiration par inactivité
    if (isset($_SESSION['last_activity']) &&
        (time() - $_SESSION['last_activity']) > SESSION_LIFETIME) {
        session_unset();
        session_destroy();
        session_set_cookie_params(['lifetime'=>0,'path'=>'/','httponly'=>true,'samesite'=>'Lax']);
        session_start();
    }
    $_SESSION['last_activity'] = time();
}

// ---- Auth ----------------------------------------------------------------

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

function currentUser(): ?array
{
    return $_SESSION['auth_user'] ?? null;
}

function currentRole(): ?string
{
    return $_SESSION['user_role'] ?? null;
}

function requireAuth(?string $role = null): void
{
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        redirect('/connexion');
    }
    if ($role !== null && currentRole() !== $role && currentRole() !== 'admin') {
        http_response_code(403);
        include APP . '/views/errors/403.php';
        exit;
    }
}

function login(array $user): void
{
    // false = ne pas supprimer l'ancien fichier session (PHP 8.0/Windows safe)
    session_regenerate_id(false);
    $_SESSION['user_id']        = (int) $user['id'];
    $_SESSION['user_role']      = $user['role'];
    $_SESSION['auth_user']      = $user;
    $_SESSION['last_activity']  = time();
    // Forcer l'écriture immédiate de la session
    session_write_close();
    session_start();
}

function logout(): void
{
    session_unset();
    session_destroy();
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
}

// ---- CSRF ----------------------------------------------------------------

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(CSRF_TOKEN_LENGTH));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken()) . '">';
}

function verifyCsrf(): void
{
    $token    = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $expected = csrfToken();

    // Log de debug (temporaire)
    error_log('[CSRF] session_id=' . session_id()
        . ' | expected=' . substr($expected, 0, 8) . '...'
        . ' | received=' . substr($token,    0, 8) . '...'
        . ' | match='    . (hash_equals($expected, $token) ? 'YES' : 'NO'));

    if (!hash_equals($expected, $token)) {
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        // Requête API → JSON
        if (str_contains($uri, '/api/')) {
            http_response_code(403);
            jsonError('Token CSRF invalide.', 403);
        }
        // Formulaire HTML → flash + redirect
        flash('error', 'Session expirée. Veuillez réessayer.');
        $referer = APP_URL . '/connexion';
        header('Location: ' . $referer);
        exit;
    }
}

// ---- Redirect / Response -------------------------------------------------

function redirect(string $path): void
{
    header('Location: ' . APP_URL . $path);
    exit;
}

function jsonResponse(bool $success, mixed $data = null, string $message = ''): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => $success, 'data' => $data, 'message' => $message]);
    exit;
}

function jsonError(string $message, int $code = 400): void
{
    http_response_code($code);
    jsonResponse(false, null, $message);
}

// ---- Flash messages ------------------------------------------------------

function flash(string $key, string $message): void
{
    $_SESSION['flash'][$key] = $message;
}

function getFlash(string $key): ?string
{
    $msg = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $msg;
}
