<?php

declare(strict_types=1);

namespace MabDJULU\Modules\Utilisateurs\Migrations;

use App\Perso\Database\Migrations\Migration;

class CreateUtilisateursAuditTable extends Migration
{
    protected string $table = 'utilisateurs_audit';

    public function up(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS {$this->table} (
            `id` INTEGER PRIMARY KEY AUTOINCREMENT,
            `user_id` INTEGER NOT NULL,
            `action` VARCHAR(50) NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );";
        $this->forge->query($sql);
    }

    public function down(): void
    {
        $this->forge->dropTable($this->table);
    }
}
