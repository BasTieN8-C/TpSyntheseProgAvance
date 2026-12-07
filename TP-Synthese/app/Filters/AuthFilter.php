<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * [v2] Remplace les appels $this->authController->isConnected() / isDE() / isENS()
 * dupliqués dans chaque méthode des contrôleurs.
 * Usage dans Routes.php : 'filter' => 'auth' (connecté) ou 'auth:DE' / 'auth:ENS' (rôle exigé).
 */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        if (! $session->get('connected')) {
            // Mémorise la page demandée pour y revenir après connexion (ex : lien reçu par mail)
            if ($request->getMethod() === 'GET') {
                $session->setTempdata('redirect_after_login', uri_string(), 300);
            }

            return redirect()->to(site_url('connecter'))->with('error', 'Vous n\'êtes pas connecté.');
        }

        if ($arguments && ! in_array($session->get('fonction'), $arguments, true)) {
            return redirect()->to(site_url('rattrapage'))->with('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
