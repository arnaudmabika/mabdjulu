<?php

declare(strict_types=1);

namespace App\Database\Tools;

use App\Perso\SQLPerso;

/**
 * Convertit les slugs de comptabilités des underscores vers les tirets,
 * suite au changement de url_ok(). Mode dry-run par défaut ; --apply exécute.
 *
 * Usage (via le CLI mabika) :
 *   php mabika slugs:convert             Affiche ce qui serait converti
 *   php mabika slugs:convert --apply     Exécute (fichiers + BDD)
 *   php mabika slugs:convert --apply /chemin/racine  Racines supplémentaires
 *
 * Le suffixe littéral « _id<user> » (ajouté par le contrôleur) est conservé :
 * seul le slug généré par url_ok() passe des underscores aux tirets.
 * En environnement sans session, pointer la base via MABIKA_SLUGS_DB si elle
 * ne se trouve pas dans PRIVATE_DB_PATH (ex. poste Windows) :
 *   MABIKA_SLUGS_DB=/chemin/MabDJULU/mabdjulu.db php mabika slugs:convert --apply
 */
class SlugsCli
{
    private bool $apply;

    /** @var list<array{type:string, avant:string, apres:string, valeur?:string, id?:int}> */
    private array $changements = [];

    private ?\PDO $pdo = null;

    public function __construct(bool $apply = false)
    {
        $this->apply = $apply;
    }

    /**
     * @param list<string> $racines
     */
    public function run(array $racines = []): void
    {
        require_once dirname(__FILE__, 3) . '/Perso/Configs.php';

        echo ($this->apply
            ? "ℹ Conversion des slugs (underscores vers tirets)\n"
            : "ℹ Conversion des slugs (underscores vers tirets) - DRY-RUN\n");

        $this->scannerFichiers($racines);
        $this->scannerBdd();
        $this->scannerFichierBddCourante();

        if (empty($this->changements)) {
            echo "ℹ Aucun slug contenant des underscores trouvé : rien à convertir.\n";
            return;
        }

        // Les dossiers en dernier : leurs fichiers internes doivent être
        // renommés pendant que le chemin source existe encore.
        usort($this->changements, static fn (array $a, array $b): int =>
            ($a['type'] === 'dossier' ? 1 : 0) <=> ($b['type'] === 'dossier' ? 1 : 0)
        );

        $ok = 0;
        foreach ($this->changements as $c) {
            if (!$this->apply) {
                printf("  ~ %-52s => %s\n", $c['avant'], $c['apres']);
                continue;
            }
            try {
                $this->appliquer($c);
                $ok++;
                printf("  » %-52s => %s\n", $c['avant'], $c['apres']);
            } catch (\Throwable $e) {
                printf("  ! %-52s => %s  (%s)\n", $c['avant'], $c['apres'], $e->getMessage());
            }
        }

        if (!$this->apply) {
            echo "\nℹ Mode dry-run : rien n'a été modifié. Relancez avec --apply pour exécuter.\n";
        } else {
            echo "\n✔ $ok/" . count($this->changements) . " changement(s) appliqué(s).\n";
            echo "ℹ Les sessions ouvertes conservent l'ancien nom : une reconnexion est nécessaire.\n";
        }
    }

    /**
     * Nouveau nom : le slug passe des underscores aux tirets, le suffixe
     * littéral « _id<user> » est conservé tel quel.
     */
    private function nouveauNom(string $ancien): string
    {
        $nouveau = preg_replace_callback(
            '/^(.*?)(_id\d+)?$/',
            static fn (array $m): string => str_replace('_', '-', $m[1]) . ($m[2] ?? ''),
            $ancien
        );

        return $nouveau ?? $ancien;
    }

    private function proposer(string $type, string $avant, string $apres): void
    {
        if ($apres === $avant) {
            return;
        }
        $this->changements[] = ['type' => $type, 'avant' => $avant, 'apres' => $apres];
    }

    /**
     * @param list<string> $racines
     */
    private function scannerFichiers(array $racines): void
    {
        $cibles = [
            ['racine' => PUBLIC_DB_PATH, 'fichiers' => false],            // <slug>/<slug>.mco
            ['racine' => WRITABLE_PATH . 'cache/', 'fichiers' => false],  // dossiers cache <slug>
            ['racine' => WRITABLE_PATH . 'bdd/Comptabilits/', 'fichiers' => true], // <slug>.db
        ];
        foreach ($racines as $r) {
            $cibles[] = ['racine' => $r, 'fichiers' => true];
        }

        foreach ($cibles as $cible) {
            $racine = rtrim($cible['racine'], '/');
            if (!is_dir($racine)) {
                continue;
            }

            if ($cible['fichiers']) {
                foreach (array_merge(glob($racine . '/*.db') ?: [], glob($racine . '/*.mco') ?: []) as $fichier) {
                    // On convertit le nom sans son extension, sinon « _id5 » ne
                    // matche plus la fin de chaîne (ex. Ma_Compta_id5.db).
                    $ext  = pathinfo($fichier, PATHINFO_EXTENSION);
                    $base = basename($fichier, $ext !== '' ? '.' . $ext : '');
                    $nouveau = $this->nouveauNom($base) . ($ext !== '' ? '.' . $ext : '');
                    $this->proposer('fichier', $fichier, dirname($fichier) . '/' . $nouveau);
                }
            }

            foreach (glob($racine . '/*', GLOB_ONLYDIR) ?: [] as $dossier) {
                $nom = basename($dossier);
                $nouveau = $this->nouveauNom($nom);
                if ($nouveau === $nom) {
                    continue;
                }
                $this->proposer('dossier', $dossier, dirname($dossier) . '/' . $nouveau);
                // Fichiers nommés d'après le slug à l'intérieur du dossier (ex. <slug>.mco)
                foreach (glob($dossier . '/' . $nom . '.*') ?: [] as $fichier) {
                    $this->proposer('fichier', $fichier, dirname($fichier) . '/' . $nouveau . '.' . pathinfo($fichier, PATHINFO_EXTENSION));
                }
            }
        }
    }

    private function scannerBdd(): void
    {
        $dbPath = getenv('MABIKA_SLUGS_DB') ?: (PRIVATE_DB_PATH . \App\AppConfigurations::NOM_BASE_PRINCIPALE . '.db');
        if (!is_file($dbPath)) {
            echo "ℹ Base principale absente : $dbPath\n";
            return;
        }

        try {
            $pdo = new \PDO('sqlite:' . $dbPath);
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            $this->pdo = $pdo;

            $requeteTable = $pdo->query(
                "SELECT name FROM sqlite_master WHERE type='table' AND name='admin_connexion'"
            );
            $table = $requeteTable !== false ? $requeteTable->fetch() : false;
            if (!$table) {
                echo "ℹ Table admin_connexion absente de $dbPath\n";
                return;
            }

            $sqlperso = new SQLPerso();
            $requete = $pdo->query('SELECT id, comptabilite FROM admin_connexion');
            if ($requete === false) {
                return;
            }
            foreach ($requete as $row) {
                $brut = (string) $row['comptabilite'];
                $dechiffre = $sqlperso->decrypter($brut);
                $nouveau = $this->nouveauNom($dechiffre);
                if ($nouveau === $dechiffre) {
                    continue;
                }
                // On conserve le mode de stockage : chiffré si c'était chiffré, sinon brut.
                $stocke = ($dechiffre !== $brut) ? $sqlperso->crypter($nouveau) : $nouveau;
                $this->changements[] = [
                    'type'   => 'bdd',
                    'avant'  => "admin_connexion #{$row['id']} (« {$dechiffre} »)",
                    'apres'  => $nouveau,
                    'valeur' => $stocke,
                    'id'     => (int) $row['id'],
                ];
            }
        } catch (\Throwable $e) {
            echo "! Base $dbPath : " . $e->getMessage() . "\n";
        }
    }

    private function scannerFichierBddCourante(): void
    {
        $fichier = WRITABLE_PATH . 'bdd/' . \App\AppConfigurations::NOM_BASE_PRINCIPALE . '.txt';
        if (!is_file($fichier)) {
            return;
        }
        $contenu = file_get_contents($fichier);
        if ($contenu === false) {
            return;
        }
        $nouveau = $contenu;
        foreach (glob(PUBLIC_DB_PATH . '*', GLOB_ONLYDIR) ?: [] as $dossier) {
            $nom = basename($dossier);
            $converti = $this->nouveauNom($nom);
            if ($converti !== $nom) {
                $nouveau = str_replace($nom, $converti, $nouveau);
            }
        }
        if ($nouveau !== $contenu) {
            $this->proposer('fichier_bdd_courante', $fichier . ' (contenu)', trim($nouveau) !== '' ? trim($nouveau) : $nouveau);
        }
    }

    /**
     * @param array{type:string, avant:string, apres:string, valeur?:string, id?:int} $c
     */
    private function appliquer(array $c): void
    {
        switch ($c['type']) {
            case 'fichier':
            case 'dossier':
                if (!file_exists($c['avant'])) {
                    throw new \RuntimeException('source absente');
                }
                if (file_exists($c['apres'])) {
                    throw new \RuntimeException('destination déjà présente');
                }
                rename($c['avant'], $c['apres']);
                break;

            case 'bdd':
                if (!$this->pdo) {
                    throw new \RuntimeException('aucune connexion BDD');
                }
                $upd = $this->pdo->prepare('UPDATE admin_connexion SET comptabilite = ? WHERE id = ?');
                if ($upd === false) {
                    throw new \RuntimeException('préparation de la requête impossible');
                }
                $upd->execute([$c['valeur'] ?? null, $c['id'] ?? null]);
                break;

            case 'fichier_bdd_courante':
                $contenu = file_get_contents(WRITABLE_PATH . 'bdd/' . \App\AppConfigurations::NOM_BASE_PRINCIPALE . '.txt');
                if ($contenu === false) {
                    throw new \RuntimeException('lecture du fichier impossible');
                }
                $converti = $contenu;
                foreach (glob(PUBLIC_DB_PATH . '*', GLOB_ONLYDIR) ?: [] as $dossier) {
                    $nom = basename($dossier);
                    $nouveau = $this->nouveauNom($nom);
                    if ($nouveau !== $nom) {
                        $converti = str_replace($nom, $nouveau, $converti);
                    }
                }
                file_put_contents(WRITABLE_PATH . 'bdd/' . \App\AppConfigurations::NOM_BASE_PRINCIPALE . '.txt', $converti);
                break;
        }
    }
}
