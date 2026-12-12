<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Jeu de test : DS, absences et rattrapages.
 * À lancer après les autres seeders (dépend des semestres, ressources, enseignants et étudiants).
 */
class DsTestSeeder extends Seeder
{
    public function run()
    {
        // DS (id_ds 1 à 6 attribués par la séquence SERIAL)
        $this->db->table('ds')->insertBatch([
            ['id_semestre' => 1, 'date_ds' => '2025-10-15 09:00:00', 'duree_minutes' => 120, 'type_exam' => 'PAPIER', 'coderessource' => 'R1.01', 'codeenseignant' => 'lp000001', 'etat' => 'EN ATTENTE'],
            ['id_semestre' => 1, 'date_ds' => '2025-10-20 14:00:00', 'duree_minutes' => 90, 'type_exam' => 'ORAL', 'coderessource' => 'R1.02', 'codeenseignant' => 'bh000002', 'etat' => 'EN ATTENTE'],
            ['id_semestre' => 1, 'date_ds' => '2026-01-10 10:00:00', 'duree_minutes' => 180, 'type_exam' => 'PAPIER', 'coderessource' => 'R1.03', 'codeenseignant' => 'za000003', 'etat' => 'EN ATTENTE'],
            ['id_semestre' => 1, 'date_ds' => '2026-01-15 13:30:00', 'duree_minutes' => 60, 'type_exam' => 'ORAL', 'coderessource' => 'R1.04', 'codeenseignant' => 'bj000004', 'etat' => 'EN ATTENTE'],
            ['id_semestre' => 1, 'date_ds' => '2026-05-05 09:00:00', 'duree_minutes' => 150, 'type_exam' => 'PAPIER', 'coderessource' => 'R1.05', 'codeenseignant' => 'lb000005', 'etat' => 'EN ATTENTE'],
            ['id_semestre' => 1, 'date_ds' => '2026-05-10 11:00:00', 'duree_minutes' => 120, 'type_exam' => 'ORAL', 'coderessource' => 'R1.06', 'codeenseignant' => 'gq000006', 'etat' => 'EN ATTENTE'],
        ]);

        // Absences aux DS
        $this->db->table('absence')->insertBatch([
            ['code' => 'ma000001', 'id_ds' => 1, 'absencejustifie' => 0],
            ['code' => 'db000002', 'id_ds' => 1, 'absencejustifie' => 1],
            ['code' => 'cc000003', 'id_ds' => 2, 'absencejustifie' => 0],
            ['code' => 'rs000004', 'id_ds' => 2, 'absencejustifie' => 0],
            ['code' => 'ee000005', 'id_ds' => 3, 'absencejustifie' => 1],
            ['code' => 'tg000006', 'id_ds' => 3, 'absencejustifie' => 0],
            ['code' => 'ms000007', 'id_ds' => 4, 'absencejustifie' => 0],
            ['code' => 'ph000008', 'id_ds' => 4, 'absencejustifie' => 1],
            ['code' => 'li000009', 'id_ds' => 5, 'absencejustifie' => 0],
            ['code' => 'cj000010', 'id_ds' => 6, 'absencejustifie' => 0],
        ]);

        // Rattrapages programmés
        $this->db->table('rattrapage')->insertBatch([
            ['id_ds' => 1, 'code' => 'lp000001', 'date_rattrapage' => '2025-11-01', 'duree_minutes' => 120, 'heure_debut' => '09:00:00', 'etat' => 'PREVU', 'mail_envoye' => 0, 'salle' => 'S101', 'type_exam' => 'PAPIER'],
            ['id_ds' => 2, 'code' => 'bh000002', 'date_rattrapage' => '2025-11-05', 'duree_minutes' => 90, 'heure_debut' => '14:00:00', 'etat' => 'PREVU', 'mail_envoye' => 0, 'salle' => 'S102', 'type_exam' => 'ORAL'],
            ['id_ds' => 3, 'code' => 'za000003', 'date_rattrapage' => '2026-01-25', 'duree_minutes' => 180, 'heure_debut' => '10:00:00', 'etat' => 'PREVU', 'mail_envoye' => 0, 'salle' => 'S103', 'type_exam' => 'PAPIER'],
            ['id_ds' => 4, 'code' => 'bj000004', 'date_rattrapage' => '2026-01-30', 'duree_minutes' => 60, 'heure_debut' => '13:30:00', 'etat' => 'PREVU', 'mail_envoye' => 0, 'salle' => 'S104', 'type_exam' => 'ORAL'],
            ['id_ds' => 5, 'code' => 'lb000005', 'date_rattrapage' => '2026-05-20', 'duree_minutes' => 150, 'heure_debut' => '09:00:00', 'etat' => 'PREVU', 'mail_envoye' => 0, 'salle' => 'S105', 'type_exam' => 'PAPIER'],
            ['id_ds' => 6, 'code' => 'gq000006', 'date_rattrapage' => '2026-05-25', 'duree_minutes' => 120, 'heure_debut' => '11:00:00', 'etat' => 'PREVU', 'mail_envoye' => 0, 'salle' => 'S106', 'type_exam' => 'ORAL'],
        ]);
    }
}
