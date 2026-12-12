<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Types énumérés PostgreSQL utilisés par les tables de l'application.
 * Forge ne sait pas créer de type ENUM : on passe par une requête SQL (spécificité PostgreSQL).
 */
class CreateEnumTypes extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TYPE fonction AS ENUM ('ENS', 'DE')");
        $this->db->query("CREATE TYPE type_exam AS ENUM ('MACHINE', 'ORAL', 'PAPIER')");
        $this->db->query("CREATE TYPE etat AS ENUM ('PREVU', 'REFUSE', 'TERMINE', 'EN ATTENTE')");
    }

    public function down()
    {
        $this->db->query('DROP TYPE IF EXISTS etat');
        $this->db->query('DROP TYPE IF EXISTS type_exam');
        $this->db->query('DROP TYPE IF EXISTS fonction');
    }
}
