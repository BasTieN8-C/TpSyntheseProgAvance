<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Contrôle d'accès : la route n'est accessible qu'à un enseignant connecté.
 * Sinon, redirection vers la page de connexion.
 */
class FiltreAuth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! session()->get('connected')) {
            // Après la connexion, on renverra l'utilisateur sur la page demandée
            if ($request->getMethod() === 'GET') {
                session()->setTempdata('redirect_after_login', uri_string(), 300);
            }

            return redirect()->to(site_url('connecter'))->with('error', 'Vous n\'êtes pas connecté.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
