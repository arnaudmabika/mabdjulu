<?php 
namespace App\Perso;

require_once 'CryptagesPerso.php'; // La classe précédente

class CryptagesArchivesPerso
{
    private CryptagesPerso $encryptedFile;
    /** @var array<string, string> Stockage en mémoire : nom => contenu binaire */
    private array $files = [];
    private bool $isOpen = false;

    /**
     * Constructeur : associe un chemin d'archive.
     * @param string $archivePath Chemin du fichier .enc (ou autre extension)
     */
    public function __construct(private string $archivePath)
    {
        $this->encryptedFile = new CryptagesPerso($archivePath);
    }

    /**
     * Crée une nouvelle archive cryptée vide.
     * @param string $password Mot de passe
     * @throws \RuntimeException
     */
    public function create(string $password): void
    {
        $this->encryptedFile->create($this->archivePath, $password, '');
        $this->files = [];
        $this->isOpen = true;
        $this->save(); // Sauvegarde immédiate de la structure vide
    }

    /**
     * Ouvre une archive existante avec le mot de passe.
     * @param string $password
     * @throws \RuntimeException
     */
    public function open(string $password): void
    {
        $this->encryptedFile->open($password);
        $content = $this->encryptedFile->getContent();
        if ($content === null || $content === '') {
            $this->files = [];
        } else {
            $this->files = unserialize($content, ['allowed_classes' => false]);
            if (!is_array($this->files)) {
                throw new \RuntimeException("Structure d'archive corrompue.");
            }
        }
        $this->isOpen = true;
    }

    /**
     * Sauvegarde l'état actuel de l'archive dans le fichier crypté.
     * (Appel automatique après chaque modification, ou manuel si besoin)
     * @throws \RuntimeException
     */
    public function save(): void
    {
        if (!$this->isOpen) {
            throw new \RuntimeException("L'archive n'est pas ouverte.");
        }
        $serialized = serialize($this->files);
        $this->encryptedFile->setContent($serialized);
        $this->encryptedFile->lock();
    }

    /**
     * Ajoute un fichier depuis le disque.
     * @param string $entryName Nom interne dans l'archive (ex: "photos/soirée.jpg")
     * @param string $sourcePath Chemin du fichier source
     * @throws \RuntimeException
     */
    public function addFileFromDisk(string $entryName, string $sourcePath): void
    {
        if (!file_exists($sourcePath)) {
            throw new \RuntimeException("Fichier source introuvable : $sourcePath");
        }
        $content = file_get_contents($sourcePath);
        if ($content === false) {
            throw new \RuntimeException("Impossible de lire le fichier source.");
        }
        $this->addFileFromString($entryName, $content);
    }

    /**
     * Ajoute un fichier directement à partir d'une chaîne binaire.
     * @param string $entryName Nom interne
     * @param string $binaryContent Contenu du fichier
     * @throws \RuntimeException
     */
    public function addFileFromString(string $entryName, string $binaryContent): void
    {
        if (!$this->isOpen) {
            throw new \RuntimeException("L'archive n'est pas ouverte.");
        }
        $this->files[$entryName] = $binaryContent;
        $this->save(); // Persistance immédiate (ou on pourrait appeler save plus tard)
    }

    /**
     * Supprime un fichier de l'archive.
     * @param string $entryName
     * @throws \RuntimeException
     */
    public function deleteFile(string $entryName): void
    {
        if (!$this->isOpen) {
            throw new \RuntimeException("L'archive n'est pas ouverte.");
        }
        if (isset($this->files[$entryName])) {
            unset($this->files[$entryName]);
            $this->save();
        }
    }

    /**
     * Extrait un fichier vers le disque.
     * @param string $entryName
     * @param string $destPath Chemin de destination
     * @throws \RuntimeException
     */
    public function extractToDisk(string $entryName, string $destPath): void
    {
        $content = $this->getFileContent($entryName);
        $dir = dirname($destPath);
        if (!is_dir($dir) && !mkdir($dir, 0777, true)) {
            throw new \RuntimeException("Impossible de créer le répertoire de destination : $dir");
        }
        if (file_put_contents($destPath, $content) === false) {
            throw new \RuntimeException("Impossible d'écrire le fichier : $destPath");
        }
    }

    /**
     * Retourne le contenu binaire d'un fichier dans l'archive.
     * @param string $entryName
     * @return string
     * @throws \RuntimeException
     */
    public function getFileContent(string $entryName): string
    {
        if (!$this->isOpen) {
            throw new \RuntimeException("L'archive n'est pas ouverte.");
        }
        if (!isset($this->files[$entryName])) {
            throw new \RuntimeException("Fichier '$entryName' non trouvé dans l'archive.");
        }
        return $this->files[$entryName];
    }

    /**
     * Liste tous les noms de fichiers présents dans l'archive.
     * @return string[]
     */
    public function listFiles(): array
    {
        if (!$this->isOpen) {
            return [];
        }
        return array_keys($this->files);
    }

    /**
     * Vérifie si l'archive contient un fichier.
     * @param string $entryName
     * @return bool
     */
    public function hasFile(string $entryName): bool
    {
        return $this->isOpen && isset($this->files[$entryName]);
    }

    /**
     * Ferme l'archive (nettoie la mémoire mais ne supprime pas le fichier).
     */
    public function close(): void
    {
        $this->encryptedFile->close();
        $this->files = [];
        $this->isOpen = false;
    }

    /**
     * Récupère la taille totale de l'archive (nombre d'octets du fichier crypté).
     * @return int
     */
    public function getArchiveSize(): int
    {
        if (!file_exists($this->archivePath)) {
            return 0;
        }
        $taille = filesize($this->archivePath);
        return $taille === false ? 0 : $taille;
    }
}

function ExempleUtilisationDeCryptagesArchivesPerso(): void
{
    //======== 1 Créer une archive cryptée et y ajouter des fichiers variés ========
    $archive = new CryptagesArchivesPerso('mes_docs.enc');

    // Création avec mot de passe
    $archive->create('MotDePasse123!');

    // Ajouter des fichiers depuis le disque
    $archive->addFileFromDisk('cv.pdf', '/home/user/Documents/CV.pdf');
    $archive->addFileFromDisk('photos/vacances.jpg', '/home/user/Images/vacances.jpg');
    $archive->addFileFromDisk('video/demo.mp4', '/home/user/Videos/demo.mp4');

    // Ajouter un fichier depuis une chaîne (ex: fichier texte généré)
    $archive->addFileFromString('notes/secret.txt', 'Contenu ultra secret');

    // Lister les fichiers
    print_r($archive->listFiles());
    // Sortie : Array ( [0] => cv.pdf [1] => photos/vacances.jpg [2] => video/demo.mp4 [3] => notes/secret.txt )

    $archive->close();

    //======== 2 Ouvrir une archive existante, extraire, supprimer, ajouter ========
    $archive = new CryptagesArchivesPerso('mes_docs.enc');
    $archive->open('MotDePasse123!');

    // Extraire un fichier sur le disque
    $archive->extractToDisk('cv.pdf', './extracted/cv.pdf');

    // Supprimer un fichier
    $archive->deleteFile('video/demo.mp4');

    // Ajouter un nouveau fichier
    $archive->addFileFromDisk('nouveau_contrat.pdf', './contrat.pdf');

    // Récupérer le contenu en mémoire
    $secret = $archive->getFileContent('notes/secret.txt');
    echo $secret; // "Contenu ultra secret"

    $archive->close();

    //======== 3 Gestion des erreurs et sécurité ========
    try {
        $archive = new CryptagesArchivesPerso('data.enc');
        $archive->open('mauvaisMotDePasse');
    } catch (\Exception $e) {
        echo "Échec : " . $e->getMessage(); // "Échec du déchiffrement – mot de passe incorrect"
    }
}