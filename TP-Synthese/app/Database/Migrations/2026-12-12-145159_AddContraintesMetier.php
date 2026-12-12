<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Contraintes garanties par la base de données, quelle que soit la manière
 * dont les données sont écrites (NOT NULL, CHECK).
 * Les contraintes CHECK sont propres à PostgreSQL : on passe par des requêtes SQL.
 */
class AddContraintesMetier extends Migration
{
    /**
     * Contraintes CHECK : table => [nom de la contrainte => condition]
     */
    private array $checks = [
        'semestre' => [
            'chk_semestre_code' => "code IN ('S1', 'S2', 'S3', 'S4', 'S5', 'S6')",
        ],
        'ds' => [
            'chk_ds_duree' => 'duree_minutes > 0',
        ],
        'absence' => [
            'chk_absence_justifie' => 'absencejustifie IN (0, 1)',
            'chk_absence_rattrape' => 'rattrape IN (0, 1)',
        ],
        'rattrapage' => [
            'chk_rattrapage_duree'       => 'duree_minutes > 0',
            'chk_rattrapage_mail_envoye' => 'mail_envoye IN (0, 1)',
        ],
    ];

    public function up()
    {
        // L'e-mail sert à la connexion et aux notifications : il est obligatoire
        $this->db->query('ALTER TABLE enseignant ALTER COLUMN email SET NOT NULL');
        $this->db->query('ALTER TABLE etudiant ALTER COLUMN email SET NOT NULL');

        foreach ($this->checks as $table => $contraintes) {
            foreach ($contraintes as $nom => $condition) {
                $this->db->query("ALTER TABLE {$table} ADD CONSTRAINT {$nom} CHECK ({$condition})");
            }
        }
    }

    public function down()
    {
        foreach ($this->checks as $table => $contraintes) {
            foreach (array_keys($contraintes) as $nom) {
                $this->db->query("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$nom}");
            }
        }

        $this->db->query('ALTER TABLE etudiant ALTER COLUMN email DROP NOT NULL');
        $this->db->query('ALTER TABLE enseignant ALTER COLUMN email DROP NOT NULL');
    }
}
