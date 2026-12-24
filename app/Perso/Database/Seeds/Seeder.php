<?php

declare(strict_types=1);

namespace App\Perso\Database\Seeds;

use App\Perso\FakerPerso;
use App\Perso\SQLPerso;

abstract class Seeder
{
    protected \PDO $db;
    protected FakerPerso $faker;

    public function __construct(string $dbName = '')
    {
        self::chargerEnv();
        $pdo = SQLPerso::sqlite3($dbName);
        if (!$pdo instanceof \PDO) {
            throw new \RuntimeException('Connexion SQLite indisponible.');
        }
        $this->db = $pdo;
        $this->faker = FakerPerso::create('fr_FR');
    }

    /**
     * Charge le fichier .env si ce n'est pas déjà fait.
     *
     * La CLI `mabika` ne charge pas Communs.php : sans cela, env() serait
     * indéfinie pendant un seed lancé en ligne de commande.
     */
    private static function chargerEnv(): void
    {
        static $fait = false;
        if ($fait) {
            return;
        }
        $fait = true;

        if (!function_exists('loadEnv')) {
            $fichier = dirname(__FILE__, 3) . '/Communs.php';
            if (is_file($fichier)) {
                require_once $fichier;
            }
        }
        if (function_exists('loadEnv')) {
            loadEnv();
        }
    }

    /**
     * Mot de passe lu dans .env, obligatoire.
     *
     * Aucun mot de passe ne doit être codé en dur dans un seeder : si la
     * variable est absente, le seed échoue au lieu de créer un compte
     * avec un secret public.
     *
     * @throws \RuntimeException si la variable est absente ou vide.
     */
    protected function motDePasse(string $cle): string
    {
        $valeur = self::lireEnv($cle);
        if ($valeur === '') {
            throw new \RuntimeException(
                "Variable d'environnement $cle manquante : définissez-la dans .env "
                . '(voir .env.example) avant de lancer le seed.'
            );
        }
        return $valeur;
    }

    /**
     * Mot de passe lu dans .env, facultatif (null si absent ou vide).
     */
    protected function motDePasseOptionnel(string $cle): ?string
    {
        $valeur = self::lireEnv($cle);
        return $valeur === '' ? null : $valeur;
    }

    private static function lireEnv(string $cle): string
    {
        self::chargerEnv();
        if (function_exists('env')) {
            return trim((string) env($cle, ''));
        }
        $valeur = $_ENV[$cle] ?? getenv($cle);
        return trim((string) ($valeur === false ? '' : $valeur));
    }

    // NB : pas de type de retour natif — les seeders hérités n'en déclarent pas.
    /** @return mixed */
    abstract public function run();

    /**
     * @param class-string<self> $seederClass
     */
    protected function call(string $seederClass): void
    {
        $seeder = new $seederClass();
        $seeder->run();
    }
}