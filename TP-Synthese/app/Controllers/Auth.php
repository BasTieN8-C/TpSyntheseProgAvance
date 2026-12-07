<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\TeachersModel;
use CodeIgniter\I18n\Time;

class Auth extends BaseController
{
    /**
     * Initialise la session pour un enseignant.
     */
    private function startSessionForUser(array $user): void
    {
        $session = session();
        // [v2] nouvel identifiant de session à la connexion (contre la fixation de session)
        $session->regenerate();

        $session->set([
            'connected' => true,
            'code'      => $user['code'],
            'nom'       => $user['nom'],
            'prenom'    => $user['prenom'],
            'email'     => $user['email'],
            'fonction'  => $user['fonction'],
            'photo'     => $user['photo'] ?? null, // [v2] évite au layout d'interroger la BD
        ]);
    }

    /**
     * Page de login + auto-login via cookie remember_code
     */
    public function login()
    {
        helper(['form', 'cookie']);

        $session = session();

        // Déjà connecté → accueil rattrapage
        if ($session->get('connected')) {
            $redirectUrl = session()->getTempdata('redirect_after_login');
            if ($redirectUrl) {
                return redirect()->to(site_url($redirectUrl));
            }
            return redirect()->to(site_url('rattrapage'));
        }

        // Auto-login via cookie "remember_code"
        // [v2] le cookie contenait le code enseignant en clair : n'importe qui pouvait se connecter
        // en tant que n'importe qui (ex : cookie remember_code=<code du DE>). Il contient maintenant
        // un jeton aléatoire dont seul le hash est stocké en base.
        $rememberToken = get_cookie('remember_code');
        if ($rememberToken) {
            $model = new TeachersModel();
            $user  = $model->where('remember_token', hash('sha256', $rememberToken))->first();

            if ($user) {
                $this->startSessionForUser($user);
                $redirectUrl = session()->getTempdata('redirect_after_login');
                if ($redirectUrl) {
                    return redirect()->to(site_url($redirectUrl));
                }
                return redirect()->to(site_url('rattrapage'));
            }
        }

        // Simple affichage du formulaire
        return view('auth/login', [
            'error'   => session()->getFlashdata('error'),
            'message' => session()->getFlashdata('message'),
        ]);
    }

    // [v2] isConnected() / isDE() / isENS() supprimées : remplacées par App\Filters\AuthFilter.
    // Elles étaient publiques (donc routables via l'auto-routing) et leur nom était trompeur
    // (isConnected() renvoyait true quand l'utilisateur N'ÉTAIT PAS connecté).

    /**
     * Traitement du formulaire de login
     */
    public function doLogin()
    {
        helper(['form', 'cookie']);

        $rules = [
            'username' => 'required',
            'password' => 'required',
        ];

        if (! $this->validate($rules)) {
            return view('auth/login', [
                'error' => 'Veuillez remplir tous les champs.',
            ]);
        }

        $username = $this->request->getPost('username');
        $password = $this->request->getPost('password');
        $remember = $this->request->getPost('remember');

        $model = new TeachersModel();

        // Login par code OU par email
        $user = $model
            ->groupStart()
                ->where('code', $username)
                ->orWhere('email', $username)
            ->groupEnd()
            ->first();

        if (! $user || ! password_verify($password, $user['password'])) {
            return view('auth/login', [
                'error' => 'Identifiant ou mot de passe incorrect.',
            ]);
        }

        // OK → session
        $this->startSessionForUser($user);

        // Redirection intelligente après login
        $redirectUrl = session()->getTempdata('redirect_after_login');
        $response    = redirect()->to(site_url($redirectUrl ?: 'rattrapage'));

        // "Se souvenir de moi" [v2] jeton aléatoire (hash en BD) + cookie posé via la Response CI4
        if ($remember) {
            $token = bin2hex(random_bytes(32));
            $model->update($user['code'], ['remember_token' => hash('sha256', $token)]);
            $response->setCookie('remember_code', $token, 60 * 60 * 24 * 30, '', '/', '', null, true);
        } else {
            $response->deleteCookie('remember_code');
        }

        return $response;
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

        $login = trim($this->request->getPost('login') ?? '');

        if ($login === '') {
            return view('auth/forgot_password', [
                'error' => 'Veuillez saisir votre identifiant universitaire ou votre email.',
            ]);
        }

        $model = new TeachersModel();

        $user = $model
            ->groupStart()
                ->where('code', $login)
                ->orWhere('email', $login)
            ->groupEnd()
            ->first();

        if (! $user) {
            return view('auth/forgot_password', [
                'message' => 'Si un compte existe pour cet identifiant, un email de réinitialisation a été envoyé.',
            ]);
        }

        $token   = bin2hex(random_bytes(16));
        $expires = Time::now()->addHours(1);

        $model->update($user['code'], [
            'reset_token'   => $token,
            'reset_expires' => $expires->toDateTimeString(),
        ]);

        // [v2] envoi via le service partagé App\Libraries\Mailer
        service('mailer')->sendPasswordReset($user, site_url('reinitialiser/' . $token), '1 heure');

        // [v2] même message que pour un compte inexistant : on ne révèle pas si l'identifiant existe
        return view('auth/forgot_password', [
            'message' => 'Si un compte existe pour cet identifiant, un email de réinitialisation a été envoyé.',
        ]);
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
            'password'         => 'required|min_length[8]', // [v2] 8 caractères minimum partout
            'password_confirm' => 'required|matches[password]',
        ];

        if (! $this->validate($rules)) {
            session()->setFlashdata('error', 'Mot de passe invalide ou non identique.');
            return redirect()->to(site_url('reinitialiser/' . $token));
        }

        $model = new TeachersModel();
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
     * Déconnexion
     */
    public function logout()
    {
        // [v2] invalide aussi le jeton "se souvenir de moi" côté serveur
        if (session()->get('code')) {
            (new TeachersModel())->update(session()->get('code'), ['remember_token' => null]);
        }
        session()->destroy();

        return redirect()->to(site_url('connecter'))->deleteCookie('remember_code');
    }

}
