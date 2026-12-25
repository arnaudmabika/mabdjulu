<?php

declare(strict_types=1);

namespace MabDJULU\Modules\Messagerie\Migrations;

use App\Perso\Database\Migrations\Migration;

/** Table des messages du module Messagerie (MabDJULU 1.3). */
class CreateMessagesTable extends Migration
{
    public function up(): void
    {
        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS messages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                auteur VARCHAR(120) NOT NULL,
                contenu TEXT NOT NULL,
                cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
    }

    public function down(): void
    {
        $this->db->exec('DROP TABLE IF EXISTS messages');
    }
}
