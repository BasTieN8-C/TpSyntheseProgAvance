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
use App\Controllers\AuthController;
use App\Libraries\Mailer;

class Rattrapage extends BaseController
{
    protected $rattrapageModel;
    protected $dsModel;
    protected $teacherModel;
    protected $studentModel;
    protected $semesterModel;
    protected $resourceModel;
    protected $absenceModel;
    protected $authController;
    protected $emailControl;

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
        $this->authController = new Auth();
        $this->emailControl = new Mailer();

        session()->set('role', $this->teacherModel->getRole());
    }

    /**
     * Liste des rattrapages avec filtres
     */
    public function index()
    {
        if ($this->authController->isConnected()) {
            return redirect()->to('connecter')->with('error', 'Vous n\'êtes pas connecté.');
        }

        $this->rattrapageModel->updateEtatByDate();

        $perPage = max((int) ($this->request->getGet('perPage') ?? 10), 1);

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
        if ($this->authController->isConnected()) {
            return redirect()->to('connecter')->with('error', 'Vous n\'êtes pas connecté.');
        }

        if ($this->authController->isENS()) {
            return redirect()->to('rattrapage')->with('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
        }

        $dataArray = $this->dsModel->getDsWithDetails($idDs);

        if (! $dataArray) {
            return redirect()->to('ds')->with('error', 'DS non trouvé');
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

        $perPage = max((int) ($this->request->getGet('perPage') ?? 10), 1);
        $keyword = $this->request->getGet('keyword') ?? '';

        $data['keyword'] = $keyword;
        $data['students'] = $this->studentModel->getPaginatedStudentsByDSiD($idDs, $perPage, $keyword);
        $data['pager'] = $this->studentModel->pager;
        $data['types'] = ['MACHINE' => 'Machine', 'ORAL' => 'Oral', 'PAPIER' => 'Papier'];

        return view('rattrapage/ajout', $data);
    }

    /**
     * Enregistrement d'un rattrapage
     */
    public function save($idDs)
    {
        if ($this->authController->isConnected()) {
            return redirect()->to('connecter')->with('error', 'Vous n\'êtes pas connecté.');
        }

        if ($this->authController->isENS()) {
            return redirect()->to('rattrapage')->with('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
        }

        $dsInformation = $this->dsModel->getDsWithDetails($idDs);
        if (! $dsInformation) {
            return redirect()->to('ds')->with('error', 'DS non trouvé');
        }

        // On ne valide que les champs saisis par l'utilisateur
        $rules = [
            'date'      => 'required|valid_date',
            'hour'      => 'required|regex_match[/^(?:[01]\d|2[0-3]):[0-5]\d$/]',
            'type'      => 'required|in_list[MACHINE,PAPIER,ORAL]',
            'duration'  => 'required|regex_match[/^(?:[01]\d|2[0-3]):[0-5]\d$/]',
            'room'      => 'required|alpha_numeric|max_length[10]',
            'justify.*' => 'in_list[on,off]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput();
        }

        $post      = $this->request->getPost();
        $justifies = $post['justify'] ?? [];

        $perPage  = max((int) ($this->request->getGet('perPage') ?? 10), 1);
        $keyword  = $this->request->getGet('keyword') ?? '';
        $students = $this->studentModel->getPaginatedStudentsByDSiD($idDs, $perPage, $keyword);

        $duration = substr($post['duration'], 0, 2) * 60 + substr($post['duration'], 3, 2);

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

        foreach ($students as $student) {
            $codeEtudiant = $student['id'];
            $justified    = (($justifies[$codeEtudiant] ?? 'off') === 'on') ? 1 : 0;
            $this->absenceModel->markForMakeup((int) $idDs, $codeEtudiant, $justified);

            if ($justified === 1) {
                $message = "<p>Bonjour " . esc($student['prenom']) . " " . esc($student['nom']) . ",</p>"
                    . "<p>Un rattrapage a été programmé pour le DS initialement prévu le " . esc($dsInformation['date_ds']) . ".</p>"
                    . "<p><b>Détails du rattrapage :</b><br>"
                    . "Date : " . esc($post['date']) . "<br>"
                    . "Heure : " . esc($post['hour']) . "<br>"
                    . "Durée : " . esc($post['duration']) . "<br>"
                    . "Salle : " . esc($post['room']) . "<br>"
                    . "Type : " . esc($post['type']) . "</p>"
                    . "<p>Veuillez vous présenter à l'heure indiquée.</p>"
                    . "<p>Cordialement,<br>L'équipe MySGRDS</p>";
                $this->emailControl->sendMail($student['email'], 'Nouveau Rattrapage le ' . $post['date'], $message);
            }
        }

        $this->dsModel->setEtat($idDs, 'PREVU');

        $rattrapageId = $this->rattrapageModel->insertRattrapage($data);

        if (! $rattrapageId) {
            return redirect()->back()->withInput()->with('error', 'Erreur lors de la création du rattrapage');
        }

        return redirect()->to('rattrapage')->with('success', 'Rattrapage ajouté avec succès');
    }

    /**
     * Annulation d'un rattrapage
     */
    public function refuser($id)
    {
        if ($this->authController->isConnected()) {
            return redirect()->to('connecter')->with('error', 'Vous n\'êtes pas connecté.');
        }

        if ($this->authController->isENS()) {
            return redirect()->to('rattrapage')->with('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
        }

        if (! $id) {
            return redirect()->to('rattrapage')->with('error', 'ID du rattrapage non spécifié');
        }

        $rattrapage = $this->rattrapageModel->find($id);
        if (! $rattrapage) {
            return redirect()->to('rattrapage')->with('error', 'Rattrapage non trouvé');
        }

        $this->rattrapageModel->updateEtat($id, 'REFUSE');
        $rattrapage = $this->rattrapageModel->getRattrapageWithDetails($id);

        $students = $this->studentModel->getPaginatedStudentsByDSiD($rattrapage['id_ds'], 1000, null);

        foreach ($students as $student) {
            $this->absenceModel->markForMakeup($rattrapage['id_ds'], $student['id'], 0);
            $this->emailControl->sendMail($student['email'], 'Rattrapage ANNULÉ pour le DS du ' . $rattrapage['date_ds'],
                "<p>Bonjour " . esc($student['prenom']) . " " . esc($student['nom']) . ",</p>"
                . "<p>Le rattrapage initialement prévu le " . esc($rattrapage['date_rattrapage']) . " pour le DS du " . esc($rattrapage['date_ds']) . " a été annulé.</p>"
                . "<p>Cordialement,<br>L'équipe MySGRDS</p>"
            );
        }

        return redirect()->to('rattrapage')->with('success', 'Rattrapage annulé avec succès.');
    }

    /**
     * Détail d'un rattrapage
     */
    public function detail($id)
    {
        if ($this->authController->isConnected()) {
            return redirect()->to('connecter')->with('error', 'Vous n\'êtes pas connecté.');
        }

        $rattrapage = $this->rattrapageModel->getRattrapageWithDetails($id);

        if (! $rattrapage) {
            return redirect()->to('rattrapage')->with('error', 'Rattrapage non trouvé');
        }

        $perPage = max((int) ($this->request->getGet('perPage') ?? 10), 1);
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
        if ($this->authController->isConnected()) {
            return redirect()->to('connecter')->with('error', 'Vous n\'êtes pas connecté.');
        }

        if ($this->authController->isENS()) {
            return redirect()->to('rattrapage')->with('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
        }

        $rattrapage = $this->rattrapageModel->getRattrapageWithDetails($id);

        if (! $rattrapage) {
            return redirect()->to('rattrapage')->with('error', 'Rattrapage non trouvé');
        }

        $perPage = max((int) ($this->request->getGet('perPage') ?? 10), 1);
        $keyword = $this->request->getGet('keyword') ?? '';

        // Récupérer les étudiants absents du DS associé
        $data['students'] = $this->studentModel->getPaginatedStudentsByDSiD($rattrapage['id_ds'], $perPage, $keyword);
        $data['pager'] = $this->studentModel->pager;
        $data['keyword'] = $keyword;
        $data['rattrapage'] = $rattrapage;
        $data['types'] = ['MACHINE' => 'Machine', 'ORAL' => 'Oral', 'PAPIER' => 'Papier'];

        return view('rattrapage/modifier', $data);
    }

    /**
     * Mise à jour d'un rattrapage
     */
    public function update($id)
    {
        if ($this->authController->isConnected()) {
            return redirect()->to('connecter')->with('error', 'Vous n\'êtes pas connecté.');
        }

        if ($this->authController->isENS()) {
            return redirect()->to('rattrapage')->with('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
        }

        $rattrapage = $this->rattrapageModel->find($id);

        if (! $rattrapage) {
            return redirect()->to('rattrapage')->with('error', 'Rattrapage non trouvé');
        }

        $rules = [
            'date'     => 'required|valid_date',
            'hour'     => 'required|regex_match[/^(?:[01]\d|2[0-3]):[0-5]\d$/]',
            'type'     => 'required|in_list[MACHINE,PAPIER,ORAL]',
            'duration' => 'required|regex_match[/^(?:[01]\d|2[0-3]):[0-5]\d$/]',
            'room'     => 'required|alpha_numeric|max_length[10]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput();
        }

        // Le rattrapage ne repasse à PREVU qu'une fois le formulaire validé
        $this->rattrapageModel->updateEtat($id, 'PREVU');

        $post = $this->request->getPost();

        // Convertir la durée en minutes
        [$heures, $minutes] = explode(':', $post['duration']);
        $dureeMinutes = ((int) $heures * 60) + (int) $minutes;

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

        $rattrapes = $this->request->getPost('rattrape') ?? [];
        $rattrapage = $this->rattrapageModel->getRattrapageWithDetails($id);

        $students = $this->studentModel->getPaginatedStudentsByDSiD($rattrapage['id_ds'], 1000, null);

        foreach ($students as $student) {
            $codeEtudiant = $student['id'];
            $rattrape = isset($rattrapes[$codeEtudiant]) ? 1 : 0;
            $this->absenceModel->markForMakeup($rattrapage['id_ds'], $codeEtudiant, $rattrape);
            $this->emailControl->sendMail($student['email'], 'Modification Rattrapage le ' . $post['date'],
                "<p>Bonjour " . esc($student['prenom']) . " " . esc($student['nom']) . ",</p>"
                . "<p>Le rattrapage initialement prévu a été modifié. Voici les nouveaux détails :</p>"
                . "<p><b>Détails du rattrapage :</b><br>"
                . "Ressource : " . esc($rattrapage['coderessource'] . ' ' . $rattrapage['nomressource']) . "<br>"
                . "Date : " . esc($post['date']) . "<br>"
                . "Heure : " . esc($post['hour']) . "<br>"
                . "Durée : " . esc($post['duration']) . "<br>"
                . "Salle : " . esc($post['room']) . "<br>"
                . "Type : " . esc($post['type']) . "</p>"
                . "<p>Veuillez vous présenter à l'heure indiquée.</p>"
                . "<p>Cordialement,<br>L'équipe MySGRDS</p>"
            );
        }

        return redirect()->to('rattrapage/detail/' . $id)->with('success', 'Rattrapage modifié avec succès');
    }
}