<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\TeachersModel;

class Auth extends BaseController
{
    /**
     * Initialise la session pour un enseignant.
     */
    private function startSessionForUser(array $user): void
    {
        $session = session();

        // Nouvel identifiant de session à la connexion (protection contre la fixation de session) :
        // on régénère d'abord, on enregistre ensuite.
        $session->regenerate();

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

        // Limitation des tentatives : 5 par minute et par adresse IP (service Throttler)
        $throttler = service('throttler');
        if ($throttler->check(md5('connexion-' . $this->request->getIPAddress()), 5, MINUTE) === false) {
            return redirect()->back()->withInput()
                             ->with('error', 'Trop de tentatives de connexion. Réessayez dans ' . $throttler->getTokenTime() . ' secondes.');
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
            return redirect()->to(site_url($redirectUrl))->with('success', 'Connexion réussie.');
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

        $model = new TeachersModel();

        $user = $model
            ->groupStart()
                ->where('code', $login)
                ->orWhere('email', $login)
            ->groupEnd()
            ->first();

        if ($user) {
            $jeton = $model->creerJetonReinitialisation($user['code']);

            // Un échec d'envoi est journalisé par le service, sans être révélé à l'écran
            service('notification')->envoyerLienReinitialisation($user, site_url('reinitialiser/' . $jeton));
        }

        // Même message dans tous les cas : on ne révèle pas si le compte existe
        return redirect()->to(site_url('mot-de-passe-oublie'))
                         ->with('message', 'Si un compte existe pour cet identifiant, un e-mail de réinitialisation a été envoyé.');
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

        $model = new TeachersModel();

        if (! $model->trouverParJeton($token)) {
            return redirect()->to(site_url('connecter'))->with('error', 'Lien de réinitialisation invalide ou expiré.');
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

        $model = new TeachersModel();

        // Le jeton est revérifié lors de la mise à jour
        $user = $model->trouverParJeton($token);
        if (! $user) {
            return redirect()->to(site_url('connecter'))->with('error', 'Lien de réinitialisation invalide ou expiré.');
        }

        $rules = [
            'password'         => 'required|min_length[8]',
            'password_confirm' => 'required|matches[password]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput();
        }

        // Nouveau mot de passe haché, jeton invalidé
        $model->changerMotDePasse($user['code'], (string) $this->request->getPost('password'));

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
