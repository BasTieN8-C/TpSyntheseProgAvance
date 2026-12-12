<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Ressources (matières) du BUT Informatique.
 */
class RessourceSeeder extends Seeder
{
    public function run()
    {
        $data = [
            ['coderessource' => 'R1.01', 'nomressource' => 'Initiation au developpement'],
            ['coderessource' => 'R1.02', 'nomressource' => 'Developpement interfaces Web'],
            ['coderessource' => 'R1.03', 'nomressource' => 'Introduction Architecture'],
            ['coderessource' => 'R1.04', 'nomressource' => 'Introduction Systeme'],
            ['coderessource' => 'R1.05', 'nomressource' => 'Introduction Base de donnees'],
            ['coderessource' => 'R1.06', 'nomressource' => 'Mathematiques discretes'],
            ['coderessource' => 'R1.07', 'nomressource' => 'Outils mathematiques fondamentaux'],
            ['coderessource' => 'R1.08', 'nomressource' => 'Gestion de projet et des organisations'],
            ['coderessource' => 'R1.09', 'nomressource' => 'Economie durable et numerique'],
            ['coderessource' => 'R1.10', 'nomressource' => 'Anglais Technique'],
            ['coderessource' => 'R1.11', 'nomressource' => 'Bases de la communication'],
            ['coderessource' => 'R1.12', 'nomressource' => 'Projet Professionnel et Personnel'],
            ['coderessource' => 'R2.01', 'nomressource' => 'Developpement oriente objets'],
            ['coderessource' => 'R2.02', 'nomressource' => 'Developpement d applications avec IHM'],
            ['coderessource' => 'R2.03', 'nomressource' => 'Qualite de developpement'],
            ['coderessource' => 'R2.04', 'nomressource' => 'Communication et fonctionnement bas niveau'],
            ['coderessource' => 'R2.05', 'nomressource' => 'Introduction aux services reseaux'],
            ['coderessource' => 'R2.06', 'nomressource' => 'Exploitation d une base de donnees'],
            ['coderessource' => 'R2.07', 'nomressource' => 'Graphes'],
            ['coderessource' => 'R2.08', 'nomressource' => 'Outils numeriques pour les statistiques'],
            ['coderessource' => 'R2.09', 'nomressource' => 'Methodes Numeriques'],
            ['coderessource' => 'R2.10', 'nomressource' => 'Gestion de projet et des organisations'],
            ['coderessource' => 'R2.11', 'nomressource' => 'Droit'],
            ['coderessource' => 'R2.12', 'nomressource' => 'Anglais dentreprise'],
            ['coderessource' => 'R2.13', 'nomressource' => 'Communication Technique'],
            ['coderessource' => 'R2.14', 'nomressource' => 'Projet Professionnel et Personnel'],
            ['coderessource' => 'R3.01', 'nomressource' => 'Developpement WEB'],
            ['coderessource' => 'R3.02', 'nomressource' => 'Developpement Efficace'],
            ['coderessource' => 'R3.03', 'nomressource' => 'Analyse'],
            ['coderessource' => 'R3.04', 'nomressource' => 'Qualite de developpement 3'],
            ['coderessource' => 'R3.05', 'nomressource' => 'Programmation Systeme'],
            ['coderessource' => 'R3.06', 'nomressource' => 'Architecture des reseaux'],
            ['coderessource' => 'R3.07', 'nomressource' => 'SQL dans un langage de programmation'],
            ['coderessource' => 'R3.08', 'nomressource' => 'Probabilites'],
            ['coderessource' => 'R3.09', 'nomressource' => 'Cryptographie et securite'],
            ['coderessource' => 'R3.10', 'nomressource' => 'Management des systemes dinformation'],
            ['coderessource' => 'R3.11', 'nomressource' => 'Droits des contrats et du numerique'],
            ['coderessource' => 'R3.12', 'nomressource' => 'Anglais 3'],
            ['coderessource' => 'R3.13', 'nomressource' => 'Communication professionnelle'],
            ['coderessource' => 'R3.14', 'nomressource' => 'PPP 3'],
            ['coderessource' => 'R4.01', 'nomressource' => 'Architecture logicielle'],
            ['coderessource' => 'R4.02', 'nomressource' => 'Qualite de developpement 4'],
            ['coderessource' => 'R4.03', 'nomressource' => 'Qualite et au dela du relationnel'],
            ['coderessource' => 'R4.04', 'nomressource' => 'Methodes d optimisation'],
            ['coderessource' => 'R4.05', 'nomressource' => 'Anglais 4'],
            ['coderessource' => 'R4.06', 'nomressource' => 'Communication interne'],
            ['coderessource' => 'R4.07', 'nomressource' => 'PPP 4'],
            ['coderessource' => 'R4.08', 'nomressource' => 'Virtualisation'],
            ['coderessource' => 'R4.09', 'nomressource' => 'Management avance des Systemes dinformation'],
            ['coderessource' => 'R4.10', 'nomressource' => 'Complement web'],
            ['coderessource' => 'R4.11', 'nomressource' => 'Developpement mobile'],
            ['coderessource' => 'R4.12', 'nomressource' => 'Automates'],
            ['coderessource' => 'R5.01', 'nomressource' => 'Initiation au management dune equipe de projet informatique'],
            ['coderessource' => 'R5.02', 'nomressource' => 'Projet Personnel et Professionnel'],
            ['coderessource' => 'R5.03', 'nomressource' => 'Politique de communication'],
            ['coderessource' => 'R5.04', 'nomressource' => 'Qualite algorithmique'],
            ['coderessource' => 'R5.05', 'nomressource' => 'Programmation avancee'],
            ['coderessource' => 'R5.06', 'nomressource' => 'Programmation multimedia'],
            ['coderessource' => 'R5.07', 'nomressource' => 'Automatisation de la chaine de production'],
            ['coderessource' => 'R5.08', 'nomressource' => 'Qualite de developpement'],
            ['coderessource' => 'R5.09', 'nomressource' => 'Virtualisation avancee'],
            ['coderessource' => 'R5.10', 'nomressource' => 'Nouveaux paradigmes de base de donnees'],
            ['coderessource' => 'R5.11', 'nomressource' => 'Methodes d optimisation pour laide a la decision'],
            ['coderessource' => 'R5.12', 'nomressource' => 'Modelisations mathematiques'],
            ['coderessource' => 'R5.13', 'nomressource' => 'Economie durable et numerique'],
            ['coderessource' => 'R5.14', 'nomressource' => 'Anglais'],
            ['coderessource' => 'R6.01', 'nomressource' => 'Initiation a lentrepreneuriat'],
            ['coderessource' => 'R6.02', 'nomressource' => 'Droit du numerique et de la propriete intellectuelle'],
            ['coderessource' => 'R6.03', 'nomressource' => 'Communication organisation et diffusion de linformation'],
            ['coderessource' => 'R6.04', 'nomressource' => 'Projet Personnel et Professionnel'],
            ['coderessource' => 'R6.05', 'nomressource' => 'Developpement avance'],
            ['coderessource' => 'R6.06', 'nomressource' => 'Maintenance applicative'],
        ];

        $this->db->table('ressource')->insertBatch($data);
    }
}
