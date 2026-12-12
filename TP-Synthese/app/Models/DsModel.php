<?php

namespace App\Models;

use CodeIgniter\Model;

class DsModel extends Model
{
    protected $table = 'ds';
    protected $primaryKey = 'id_ds';
    protected $allowedFields = ['id_semestre', 'date_ds', 'duree_minutes', 'type_exam', 'coderessource', 'codeenseignant', 'etat'];

    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps = false;

    /**
     * Récupère la liste des DS avec pagination et filtres
     */
    public function getPaginatedDS(int $perPage, array $filters = [])
    {
        $this->select('
            ds.id_ds,
            ds.codeenseignant,
            ressource.coderessource,
            ressource.nomressource,
            enseignant.nom as enseignant_nom,
            enseignant.prenom as enseignant_prenom,
            ds.date_ds,
            ds.duree_minutes,
            ds.type_exam,
            semestre.code as semestre_code,
            (SELECT COUNT(*) FROM absence WHERE absence.id_ds = ds.id_ds) as nb_absences
        ');
        $this->select($this->etatCalcule(), false);
        
        $this->join('ressource', 'ressource.coderessource = ds.coderessource');
        $this->join('enseignant', 'enseignant.code = ds.codeenseignant');
        $this->join('semestre', 'semestre.id_semestre = ds.id_semestre');

        if (!empty($filters['keyword'])) {
            $this->groupStart()
                 ->like('ressource.nomressource', $filters['keyword'], 'both', null, true)
                 ->orLike('enseignant.nom', $filters['keyword'], 'both', null, true)
                 ->orLike('ressource.coderessource', $filters['keyword'], 'both', null, true)
                 ->groupEnd();
        }

        if (!empty($filters['resource'])) {
            $this->where('ds.coderessource', $filters['resource']);
        }

        if (!empty($filters['semester'])) {
            $this->where('semestre.code', $filters['semester']);
        }

        if (!empty($filters['teacher'])) {
            $this->where('ds.codeenseignant', $filters['teacher']);
        }

        if (!empty($filters['date_debut'])) {
            $this->where('ds.date_ds >=', $filters['date_debut']);
        }

        if (!empty($filters['date_fin'])) {
            $this->where('ds.date_ds <=', $filters['date_fin']);
        }

        $this->orderBy('ds.date_ds', 'DESC');

        $results = $this->paginate($perPage, 'default');

        foreach ($results as &$row) {
            $row['duree_formatee'] = $this->formatDuree($row['duree_minutes']);
        }

        return $results;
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
            ressource.coderessource,
            ressource.nomressource,
            enseignant.code as enseignant_code,
            enseignant.nom as enseignant_nom,
            enseignant.prenom as enseignant_prenom,
            semestre.id_semestre,
            semestre.code as semestre_code
        ');
        $this->select($this->etatCalcule(), false);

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
     * État affiché d'un DS, calculé à la lecture (aucune écriture lors d'un affichage).
     * L'état stocké est modifié uniquement par les actions (création, rattrapage, refus) ;
     * un DS dont le rattrapage prévu est passé est affiché TERMINE.
     */
    private function etatCalcule(): string
    {
        return "CASE WHEN ds.etat = 'PREVU' AND EXISTS (
                    SELECT 1 FROM rattrapage r
                    WHERE r.id_ds = ds.id_ds
                      AND r.etat = 'PREVU'
                      AND r.date_rattrapage < CURRENT_DATE
                ) THEN 'TERMINE' ELSE ds.etat::text END AS etat";
    }
    
}
