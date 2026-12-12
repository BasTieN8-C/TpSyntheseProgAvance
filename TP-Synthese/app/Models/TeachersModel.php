<?php

namespace App\Models;

use CodeIgniter\Model;

class TeachersModel extends Model
{
    protected $table = 'enseignant';
    protected $primaryKey = 'code';
    protected $allowedFields = ['code', 'nom', 'prenom', 'email', 'password', 'fonction', 'reset_token', 'reset_expires', 'photo'];
    protected $useAutoIncrement = false;

    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps = false;

    public function getAllTeachersByResources($resourceId)
    {
        return $this->select('enseignant.code, enseignant.nom')
                    ->join('ds d', 'd.codeenseignant = enseignant.code')
                    ->where('d.coderessource', $resourceId)
                    ->findAll();
    }

    /**
     * Récupère tous les professeurs pour un dropdown
     */
    public function getAllTeachersForDropdown(): array
    {
        $teachers = $this->select('code, nom, prenom')->orderBy('nom', 'ASC')->findAll();
        $dropdown = [];
        foreach ($teachers as $teacher) {
            $dropdown[$teacher['code']] = $teacher['prenom'] . ' ' . $teacher['nom'];
        }
        return $dropdown;
    }

    /**
     * Récupère tous les noms de professeurs pour la validation
     */
    public function getAllTeacherNames(): array
    {
        $teachers = $this->select('nom')->findAll();
        return array_column($teachers, 'nom');
    }

    /**
     * Récupère le code d'un professeur par son nom
     */
    public function getCodeByName(string $name): ?string
    {
        $teacher = $this->where('nom', $name)->first();
        return $teacher ? $teacher['code'] : null;
    }

    /**
     * Récupère les professeurs par ressource pour un dropdown
     */
    public function getTeachersByResourceForDropdown(string $resourceCode): array
    {
        $teachers = $this->getTeachersByResourceCode($resourceCode);
        
        if (empty($teachers)) {
            return $this->getAllTeachersForDropdown();
        }
        
        $dropdown = [];
        foreach ($teachers as $teacher) {
            $dropdown[$teacher['code']] = $teacher['prenom'] . ' ' . $teacher['nom'];
        }
        return $dropdown;
    }

    /**
     * Récupère les professeurs par ressource pour AJAX
     */
    public function getTeachersByResourceForAjax(string $resourceCode): array
    {
        $teachers = $this->getAllTeachersByResources($resourceCode);
        
        if (empty($teachers)) {
            $teachers = $this->findAll();
        }
        
        $result = [];
        foreach ($teachers as $teacher) {
            $result[] = [
                'nom' => $teacher['nom'],
                'prenom' => $teacher['prenom'] ?? '',
                'fullname' => ($teacher['prenom'] ?? '') . ' ' . $teacher['nom']
            ];
        }
        return $result;
    }

    /**
     * Crée un jeton de réinitialisation du mot de passe pour un enseignant.
     * Seule l'empreinte SHA-256 du jeton est enregistrée en base :
     * le jeton en clair n'existe que dans le lien envoyé par e-mail.
     */
    public function creerJetonReinitialisation(string $code, int $dureeSecondes = HOUR): string
    {
        $jeton = bin2hex(random_bytes(32));

        $this->update($code, [
            'reset_token'   => hash('sha256', $jeton),
            'reset_expires' => date('Y-m-d H:i:s', time() + $dureeSecondes),
        ]);

        return $jeton;
    }

    /**
     * Retourne l'enseignant correspondant à un jeton de réinitialisation non expiré, ou null.
     */
    public function trouverParJeton(string $jeton): ?array
    {
        return $this->where('reset_token', hash('sha256', $jeton))
                    ->where('reset_expires >', date('Y-m-d H:i:s'))
                    ->first();
    }

    /**
     * Enregistre un nouveau mot de passe haché et invalide le jeton de réinitialisation.
     */
    public function changerMotDePasse(string $code, string $motDePasse): bool
    {
        return $this->update($code, [
            'password'      => password_hash($motDePasse, PASSWORD_DEFAULT),
            'reset_token'   => null,
            'reset_expires' => null,
        ]);
    }

    public function getEmailByCode(string $code): ?string
    {
        $teacher = $this->where('code', $code)->first();
        return $teacher ? $teacher['email'] : null;
    }
    
    public function getTeachersByResourceCode(string $resourceCode): array
    {
        return $this->select('enseignant.code, enseignant.nom, enseignant.prenom')
                    ->join('enseignant_ressource er', 'er.codeenseignant = enseignant.code')
                    ->where('er.coderessource', $resourceCode)
                    ->findAll();
    }

    public function getResourcesByTeacher(string $teacherCode): array
    {
        $builder = $this->db->table('enseignant_ressource');
        $builder->select('ressource.coderessource, ressource.nomressource');
        $builder->join('ressource', 'ressource.coderessource = enseignant_ressource.coderessource');
        $builder->where('enseignant_ressource.codeenseignant', $teacherCode);

        return $builder->get()->getResultArray();
    }

    public function addResourceToTeacher(string $teacherCode, string $resourceCode): bool
    {
        return $this->db->table('enseignant_ressource')->insert([
            'codeenseignant' => $teacherCode,
            'coderessource' => $resourceCode,
        ]);
    }

    public function removeResourceFromTeacher(string $teacherCode, string $resourceCode): bool
    {
        return $this->db->table('enseignant_ressource')
            ->where('codeenseignant', $teacherCode)
            ->where('coderessource', $resourceCode)
            ->delete();
    }

    public function getResourcesByTeacherGroupedBySemester(string $teacherCode): array
    {
        $builder = $this->db->table('enseignant_ressource er');
        $builder->select('semestre.code as semestre_code, ressource.coderessource, ressource.nomressource');
        $builder->join('ressource', 'ressource.coderessource = er.coderessource');
        $builder->join('ds', 'ds.coderessource = ressource.coderessource'); // pour lier ressource à semestre via DS
        $builder->join('semestre', 'semestre.id_semestre = ds.id_semestre');
        $builder->where('er.codeenseignant', $teacherCode);
        $builder->orderBy('semestre.code', 'ASC');
        $builder->orderBy('ressource.coderessource', 'ASC');

        $resources = $builder->get()->getResultArray();

        // Regrouper par semestre
        $grouped = [];
        foreach ($resources as $res) {
            $grouped[$res['semestre_code']][] = $res;
        }

        return $grouped;
    }

    public function getAllTeacherCodes(): array
    {
        $teachers = $this->select('code')->findAll();
        return array_column($teachers, 'code');
    }

    /**
     * Liste paginée et filtrée des enseignants pour l'espace Gestion
     */
    public function getPaginatedTeachers(int $perPage, ?string $keyword = null, ?string $fonction = null): array
    {
        $this->select('code, nom, prenom, email, fonction');

        if (!empty($keyword)) {
            $this->groupStart()
                 ->like('code', $keyword, 'both', null, true)
                 ->orLike('nom', $keyword, 'both', null, true)
                 ->orLike('prenom', $keyword, 'both', null, true)
                 ->orLike('email', $keyword, 'both', null, true)
                 ->groupEnd();
        }

        if (!empty($fonction)) {
            $this->where('fonction', $fonction);
        }

        $this->orderBy('nom', 'ASC')->orderBy('prenom', 'ASC');

        return $this->paginate($perPage, 'default');
    }

    /**
     * Liste des enseignants indexée par code pour les formulaires (assignation DS, etc.)
     */
    public function getTeachersCodeDropdown(): array
    {
        $teachers = $this->select('code, nom, prenom, fonction')
                         ->orderBy('nom', 'ASC')
                         ->orderBy('prenom', 'ASC')
                         ->findAll();

        $dropdown = [];
        foreach ($teachers as $teacher) {
            $dropdown[$teacher['code']] = strtoupper($teacher['nom']) . ' ' . ucfirst($teacher['prenom']) . ' (' . $teacher['code'] . ')';
        }

        return $dropdown;
    }

    /**
     * Codes des ressources associées à un enseignant
     */
    public function getResourceCodesByTeacher(string $teacherCode): array
    {
        $rows = $this->db->table('enseignant_ressource')
                         ->select('coderessource')
                         ->where('codeenseignant', $teacherCode)
                         ->get()
                         ->getResultArray();

        return array_column($rows, 'coderessource');
    }

    /**
     * Codes des enseignants associés à une ressource
     */
    public function getTeacherCodesByResource(string $resourceCode): array
    {
        $rows = $this->db->table('enseignant_ressource')
                         ->select('codeenseignant')
                         ->where('coderessource', $resourceCode)
                         ->get()
                         ->getResultArray();

        return array_column($rows, 'codeenseignant');
    }

    /**
     * Synchronise les enseignants associés à une ressource
     */
    public function syncTeachersForResource(string $resourceCode, array $teacherCodes): void
    {
        $table = $this->db->table('enseignant_ressource');
        $table->where('coderessource', $resourceCode)->delete();

        $uniqueCodes = array_values(array_unique(array_filter($teacherCodes)));
        foreach ($uniqueCodes as $teacherCode) {
            $table->insert([
                'codeenseignant' => $teacherCode,
                'coderessource'  => $resourceCode,
            ]);
        }
    }

    /**
     * Synchronise les ressources associées à un enseignant
     */
    public function syncResourcesForTeacher(string $teacherCode, array $resourceCodes): void
    {
        $table = $this->db->table('enseignant_ressource');
        $table->where('codeenseignant', $teacherCode)->delete();

        $uniqueCodes = array_values(array_unique(array_filter($resourceCodes)));
        foreach ($uniqueCodes as $resourceCode) {
            $table->insert([
                'codeenseignant' => $teacherCode,
                'coderessource'  => $resourceCode,
            ]);
        }
    }

    /**
     * Vérifie si l'enseignant est référencé par un DS ou un rattrapage
     */
    public function hasLinkedRecords(string $teacherCode): bool
    {
        $dsCount = $this->db->table('ds')->where('codeenseignant', $teacherCode)->countAllResults();
        if ($dsCount > 0) {
            return true;
        }

        $rattrapageCount = $this->db->table('rattrapage')->where('code', $teacherCode)->countAllResults();
        return $rattrapageCount > 0;
    }

    /**
     * Supprime un enseignant et ses associations de ressources
     */
    public function deleteTeacherAndLinks(string $teacherCode): bool
    {
        $this->db->table('enseignant_ressource')->where('codeenseignant', $teacherCode)->delete();
        return (bool) $this->delete($teacherCode);
    }
}
