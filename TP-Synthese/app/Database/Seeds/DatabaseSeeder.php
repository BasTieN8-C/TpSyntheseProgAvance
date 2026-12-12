<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Seeder principal : remplit toute la base dans l'ordre des clés étrangères.
 * Utilisation : php spark db:seed DatabaseSeeder
 */
class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call('SemestreSeeder');
        $this->call('RessourceSeeder');
        $this->call('EnseignantSeeder');
        $this->call('EtudiantSeeder');
        $this->call('EnseignantRessourceSeeder');
        $this->call('DsTestSeeder');
    }
}
