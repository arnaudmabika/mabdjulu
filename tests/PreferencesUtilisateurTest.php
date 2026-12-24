<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\Database\Migrations\AddUsersPreferences;
use PDO;
use PHPUnit\Framework\TestCase;

// Les fichiers de migration de data/ sont hors classmap (chargés par require_once
// dans mabika) : on les charge explicitement pour le test.
require_once dirname(__DIR__) . '/app/Perso/Database/Migrations/data/AddUsersPreferences.php';

/**
 * Préférences d'interface par utilisateur (users.menu_reduit) :
 * - la migration ajoute bien la colonne avec 'N' par défaut ;
 * - elle est idempotente ;
 * - chaque utilisateur ne modifie/voit que SA ligne (isolation entre comptes).
 */
final class PreferencesUtilisateurTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Schéma users AVANT migration : sans la colonne menu_reduit.
        $this->pdo->exec("
            CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username VARCHAR(100), email VARCHAR(255), password VARCHAR(255),
                function VARCHAR(255), validite CHAR(1), couleur VARCHAR(255)
            );
            INSERT INTO users (username, email, password, function, validite, couleur)
                VALUES ('alice', 'alice@ex.fr', 'x', 'admin', 'Y', 'dark'),
                       ('bob',   'bob@ex.fr',   'x', 'utilisateur', 'Y', 'light');
        ");
    }

    public function testLaMigrationAjouteLaColonneAvecDefautN(): void
    {
        $migration = new AddUsersPreferences('', $this->pdo);
        $migration->up();

        $colonnes = array_column(
            $this->pdo->query('PRAGMA table_info(users)')->fetchAll(PDO::FETCH_ASSOC),
            'name'
        );
        $this->assertContains('menu_reduit', $colonnes);

        // Valeur par défaut 'N' sur les lignes existantes
        $valeurs = $this->pdo
            ->query('SELECT DISTINCT menu_reduit FROM users')
            ->fetchAll(PDO::FETCH_COLUMN);
        $this->assertSame(['N'], $valeurs);
    }

    public function testLaMigrationEstIdempotente(): void
    {
        $migration = new AddUsersPreferences('', $this->pdo);
        $migration->up();
        $migration->up(); // second passage sans erreur

        $nb = (int) $this->pdo
            ->query("SELECT COUNT(*) FROM pragma_table_info('users') WHERE name = 'menu_reduit'")
            ->fetchColumn();
        $this->assertSame(1, $nb);
    }

    public function testLesPreferencesRestentPropresAChaqueCompte(): void
    {
        (new AddUsersPreferences('', $this->pdo))->up();

        // Alice réduit son menu : uniquement sa propre ligne est touchée
        $stmt = $this->pdo->prepare("UPDATE users SET menu_reduit = ? WHERE id = ?");
        $stmt->execute(['Y', 1]);

        $prefs = [];
        foreach ($this->pdo->query('SELECT id, menu_reduit FROM users ORDER BY id') as $row) {
            $prefs[(int) $row['id']] = $row['menu_reduit'];
        }
        $this->assertSame('Y', $prefs[1], "Alice a réduit SON menu");
        $this->assertSame('N', $prefs[2], "Bob n'est pas affecté par le choix d'Alice");
    }
}
