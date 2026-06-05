<?php
declare(strict_types=1);

class AuthController extends BaseController
{
    private User $userModel;

    public function __construct()
    {
        parent::__construct();
        $this->userModel = new User();
    }

    // ---- Formulaires --------------------------------------------------------

    public function loginForm(): void
    {
        if (isLoggedIn()) { $this->redirect('/'); }
        $this->render('auth/login', ['title' => 'Connexion — MediRDV']);
    }

    public function registerForm(): void
    {
        if (isLoggedIn()) { $this->redirect('/'); }
        $specs = (new Specialite())->all();
        $this->render('auth/register', [
            'title'       => 'Inscription — MediRDV',
            'specialites' => $specs,
        ]);
    }

    public function forgotForm(): void
    {
        $this->render('auth/forgot', ['title' => 'Mot de passe oublié — MediRDV']);
    }

    public function resetForm(): void
    {
        $token = $_GET['token'] ?? '';
        if (!$token || !$this->userModel->validResetToken($token)) {
            flash('error', 'Lien invalide ou expiré.');
            $this->redirect('/mot-de-passe-oublie');
        }
        $this->render('auth/reset', ['title' => 'Réinitialiser le mot de passe', 'token' => $token]);
    }

    // ---- Actions POST -------------------------------------------------------

    public function login(): void
    {
        // Accès direct $_POST + trim pour éviter tout problème de filter_input selon la config PHP
        $email    = trim(strtolower($_POST['email']    ?? ''));
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);

        // Anti-brute-force
        if ($this->userModel->isLockedOut($email, $_SERVER['REMOTE_ADDR'])) {
            flash('error', 'Trop de tentatives. Réessayez dans ' . LOGIN_LOCKOUT_MIN . ' minutes.');
            $this->redirect('/connexion');
        }

        $user = $this->userModel->findByEmail($email);

        // Debug temporaire — sera supprimé après diagnostic
        error_log('[LOGIN_DEBUG] email_recu="' . $email . '" | user_found=' . ($user ? 'oui' : 'NON')
            . ($user ? ' | role=' . $user['role'] . ' | pwd_ok=' . (password_verify($password, $user['password']) ? 'OUI' : 'NON') : ''));

        if (!$user || !password_verify($password, $user['password'])) {
            $this->userModel->recordFailedAttempt($email, $_SERVER['REMOTE_ADDR']);
            flash('error', 'Identifiants incorrects.');
            $this->redirect('/connexion');
        }

        if (!$user['actif']) {
            flash('error', 'Votre compte est désactivé. Contactez l\'administrateur.');
            $this->redirect('/connexion');
        }

        $this->userModel->resetAttempts($email, $_SERVER['REMOTE_ADDR']);
        login($user);

        if ($remember) {
            $this->setRememberMeCookie($user['id']);
        }

        $dest = $_SESSION['redirect_after_login'] ?? null;
        unset($_SESSION['redirect_after_login']);

        if ($dest) {
            header('Location: ' . $dest);
            exit;
        }

        if ($user['role'] === 'admin')        $this->redirect('/admin/dashboard');
        elseif ($user['role'] === 'medecin')  $this->redirect('/medecin/dashboard');
        else                                  $this->redirect('/patient/dashboard');
    }

    public function register(): void
    {
        $role   = in_array($_POST['role'] ?? '', ['patient', 'medecin']) ? $_POST['role'] : 'patient';
        $email  = filter_input(INPUT_POST, 'email',  FILTER_SANITIZE_EMAIL) ?? '';
        $nom    = $this->post('nom');
        $prenom = $this->post('prenom');
        $pass   = $_POST['password']         ?? '';
        $pass2  = $_POST['password_confirm'] ?? '';

        $errors = $this->validateRegistration($email, $nom, $prenom, $pass, $pass2);

        if ($this->userModel->findByEmail($email)) {
            $errors[] = 'Cette adresse email est déjà utilisée.';
        }

        if ($errors) {
            flash('error', implode('<br>', $errors));
            $this->redirect('/inscription');
        }

        $userId = $this->userModel->create([
            'email'    => $email,
            'password' => password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12]),
            'role'     => $role,
            'nom'      => $nom,
            'prenom'   => $prenom,
            'actif'    => $role === 'patient' ? 1 : 0, // médecin doit être validé par admin
        ]);

        if ($role === 'medecin') {
            $specId = (int)($_POST['specialite_id'] ?? 0);
            (new Medecin())->create([
                'user_id'       => $userId,
                'specialite_id' => $specId,
                'numero_ordre'  => $this->post('numero_ordre'),
                'ville'         => $this->post('ville'),
                'duree_rdv'     => 30,
            ]);
            flash('info', 'Votre compte médecin est en attente de validation par l\'administrateur.');
            $this->redirect('/connexion');
        }

        // Auto-login patient
        $user = $this->userModel->find($userId);
        login($user);
        flash('success', 'Bienvenue sur MediRDV, ' . htmlspecialchars($prenom) . ' !');
        $this->redirect('/patient/dashboard');
    }

    public function logout(): void
    {
        \logout();   // fonction globale définie dans config/auth.php
        $this->redirect('/connexion');
    }

    public function forgot(): void
    {
        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL) ?? '';
        $user  = $this->userModel->findByEmail($email);

        // Ne pas révéler si l'email existe ou non
        flash('info', 'Si cet email est enregistré, vous recevrez un lien de réinitialisation.');

        if ($user) {
            $token     = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', time() + 3600);
            $this->userModel->createResetToken($user['id'], $token, $expiresAt);

            try {
                (new EmailService())->sendPasswordReset($user, $token);
            } catch (Throwable) {
                // silently fail — token est en base, l'admin peut le récupérer
            }
        }

        $this->redirect('/mot-de-passe-oublie');
    }

    public function reset(): void
    {
        $token = $this->post('token');
        $pass  = $_POST['password']         ?? '';
        $pass2 = $_POST['password_confirm'] ?? '';

        if ($pass !== $pass2 || strlen($pass) < 8) {
            flash('error', 'Les mots de passe ne correspondent pas ou sont trop courts (8 caractères min.).');
            $this->redirect('/reinitialiser-mdp?token=' . urlencode($token));
        }

        $userId = $this->userModel->consumeResetToken($token);
        if (!$userId) {
            flash('error', 'Lien invalide ou expiré.');
            $this->redirect('/mot-de-passe-oublie');
        }

        $this->userModel->updatePassword($userId, password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12]));
        flash('success', 'Mot de passe réinitialisé. Vous pouvez vous connecter.');
        $this->redirect('/connexion');
    }

    // ---- Helpers ------------------------------------------------------------

    private function validateRegistration(
        string $email, string $nom, string $prenom,
        string $pass, string $pass2
    ): array {
        $errors = [];
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))  $errors[] = 'Email invalide.';
        if (strlen($nom)    < 2)                         $errors[] = 'Nom trop court.';
        if (strlen($prenom) < 2)                         $errors[] = 'Prénom trop court.';
        if (strlen($pass)   < 8)                         $errors[] = 'Mot de passe : 8 caractères minimum.';
        if ($pass !== $pass2)                            $errors[] = 'Les mots de passe ne correspondent pas.';
        return $errors;
    }

    private function setRememberMeCookie(int $userId): void
    {
        $token  = bin2hex(random_bytes(32));
        $expire = time() + REMEMBER_ME_DAYS * 86400;
        // Stocker le token en session (dans un vrai projet, en base de données)
        $_SESSION['remember_token']   = $token;
        $_SESSION['remember_user_id'] = $userId;
        setcookie('remember_me', $token, [
            'expires'  => $expire,
            'path'     => APP_BASE . '/',
            'secure'   => (APP_ENV === 'production'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}
