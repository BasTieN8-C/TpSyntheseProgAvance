<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\StudentsModel;
use App\Models\SemestersModel;
use App\Models\RessourceModel;
use App\Models\TeachersModel;
use App\Models\DsModel;
use App\Models\AbsentModel;

/**
 * [v2] Les contrôles "connecté / rôle" sont faits par le filtre 'auth' (Config/Routes.php).
 */
class DS extends BaseController
{
    protected $dsModel;
    protected $semesterModel;
    protected $resourceModel;
    protected $teacherModel;
    protected $studentModel;
    protected $absentModel;

    // [v2] plus d'instanciation des contrôleurs Auth et MailController, plus de requête getRole() à chaque page
    public function __construct()
    {
        helper(['form']);

        $this->dsModel = new DsModel();
        $this->semesterModel = new SemestersModel();
        $this->resourceModel = new RessourceModel();
        $this->teacherModel = new TeachersModel();
        $this->studentModel = new StudentsModel();
        $this->absentModel = new AbsentModel();
    }

    /**
     * Filtres de la liste (partagés par index() et export())
     */
    private function getFilters(): array
    {
        $filters = [];
        // [v2] + filtres 'etat' et 'etudiant'
        foreach (['keyword', 'resource', 'semester', 'teacher', 'date_debut', 'date_fin', 'etat', 'etudiant'] as $key) {
            $filters[$key] = trim((string) $this->request->getGet($key));
        }

        return $filters;
    }

    /**
     * Liste des DS avec filtres
     */
    public function index()
    {
        $this->dsModel->refreshEtats(); // [v2] remplace les 2 boucles d'UPDATE
        $perPage = max((int) ($this->request->getGet('perPage') ?? 10), 1);

        $filters = $this->getFilters();

        $data['dsList'] = $this->dsModel->getPaginatedDS($perPage, $filters);
        $data['pager'] = $this->dsModel->pager;
        $data['filters'] = $filters;

        $data['semesters'] = $this->semesterModel->getAllSemestersForDropdown();
        $data['resources'] = $this->resourceModel->getAllResourcesForDropdown();
        $data['teachers'] = $this->teacherModel->getAllTeachersForDropdown();
        $data['etats'] = DsModel::ETATS;

        return view('ds/index', $data);
    }

    /**
     * [v2] Export CSV de la liste des DS (mêmes filtres que la liste)
     */
    public function export()
    {
        $this->dsModel->refreshEtats();
        $rows = $this->dsModel->getDSForExport($this->getFilters());

        $csv = fopen('php://temp', 'r+');
        fwrite($csv, "\xEF\xBB\xBF"); // BOM : accents corrects à l'ouverture dans Excel
        fputcsv($csv, ['Semestre', 'Ressource', 'Intitulé', 'Enseignant', 'Date', 'Durée (min)', 'Type', 'Absents', 'État'], ';');
        foreach ($rows as $r) {
            fputcsv($csv, [
                $r['semestre_code'], $r['coderessource'], $r['nomressource'],
                $r['enseignant_prenom'] . ' ' . $r['enseignant_nom'],
                date('d/m/Y', strtotime($r['date_ds'])), $r['duree_minutes'], $r['type_exam'],
                $r['nb_absences'], $r['etat'],
            ], ';');
        }
        rewind($csv);

        return $this->response->download('ds_' . date('Y-m-d') . '.csv', stream_get_contents($csv))
                              ->setContentType('text/csv; charset=UTF-8');
    }

    /**
     * Détail d'un DS
     */
    public function detail($id = null)
    {
        $perPage = max((int) ($this->request->getGet('perPage') ?? 10), 1);
        $keyword = $this->request->getGet('keyword') ?? '';

        $ds = $this->dsModel->getDsWithDetails($id);

        if (!$ds) {
            return redirect()->to('ds')->with('error', 'DS non trouvé');
        }

        $data['students'] = $this->studentModel->getAbsentStudentsForDs($id, $perPage, $keyword);
        $data['pager'] = $this->studentModel->pager;
        $data['keyword'] = $keyword;
        $data['ds'] = $ds;
        // [v2] l'enseignant ne voit les actions que sur SES DS, et seulement s'il n'y a pas déjà de rattrapage
        $data['canDecide'] = session('fonction') === 'ENS'
            && $ds['enseignant_code'] === session('code')
            && $ds['etat'] === 'EN ATTENTE'
            && ! $this->dsModel->hasActiveRattrapage((int) $id);

        return view('ds/detail', $data);
    }

    /**
     * Formulaire d'ajout d'un DS
     */
    public function ajout()
    {
        $perPage = max((int) ($this->request->getGet('perPage') ?? 10), 1);
        $keyword = $this->request->getGet('keyword') ?? '';
        $semester = $this->request->getGet('semester') ?? 'S1';

        $data['keyword'] = $keyword;

        $data['students'] = $this->studentModel->getPaginatedStudentsBySemester($semester, $perPage, $keyword);
        $data['pager'] = $this->studentModel->pager;

        $data['semesters'] = $this->semesterModel->getAllSemestersForDropdown();
        $selectedSemester = array_key_first($data['semesters']) ?? '';

        $resourcesRaw = $this->resourceModel->getResourcesBySemesterForDropdown($selectedSemester);

        $resources = [];
        foreach ($resourcesRaw as $code => $nom) {
            $resources[$code] = $code . ' - ' . $nom;
        }

        $data['resources'] = $resources;
        $selectedResource = array_key_first($data['resources']) ?? '';

        $data['teachers'] = $this->teacherModel->getTeachersByResourceForDropdown($selectedResource);

        $data['types'] = ['MACHINE' => 'Machine', 'PAPIER' => 'Papier', 'ORAL' => 'Oral'];

        $data['semester'] = [$selectedSemester];
        $data['resource'] = [$selectedResource];
        $data['teacher'] = [array_key_first($data['teachers']) ?? ''];
        $data['type'] = [array_key_first($data['types']) ?? ''];

        $data['validation'] = \Config\Services::validation();

        return view('ds/ajout', $data);
    }

    /**
     * Sauvegarde d'un nouveau DS
     */
    public function save()
    {
        $validSemesters = $this->semesterModel->getAllSemesterCodes();
        $validResources = $this->resourceModel->getAllResourceCodes();
        $validTeachers = $this->teacherModel->getAllTeacherCodes();
        $validTypes = ['MACHINE', 'PAPIER', 'ORAL'];

        $rules = [
            'semester' => 'required|in_list[' . implode(',', $validSemesters) . ']',
            'resource' => 'required|in_list[' . implode(',', $validResources) . ']',
            'teacher'  => 'required|in_list[' . implode(',', $validTeachers) . ']',
            'date'     => 'required|valid_date[Y-m-d]',
            'type'     => 'required|in_list[' . implode(',', $validTypes) . ']',
            'duration' => 'required|regex_match[/^(?:[01]\d|2[0-3]):[0-5]\d$/]'
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $semesterCode = $this->request->getPost('semester');
        $resourceCode = $this->request->getPost('resource');
        $teacherCode = $this->request->getPost('teacher');
        $date = $this->request->getPost('date');
        $type = $this->request->getPost('type');

        [$heures, $minutes] = explode(':', $this->request->getPost('duration'));
        $dureeMinutes = ((int) $heures * 60) + (int) $minutes;

        $absents = $this->request->getPost('absent') ?? [];
        $justifies = $this->request->getPost('justifie') ?? [];

        // [v2] DS + absences dans une transaction (avant : DS créé même si les absences échouaient)
        $db = db_connect();
        $db->transStart();

        $dsId = $this->dsModel->createDs([
            'id_semestre' => $this->semesterModel->getIdByCode($semesterCode),
            'date_ds' => $date,
            'duree_minutes' => $dureeMinutes,
            'type_exam' => $type,
            'coderessource' => $resourceCode,
            'codeenseignant' => $teacherCode,
            'etat' => count($absents) === 0 ? 'REFUSE' : 'EN ATTENTE',
        ]);

        foreach (array_keys($absents) as $studentCode) {
            $this->absentModel->markAbsent($dsId, (string) $studentCode, isset($justifies[$studentCode]) ? 1 : 0);
        }

        $db->transComplete();

        if (!$db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'Erreur lors de la création du DS');
        }

        $this->notifyTeacher((int) $dsId, false);

        return redirect()->to('ds/detail/' . $dsId)->with('success', 'DS ajouté avec succès');
    }

    /**
     * [v2] Mail à l'enseignant responsable (code dupliqué dans save() et update() auparavant)
     */
    private function notifyTeacher(int $dsId, bool $modifie): void
    {
        $ds = $this->dsModel->getDsWithDetails($dsId);
        $teacher = $this->teacherModel->find($ds['enseignant_code']);
        $absents = array_map(
            static fn ($s) => $s['nom'] . ' ' . $s['prenom'],
            $this->studentModel->getAbsentStudentsByDs($dsId)
        );

        service('mailer')->sendView($teacher['email'], $modifie ? 'DS modifié' : 'Nouveau DS ajouté', 'ds', [
            'ds' => $ds, 'teacher' => $teacher, 'absents' => $absents, 'modifie' => $modifie,
        ]);
    }

    /**
     * Formulaire de modification d'un DS
     */
    public function modifier($id)
    {
        $ds = $this->dsModel->getDsWithDetails($id);

        if (!$ds) {
            return redirect()->to('ds')->with('error', 'DS non trouvé');
        }

        $keyword = $this->request->getGet('keyword') ?? '';

        // [v2] tous les étudiants du semestre sur une seule page : update() supprime puis recrée TOUTES les
        // absences du DS, donc avec 10 étudiants par page les absents des autres pages étaient effacés.
        // shortcut: 1000 étudiants max par semestre, passer à une mise à jour ciblée au-delà.
        $data['students'] = $this->studentModel->getStudentsWithAbsenceForDsBySemester($ds['semestre_code'], $id, 1000, $keyword);
        $data['pager'] = $this->studentModel->pager;
        $data['keyword'] = $keyword;
        $data['ds'] = $ds;
        $data['types'] = ['MACHINE' => 'Machine', 'ORAL' => 'Oral', 'PAPIER' => 'Papier'];
        $data['validation'] = \Config\Services::validation();

        return view('ds/modifier', $data);
    }

    /**
     * Mise à jour d'un DS
     */
    public function update($id)
    {
        $ds = $this->dsModel->getDsWithDetails($id);

        if (!$ds) {
            return redirect()->to('ds')->with('error', 'DS non trouvé');
        }

        $rules = [
            'date' => 'required|valid_date[Y-m-d]',
            'type' => 'required|in_list[MACHINE,PAPIER,ORAL]',
            'duration' => 'required|regex_match[/^(?:[01]\d|2[0-3]):[0-5]\d$/]'
        ];

        // [v2] redirection avec erreurs (avant : la vue était ré-affichée avec une liste d'étudiants différente)
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput();
        }

        $post = $this->request->getPost();

        [$heures, $minutes] = explode(':', $post['duration']);
        $dureeMinutes = ((int) $heures * 60) + (int) $minutes;

        $absents = $this->request->getPost('absent') ?? [];
        $justifies = $this->request->getPost('justifie') ?? [];

        // [v2] transaction : avant, une erreur après le delete() laissait le DS sans aucune absence
        $db = db_connect();
        $db->transStart();

        $this->dsModel->updateDs($id, [
            'date_ds' => $post['date'],
            'duree_minutes' => $dureeMinutes,
            'type_exam' => $post['type'],
            'etat' => count($absents) === 0 ? 'REFUSE' : 'EN ATTENTE',
        ]);

        $this->absentModel->where('id_ds', $id)->delete();

        foreach (array_keys($absents) as $studentCode) {
            $this->absentModel->markAbsent((int) $id, (string) $studentCode, isset($justifies[$studentCode]) ? 1 : 0);
        }

        $db->transComplete();

        if (!$db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'Erreur lors de la modification du DS');
        }

        $this->notifyTeacher((int) $id, true);

        return redirect()->to('ds/detail/' . $id)->with('success', 'DS modifié avec succès');
    }

    // [v2] validerRattrapage() supprimée : corps vide (TODO) qui affichait "Rattrapage validé" sans rien faire.

    /**
     * Enseignant : indique qu'il n'y aura pas de rattrapage pour ce DS, avec un commentaire facultatif.
     * [v2] POST + CSRF, contrôle que le DS appartient à l'enseignant connecté, ajout du commentaire.
     */
    public function refuserRattrapage($id)
    {
        $ds = $this->dsModel->getDsWithDetails($id);
        if (!$ds) {
            return redirect()->to('ds')->with('error', 'DS non trouvé');
        }

        if ($ds['enseignant_code'] !== session('code')) {
            return redirect()->to('ds/detail/' . $id)->with('error', 'Ce DS n\'est pas sous votre responsabilité.');
        }

        if (!$this->validate(['commentaire' => 'permit_empty|max_length[500]'])) {
            return redirect()->back()->withInput()->with('error', 'Le commentaire est limité à 500 caractères.');
        }

        $this->dsModel->update($id, [
            'etat' => 'REFUSE',
            'commentaire' => trim((string) $this->request->getPost('commentaire')) ?: null,
        ]);

        return redirect()->to('ds/detail/' . $id)->with('success', 'Absence de rattrapage enregistrée.');
    }


    /**
     * API: Récupérer les ressources par semestre
     */
    public function getResourcesBySemester()
    {
        $semester = (string) $this->request->getGet('semester');
        $resources = $this->resourceModel->getResourcesBySemesterForAjax($semester);
        return $this->response->setJSON($resources);
    }

    /**
     * API: Récupérer les professeurs par ressource
     */
    public function getTeachersByResource()
    {
        $resource = (string) $this->request->getGet('resource');
        $teachers = $this->teacherModel->getTeachersByResourceCode($resource);

        $result = [];
        foreach ($teachers as $teacher) {
            $result[] = [
                'code' => $teacher['code'],
                'fullname' => $teacher['prenom'] . ' ' . $teacher['nom']
            ];
        }
        return $this->response->setJSON($result);
    }

    /**
     * API: Récupérer les étudiants par semestre
     */
    public function getStudentsBySemester()
    {
        $semester = (string) $this->request->getGet('semester');
        $keyword = $this->request->getGet('keyword') ?? '';
        $students = $this->studentModel->getStudentsBySemesterForAjax($semester, $keyword);
        return $this->response->setJSON($students);
    }
}
