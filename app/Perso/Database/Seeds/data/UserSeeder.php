<?php

namespace App\Perso\Database\Seeds;

/**
 * Comptes couvrant les rôles du framework (section 34).
 *
 * Aucun mot de passe n'est codé en dur : ils viennent de .env
 * (SEED_PROGRAMMEUR_PASSWORD, SEED_ADMIN_PASSWORD, SEED_INVITE_PASSWORD).
 * Si une variable est absente, le seed échoue avant toute écriture.
 * Les comptes fictifs (rôle 'user') reçoivent un mot de passe aléatoire
 * non communiqué, sauf si SEED_USER_PASSWORD est défini dans .env.
 *
 * NB : ce fichier est chargé par la CLI `mabika` ; l'équivalent autoloadé
 * (PSR-4) est Seeds/UserSeeder.php. Les deux doivent rester synchronisés.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Lecture préalable : échoue avant de vider la table si une
        // variable obligatoire est absente de .env.
        $motDePasseG = $this->motDePasse('SEED_PROGRAMMEUR_PASSWORD');
        $motDePasseAdmin = $this->motDePasse('SEED_ADMIN_PASSWORD');
        $motDePasseInvite = $this->motDePasse('SEED_INVITE_PASSWORD');
        $motDePasseFictif = $this->motDePasseOptionnel('SEED_USER_PASSWORD')
            ?? bin2hex(random_bytes(16));

        // Vider la table
        // $this->db->exec("TRUNCATE TABLE users");
        // Supprime toutes les données
        $this->db->exec("DELETE FROM users");

        // Réinitialise l'AUTOINCREMENT (équivalent au TRUNCATE complet)
        $this->db->exec("DELETE FROM sqlite_sequence WHERE name='users'");

        // Insérer des données de test
        $stmt = $this->db->prepare("
            INSERT INTO users (username, email, password, function) 
            VALUES (:username, :email, :password, :function)
        ");

        // Comptes couvrant les rôles du framework (section 34)
        // programmeur > admin > utilisateur > invite
        $comptes = [
            ['MABIKA',          'admin@example.com', $motDePasseG, 'programmeur'],
            ['ADMINISTRATION',  'admin@admin.com',   $motDePasseAdmin, 'admin'],
            ['VISITEUR',        'invite@example.com', $motDePasseInvite, 'invite'],
        ];
        foreach ($comptes as [$username, $email, $password, $fonction]) {
            $stmt->execute([
                ':username' => $username,
                ':email' => $email,
                ':password' => password_hash($password, PASSWORD_DEFAULT),
                ':function' => $fonction,
            ]);
        }

        // Utilisateurs fictifs (rôle 'user' → normalisé en 'utilisateur')
        for ($i = 0; $i < 10; $i++) {
            $stmt->execute([
                ':username' => $this->faker->userName(),
                ':email' => $this->faker->unique()->safeEmail(),
                ':password' => password_hash($motDePasseFictif, PASSWORD_DEFAULT),
                ':function' => 'user'
            ]);
        }

        echo "UserSeeder exécuté avec succès.\n";
    }
}
