<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Enseignants de démonstration (mot de passe : pass123).
 */
class EnseignantSeeder extends Seeder
{
    public function run()
    {
        $data = [
            ['code' => 'de000000', 'nom' => 'Admin', 'prenom' => 'De', 'email' => 'de000000@etu.univ-lehavre.fr', 'fonction' => 'DE', 'password' => '$2y$12$1BXA5fAgqD.xeEc5jVJm4u.TzoSSCx8Iv7Aw08LnQRgAE0qNhBID.'],
            ['code' => 'lp000001', 'nom' => 'Le Pivert', 'prenom' => 'Phillipe', 'email' => 'lp000001@etu.univ-lehavre.fr', 'fonction' => 'ENS', 'password' => '$2y$12$1BXA5fAgqD.xeEc5jVJm4u.TzoSSCx8Iv7Aw08LnQRgAE0qNhBID.'],
            ['code' => 'bh000002', 'nom' => 'Boukachour', 'prenom' => 'Hadhoum', 'email' => 'bh000002@etu.univ-lehavre.fr', 'fonction' => 'ENS', 'password' => '$2y$12$1BXA5fAgqD.xeEc5jVJm4u.TzoSSCx8Iv7Aw08LnQRgAE0qNhBID.'],
            ['code' => 'za000003', 'nom' => 'Zahour', 'prenom' => 'Abderrazak', 'email' => 'za000003@etu.univ-lehavre.fr', 'fonction' => 'ENS', 'password' => '$2y$12$1BXA5fAgqD.xeEc5jVJm4u.TzoSSCx8Iv7Aw08LnQRgAE0qNhBID.'],
            ['code' => 'bj000004', 'nom' => 'Boukachour', 'prenom' => 'Jaouad', 'email' => 'bj000004@etu.univ-lehavre.fr', 'fonction' => 'ENS', 'password' => '$2y$12$1BXA5fAgqD.xeEc5jVJm4u.TzoSSCx8Iv7Aw08LnQRgAE0qNhBID.'],
            ['code' => 'lb000005', 'nom' => 'Legrix', 'prenom' => 'Bruno', 'email' => 'lb000005@etu.univ-lehavre.fr', 'fonction' => 'ENS', 'password' => '$2y$12$1BXA5fAgqD.xeEc5jVJm4u.TzoSSCx8Iv7Aw08LnQRgAE0qNhBID.'],
            ['code' => 'gq000006', 'nom' => 'Griette', 'prenom' => 'Quentin', 'email' => 'gq000006@etu.univ-lehavre.fr', 'fonction' => 'ENS', 'password' => '$2y$12$1BXA5fAgqD.xeEc5jVJm4u.TzoSSCx8Iv7Aw08LnQRgAE0qNhBID.'],
            ['code' => 'lq000007', 'nom' => 'Laffeach', 'prenom' => 'Quentin', 'email' => 'lq000007@etu.univ-lehavre.fr', 'fonction' => 'ENS', 'password' => '$2y$12$1BXA5fAgqD.xeEc5jVJm4u.TzoSSCx8Iv7Aw08LnQRgAE0qNhBID.'],
            ['code' => 'nl000008', 'nom' => 'Nivet', 'prenom' => 'Laurence', 'email' => 'nl000008@etu.univ-lehavre.fr', 'fonction' => 'ENS', 'password' => '$2y$12$1BXA5fAgqD.xeEc5jVJm4u.TzoSSCx8Iv7Aw08LnQRgAE0qNhBID.'],
        ];

        $this->db->table('enseignant')->insertBatch($data);
    }
}
