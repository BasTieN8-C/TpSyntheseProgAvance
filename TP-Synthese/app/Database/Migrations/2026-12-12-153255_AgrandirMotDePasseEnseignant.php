<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Le hachage par défaut (password_hash) peut évoluer et produire des empreintes plus longues :
 * on prévoit VARCHAR(255) pour le mot de passe et pour l'empreinte du jeton de réinitialisation.
 */
class AgrandirMotDePasseEnseignant extends Migration
{
    public function up()
    {
        $this->db->query('ALTER TABLE enseignant ALTER COLUMN password TYPE VARCHAR(255)');
        $this->db->query('ALTER TABLE enseignant ALTER COLUMN reset_token TYPE VARCHAR(255)');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE enseignant ALTER COLUMN reset_token TYPE VARCHAR(100)');
        $this->db->query('ALTER TABLE enseignant ALTER COLUMN password TYPE VARCHAR(100)');
    }
}
