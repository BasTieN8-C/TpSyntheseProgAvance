<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\TeachersModel;
use App\Models\RessourceModel;
class Profil extends BaseController
{
    /** Dossier (dans public/) où sont rangées les photos de profil */
    private const DOSSIER_PHOTOS = 'uploads/photos/';

    public function __construct()
    {
        helper(['form', 'html']);
    }

    public function index()
    {
        $session = session();
        $code  = $session->get('code');
        $model = new TeachersModel();

        $user = $model->find($code);

        $data = [
            'user'       => $user,
            'error'      => session()->getFlashdata('error'),
            'message'    => session()->getFlashdata('message'),
        ];

        return view('profil/profil', $data);
    }

    public function edit()
    {
        $session = session();

        $code  = $session->get('code');
        $model = new TeachersModel();

        $user = $model->find($code);

        $data = [
            'user'       => $user,
            'error'      => session()->getFlashdata('error'),
            'message'    => session()->getFlashdata('message'),
        ];
        
        return view('profil/modification', $data);
    }
    
    public function update()
    {
        $session = session();

        $code  = $session->get('code');
        $model = new TeachersModel();
        $user  = $model->find($code);
        
        $rules = [
            'nom'   => 'required|max_length[100]',
            'prenom'=> 'required|max_length[100]',
            'email' => "required|valid_email|is_unique[enseignant.email,code,{$code}]|max_length[100]",
        ];
        
        $file = $this->request->getFile('photo');
        $hasPhoto = $file && $file->isValid() && ! $file->hasMoved();
        
        if ($hasPhoto) {
            // Fichier valide, image jpg/jpeg/png uniquement, 2 Mo maximum
            $rules['photo'] = 'uploaded[photo]'
                . '|max_size[photo,2048]'
                . '|is_image[photo]'
                . '|ext_in[photo,jpg,jpeg,png]'
                . '|mime_in[photo,image/jpg,image/jpeg,image/png]';
        }

        if (! $this->validate($rules)) {
            return redirect()->to(site_url('profil/modifier'))->withInput();
        }

        $updateData = [
            'nom'    => $this->request->getPost('nom'),
            'prenom' => $this->request->getPost('prenom'),
            'email'  => $this->request->getPost('email'),
        ];

        if ($hasPhoto) {
            $uploadPath = FCPATH . self::DOSSIER_PHOTOS;

            if (! is_dir($uploadPath)) {
                mkdir($uploadPath, 0775, true);
            }

            // Nom unique généré par CodeIgniter pour éviter les doublons
            $newName = $file->getRandomName();
            $file->move($uploadPath, $newName);

            // L'ancienne photo n'est plus utilisée : on la supprime du serveur
            $this->supprimerFichierPhoto($user['photo'] ?? null);

            $relativePath = self::DOSSIER_PHOTOS . $newName;

            $updateData['photo'] = $relativePath;

            $session->set('photo', $relativePath);
        }
        
        $model->update($code, $updateData);

        // Le layout affiche le nom depuis la session : on la garde à jour
        $session->set([
            'nom'    => $updateData['nom'],
            'prenom' => $updateData['prenom'],
            'email'  => $updateData['email'],
        ]);

        $session->setFlashdata('message', 'Votre profil a été mis à jour avec succès.');

        return redirect()->to(site_url('profil'));
    }

    /**
     * Supprime la photo de profil : fichier effacé du serveur et colonne photo remise à NULL
     */
    public function supprimerPhoto()
    {
        $session = session();
        $code    = $session->get('code');
        $model   = new TeachersModel();
        $user    = $model->find($code);

        $this->supprimerFichierPhoto($user['photo'] ?? null);

        $model->update($code, ['photo' => null]);
        $session->set('photo', null);

        return redirect()->to(site_url('profil'))->with('message', 'Votre photo de profil a été supprimée.');
    }

    /**
     * Supprime le fichier d'une photo s'il existe.
     * Seuls les fichiers du dossier uploads/photos peuvent être supprimés.
     */
    private function supprimerFichierPhoto(?string $photo): void
    {
        if (empty($photo)) {
            return;
        }

        $chemin = FCPATH . self::DOSSIER_PHOTOS . basename($photo);

        if (is_file($chemin)) {
            unlink($chemin);
        }
    }

    public function change_password()
    {
        $session = session();

        // Sécurité de base

        return view('profil/modifier_mdp');
    }

    public function save_password()
    {
        $session = session();

        $rules = [
            'current_password' => 'required',
            'new_password'     => 'required|min_length[8]',
            'confirm_password' => 'required|matches[new_password]',
        ];

        $messages = [
            'confirm_password' => [
                'matches' => 'La confirmation ne correspond pas au nouveau mot de passe.'
            ],
            'new_password' => [
                'min_length' => 'Le mot de passe doit faire au moins 8 caractères.'
            ]
        ];

        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput();
        }

        $model = new TeachersModel();
        $code  = $session->get('code');
        $user  = $model->find($code);

        $currentPasswordInput = $this->request->getPost('current_password');

        if (! password_verify($currentPasswordInput, $user['password'])) {
            return redirect()->back()->withInput()->with('error', 'Le mot de passe actuel est incorrect.');
        }

        $newPassword = $this->request->getPost('new_password');
        
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        $model->update($code, ['password' => $hashedPassword]);

        return redirect()->to(site_url('profil'))
                         ->with('message', 'Votre mot de passe a été modifié avec succès.');
    }

    public function gestionRessources()
    {
        $session = session();
        $teacherCode = $session->get('code');

        $teachersModel = new TeachersModel();
        $ressourceModel = new RessourceModel();

        // Récupérer les ressources associées à l'enseignant (toutes, pas seulement d'un semestre)
        $teacherResourcesRaw = $teachersModel->getResourcesByTeacher($teacherCode);
        $teacherResources = array_column($teacherResourcesRaw, 'coderessource');

        // Envoi des ressources cochées au frontend pour gestion JS  
        return view('profil/gestion_ressources', [
            'teacherResources' => $teacherResources
        ]);
    }

    public function updateRessources()
    {
        $session = session();
        $teacherCode = $session->get('code');
        $teachersModel = new TeachersModel();
        $ressourceModel = new RessourceModel();

        $selectedResources = $this->request->getPost('resources') ?? [];
        if (! is_array($selectedResources)) {
            $selectedResources = [];
        }

        // On ne garde que des codes de ressources existants, puis le modèle
        // remplace les associations de l'enseignant
        $validCodes = $ressourceModel->getAllResourceCodes();
        $teachersModel->syncResourcesForTeacher(
            $teacherCode,
            array_values(array_intersect($selectedResources, $validCodes))
        );

        return redirect()->to(site_url('profil/gestion-ressources'))->with('message', 'Ressources mises à jour avec succès.');
    }
}