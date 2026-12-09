<?php

namespace App\Controllers;

use App\Models\DsModel;
use App\Models\RessourceModel;
use App\Models\SemestersModel;
use App\Models\StudentsModel;
use App\Models\TeachersModel;

class Gestion extends BaseController
{
    protected TeachersModel $teacherModel;
    protected StudentsModel $studentModel;
    protected DsModel $dsModel;
    protected RessourceModel $resourceModel;
    protected SemestersModel $semesterModel;
    protected Auth $authController;

    public function __construct()
    {
        helper(['form']);

        $this->teacherModel   = new TeachersModel();
        $this->studentModel   = new StudentsModel();
        $this->dsModel        = new DsModel();
        $this->resourceModel  = new RessourceModel();
        $this->semesterModel  = new SemestersModel();
        $this->authController = new Auth();
    }

    /**
     * Vérifie que l'utilisateur est connecté et possède le rôle DE.
     */
    private function requireDE()
    {
        if ($this->authController->isConnected()) {
            return redirect()->to('connecter')->with('error', 'Vous n\'êtes pas connecté.');
        }

        if ($this->authController->isDE()) {
            return redirect()->to('rattrapage')->with('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
        }

        return null;
    }

    /**
     * Accueil de l'espace Gestion (DE)
     */
    public function index()
    {
        if ($redirect = $this->requireDE()) {
            return $redirect;
        }

        return view('gestion/index');
    }

    // -------------------------------------------------------------------
    //  GESTION DES ENSEIGNANTS
    // -------------------------------------------------------------------

    public function enseignants()
    {
        if ($redirect = $this->requireDE()) {
            return $redirect;
        }

        $perPage  = max((int) ($this->request->getGet('perPage') ?? 10), 1);
        $keyword  = trim((string) ($this->request->getGet('keyword') ?? ''));
        $fonction = trim((string) ($this->request->getGet('fonction') ?? ''));

        $teachers = $this->teacherModel->getPaginatedTeachers($perPage, $keyword, $fonction);

        return view('gestion/enseignants', [
            'teachers' => $teachers,
            'pager'    => $this->teacherModel->pager,
            'keyword'  => $keyword,
            'fonction' => $fonction,
        ]);
    }

    public function ajouterEnseignant()
    {
        if ($redirect = $this->requireDE()) {
            return $redirect;
        }

        return view('gestion/ajouter_enseignant');
    }

    public function saveEnseignant()
    {
        if ($redirect = $this->requireDE()) {
            return $redirect;
        }

        $rules = [
            'code'     => 'required|min_length[3]|max_length[50]|is_unique[enseignant.code]',
            'nom'      => 'required|min_length[2]|max_length[100]',
            'prenom'   => 'required|min_length[2]|max_length[100]',
            'email'    => 'required|valid_email|max_length[255]|is_unique[enseignant.email]',
            'fonction' => 'required|in_list[ENS,DE]',
        ];

        if (! $this->validate($rules)) {
            return view('gestion/ajouter_enseignant', [
                'validation' => $this->validator,
            ]);
        }

        $this->teacherModel->insert([
            'code'     => trim((string) $this->request->getPost('code')),
            'nom'      => trim((string) $this->request->getPost('nom')),
            'prenom'   => trim((string) $this->request->getPost('prenom')),
            'email'    => trim((string) $this->request->getPost('email')),
            'fonction' => $this->request->getPost('fonction'),
            'password' => password_hash('changeme123', PASSWORD_DEFAULT),
        ]);

        return redirect()->to(site_url('gestion/enseignants'))
                         ->with('message', 'Enseignant créé avec succès (mot de passe initial : changeme123).');
    }

    public function modifierEnseignant(string $code)
    {
        if ($redirect = $this->requireDE()) {
            return $redirect;
        }

        $teacher = $this->teacherModel->find($code);
        if (! $teacher) {
            return redirect()->to(site_url('gestion/enseignants'))->with('error', 'Enseignant introuvable.');
        }

        return view('gestion/modifier_enseignant', [
            'teacher'    => $teacher,
            'validation' => session()->getFlashdata('validation'),
        ]);
    }

    public function updateEnseignant(string $code)
    {
        if ($redirect = $this->requireDE()) {
            return $redirect;
        }

        $teacher = $this->teacherModel->find($code);
        if (! $teacher) {
            return redirect()->to(site_url('gestion/enseignants'))->with('error', 'Enseignant introuvable.');
        }

        $rules = [
            'nom'      => 'required|min_length[2]|max_length[100]',
            'prenom'   => 'required|min_length[2]|max_length[100]',
            'email'    => "required|valid_email|max_length[255]|is_unique[enseignant.email,code,{$code}]",
            'fonction' => 'required|in_list[ENS,DE]',
        ];

        $newPassword = (string) ($this->request->getPost('new_password') ?? '');
        if ($newPassword !== '') {
            $rules['new_password'] = 'min_length[6]';
        }

        if (! $this->validate($rules)) {
            return redirect()->to(site_url('gestion/enseignants/modifier/' . rawurlencode($code)))
                             ->with('validation', $this->validator)
                             ->withInput();
        }

        $fonction = (string) $this->request->getPost('fonction');
        if ($code === session()->get('code') && $fonction !== 'DE') {
            return redirect()->to(site_url('gestion/enseignants/modifier/' . rawurlencode($code)))
                             ->with('error', 'Vous ne pouvez pas retirer votre propre rôle DE.')
                             ->withInput();
        }

        $updateData = [
            'nom'      => trim((string) $this->request->getPost('nom')),
            'prenom'   => trim((string) $this->request->getPost('prenom')),
            'email'    => trim((string) $this->request->getPost('email')),
            'fonction' => $fonction,
        ];

        if ($newPassword !== '') {
            $updateData['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        $this->teacherModel->update($code, $updateData);

        if ($code === session()->get('code')) {
            session()->set([
                'nom'      => $updateData['nom'],
                'prenom'   => $updateData['prenom'],
                'email'    => $updateData['email'],
                'fonction' => $updateData['fonction'],
            ]);
        }

        return redirect()->to(site_url('gestion/enseignants'))
                         ->with('message', 'Enseignant mis à jour avec succès.');
    }

    public function supprimerEnseignant(string $code)
    {
        if ($redirect = $this->requireDE()) {
            return $redirect;
        }

        $teacher = $this->teacherModel->find($code);
        if (! $teacher) {
            return redirect()->to(site_url('gestion/enseignants'))->with('error', 'Enseignant introuvable.');
        }

        if ($code === session()->get('code')) {
            return redirect()->to(site_url('gestion/enseignants'))->with('error', 'Vous ne pouvez pas supprimer votre propre compte.');
        }

        if ($this->teacherModel->hasLinkedRecords($code)) {
            return redirect()->to(site_url('gestion/enseignants'))
                             ->with('error', 'Impossible de supprimer cet enseignant car il est associé à au moins un DS ou rattrapage.');
        }

        $this->teacherModel->deleteTeacherAndLinks($code);

        return redirect()->to(site_url('gestion/enseignants'))
                         ->with('message', 'Enseignant supprimé avec succès.');
    }

    public function ressourcesEnseignant(string $code)
    {
        if ($redirect = $this->requireDE()) {
            return $redirect;
        }

        $teacher = $this->teacherModel->find($code);
        if (! $teacher) {
            return redirect()->to(site_url('gestion/enseignants'))->with('error', 'Enseignant introuvable.');
        }

        $allResources     = $this->resourceModel->getAllResourcesForDropdown();
        $assignedCodes    = $this->teacherModel->getResourceCodesByTeacher($code);

        return view('gestion/enseignant_ressources', [
            'teacher'       => $teacher,
            'allResources'  => $allResources,
            'assignedCodes' => $assignedCodes,
        ]);
    }

    public function saveRessourcesEnseignant(string $code)
    {
        if ($redirect = $this->requireDE()) {
            return $redirect;
        }

        $teacher = $this->teacherModel->find($code);
        if (! $teacher) {
            return redirect()->to(site_url('gestion/enseignants'))->with('error', 'Enseignant introuvable.');
        }

        $validResourceCodes = $this->resourceModel->getAllResourceCodes();
        $selectedResources  = $this->request->getPost('resources') ?? [];
        if (! is_array($selectedResources)) {
            $selectedResources = [];
        }

        $filteredResources = array_values(array_intersect($selectedResources, $validResourceCodes));
        $this->teacherModel->syncResourcesForTeacher($code, $filteredResources);

        return redirect()->to(site_url('gestion/enseignants/ressources/' . rawurlencode($code)))
                         ->with('message', 'Ressources de l\'enseignant mises à jour avec succès.');
    }

    // -------------------------------------------------------------------
    //  AFFECTATION DES ENSEIGNANTS AUX RESSOURCES
    // -------------------------------------------------------------------

    public function ressources()
    {
        if ($redirect = $this->requireDE()) {
            return $redirect;
        }

        $semesters        = $this->semesterModel->getAllSemestersForDropdown();
        $selectedSemester = trim((string) ($this->request->getGet('semester') ?? ''));

        if ($selectedSemester !== '' && in_array($selectedSemester, array_keys($semesters), true)) {
            $resourcesRaw = $this->resourceModel->getAllResourcesBySemesters($selectedSemester);
            $resources    = [];
            foreach ($resourcesRaw as $res) {
                $resources[$res['coderessource']] = $res['nomressource'];
            }
        } else {
            $resources = $this->resourceModel->getAllResourcesForDropdown();
        }

        $selectedResource = trim((string) ($this->request->getGet('resource') ?? ''));
        if ($selectedResource === '' || ! array_key_exists($selectedResource, $resources)) {
            $selectedResource = array_key_first($resources) ?? '';
        }

        $allTeachers      = $this->teacherModel->orderBy('nom', 'ASC')->orderBy('prenom', 'ASC')->findAll();
        $assignedTeachers = $selectedResource !== ''
            ? $this->teacherModel->getTeacherCodesByResource($selectedResource)
            : [];

        return view('gestion/ressources', [
            'semesters'        => $semesters,
            'selectedSemester' => $selectedSemester,
            'resources'        => $resources,
            'selectedResource' => $selectedResource,
            'allTeachers'      => $allTeachers,
            'assignedTeachers' => $assignedTeachers,
        ]);
    }

    public function saveRessources()
    {
        if ($redirect = $this->requireDE()) {
            return $redirect;
        }

        $resourceCode     = trim((string) ($this->request->getPost('resource') ?? ''));
        $selectedSemester = trim((string) ($this->request->getPost('semester') ?? ''));
        $validResources   = $this->resourceModel->getAllResourceCodes();

        if (! in_array($resourceCode, $validResources, true)) {
            return redirect()->to(site_url('gestion/ressources'))->with('error', 'Ressource invalide.');
        }

        $validTeachers    = $this->teacherModel->getAllTeacherCodes();
        $selectedTeachers = $this->request->getPost('teachers') ?? [];
        if (! is_array($selectedTeachers)) {
            $selectedTeachers = [];
        }

        $filteredTeachers = array_values(array_intersect($selectedTeachers, $validTeachers));
        $this->teacherModel->syncTeachersForResource($resourceCode, $filteredTeachers);

        $query = ['resource' => $resourceCode];
        if ($selectedSemester !== '') {
            $query['semester'] = $selectedSemester;
        }

        return redirect()->to(site_url('gestion/ressources') . '?' . http_build_query($query))
                         ->with('message', 'Enseignants affectés à la ressource avec succès.');
    }

    // -------------------------------------------------------------------
    //  AFFECTATION DES ENSEIGNANTS AUX DS
    // -------------------------------------------------------------------

    public function ds()
    {
        if ($redirect = $this->requireDE()) {
            return $redirect;
        }

        $perPage = max((int) ($this->request->getGet('perPage') ?? 10), 1);

        $filters = [
            'keyword'    => $this->request->getGet('keyword') ?? '',
            'resource'   => $this->request->getGet('resource') ?? '',
            'semester'   => $this->request->getGet('semester') ?? '',
            'teacher'    => $this->request->getGet('teacher') ?? '',
            'date_debut' => $this->request->getGet('date_debut') ?? '',
            'date_fin'   => $this->request->getGet('date_fin') ?? '',
        ];

        return view('gestion/ds', [
            'dsList'          => $this->dsModel->getPaginatedDS($perPage, $filters),
            'pager'           => $this->dsModel->pager,
            'filters'         => $filters,
            'semesters'       => $this->semesterModel->getAllSemestersForDropdown(),
            'resources'       => $this->resourceModel->getAllResourcesForDropdown(),
            'teachersFilter'  => $this->teacherModel->getAllTeachersForDropdown(),
            'teachersByCode'  => $this->teacherModel->getTeachersCodeDropdown(),
        ]);
    }

    public function affecterDs(int $id)
    {
        if ($redirect = $this->requireDE()) {
            return $redirect;
        }

        $ds = $this->dsModel->find($id);
        if (! $ds) {
            return redirect()->to(site_url('gestion/ds'))->with('error', 'DS introuvable.');
        }

        $teacherCode   = trim((string) ($this->request->getPost('codeenseignant') ?? ''));
        $validTeachers = $this->teacherModel->getAllTeacherCodes();

        if (! in_array($teacherCode, $validTeachers, true)) {
            return redirect()->to(site_url('gestion/ds'))->with('error', 'Enseignant invalide.');
        }

        $this->dsModel->updateDs($id, ['codeenseignant' => $teacherCode]);

        return redirect()->to(site_url('gestion/ds'))
                         ->with('message', 'Enseignant affecté au DS avec succès.');
    }

    // -------------------------------------------------------------------
    //  MODIFICATION DES ÉTUDIANTS
    // -------------------------------------------------------------------

    public function etudiants()
    {
        if ($redirect = $this->requireDE()) {
            return $redirect;
        }

        $perPage  = max((int) ($this->request->getGet('perPage') ?? 10), 1);
        $keyword  = trim((string) ($this->request->getGet('keyword') ?? ''));
        $semester = trim((string) ($this->request->getGet('semester') ?? ''));

        return view('gestion/etudiants', [
            'students'  => $this->studentModel->getPaginatedStudents($perPage, $keyword, $semester),
            'pager'     => $this->studentModel->pager,
            'keyword'   => $keyword,
            'semester'  => $semester,
            'semesters' => $this->semesterModel->getAllSemestersForDropdown(),
        ]);
    }

    public function modifierEtudiant(string $code)
    {
        if ($redirect = $this->requireDE()) {
            return $redirect;
        }

        $student = $this->studentModel->getStudentWithSemester($code);
        if (! $student) {
            return redirect()->to(site_url('gestion/etudiants'))->with('error', 'Étudiant introuvable.');
        }

        $semestersRows = $this->semesterModel->orderBy('code', 'ASC')->findAll();
        $semesters     = [];
        foreach ($semestersRows as $sem) {
            $semesters[$sem['id_semestre']] = $sem['code'] . (! empty($sem['annee']) ? ' (' . $sem['annee'] . ')' : '');
        }

        return view('gestion/modifier_etudiant', [
            'student'    => $student,
            'semesters'  => $semesters,
            'validation' => session()->getFlashdata('validation'),
        ]);
    }

    public function updateEtudiant(string $code)
    {
        if ($redirect = $this->requireDE()) {
            return $redirect;
        }

        $student = $this->studentModel->find($code);
        if (! $student) {
            return redirect()->to(site_url('gestion/etudiants'))->with('error', 'Étudiant introuvable.');
        }

        $rules = [
            'nom'         => 'required|min_length[2]|max_length[100]',
            'prenom'      => 'required|min_length[2]|max_length[100]',
            'email'       => "required|valid_email|max_length[255]|is_unique[etudiant.email,code,{$code}]",
            'classe'      => 'required|max_length[50]',
            'id_semestre' => 'required|is_natural_no_zero',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to(site_url('gestion/etudiants/modifier/' . rawurlencode($code)))
                             ->with('validation', $this->validator)
                             ->withInput();
        }

        $idSemestre = (int) $this->request->getPost('id_semestre');
        if (! $this->semesterModel->find($idSemestre)) {
            return redirect()->to(site_url('gestion/etudiants/modifier/' . rawurlencode($code)))
                             ->with('error', 'Semestre invalide.')
                             ->withInput();
        }

        $this->studentModel->update($code, [
            'nom'         => trim((string) $this->request->getPost('nom')),
            'prenom'      => trim((string) $this->request->getPost('prenom')),
            'email'       => trim((string) $this->request->getPost('email')),
            'classe'      => trim((string) $this->request->getPost('classe')),
            'id_semestre' => $idSemestre,
        ]);

        return redirect()->to(site_url('gestion/etudiants'))
                         ->with('message', 'Étudiant mis à jour avec succès.');
    }
}
