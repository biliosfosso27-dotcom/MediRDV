<?php
// Copier vers config.php et remplir les valeurs réelles

// ---- Application ----
define('APP_NAME',    'MediRDV');
define('APP_URL',     'http://localhost/rdv-medical');
define('APP_BASE',    '/rdv-medical');   // chemin relatif au webroot
define('APP_ENV',     'development');    // 'production' en prod
define('APP_DEBUG',   true);
define('APP_TIMEZONE','Africa/Douala');

// ---- Base de données ----
define('DB_HOST',     '127.0.0.1');
define('DB_PORT',     '3306');
define('DB_NAME',     'rdv_medical');
define('DB_USER',     'root');
define('DB_PASS',     '');
define('DB_CHARSET',  'utf8mb4');

// ---- Session ----
define('SESSION_LIFETIME', 1800);       // 30 min en secondes
define('REMEMBER_ME_DAYS',    7);

// ---- Chiffrement (OpenSSL AES-256-CBC) ----
// Générer avec : php -r "echo bin2hex(random_bytes(32));"
define('CRYPTO_KEY', 'befc5ef4830a5cc0dc49ed2879b7ff5b59466c2ab4ad21c6ca365ac951bd406b');

// ---- Emails (SMTP) ----
define('SMTP_HOST',       'smtp.example.com');
define('SMTP_PORT',       587);
define('SMTP_USER',       'noreply@rdvmedical.cm');
define('SMTP_PASS',       'mot_de_passe_smtp');
define('SMTP_FROM_EMAIL', 'noreply@rdvmedical.cm');
define('SMTP_FROM_NAME',  'MediRDV');
define('SMTP_SECURE',     'tls');       // 'tls' ou 'ssl'

// ---- Upload ----
define('UPLOAD_DIR',      __DIR__ . '/../storage/uploads/');
define('UPLOAD_MAX_SIZE', 2 * 1024 * 1024); // 2 Mo
define('AVATAR_SIZE',     300);             // px

// ---- Sécurité ----
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_MIN',  15);
define('CSRF_TOKEN_LENGTH',  32);
