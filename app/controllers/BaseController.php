<?php
declare(strict_types=1);

/**
 * Contrôleur de base — fournit render(), redirect(), json* et accès PDO.
 */
abstract class BaseController
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Rend une vue PHP avec les données passées en variables locales.
     *
     * @param string $view   Chemin relatif à app/views/ (ex: 'patient/dashboard')
     * @param array  $data   Variables injectées dans la vue
     * @param string $layout Layout à utiliser (défaut: 'main')
     */
    protected function render(string $view, array $data = [], string $layout = 'main'): void
    {
        extract($data, EXTR_SKIP);

        $viewFile = APP . '/views/' . $view . '.php';
        if (!file_exists($viewFile)) {
            throw new RuntimeException("Vue introuvable : $viewFile");
        }

        // Bufferiser le contenu de la vue
        ob_start();
        include $viewFile;
        $content = ob_get_clean();

        // Injecter dans le layout
        $layoutFile = APP . '/views/layout/' . $layout . '.php';
        if (file_exists($layoutFile)) {
            include $layoutFile;
        } else {
            echo $content;
        }
    }

    protected function redirect(string $path): void
    {
        redirect($path);
    }

    protected function json(mixed $data, string $message = ''): void
    {
        jsonResponse(true, $data, $message);
    }

    protected function jsonErr(string $message, int $code = 400): void
    {
        jsonError($message, $code);
    }

    /** Valeur POST nettoyée */
    protected function post(string $key, string $default = ''): string
    {
        return trim(htmlspecialchars($_POST[$key] ?? $default, ENT_QUOTES, 'UTF-8'));
    }

    /** Valeur GET nettoyée */
    protected function get(string $key, string $default = ''): string
    {
        return trim(htmlspecialchars($_GET[$key] ?? $default, ENT_QUOTES, 'UTF-8'));
    }
}
