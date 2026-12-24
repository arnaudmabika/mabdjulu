<?php

declare(strict_types=1);

namespace App\Perso;

// Gestion du chiffrement des fichiers
class FileEncryptor
{
    private static ?self $instance = null;
    private string $encryptionKey = '';

    public function __construct()
    {
        $this->loadEncryptionKey();
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function loadEncryptionKey(): void
    {
        if (!file_exists(ENCRYPTION_KEY_FILE)) {
            $this->generateEncryptionKey();
        }

        $encryptionKey = '';
        require ENCRYPTION_KEY_FILE;
        $this->encryptionKey = $encryptionKey;
    }

    private function generateEncryptionKey(): void
    {
        $encryptionKey = base64_encode(openssl_random_pseudo_bytes(32));
        $fileContent = "<?php\n\$encryptionKey = '" . $encryptionKey . "';\n";

        $dir = dirname(ENCRYPTION_KEY_FILE);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        file_put_contents(ENCRYPTION_KEY_FILE, $fileContent, LOCK_EX);
        chmod(ENCRYPTION_KEY_FILE, 0600);
    }

    private static function longueurIv(): int
    {
        $longueur = openssl_cipher_iv_length(ENCRYPTION_METHOD);
        if ($longueur === false) {
            throw new \RuntimeException('Méthode de chiffrement inconnue : ' . ENCRYPTION_METHOD);
        }
        return $longueur;
    }

    /**
     * Encrypts data with the instance key.
     *
     * Authenticated since PHP 8.2: AES-256-GCM appends a 16-byte tag to the
     * ciphertext, so a tampered file is rejected instead of decrypted.
     */
    public function encryptData(string $data): string
    {
        $iv = openssl_random_pseudo_bytes(self::longueurIv());
        $tag = self::tag();
        $encrypted = openssl_encrypt(
            $data,
            ENCRYPTION_METHOD,
            $this->encryptionKey,
            0,
            $iv,
            $tag
        );
        if ($encrypted === false) {
            return '';
        }
        return base64_encode($iv . $encrypted);
    }

    public function decryptData(string $data): string
    {
        $data = base64_decode($data, true);
        if ($data === false) {
            return '';
        }
        $ivLength = self::longueurIv();
        $iv = substr($data, 0, $ivLength);
        $encrypted = substr($data, $ivLength);
        $tag = self::tag();
        $decrypted = openssl_decrypt(
            $encrypted,
            ENCRYPTION_METHOD,
            $this->encryptionKey,
            0,
            $iv,
            $tag
        );
        return $decrypted === false ? '' : $decrypted;
    }

    public function encryptFile(string $inputFile, string $outputFile): bool
    {
        $fileContent = file_get_contents($inputFile);
        if ($fileContent === false) {
            return false;
        }
        $iv = openssl_random_pseudo_bytes(self::longueurIv());
        $tag = self::tag();

        $encrypted = openssl_encrypt(
            $fileContent,
            ENCRYPTION_METHOD,
            $this->encryptionKey,
            0,
            $iv,
            $tag
        );
        if ($encrypted === false) {
            return false;
        }

        $fileData = $iv . $encrypted;
        if (file_put_contents($outputFile, $fileData)) {
            return true;
        }
        return false;
    }

    public function decryptFile(string $inputFile, string $outputFile): bool
    {
        $fileData = file_get_contents($inputFile);
        if ($fileData === false) {
            return false;
        }
        $ivLength = self::longueurIv();
        $iv = substr($fileData, 0, $ivLength);
        $encrypted = substr($fileData, $ivLength);
        $tag = self::tag();

        $decrypted = openssl_decrypt(
            $encrypted,
            ENCRYPTION_METHOD,
            $this->encryptionKey,
            0,
            $iv,
            $tag
        );

        if (false === $decrypted) {
            // File tampered or key changed: never overwrite the export.
            return false;
        }

        if (file_put_contents($outputFile, $decrypted)) {
            return true;
        }
        return false;
    }

    /**
     * AEAD tag buffer shared by all openssl calls.
     *
     * Empty for modes that do not authenticate (AES-256-CBC kept for
     * backwards compatibility), filled in-place by openssl_encrypt() and
     * checked by openssl_decrypt().
     */
    private static function tag(): ?string
    {
        return in_array(ENCRYPTION_METHOD, self::modesAuthentifies(), true) ? '' : null;
    }

    /**
     * Modes AEAD supportés par openssl_encrypt() avec tag.
     *
     * @return list<string>
     */
    private static function modesAuthentifies(): array
    {
        return ['aes-128-gcm', 'aes-192-gcm', 'aes-256-gcm', 'chacha20-poly1305'];
    }
}

// Constantes de chiffrement : jamais définies auparavant (fatal à
// l'instanciation de FileEncryptor). Défaut garanti ici pour que la classe
// fonctionne telle quelle ; peuvent être surchargées avant chargement
// (ex. .env ou bootstrap de test).
defined('ENCRYPTION_KEY_FILE') || define('ENCRYPTION_KEY_FILE', dirname(__DIR__, 2) . '/writable/keys/encryption.key');
defined('ENCRYPTION_METHOD') || define('ENCRYPTION_METHOD', 'aes-256-gcm');
