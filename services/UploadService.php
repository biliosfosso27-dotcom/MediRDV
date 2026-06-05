<?php
declare(strict_types=1);

/**
 * Gestion des uploads de fichiers (avatars).
 * Stockage : storage/uploads/avatars/ (hors webroot)
 * Le chemin public est servi via un lien symbolique ou une route dédiée.
 */
class UploadService
{
    private const ALLOWED_MIME = ['image/jpeg', 'image/png', 'image/webp'];
    private const AVATAR_DIR   = ROOT . '/storage/uploads/avatars/';
    private const PUBLIC_DIR   = ROOT . '/public/uploads/avatars/';

    /**
     * Valide, redimensionne (300×300) et sauvegarde un avatar.
     *
     * @throws RuntimeException
     * @return string Nom du fichier sauvegardé (relatif à public/uploads/avatars/)
     */
    public function saveAvatar(array $file, int $userId): string
    {
        // Taille
        if ($file['size'] > UPLOAD_MAX_SIZE) {
            throw new RuntimeException('La photo ne doit pas dépasser 2 Mo.');
        }

        // MIME réel (pas l'extension déclarée)
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']);
        if (!in_array($mime, self::ALLOWED_MIME, true)) {
            throw new RuntimeException('Format non accepté. Utilisez JPG ou PNG.');
        }

        // Création des répertoires
        foreach ([self::AVATAR_DIR, self::PUBLIC_DIR] as $dir) {
            if (!is_dir($dir)) mkdir($dir, 0755, true);
        }

        // Lecture image source
        $src = match($mime) {
            'image/jpeg' => imagecreatefromjpeg($file['tmp_name']),
            'image/png'  => imagecreatefrompng($file['tmp_name']),
            'image/webp' => imagecreatefromwebp($file['tmp_name']),
            default      => throw new RuntimeException('Format non supporté.'),
        };

        // Redimensionnement carré centré 300×300
        $w = imagesx($src); $h = imagesy($src);
        $side = min($w, $h);
        $ox   = (int)(($w - $side) / 2);
        $oy   = (int)(($h - $side) / 2);

        $size = AVATAR_SIZE;
        $dst  = imagecreatetruecolor($size, $size);

        // Transparence PNG
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, $ox, $oy, $size, $size, $side, $side);

        // Nom unique
        $filename = 'avatar_' . $userId . '_' . time() . '.jpg';

        // Suppression ancien avatar du même user
        foreach (glob(self::PUBLIC_DIR . 'avatar_' . $userId . '_*') as $old) {
            @unlink($old);
        }

        // Sauvegarde en JPEG
        imagejpeg($dst, self::PUBLIC_DIR . $filename, 90);
        imagedestroy($src);
        imagedestroy($dst);

        return $filename;
    }
}
