<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\TeachersModel;
use CodeIgniter\I18n\Time;
use Config\Services;

class Auth extends BaseController
{
    /**
     * Initialise la session pour un enseignant.
     */
    private function startSessionForUser(array $user): void
    {
        $session = session();

        $session->set([
            'connected' => true,
            'code'      => $user['code'],
            'nom'       => $user['nom'],
            'prenom'    => $user['prenom'],
            'email'     => $user['email'],
            'fonction'  => $user['fonction'],
            'photo'     => $user['photo'] ?? null,
        ]);
    }

    /**
     * Page de connexion
     */
    public function login()
    {
        helper('form');

        $session = session();

        // Déjà connecté → accueil rattrapage
        if ($session->get('connected')) {
            $redirectUrl = session()->getTempdata('redirect_after_login');
            if ($redirectUrl) {
                return redirect()->to(site_url($redirectUrl));
            }
            return redirect()->to(site_url('rattrapage'));
        }

        // Simple affichage du formulaire
        return view('auth/login', [
            'error'   => session()->getFlashdata('error'),
            'message' => session()->getFlashdata('message'),
        ]);
    }

    /**
     * Traitement du formulaire de login
     */
    public function doLogin()
    {
        helper('form');

        $rules = [
            'username' => 'required',
            'password' => 'required',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput();
        }

        $username = $this->request->getPost('username');
        $password = $this->request->getPost('password');

        $model = new TeachersModel();

        // Login par code OU par email
        $user = $model
            ->groupStart()
                ->where('code', $username)
                ->orWhere('email', $username)
            ->groupEnd()
            ->first();

        if (! $user || ! password_verify($password, $user['password'])) {
            return redirect()->back()->withInput()->with('error', 'Identifiant ou mot de passe incorrect.');
        }

        // OK → session
        $this->startSessionForUser($user);

        // Redirection intelligente après login
        $redirectUrl = session()->getTempdata('redirect_after_login');
        if ($redirectUrl) {
            return redirect()->to(site_url($redirectUrl))->with('success', 'Connexion réussie. Redirection vers le détail DS.');
        }

        return redirect()->to(site_url('rattrapage'));
    }

    // -------------------------------------------------------------------
    //  PAGE "Mot de passe oublié"
    // -------------------------------------------------------------------
    public function forgotPassword()
    {
        helper('form');

        return view('auth/forgot_password', [
            'error'   => session()->getFlashdata('error'),
            'message' => session()->getFlashdata('message'),
        ]);
    }

    // -------------------------------------------------------------------
    //  TRAITEMENT DU FORMULAIRE "Mot de passe oublié"
    // -------------------------------------------------------------------
    public function doForgotPassword()
    {
        helper('form');

        if (! $this->validate(['login' => 'required'])) {
            return redirect()->back()->withInput();
        }

        $login = trim((string) $this->request->getPost('login'));

        $model = new \App\Models\TeachersModel();

        $user = $model
            ->groupStart()
                ->where('code', $login)
                ->orWhere('email', $login)
            ->groupEnd()
            ->first();

        if (! $user) {
            return redirect()->to(site_url('mot-de-passe-oublie'))
                             ->with('message', 'Si un compte existe pour cet identifiant, un email de réinitialisation a été envoyé.');
        }

        $token   = bin2hex(random_bytes(16));
        $expires = Time::now()->addHours(1);

        $model->update($user['code'], [
            'reset_token'   => $token,
            'reset_expires' => $expires->toDateTimeString(),
        ]);

        $resetLink = site_url('reinitialiser/' . $token);

        if (! service('notification')->envoyerLienReinitialisation($user, $resetLink)) {
            return redirect()->back()->withInput()
                             ->with('error', 'Erreur lors de l’envoi de l’email de réinitialisation.');
        }

        return redirect()->to(site_url('mot-de-passe-oublie'))
                         ->with('message', 'Un email de réinitialisation a été envoyé (si un compte existe pour cet identifiant).');
    }

    // -------------------------------------------------------------------
    //  FORMULAIRE DE NOUVEAU MOT DE PASSE
    // -------------------------------------------------------------------
    public function resetPassword(?string $token = null)
    {
        helper('form');

        if ($token === null) {
            return redirect()->to(site_url('connecter'));
        }

        $model = new \App\Models\TeachersModel();
        $user  = $model->where('reset_token', $token)->first();

        if (! $user) {
            session()->setFlashdata('error', 'Lien de réinitialisation invalide.');
            return redirect()->to(site_url('connecter'));
        }

        if (! empty($user['reset_expires']) && Time::now()->isAfter($user['reset_expires'])) {
            session()->setFlashdata('error', 'Lien de réinitialisation expiré.');
            return redirect()->to(site_url('connecter'));
        }

        return view('auth/reset_password', [
            'token'  => $token,
            'error'  => session()->getFlashdata('error'),
        ]);
    }

    // -------------------------------------------------------------------
    //  TRAITEMENT DU NOUVEAU MOT DE PASSE
    // -------------------------------------------------------------------
    public function doResetPassword(string $token)
    {
        helper('form');

        $rules = [
            'password'         => 'required|min_length[6]',
            'password_confirm' => 'required|matches[password]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput();
        }

        $model = new \App\Models\TeachersModel();
        $user  = $model->where('reset_token', $token)->first();

        if (! $user) {
            session()->setFlashdata('error', 'Lien de réinitialisation invalide.');
            return redirect()->to(site_url('connecter'));
        }

        // Vérifier expiration
        if (! empty($user['reset_expires']) && Time::now()->isAfter($user['reset_expires'])) {
            session()->setFlashdata('error', 'Lien de réinitialisation expiré.');
            return redirect()->to(site_url('connecter'));
        }

        $newPassword = $this->request->getPost('password');

        $model->update($user['code'], [
            'password'      => password_hash($newPassword, PASSWORD_DEFAULT),
            'reset_token'   => null,
            'reset_expires' => null,
        ]);

        session()->setFlashdata('message', 'Mot de passe modifié, vous pouvez vous connecter.');
        return redirect()->to(site_url('connecter'));
    }

    /**
     * Déconnexion (POST protégé par le jeton CSRF)
     */
    public function logout()
    {
        session()->destroy();

        return redirect()->to('/connecter');
    }

}
