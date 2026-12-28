<?php

declare(strict_types=1);

namespace MabDJULU\Modules\Blog\Migrations;

use App\Perso\Database\Migrations\Migration;

class CreateBlogTables extends Migration
{
    protected string $table = 'blog_posts';

    public function up(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS {$this->table} (
            `id` INTEGER PRIMARY KEY AUTOINCREMENT,
            `titre` VARCHAR(200) NOT NULL,
            `slug` VARCHAR(200) NOT NULL UNIQUE,
            `contenu` TEXT NOT NULL,
            `auteur_id` INTEGER NOT NULL,
            `auteur_nom` VARCHAR(100) NOT NULL,
            `statut` VARCHAR(20) NOT NULL DEFAULT 'brouillon',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );";
        $this->forge->query($sql);
    }

    public function down(): void
    {
        $this->forge->dropTable($this->table);
    }
}
