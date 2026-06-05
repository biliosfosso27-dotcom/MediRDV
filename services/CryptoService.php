<?php
declare(strict_types=1);

/**
 * Chiffrement / déchiffrement AES-256-CBC via OpenSSL.
 * Clé définie dans config.php → CRYPTO_KEY (hex 64 chars).
 */
class CryptoService
{
    private const ALGO = 'AES-256-CBC';

    private string $key;

    public function __construct()
    {
        $this->key = hex2bin(CRYPTO_KEY);
    }

    public function encrypt(string $plaintext): string
    {
        $iv         = random_bytes(openssl_cipher_iv_length(self::ALGO));
        $ciphertext = openssl_encrypt($plaintext, self::ALGO, $this->key, OPENSSL_RAW_DATA, $iv);
        return base64_encode($iv . $ciphertext);
    }

    public function decrypt(string $payload): string
    {
        $raw        = base64_decode($payload, strict: true);
        if ($raw === false) return '';
        $ivLen      = openssl_cipher_iv_length(self::ALGO);
        $iv         = substr($raw, 0, $ivLen);
        $ciphertext = substr($raw, $ivLen);
        $plain      = openssl_decrypt($ciphertext, self::ALGO, $this->key, OPENSSL_RAW_DATA, $iv);
        return $plain !== false ? $plain : '';
    }
}
