<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

/**
 * DS, absences, rattrapages et étudiants convoqués aux rattrapages.
 */
class CreateDsRattrapage extends Migration
{
    public function up()
    {
        // Table ds
        $this->forge->addField([
            'id_ds' => [
                'type' => 'SERIAL',
            ],
            'id_semestre' => [
                'type' => 'INT',
            ],
            'date_ds' => [
                'type' => 'DATE',
            ],
            'duree_minutes' => [
                'type' => 'INT',
            ],
            'type_exam' => [
                'type' => 'type_exam',
            ],
            'coderessource' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
            ],
            'codeenseignant' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
            ],
            'etat' => [
                'type'    => 'etat',
                'default' => 'EN ATTENTE',
            ],
        ]);
        $this->forge->addKey('id_ds', true);
        $this->forge->addForeignKey('coderessource', 'ressource', 'coderessource', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('id_semestre', 'semestre', 'id_semestre', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('codeenseignant', 'enseignant', 'code', 'CASCADE', 'CASCADE');
        $this->forge->createTable('ds');

        // Table absence
        $this->forge->addField([
            'id_ds' => [
                'type' => 'INT',
            ],
            'code' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
            ],
            'absencejustifie' => [
                'type'    => 'SMALLINT',
                'default' => 0,
            ],
            'rattrape' => [
                'type'    => 'SMALLINT',
                'default' => 0,
            ],
        ]);
        $this->forge->addKey(['id_ds', 'code'], true);
        $this->forge->addForeignKey('id_ds', 'ds', 'id_ds', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('code', 'etudiant', 'code', 'CASCADE', 'CASCADE');
        $this->forge->createTable('absence');

        // Table rattrapage
        $this->forge->addField([
            'id_rattrapage' => [
                'type' => 'SERIAL',
            ],
            'id_ds' => [
                'type' => 'INT',
            ],
            'code' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
            ],
            'date_rattrapage' => [
                'type' => 'DATE',
            ],
            'duree_minutes' => [
                'type' => 'INT',
            ],
            'heure_debut' => [
                'type' => 'TIME',
                'null' => true,
            ],
            'etat' => [
                'type'    => 'etat',
                'default' => 'EN ATTENTE',
            ],
            'mail_envoye' => [
                'type'    => 'SMALLINT',
                'null'    => true,
                'default' => 0,
            ],
            'date_creation' => [
                'type'    => 'TIMESTAMP',
                'null'    => true,
                'default' => new RawSql('CURRENT_TIMESTAMP'),
            ],
            'salle' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
                'null'       => true,
            ],
            'type_exam' => [
                'type' => 'type_exam',
            ],
        ]);
        $this->forge->addKey('id_rattrapage', true);
        $this->forge->addForeignKey('id_ds', 'ds', 'id_ds', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('code', 'enseignant', 'code', 'CASCADE', 'CASCADE');
        $this->forge->createTable('rattrapage');

        // Table rattrapants
        $this->forge->addField([
            'id_rattrapage' => [
                'type' => 'INT',
            ],
            'codeetudiant' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
            ],
        ]);
        $this->forge->addKey(['id_rattrapage', 'codeetudiant'], true);
        $this->forge->addForeignKey('id_rattrapage', 'rattrapage', 'id_rattrapage', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('codeetudiant', 'etudiant', 'code', 'CASCADE', 'CASCADE');
        $this->forge->createTable('rattrapants');
    }

    public function down()
    {
        $this->forge->dropTable('rattrapants', true);
        $this->forge->dropTable('rattrapage', true);
        $this->forge->dropTable('absence', true);
        $this->forge->dropTable('ds', true);
    }
}
