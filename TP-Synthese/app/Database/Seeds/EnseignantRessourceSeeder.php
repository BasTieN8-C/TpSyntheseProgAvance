<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Liaison enseignant <-> ressource.
 */
class EnseignantRessourceSeeder extends Seeder
{
    public function run()
    {
        $data = [
            ['codeenseignant' => 'lp000001', 'coderessource' => 'R1.01'],
            ['codeenseignant' => 'bh000002', 'coderessource' => 'R1.02'],
            ['codeenseignant' => 'za000003', 'coderessource' => 'R1.03'],
            ['codeenseignant' => 'bj000004', 'coderessource' => 'R1.04'],
            ['codeenseignant' => 'bh000002', 'coderessource' => 'R1.05'],
            ['codeenseignant' => 'lb000005', 'coderessource' => 'R1.06'],
            ['codeenseignant' => 'gq000006', 'coderessource' => 'R1.07'],
            ['codeenseignant' => 'lq000007', 'coderessource' => 'R1.08'],
            ['codeenseignant' => 'lq000007', 'coderessource' => 'R1.09'],
            ['codeenseignant' => 'nl000008', 'coderessource' => 'R1.11'],
            ['codeenseignant' => 'lp000001', 'coderessource' => 'R2.01'],
            ['codeenseignant' => 'lp000001', 'coderessource' => 'R2.02'],
            ['codeenseignant' => 'lp000001', 'coderessource' => 'R2.03'],
            ['codeenseignant' => 'lb000005', 'coderessource' => 'R2.04'],
            ['codeenseignant' => 'lb000005', 'coderessource' => 'R2.05'],
            ['codeenseignant' => 'lb000005', 'coderessource' => 'R2.07'],
            ['codeenseignant' => 'gq000006', 'coderessource' => 'R2.09'],
            ['codeenseignant' => 'lq000007', 'coderessource' => 'R2.10'],
            ['codeenseignant' => 'lq000007', 'coderessource' => 'R2.11'],
        ];

        $this->db->table('enseignant_ressource')->insertBatch($data);
    }
}
