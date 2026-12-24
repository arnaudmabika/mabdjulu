<?php 
namespace App\Perso;


class CryptagesPerso
{
    // Constantes de configuration cryptographique
    private const CIPHER = 'aes-256-gcm';
    private const KEY_LENGTH = 32;          // 256 bits
    private const SALT_LENGTH = 16;          // 128 bits
    private const IV_LENGTH = 12;            // GCM recommande 12 octets
    private const TAG_LENGTH = 16;           // 128 bits
    private const PBKDF2_ITERATIONS = 100000;
    private const HASH_ALGO = 'sha256';

    private ?string $filePath = null;
    private ?string $decryptedContent = null;
    private ?string $salt = null;            // sel stocké dans le fichier
    private ?string $derivedKey = null;      // clé dérivée (sensible)
    private bool $isOpen = false;

    /**
     * Constructeur : optionnellement associe un chemin de fichier.
     */
    public function __construct(?string $filePath = null)
    {
        $this->filePath = $filePath;
    }

    /**
     * Crée un nouveau fichier crypté avec le contenu initial.
     *
     * @param string $filePath Chemin du fichier à créer.
     * @param string $password Mot de passe de chiffrement.
     * @param string $initialContent Contenu initial (texte clair).
     * @throws \RuntimeException
     */
    public function create(string $filePath, string $password, string $initialContent = ''): void
    {
        $this->filePath = $filePath;
        $this->salt = random_bytes(self::SALT_LENGTH);
        $this->derivedKey = $this->deriveKey($password, $this->salt);
        $this->decryptedContent = $initialContent;
        $this->isOpen = true;
        $this->lock(); // Écrit immédiatement le fichier crypté
    }

    /**
     * Ouvre un fichier crypté existant avec le mot de passe.
     *
     * @param string $password Mot de passe pour déchiffrer.
     * @throws \RuntimeException Si le fichier n'existe pas ou le mot de passe est invalide.
     */
    public function open(string $password): void
    {
        if (!$this->filePath || !file_exists($this->filePath)) {
            throw new \RuntimeException("Fichier non trouvé : {$this->filePath}");
        }

        // Lecture des métadonnées et du ciphertext
        $content = file_get_contents($this->filePath);
        if ($content === false || strlen($content) < self::SALT_LENGTH + self::IV_LENGTH + self::TAG_LENGTH) {
            throw new \RuntimeException("Format de fichier invalide ou corrompu.");
        }

        // Extraction du sel, IV, tag et ciphertext
        $offset = 0;
        $this->salt = substr($content, $offset, self::SALT_LENGTH);
        $offset += self::SALT_LENGTH;
        $iv = substr($content, $offset, self::IV_LENGTH);
        $offset += self::IV_LENGTH;
        $tag = substr($content, $offset, self::TAG_LENGTH);
        $offset += self::TAG_LENGTH;
        $ciphertext = substr($content, $offset);

        // Dérivation de la clé à partir du mot de passe et du sel
        $this->derivedKey = $this->deriveKey($password, $this->salt);

        // Déchiffrement
        $decrypted = openssl_decrypt($ciphertext, self::CIPHER, $this->derivedKey, OPENSSL_RAW_DATA, $iv, $tag);
        if ($decrypted === false) {
            $this->close(); // nettoie les données sensibles
            throw new \RuntimeException("Échec du déchiffrement – mot de passe incorrect ou fichier corrompu.");
        }

        $this->decryptedContent = $decrypted;
        $this->isOpen = true;
    }

    /**
     * Verrouille (ré‑encrypte) le contenu modifié et le sauvegarde dans le fichier.
     * Génère un nouvel IV aléatoire à chaque appel pour garantir la sécurité.
     *
     * @throws \RuntimeException
     */
    public function lock(): void
    {
        if (!$this->isOpen || $this->decryptedContent === null || $this->derivedKey === null) {
            throw new \RuntimeException("Aucun fichier ouvert ou aucune donnée à verrouiller.");
        }
        if (!$this->filePath) {
            throw new \RuntimeException("Chemin du fichier non défini.");
        }

        // Génération d'un nouvel IV aléatoire
        $iv = random_bytes(self::IV_LENGTH);

        // Chiffrement avec GCM (tag généré automatiquement)
        $tag = '';
        $ciphertext = openssl_encrypt(
            $this->decryptedContent,
            self::CIPHER,
            $this->derivedKey,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            self::TAG_LENGTH
        );
        if ($ciphertext === false) {
            throw new \RuntimeException("Échec du chiffrement.");
        }

        // Assemblage du fichier : sel + IV + tag + ciphertext
        $packed = ($this->salt ?? '') . $iv . $tag . $ciphertext;
        if (file_put_contents($this->filePath, $packed) === false) {
            throw new \RuntimeException("Impossible d'écrire le fichier crypté.");
        }
    }

    /**
     * Retourne le contenu déchiffré courant.
     */
    public function getContent(): ?string
    {
        return $this->decryptedContent;
    }

    /**
     * Modifie le contenu déchiffré.
     *
     * @param string $newContent
     */
    public function setContent(string $newContent): void
    {
        if (!$this->isOpen) {
            throw new \RuntimeException("Le fichier n'est pas ouvert. Appelez open() d'abord.");
        }
        $this->decryptedContent = $newContent;
    }

    /**
     * Ferme le fichier et efface toutes les données sensibles de la mémoire.
     */
    public function close(): void
    {
        $this->decryptedContent = null;
        $this->derivedKey = null;
        $this->salt = null;
        $this->isOpen = false;
    }

    /**
     * Méthode statique pour chiffrer un fichier source vers un fichier de destination.
     * (Charge tout le fichier en mémoire – à utiliser sur des fichiers raisonnables.)
     *
     * @param string $source   Fichier en clair à chiffrer.
     * @param string $dest     Fichier de sortie chiffré.
     * @param string $password Mot de passe.
     * @throws \RuntimeException
     */
    public static function encryptFile(string $source, string $dest, string $password): void
    {
        if (!file_exists($source)) {
            throw new \RuntimeException("Fichier source introuvable : $source");
        }
        $plaintext = file_get_contents($source);
        if ($plaintext === false) {
            throw new \RuntimeException("Impossible de lire le fichier source.");
        }

        $salt = random_bytes(self::SALT_LENGTH);
        $key = self::deriveKey($password, $salt);
        $iv = random_bytes(self::IV_LENGTH);
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv, $tag, '', self::TAG_LENGTH);
        if ($ciphertext === false) {
            throw new \RuntimeException("Échec du chiffrement.");
        }

        $packed = $salt . $iv . $tag . $ciphertext;
        if (file_put_contents($dest, $packed) === false) {
            throw new \RuntimeException("Impossible d'écrire le fichier de destination.");
        }
    }

    /**
     * Méthode statique pour déchiffrer un fichier crypté vers un fichier clair.
     *
     * @param string $source   Fichier crypté.
     * @param string $dest     Fichier de sortie déchiffré.
     * @param string $password Mot de passe.
     * @throws \RuntimeException
     */
    public static function decryptFile(string $source, string $dest, string $password): void
    {
        if (!file_exists($source)) {
            throw new \RuntimeException("Fichier source introuvable : $source");
        }
        $data = file_get_contents($source);
        if ($data === false || strlen($data) < self::SALT_LENGTH + self::IV_LENGTH + self::TAG_LENGTH) {
            throw new \RuntimeException("Format de fichier crypté invalide.");
        }

        $offset = 0;
        $salt = substr($data, $offset, self::SALT_LENGTH);
        $offset += self::SALT_LENGTH;
        $iv = substr($data, $offset, self::IV_LENGTH);
        $offset += self::IV_LENGTH;
        $tag = substr($data, $offset, self::TAG_LENGTH);
        $offset += self::TAG_LENGTH;
        $ciphertext = substr($data, $offset);

        $key = self::deriveKey($password, $salt);
        $plaintext = openssl_decrypt($ciphertext, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($plaintext === false) {
            throw new \RuntimeException("Déchiffrement échoué – mot de passe incorrect ou fichier corrompu.");
        }

        if (file_put_contents($dest, $plaintext) === false) {
            throw new \RuntimeException("Impossible d'écrire le fichier déchiffré.");
        }
    }

    /**
     * Dérive une clé de chiffrement à partir du mot de passe et d'un sel.
     *
     * @param string $password
     * @param string $salt
     * @return string clé binaire de longueur KEY_LENGTH
     */
    private static function deriveKey(string $password, string $salt): string
    {
        $cle = openssl_pbkdf2($password, $salt, self::KEY_LENGTH, self::PBKDF2_ITERATIONS, self::HASH_ALGO);
        if ($cle === false) {
            throw new \RuntimeException('Dérivation de clé impossible.');
        }
        return $cle;
    }
}



function ExempleUtilisationDeCryptagesPerso(): void
{
    //======== 1 Créer un fichier crypté, modifier son contenu et le verrouiller ========
    $file = new CryptagesPerso('secret.dat');
    $file->create('secret.dat', 'monMotDePasse', 'Contenu initial secret');

    // Modification
    $file->setContent('Nouveau contenu après modification');
    $file->lock();   // ré-encrypte avec un nouvel IV

    // On peut continuer à travailler
    $file->setContent('Encore une modification');
    $file->lock();

    $file->close();

    //======== 2 Ouvrir un fichier existant, lire, modifier, verrouiller ========
    $file = new CryptagesPerso('secret.dat');
    $file->open('monMotDePasse');
    echo $file->getContent(); // Affiche le dernier contenu enregistré

    $file->setContent('Texte modifié');
    $file->lock(); // sauvegarde la version modifiée
    $file->close();

    //======== 3 Chiffrer / Déchiffrer directement des fichiers (statique) ========
    CryptagesPerso::encryptFile('document.pdf', 'document.pdf.enc', 'motdepasse');
    CryptagesPerso::decryptFile('document.pdf.enc', 'document_dechiffre.pdf', 'motdepasse');
}