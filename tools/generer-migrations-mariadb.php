<?php

declare(strict_types=1);

/**
 * Génère les migrations MariaDB d'une base existante dans
 * app/Database/Migrations/MariaDB/ (une migration par table).
 *
 * Usage :
 *   php tools/generer-migrations-mariadb.php [motif_table_exclu ...]
 *
 * Exemple (base iuso sans les tables de sauvegarde des doublons) :
 *   php tools/generer-migrations-mariadb.php 'notes_doublons_backup_%'
 *
 * Les identifiants de connexion sont lus dans .env (DB_HOST, DB_PORT,
 * DB_NAME, DB_USER, DB_PASS). Chaque migration est idempotente
 * (CREATE TABLE IF NOT EXISTS) : la rejouer sur la base source ne change rien.
 */

$racine = dirname(__DIR__);
$env = [];
foreach (file($racine . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $ligne) {
    $ligne = trim($ligne);
    if ($ligne === '' || $ligne[0] === '#' || !str_contains($ligne, '=')) {
        continue;
    }
    [$cle, $valeur] = array_map('trim', explode('=', $ligne, 2));
    $env[$cle] = trim($valeur, "\"'");
}

$base = (string) ($env['DB_NAME'] ?? '');
if ($base === '') {
    fwrite(STDERR, "DB_NAME absent de .env\n");
    exit(1);
}

$pdo = new PDO(
    sprintf('mysql:host=%s;port=%s;dbname=%s', $env['DB_HOST'] ?? '127.0.0.1', $env['DB_PORT'] ?? '3306', $base),
    $env['DB_USER'] ?? '',
    $env['DB_PASS'] ?? '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$exclusions = array_slice($argv, 1);
$sqlExclusion = '';
$params = [$base];
foreach ($exclusions as $motif) {
    $sqlExclusion .= ' AND table_name NOT LIKE ?';
    $params[] = $motif;
}

$requete = $pdo->prepare(
    "SELECT table_name FROM information_schema.tables
     WHERE table_schema = ? AND table_type = 'BASE TABLE'$sqlExclusion
     ORDER BY table_name"
);
$requete->execute($params);
$tables = $requete->fetchAll(PDO::FETCH_COLUMN);

$dossier = $racine . '/app/Database/Migrations/MariaDB';
if (!is_dir($dossier) && !mkdir($dossier, 0755, true)) {
    fwrite(STDERR, "Impossible de créer $dossier\n");
    exit(1);
}

$versions = [];
$classes = [];
foreach ($tables as $table) {
    $ddl = (string) $pdo->query("SHOW CREATE TABLE `$table`")->fetch()['Create Table'];
    $ddl = preg_replace('/^CREATE TABLE `/', 'CREATE TABLE IF NOT EXISTS `', $ddl, 1) ?? $ddl;
    $ddl = preg_replace('/\s+AUTO_INCREMENT=\d+/', '', $ddl) ?? $ddl;

    $pascal = implode('', array_map('ucfirst', explode('_', (string) $table)));
    $classe = 'Create' . $pascal . 'Table';
    if (isset($classes[$classe])) {
        fwrite(STDERR, "Collision de classe : $classe ($table et {$classes[$classe]})\n");
        exit(1);
    }
    $classes[$classe] = $table;
    $versions[] = $classe;

    $contenu = <<<PHP
<?php

declare(strict_types=1);

namespace App\\Database\\Migrations;

use App\\Perso\\Database\\Migrations\\Migration;

/**
 * Table `$table` — schéma MariaDB de la base iuso ($base).
 * Générée depuis SHOW CREATE TABLE (MariaDB).
 */
class $classe extends Migration
{
    public function up(): void
    {
        \$this->db->exec(<<<'SQL'
$ddl
SQL);
    }

    public function down(): void
    {
        \$this->forge->dropTable('$table');
    }
}

PHP;
    file_put_contents($dossier . '/' . $classe . '.php', $contenu);
}

echo count($versions) . " migration(s) MariaDB écrite(s) dans $dossier\n";
