<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Personnes : enseignants, étudiants et liaison enseignant <-> ressource.
 * L'héritage PostgreSQL (INHERITS personne) n'est pas reproduit : Forge ne le gère pas
 * et il empêche les contraintes UNIQUE / clés primaires de s'appliquer sur la table mère.
 */
class CreateEnseignantEtudiant extends Migration
{
    public function up()
    {
        // Table enseignant
        $this->forge->addField([
            'code' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
            ],
            'nom' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'prenom' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'email' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'unique'     => true,
            ],
            'password' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'fonction' => [
                'type'    => 'fonction',
                'default' => 'ENS',
            ],
            'reset_token' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'reset_expires' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('code', true);
        $this->forge->createTable('enseignant');

        // Table etudiant
        $this->forge->addField([
            'code' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
            ],
            'nom' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'prenom' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'email' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'unique'     => true,
            ],
            'classe' => [
                'type'       => 'VARCHAR',
                'constraint' => 5,
                'null'       => true,
            ],
            'id_semestre' => [
                'type' => 'INT',
            ],
        ]);
        $this->forge->addKey('code', true);
        $this->forge->addForeignKey('id_semestre', 'semestre', 'id_semestre', 'CASCADE', 'CASCADE');
        $this->forge->createTable('etudiant');

        // Table enseignant_ressource
        $this->forge->addField([
            'codeenseignant' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
            ],
            'coderessource' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
            ],
        ]);
        $this->forge->addKey(['codeenseignant', 'coderessource'], true);
        $this->forge->addForeignKey('codeenseignant', 'enseignant', 'code', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('coderessource', 'ressource', 'coderessource', 'CASCADE', 'CASCADE');
        $this->forge->createTable('enseignant_ressource');
    }

    public function down()
    {
        $this->forge->dropTable('enseignant_ressource', true);
        $this->forge->dropTable('etudiant', true);
        $this->forge->dropTable('enseignant', true);
    }
}
