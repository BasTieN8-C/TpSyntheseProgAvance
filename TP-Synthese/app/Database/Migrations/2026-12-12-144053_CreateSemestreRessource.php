<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tables de référence : semestres et ressources.
 */
class CreateSemestreRessource extends Migration
{
    public function up()
    {
        // Table semestre
        $this->forge->addField([
            'id_semestre' => [
                'type' => 'SERIAL',
            ],
            'code' => [
                'type'       => 'VARCHAR',
                'constraint' => 2,
                'unique'     => true,
            ],
            'annee' => [
                'type'       => 'VARCHAR',
                'constraint' => 15,
            ],
        ]);
        $this->forge->addKey('id_semestre', true);
        $this->forge->createTable('semestre');

        // Table ressource
        $this->forge->addField([
            'coderessource' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
            ],
            'nomressource' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
        ]);
        $this->forge->addKey('coderessource', true);
        $this->forge->createTable('ressource');
    }

    public function down()
    {
        $this->forge->dropTable('ressource', true);
        $this->forge->dropTable('semestre', true);
    }
}
