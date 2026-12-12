<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\AbsentModel;
use App\Models\DsModel;
use App\Models\TeachersModel;
use App\Models\StudentsModel;
use App\Models\RattrapageModel;
use App\Models\SemestersModel;
use App\Models\RessourceModel;

class Rattrapage extends BaseController
{
    protected $rattrapageModel;
    protected $dsModel;
    protected $teacherModel;
    protected $studentModel;
    protected $semesterModel;
    protected $resourceModel;
    protected $absenceModel;

    public function __construct()
    {
        helper(['form']);

        $this->rattrapageModel = new RattrapageModel();
        $this->dsModel = new DsModel();
        $this->teacherModel = new TeachersModel();
        $this->studentModel = new StudentsModel();
        $this->semesterModel = new SemestersModel();
        $this->resourceModel = new RessourceModel();
        $this->absenceModel = new AbsentModel();
    }

    /**
     * Liste des rattrapages avec filtres
     */
    public function index()
    {
        $perPage = $this->getPerPage();

        $filters = [
            'keyword'    => $this->request->getGet('keyword') ?? '',
            'resource'   => $this->request->getGet('resource') ?? '',
            'semester'   => $this->request->getGet('semester') ?? '',
            'teacher'    => $this->request->getGet('teacher') ?? '',
            'date_debut' => $this->request->getGet('date_debut') ?? '',
            'date_fin'   => $this->request->getGet('date_fin') ?? '',
        ];

        $data['rattrapagesList'] = $this->rattrapageModel->getPaginatedRattrapages($perPage, $filters);
        $data['pager'] = $this->rattrapageModel->pager;
        $data['filters'] = $filters;

        $data['semesters'] = $this->semesterModel->getAllSemestersForDropdown();
        $data['resources'] = $this->resourceModel->getAllResourcesForDropdown();
        $data['teachers'] = $this->teacherModel->getAllTeachersForDropdown();

        return view('rattrapage/index', $data);
    }

    /**
     * Formulaire d'ajout d'un rattrapage (depuis un DS)
     */
    public function ajout($idDs)
    {
        $dataArray = $this->dsModel->getDsWithDetails($idDs);

        if (! $dataArray) {
            return redirect()->to('ds')->with('error', 'DS non trouvé');
        }

        // Seul l'enseignant responsable du DS organise son rattrapage
        if (! $this->estProprietaire($dataArray['enseignant_code'])) {
            return redirect()->to('ds')->with('error', 'Ce DS ne vous est pas attribué.');
        }

        $data['DSInformation'] = [
            'idDs'           => $dataArray['id_ds'],
            'codeEnseignant' => $dataArray['enseignant_code'],
            'semester'       => $dataArray['semestre_code'],
            'resource'       => $dataArray['coderessource'] . ' ' . $dataArray['nomressource'],
            'teacher'        => $dataArray['enseignant_complet'],
            'date'           => $dataArray['date_ds'],
            'type'           => $dataArray['type_exam'],
            'duration'       => $dataArray['duree_minutes'],
        ];

        // Tous les absents du DS : le formulaire coche ceux qui passent le rattrapage
        $data['students'] = $this->studentModel->getAbsentStudentsByDsId($idDs);
        $data['types'] = ['MACHINE' => 'Machine', 'ORAL' => 'Oral', 'PAPIER' => 'Papier'];

        return view('rattrapage/ajout', $data);
    }

    /**
     * Enregistrement d'un rattrapage
     */
    public function save($idDs)
    {
        $dsInformation = $this->dsModel->getDsWithDetails($idDs);
        if (! $dsInformation) {
            return redirect()->to('ds')->with('error', 'DS non trouvé');
        }

        if (! $this->estProprietaire($dsInformation['enseignant_code'])) {
            return redirect()->to('ds')->with('error', 'Ce DS ne vous est pas attribué.');
        }

        // On ne valide que les champs saisis par l'utilisateur
        $rules = [
            'date'      => 'required|valid_date',
            'hour'      => 'required|regex_match[/^(?:[01]\d|2[0-3]):[0-5]\d$/]',
            'type'      => 'required|in_list[MACHINE,PAPIER,ORAL]',
            'duration'  => 'required|regex_match[/^(?!00:00)(?:[01]\d|2[0-3]):[0-5]\d$/]',
            'room'      => 'required|alpha_numeric|max_length[10]',
            'justify.*' => 'in_list[on,off]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput();
        }

        $post      = $this->request->getPost();
        $justifies = $post['justify'] ?? [];

        // Tous les absents du DS (pas seulement ceux d'une page)
        $students = $this->studentModel->getAbsentStudentsByDsId($idDs);

        $duration = substr($post['duration'], 0, 2) * 60 + substr($post['duration'], 3, 2);

        if ($post['date'] < $dsInformation['date_ds']) {
            return redirect()->back()->withInput()->with(
                'error',
                'La date du rattrapage ne peut pas être antérieure à la date du DS initial.'
            );
        }

        $studentCodes = [];
        foreach ($students as $student) {
            if (($justifies[$student['id']] ?? 'off') === 'on') {
                $studentCodes[] = $student['id'];
            }
        }

        $conflits = $this->rattrapageModel->verifierConflits(
            $post['date'],
            $post['hour'],
            $duration,
            $post['room'],
            $dsInformation['enseignant_code'],
            $studentCodes
        );

        if (! empty($conflits)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $conflits));
        }

        $data = [
            'id_ds'           => (int) $idDs,
            'code'            => $dsInformation['enseignant_code'], // depuis la BD, plus depuis un champ caché
            'date_rattrapage' => $post['date'],
            'duree_minutes'   => $duration,
            'heure_debut'     => $post['hour'],
            'etat'            => 'PREVU',
            'mail_envoye'     => 0,
            'type_exam'       => $post['type'],
            'salle'           => $post['room'],
        ];

        $rattrapageId = $this->rattrapageModel->insertRattrapage($data);

        if (! $rattrapageId) {
            return redirect()->back()->withInput()->with('error', 'Erreur lors de la création du rattrapage');
        }

        $this->rattrapageModel->remplacerRattrapants((int) $rattrapageId, $studentCodes);
        $this->dsModel->setEtat($idDs, 'PREVU');

        $notificationService = service('notification');
        $infosRattrapage = [
            'date'  => $post['date'],
            'heure' => $post['hour'],
            'duree' => $post['duration'],
            'salle' => $post['room'],
            'type'  => $post['type'],
        ];

        foreach ($students as $student) {
            $codeEtudiant = $student['id'];
            $justified    = (($justifies[$codeEtudiant] ?? 'off') === 'on') ? 1 : 0;
            $this->absenceModel->markForMakeup((int) $idDs, $codeEtudiant, $justified);

            if ($justified === 1) {
                $notificationService->notifierRattrapageProgramme($student, $dsInformation['date_ds'], $infosRattrapage);
            }
        }

        return redirect()->to('rattrapage')->with('success', 'Rattrapage ajouté avec succès');
    }

    /**
     * Annulation d'un rattrapage
     */
    public function refuser($id)
    {
        if (! $id) {
            return redirect()->to('rattrapage')->with('error', 'ID du rattrapage non spécifié');
        }

        $rattrapage = $this->rattrapageModel->find($id);
        if (! $rattrapage) {
            return redirect()->to('rattrapage')->with('error', 'Rattrapage non trouvé');
        }

        if (! $this->estProprietaire($rattrapage['code'])) {
            return redirect()->to('rattrapage')->with('error', 'Ce rattrapage ne vous est pas attribué.');
        }

        $this->rattrapageModel->updateEtat($id, 'REFUSE');
        $this->rattrapageModel->remplacerRattrapants($id, []);
        $rattrapage = $this->rattrapageModel->getRattrapageWithDetails($id);

        // Le DS n'a plus de rattrapage organisé : il repasse en attente
        $this->dsModel->setEtat($rattrapage['id_ds'], 'EN ATTENTE');

        $notificationService = service('notification');
        $students = $this->studentModel->getAbsentStudentsByDsId($rattrapage['id_ds']);

        foreach ($students as $student) {
            $this->absenceModel->markForMakeup($rattrapage['id_ds'], $student['id'], 0);
            $notificationService->notifierAnnulationRattrapage($student, $rattrapage['date_rattrapage'], $rattrapage['date_ds']);
        }

        return redirect()->to('rattrapage')->with('success', 'Rattrapage annulé avec succès.');
    }

    /**
     * Détail d'un rattrapage
     */
    public function detail($id)
    {
        $rattrapage = $this->rattrapageModel->getRattrapageWithDetails($id);

        if (! $rattrapage) {
            return redirect()->to('rattrapage')->with('error', 'Rattrapage non trouvé');
        }

        $perPage = $this->getPerPage();
        $keyword = $this->request->getGet('keyword') ?? '';

        // Récupérer les étudiants absents du DS associé
        $data['students'] = $this->studentModel->getPaginatedAbsentStudentsAndRattrapeByDSiD($rattrapage['id_ds'], $perPage, $keyword);
        $data['pager'] = $this->studentModel->pager;
        $data['keyword'] = $keyword;
        $data['rattrapage'] = $rattrapage;

        return view('rattrapage/detail', $data);
    }

    /**
     * Formulaire de modification d'un rattrapage
     */
    public function modifier($id)
    {
        $rattrapage = $this->rattrapageModel->getRattrapageWithDetails($id);

        if (! $rattrapage) {
            return redirect()->to('rattrapage')->with('error', 'Rattrapage non trouvé');
        }

        if (! $this->estProprietaire($rattrapage['code'])) {
            return redirect()->to('rattrapage')->with('error', 'Ce rattrapage ne vous est pas attribué.');
        }

        // Récupérer tous les étudiants absents du DS associé (liste complète du formulaire)
        $data['students'] = $this->studentModel->getAbsentStudentsByDsId($rattrapage['id_ds']);
        $data['rattrapage'] = $rattrapage;
        $data['types'] = ['MACHINE' => 'Machine', 'ORAL' => 'Oral', 'PAPIER' => 'Papier'];

        return view('rattrapage/modifier', $data);
    }

    /**
     * Mise à jour d'un rattrapage
     */
    public function update($id)
    {
        $rattrapage = $this->rattrapageModel->find($id);

        if (! $rattrapage) {
            return redirect()->to('rattrapage')->with('error', 'Rattrapage non trouvé');
        }

        if (! $this->estProprietaire($rattrapage['code'])) {
            return redirect()->to('rattrapage')->with('error', 'Ce rattrapage ne vous est pas attribué.');
        }

        $rules = [
            'date'     => 'required|valid_date',
            'hour'     => 'required|regex_match[/^(?:[01]\d|2[0-3]):[0-5]\d$/]',
            'type'     => 'required|in_list[MACHINE,PAPIER,ORAL]',
            'duration' => 'required|regex_match[/^(?!00:00)(?:[01]\d|2[0-3]):[0-5]\d$/]',
            'room'     => 'required|alpha_numeric|max_length[10]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput();
        }

        $post = $this->request->getPost();

        // Convertir la durée en minutes
        [$heures, $minutes] = explode(':', $post['duration']);
        $dureeMinutes = ((int) $heures * 60) + (int) $minutes;

        $ds = $this->dsModel->getDsWithDetails($rattrapage['id_ds']);
        if (! $ds || $post['date'] < $ds['date_ds']) {
            return redirect()->back()->withInput()->with(
                'error',
                'La date du rattrapage ne peut pas être antérieure à la date du DS initial.'
            );
        }

        $rattrapes = $this->request->getPost('rattrape') ?? [];
        $studentCodes = array_keys($rattrapes);

        $conflits = $this->rattrapageModel->verifierConflits(
            $post['date'],
            $post['hour'],
            $dureeMinutes,
            $post['room'],
            $rattrapage['code'],
            $studentCodes,
            $id
        );

        if (! empty($conflits)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $conflits));
        }

        // Le rattrapage (et son DS) ne repassent à PREVU qu'une fois le formulaire validé
        $this->rattrapageModel->updateEtat($id, 'PREVU');
        $this->dsModel->setEtat($rattrapage['id_ds'], 'PREVU');

        $rattrapageData = [
            'date_rattrapage' => $post['date'],
            'duree_minutes'   => $dureeMinutes,
            'heure_debut'     => $post['hour'],
            'salle'           => $post['room'],
            'type_exam'       => $post['type'],
        ];

        $success = $this->rattrapageModel->updateRattrapage($id, $rattrapageData);

        if (! $success) {
            return redirect()->back()->withInput()->with('error', 'Erreur lors de la modification du rattrapage');
        }

        $this->rattrapageModel->remplacerRattrapants($id, $studentCodes);
        $rattrapage = $this->rattrapageModel->getRattrapageWithDetails($id);

        $notificationService = service('notification');
        $infosRattrapage = [
            'ressource' => $rattrapage['coderessource'] . ' ' . $rattrapage['nomressource'],
            'date'      => $post['date'],
            'heure'     => $post['hour'],
            'duree'     => $post['duration'],
            'salle'     => $post['room'],
            'type'      => $post['type'],
        ];

        $students = $this->studentModel->getAbsentStudentsByDsId($rattrapage['id_ds']);

        foreach ($students as $student) {
            $codeEtudiant = $student['id'];
            $rattrape = isset($rattrapes[$codeEtudiant]) ? 1 : 0;
            $this->absenceModel->markForMakeup($rattrapage['id_ds'], $codeEtudiant, $rattrape);
            $notificationService->notifierModificationRattrapage($student, $infosRattrapage);
        }

        return redirect()->to('rattrapage/detail/' . $id)->with('success', 'Rattrapage modifié avec succès');
    }
}