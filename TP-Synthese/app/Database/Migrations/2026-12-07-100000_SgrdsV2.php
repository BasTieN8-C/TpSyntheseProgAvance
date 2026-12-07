<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * [v2] Évolutions du schéma (à lancer après BD/BD.sql : php spark migrate)
 *  - enseignant.photo          : utilisée par Profil::update mais absente de BD.sql (l'upload plantait)
 *  - enseignant.remember_token : hash du jeton "se souvenir de moi" (remplace le code en clair dans le cookie)
 *  - ds.commentaire            : commentaire de l'enseignant quand il n'y a pas de rattrapage (demandé par le sujet)
 */
class SgrdsV2 extends Migration
{
    public function up()
    {
        $this->forge->addColumn('enseignant', [
            'photo'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'remember_token' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
        ]);
        $this->forge->addColumn('ds', [
            'commentaire' => ['type' => 'TEXT', 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('enseignant', ['photo', 'remember_token']);
        $this->forge->dropColumn('ds', 'commentaire');
    }
}
