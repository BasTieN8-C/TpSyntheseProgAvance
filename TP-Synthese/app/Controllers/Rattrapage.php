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

/**
 * [v2] Les contrôles "connecté / rôle" sont faits par le filtre 'auth' (Config/Routes.php).
 */
class Rattrapage extends BaseController
{
    protected $rattrapageModel;
    protected $dsModel;
    protected $teacherModel;
    protected $studentModel;
    protected $semesterModel;
    protected $resourceModel;
    protected $absenceModel;

    private const TYPES = ['MACHINE' => 'Machine', 'ORAL' => 'Oral', 'PAPIER' => 'Papier'];

    // [v2] règles partagées par save() et update() (la salle acceptait 3 caractères exactement,
    // alors que les données existantes utilisent "S101" : impossible de modifier ces rattrapages)
    private const RULES = [
        'date'     => 'required|valid_date[Y-m-d]',
        'hour'     => 'required|regex_match[/^(?:[01]\d|2[0-3]):[0-5]\d(:00)?$/]',
        'type'     => 'required|in_list[MACHINE,PAPIER,ORAL]',
        'duration' => 'required|regex_match[/^(?:[01]\d|2[0-3]):[0-5]\d$/]',
        'room'     => 'required|alpha_numeric_punct|min_length[2]|max_length[10]',
    ];

    // [v2] plus d'instanciation des contrôleurs Auth et MailController, plus de requête getRole() à chaque page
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
        $this->rattrapageModel->updateEtatByDate();

        $perPage = max((int) ($this->request->getGet('perPage') ?? 10), 1);

        $filters = [
            'keyword' => $this->request->getGet('keyword') ?? '',
            'resource' => $this->request->getGet('resource') ?? '',
            'semester' => $this->request->getGet('semester') ?? '',
            'teacher' => $this->request->getGet('teacher') ?? '',
            'date_debut' => $this->request->getGet('date_debut') ?? '',
            'date_fin' => $this->request->getGet('date_fin') ?? ''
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
     * [v2] Un enseignant ne peut gérer que les rattrapages des DS dont il est responsable
     * (avant : n'importe quel enseignant pouvait modifier/annuler n'importe quel rattrapage).
     */
    private function ownsDs(array $ds): bool
    {
        return ($ds['enseignant_code'] ?? $ds['codeenseignant'] ?? null) === session('code');
    }

    private function durationToMinutes(string $hhmm): int
    {
        [$h, $m] = explode(':', $hhmm);

        return (int) $h * 60 + (int) $m;
    }

    /**
     * Formulaire d'ajout d'un rattrapage (depuis un DS)
     */
    public function ajout($idDs)
    {
        $ds = $this->dsModel->getDsWithDetails($idDs);

        if (!$ds) {
            return redirect()->to('ds')->with('error', 'DS non trouvé');
        }
        if (!$this->ownsDs($ds)) {
            return redirect()->to('ds/detail/' . $idDs)->with('error', 'Ce DS n\'est pas sous votre responsabilité.');
        }
        // [v2] empêche de créer plusieurs rattrapages pour un même DS
        if ($this->dsModel->hasActiveRattrapage((int) $idDs)) {
            return redirect()->to('ds/detail/' . $idDs)->with('error', 'Un rattrapage existe déjà pour ce DS.');
        }

        $data['DSInformation'] = [
            'idDs' => $ds['id_ds'],
            'semester' => $ds['semestre_code'],
            'resource' => $ds['coderessource'] . ' ' . $ds['nomressource'],
            'teacher' => $ds['enseignant_complet'],
            'date' => $ds['date_ds'],
            'type' => $ds['type_exam'],
            'duration' => $ds['duree_minutes']
        ];

        // [v2] tous les absents sur une page : avec la pagination, seuls les 10 premiers pouvaient être convoqués
        $data['students'] = $this->studentModel->getAbsentStudentsByDs((int) $idDs);
        $data['keyword'] = '';
        $data['types'] = self::TYPES;

        return view('rattrapage/ajout', $data);
    }

    public function save($idDs)
    {
        $ds = $this->dsModel->getDsWithDetails($idDs);

        if (!$ds) {
            return redirect()->to('ds')->with('error', 'DS non trouvé');
        }
        if (!$this->ownsDs($ds) || $this->dsModel->hasActiveRattrapage((int) $idDs)) {
            return redirect()->to('ds/detail/' . $idDs)->with('error', 'Action non autorisée sur ce DS.');
        }

        // [v2] les champs cachés semester/resource/teacher/codeEnseignant ne sont plus lus : ils venaient du
        // navigateur (falsifiables) alors que le serveur connaît déjà ces informations via le DS.
        if (!$this->validate(self::RULES)) {
            return redirect()->back()->withInput();
        }

        $post = $this->request->getPost();
        $convoques = $post['justify'] ?? [];

        $rattrapage = [
            'id_ds' => (int) $idDs,
            'code' => $ds['enseignant_code'],
            'date_rattrapage' => $post['date'],
            'duree_minutes' => $this->durationToMinutes($post['duration']),
            'heure_debut' => $post['hour'],
            'etat' => 'PREVU',
            'mail_envoye' => 0,
            'type_exam' => $post['type'],
            'salle' => $post['room']
        ];

        $students = $this->studentModel->getAbsentStudentsByDs((int) $idDs);

        // [v2] transaction : rattrapage + convocations + état du DS enregistrés ensemble
        $db = db_connect();
        $db->transStart();
        $rattrapageId = $this->rattrapageModel->insertRattrapage($rattrapage);
        foreach ($students as $student) {
            $this->absenceModel->markForMakeup((int) $idDs, $student['id'], ($convoques[$student['id']] ?? '') === 'on' ? 1 : 0);
        }
        $this->dsModel->setEtat((int) $idDs, 'PREVU');
        $db->transComplete();

        if (!$db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'Erreur lors de la création du rattrapage');
        }

        // [v2] mails envoyés après l'enregistrement (avant : envoyés même si l'insertion échouait ensuite)
        $sent = $this->notifyStudents((int) $idDs, $rattrapage, 'prevu');
        $this->rattrapageModel->update($rattrapageId, ['mail_envoye' => $sent > 0 ? 1 : 0]);

        return redirect()->to('rattrapage')->with('success', 'Rattrapage ajouté avec succès');
    }

    /**
     * [v2] Mail aux étudiants convoqués (code dupliqué 3 fois auparavant). Renvoie le nombre de mails envoyés.
     */
    private function notifyStudents(int $idDs, array $rattrapage, string $action, ?array $students = null): int
    {
        $ds = $this->dsModel->getDsWithDetails($idDs);
        $students ??= $this->studentModel->getAbsentStudentsByDs($idDs, true);
        $subjects = [
            'prevu'   => 'Nouveau rattrapage le ',
            'modifie' => 'Modification du rattrapage le ',
            'annule'  => 'Rattrapage ANNULÉ du ',
        ];

        $sent = 0;
        foreach ($students as $student) {
            $sent += (int) service('mailer')->sendView(
                $student['email'],
                $subjects[$action] . date('d/m/Y', strtotime($rattrapage['date_rattrapage'])),
                'rattrapage',
                ['student' => $student, 'ds' => $ds, 'rattrapage' => $rattrapage, 'action' => $action]
            );
        }

        return $sent;
    }

    /**
     * Annulation d'un rattrapage. [v2] POST + CSRF, contrôle du propriétaire.
     */
    public function refuser($id)
    {
        $rattrapage = $this->rattrapageModel->getRattrapageWithDetails($id);
        if (!$rattrapage) {
            return redirect()->to('rattrapage')->with('error', 'Rattrapage non trouvé');
        }
        if (!$this->ownsDs($rattrapage)) {
            return redirect()->to('rattrapage/detail/' . $id)->with('error', 'Ce rattrapage n\'est pas sous votre responsabilité.');
        }

        // [v2] on récupère les convoqués AVANT de les décocher (avant : mail d'annulation envoyé à tous les absents)
        $convoques = $this->studentModel->getAbsentStudentsByDs((int) $rattrapage['id_ds'], true);

        $db = db_connect();
        $db->transStart();
        $this->rattrapageModel->updateEtat($id, 'REFUSE');
        $this->absenceModel->where('id_ds', $rattrapage['id_ds'])->set('rattrape', 0)->update();
        // [v2] le DS repasse EN ATTENTE pour que l'enseignant puisse reprogrammer ou indiquer "pas de rattrapage"
        $this->dsModel->setEtat((int) $rattrapage['id_ds'], 'EN ATTENTE');
        $db->transComplete();

        $this->notifyStudents((int) $rattrapage['id_ds'], $rattrapage, 'annule', $convoques);

        return redirect()->to('rattrapage')->with('success', 'Rattrapage annulé avec succès.');
    }

    /**
     * Détail d'un rattrapage
     */
    public function detail($id)
    {
        $rattrapage = $this->rattrapageModel->getRattrapageWithDetails($id);

        if (!$rattrapage) {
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
        $rattrapage = $this->rattrapageModel->getRattrapageWithDetails($id);

        if (!$rattrapage) {
            return redirect()->to('rattrapage')->with('error', 'Rattrapage non trouvé');
        }
        if (!$this->ownsDs($rattrapage) || $rattrapage['etat'] === 'REFUSE') {
            return redirect()->to('rattrapage/detail/' . $id)->with('error', 'Vous ne pouvez pas modifier ce rattrapage.');
        }

        // [v2] tous les absents sur une page (cf. ajout())
        $data['students'] = $this->studentModel->getAbsentStudentsByDs((int) $rattrapage['id_ds']);
        $data['keyword'] = '';
        $data['rattrapage'] = $rattrapage;
        $data['types'] = self::TYPES;
        $data['validation'] = \Config\Services::validation();

        return view('rattrapage/modifier', $data);
    }

    /**
     * Mise à jour d'un rattrapage
     */
    public function update($id)
    {
        $rattrapage = $this->rattrapageModel->getRattrapageWithDetails($id);

        if (!$rattrapage) {
            return redirect()->to('rattrapage')->with('error', 'Rattrapage non trouvé');
        }
        if (!$this->ownsDs($rattrapage) || $rattrapage['etat'] === 'REFUSE') {
            return redirect()->to('rattrapage/detail/' . $id)->with('error', 'Vous ne pouvez pas modifier ce rattrapage.');
        }

        // [v2] l'état était passé à PREVU AVANT la validation ; et en cas d'erreur la vue plantait
        // (variables $students / $pager absentes) → simple redirection avec les erreurs.
        if (!$this->validate(self::RULES)) {
            return redirect()->back()->withInput();
        }

        $post = $this->request->getPost();
        $rattrapes = $post['rattrape'] ?? [];

        $data = [
            'date_rattrapage' => $post['date'],
            'duree_minutes' => $this->durationToMinutes($post['duration']),
            'heure_debut' => $post['hour'],
            'salle' => $post['room'],
            'type_exam' => $post['type'],
            'etat' => $post['date'] < date('Y-m-d') ? 'TERMINE' : 'PREVU',
        ];

        $db = db_connect();
        $db->transStart();
        $this->rattrapageModel->updateRattrapage($id, $data);
        foreach ($this->studentModel->getAbsentStudentsByDs((int) $rattrapage['id_ds']) as $student) {
            $this->absenceModel->markForMakeup((int) $rattrapage['id_ds'], $student['id'], isset($rattrapes[$student['id']]) ? 1 : 0);
        }
        $db->transComplete();

        if (!$db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'Erreur lors de la modification du rattrapage');
        }

        // [v2] mail uniquement aux étudiants convoqués (avant : à tous les absents, même non convoqués)
        $this->notifyStudents((int) $rattrapage['id_ds'], array_merge($rattrapage, $data), 'modifie');

        return redirect()->to('rattrapage/detail/' . $id)->with('success', 'Rattrapage modifié avec succès');
    }
}
