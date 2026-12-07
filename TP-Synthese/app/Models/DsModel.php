<?php

namespace App\Models;

use CodeIgniter\Model;

class DsModel extends Model
{
    protected $table = 'ds';
    protected $primaryKey = 'id_ds';
    protected $allowedFields = ['id_semestre', 'date_ds', 'duree_minutes', 'type_exam', 'coderessource', 'codeenseignant', 'etat', 'commentaire']; // [v2] commentaire

    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps = false;

    /**
     * Récupère la liste des DS avec pagination et filtres
     */
    public const ETATS = ['EN ATTENTE', 'PREVU', 'REFUSE', 'TERMINE'];

    public function getPaginatedDS(int $perPage, array $filters = [])
    {
        $this->applyListFilters($filters);

        $results = $this->paginate($perPage, 'default');

        foreach ($results as &$row) {
            $row['duree_formatee'] = $this->formatDuree($row['duree_minutes']);
        }

        return $results;
    }

    /**
     * [v2] Même liste que getPaginatedDS, sans pagination (export CSV).
     */
    public function getDSForExport(array $filters = []): array
    {
        $this->applyListFilters($filters);

        return $this->findAll();
    }

    /**
     * [v2] Requête + filtres extraits de getPaginatedDS pour être partagés avec l'export.
     */
    private function applyListFilters(array $filters): void
    {
        $this->select('
            ds.id_ds,
            ressource.coderessource,
            ressource.nomressource,
            enseignant.nom as enseignant_nom,
            enseignant.prenom as enseignant_prenom,
            ds.date_ds,
            ds.duree_minutes,
            ds.type_exam,
            semestre.code as semestre_code,
            ds.etat,  -- Ajouté ici
            (SELECT COUNT(*) FROM absence WHERE absence.id_ds = ds.id_ds) as nb_absences
        ');
        
        $this->join('ressource', 'ressource.coderessource = ds.coderessource');
        $this->join('enseignant', 'enseignant.code = ds.codeenseignant');
        $this->join('semestre', 'semestre.id_semestre = ds.id_semestre');

        if (!empty($filters['keyword'])) {
            $this->groupStart()
                 ->like('ressource.nomressource', $filters['keyword'])
                 ->orLike('enseignant.nom', $filters['keyword'])
                 ->orLike('ressource.coderessource', $filters['keyword'])
                 ->groupEnd();
        }

        if (!empty($filters['resource'])) {
            $this->where('ds.coderessource', $filters['resource']);
        }

        if (!empty($filters['semester'])) {
            $this->where('semestre.code', $filters['semester']);
        }

        if (!empty($filters['teacher'])) {
            $this->where('enseignant.nom', $filters['teacher']);
        }

        if (!empty($filters['date_debut'])) {
            $this->where('ds.date_ds >=', $filters['date_debut']);
        }

        if (!empty($filters['date_fin'])) {
            $this->where('ds.date_ds <=', $filters['date_fin']);
        }

        // [v2] filtre par état (valeur contrôlée : une valeur hors enum ferait planter PostgreSQL)
        if (in_array($filters['etat'] ?? '', self::ETATS, true)) {
            $this->where('ds.etat', $filters['etat']);
        }

        // [v2] filtre par étudiant absent (nom, prénom ou code) : consultation "par étudiant" du sujet
        if (!empty($filters['etudiant'])) {
            $kw = $this->db->escape('%' . $filters['etudiant'] . '%');
            $this->where("EXISTS (SELECT 1 FROM absence a JOIN etudiant e ON e.code = a.code
                          WHERE a.id_ds = ds.id_ds
                          AND (e.nom ILIKE {$kw} OR e.prenom ILIKE {$kw} OR e.code ILIKE {$kw}))", null, false);
        }

        $this->orderBy('ds.date_ds', 'DESC');
    }

    /**
     * Récupère un DS avec tous ses détails
     */
    public function getDsWithDetails(int $id)
    {
        $this->select('
            ds.id_ds,
            ds.date_ds,
            ds.duree_minutes,
            ds.type_exam,
            ds.etat,
            ds.commentaire,
            ressource.coderessource,
            ressource.nomressource,
            enseignant.code as enseignant_code,
            enseignant.nom as enseignant_nom,
            enseignant.prenom as enseignant_prenom,
            semestre.id_semestre,
            semestre.code as semestre_code
        ');
        
        $this->join('ressource', 'ressource.coderessource = ds.coderessource');
        $this->join('enseignant', 'enseignant.code = ds.codeenseignant');
        $this->join('semestre', 'semestre.id_semestre = ds.id_semestre');

        $result = $this->where('ds.id_ds', $id)->first();

        if ($result) {
            $result['duree_formatee'] = $this->formatDuree($result['duree_minutes']);
            $result['enseignant_complet'] = $result['enseignant_prenom'] . ' ' . $result['enseignant_nom'];
        }

        return $result;
    }

    /**
     * Crée un nouveau DS
     */
    public function createDs(array $data)
    {
        return $this->insert($data);
    }

    /**
     * Formate la durée en HH:MM
     */
    private function formatDuree(int $minutes): string
    {
        $heures = floor($minutes / 60);
        $mins = $minutes % 60;
        return sprintf('%02d:%02d', $heures, $mins);
    }
    
    /**
     * Met à jour un DS
     */
    public function updateDs(int $id, array $data)
    {
        $result = $this->update($id, $data);
        return $result !== false;
    }



    public function setEtat(int $idDs, string $etat)
    {
        if (empty($etat) || !is_string($etat)) {
            throw new \InvalidArgumentException('L\'état ne peut pas être vide et doit être une chaîne.');
        }

        if (!$idDs) {
            return false;
        }

        return $this->update($idDs, ['etat' => $etat]);
    }

    /**
     * [v2] Recalcule l'état des DS à partir de leurs rattrapages et absences.
     * Remplace updateEtatByRattrapageDate() + updateEtatByAbsences() qui faisaient 1 UPDATE par DS
     * à chaque affichage de la liste, et remettaient en PREVU un DS dont le rattrapage avait été annulé.
     */
    public function refreshEtats(): void
    {
        // DS sans aucun absent → pas de rattrapage nécessaire
        $this->db->query("UPDATE ds SET etat = 'REFUSE'
                          WHERE etat <> 'REFUSE'
                          AND NOT EXISTS (SELECT 1 FROM absence a WHERE a.id_ds = ds.id_ds)");

        // DS avec rattrapage actif : TERMINE si la date est passée, PREVU sinon
        $this->db->query("UPDATE ds SET etat = CASE WHEN r.date_rattrapage < CURRENT_DATE
                                                    THEN 'TERMINE'::etat ELSE 'PREVU'::etat END
                          FROM rattrapage r
                          WHERE r.id_ds = ds.id_ds AND r.etat <> 'REFUSE'");
    }

    /**
     * [v2] Rattrapage actif (non annulé) d'un DS, pour empêcher d'en créer deux.
     */
    public function hasActiveRattrapage(int $idDs): bool
    {
        return $this->db->table('rattrapage')
            ->where('id_ds', $idDs)
            ->where('etat !=', 'REFUSE')
            ->countAllResults() > 0;
    }
}
