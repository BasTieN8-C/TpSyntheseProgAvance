<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Étudiants de démonstration (semestres 1, 3 et 5).
 */
class EtudiantSeeder extends Seeder
{
    public function run()
    {
        $data = [
            ['code' => 'ma000001', 'nom' => 'Martin', 'prenom' => 'Alice', 'email' => 'ma000001@etu.univ-lehavre.fr', 'classe' => 'A1', 'id_semestre' => 1],
            ['code' => 'db000002', 'nom' => 'Dufour', 'prenom' => 'Bob', 'email' => 'db000002@etu.univ-lehavre.fr', 'classe' => 'A1', 'id_semestre' => 1],
            ['code' => 'cc000003', 'nom' => 'Clement', 'prenom' => 'Claire', 'email' => 'cc000003@etu.univ-lehavre.fr', 'classe' => 'B1', 'id_semestre' => 1],
            ['code' => 'rs000004', 'nom' => 'Rousseau', 'prenom' => 'Samuel', 'email' => 'rs000004@etu.univ-lehavre.fr', 'classe' => 'B1', 'id_semestre' => 1],
            ['code' => 'ee000005', 'nom' => 'Evans', 'prenom' => 'Eva', 'email' => 'ee000005@etu.univ-lehavre.fr', 'classe' => 'C1', 'id_semestre' => 1],
            ['code' => 'tg000006', 'nom' => 'Tanguy', 'prenom' => 'Guillaume', 'email' => 'tg000006@etu.univ-lehavre.fr', 'classe' => 'C2', 'id_semestre' => 1],
            ['code' => 'ms000007', 'nom' => 'Moreau', 'prenom' => 'Sophie', 'email' => 'ms000007@etu.univ-lehavre.fr', 'classe' => 'B2', 'id_semestre' => 1],
            ['code' => 'ph000008', 'nom' => 'Petit', 'prenom' => 'Hugo', 'email' => 'ph000008@etu.univ-lehavre.fr', 'classe' => 'A2', 'id_semestre' => 1],
            ['code' => 'li000009', 'nom' => 'Leroy', 'prenom' => 'Isabelle', 'email' => 'li000009@etu.univ-lehavre.fr', 'classe' => 'B2', 'id_semestre' => 1],
            ['code' => 'cj000010', 'nom' => 'Carpentier', 'prenom' => 'Julien', 'email' => 'cj000010@etu.univ-lehavre.fr', 'classe' => 'A2', 'id_semestre' => 1],
            ['code' => 'dl000011', 'nom' => 'Delacroix', 'prenom' => 'Laura', 'email' => 'dl000011@etu.univ-lehavre.fr', 'classe' => 'E1', 'id_semestre' => 3],
            ['code' => 'vt000012', 'nom' => 'Vuitton', 'prenom' => 'Thomas', 'email' => 'vt000012@etu.univ-lehavre.fr', 'classe' => 'E1', 'id_semestre' => 3],
            ['code' => 'mn000013', 'nom' => 'Morel', 'prenom' => 'Nina', 'email' => 'mn000013@etu.univ-lehavre.fr', 'classe' => 'F1', 'id_semestre' => 3],
            ['code' => 'cb000014', 'nom' => 'Carre', 'prenom' => 'Benoit', 'email' => 'cb000014@etu.univ-lehavre.fr', 'classe' => 'F2', 'id_semestre' => 3],
            ['code' => 'jr000015', 'nom' => 'Jacquet', 'prenom' => 'Raphael', 'email' => 'jr000015@etu.univ-lehavre.fr', 'classe' => 'G1', 'id_semestre' => 3],
            ['code' => 'sb000016', 'nom' => 'Sorel', 'prenom' => 'Baptiste', 'email' => 'sb000016@etu.univ-lehavre.fr', 'classe' => 'G2', 'id_semestre' => 3],
            ['code' => 'lc000017', 'nom' => 'Lemoine', 'prenom' => 'Clara', 'email' => 'lc000017@etu.univ-lehavre.fr', 'classe' => 'E2', 'id_semestre' => 3],
            ['code' => 'md000018', 'nom' => 'Martel', 'prenom' => 'David', 'email' => 'md000018@etu.univ-lehavre.fr', 'classe' => 'F2', 'id_semestre' => 3],
            ['code' => 'hp000019', 'nom' => 'Hubert', 'prenom' => 'Paul', 'email' => 'hp000019@etu.univ-lehavre.fr', 'classe' => 'G2', 'id_semestre' => 3],
            ['code' => 'nf000020', 'nom' => 'Nicolas', 'prenom' => 'Fanny', 'email' => 'nf000020@etu.univ-lehavre.fr', 'classe' => 'E2', 'id_semestre' => 3],
            ['code' => 'kr000021', 'nom' => 'Klein', 'prenom' => 'Raphael', 'email' => 'kr000021@etu.univ-lehavre.fr', 'classe' => 'K1', 'id_semestre' => 5],
            ['code' => 'ls000022', 'nom' => 'Leroux', 'prenom' => 'Sophie', 'email' => 'ls000022@etu.univ-lehavre.fr', 'classe' => 'K2', 'id_semestre' => 5],
            ['code' => 'mb000023', 'nom' => 'Moreau', 'prenom' => 'Bastien', 'email' => 'mb000023@etu.univ-lehavre.fr', 'classe' => 'L1', 'id_semestre' => 5],
            ['code' => 'cd000024', 'nom' => 'Charpentier', 'prenom' => 'Delphine', 'email' => 'cd000024@etu.univ-lehavre.fr', 'classe' => 'L2', 'id_semestre' => 5],
            ['code' => 'nf000025', 'nom' => 'Neymar', 'prenom' => 'Florence', 'email' => 'nf000025@etu.univ-lehavre.fr', 'classe' => 'K1', 'id_semestre' => 5],
            ['code' => 'gr000026', 'nom' => 'Gros', 'prenom' => 'Romain', 'email' => 'gr000026@etu.univ-lehavre.fr', 'classe' => 'L1', 'id_semestre' => 5],
            ['code' => 'vl000027', 'nom' => 'Valentin', 'prenom' => 'Lise', 'email' => 'vl000027@etu.univ-lehavre.fr', 'classe' => 'K2', 'id_semestre' => 5],
            ['code' => 'jm000028', 'nom' => 'Jacques', 'prenom' => 'Maxime', 'email' => 'jm000028@etu.univ-lehavre.fr', 'classe' => 'L2', 'id_semestre' => 5],
            ['code' => 'pa000029', 'nom' => 'Petit', 'prenom' => 'Aurélie', 'email' => 'pa000029@etu.univ-lehavre.fr', 'classe' => 'L2', 'id_semestre' => 5],
            ['code' => 'bc000030', 'nom' => 'Bernard', 'prenom' => 'Claire', 'email' => 'bc000030@etu.univ-lehavre.fr', 'classe' => 'K2', 'id_semestre' => 5],
        ];

        $this->db->table('etudiant')->insertBatch($data);
    }
}
