<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * TP13 : chemin de la photo de profil de l'enseignant (ex. uploads/photos/xxx.jpg).
 * NULL = pas de photo, l'image par défaut est alors affichée.
 */
class AjouterPhotoEnseignant extends Migration
{
    public function up()
    {
        $this->forge->addColumn('enseignant', [
            'photo' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('enseignant', 'photo');
    }
}
