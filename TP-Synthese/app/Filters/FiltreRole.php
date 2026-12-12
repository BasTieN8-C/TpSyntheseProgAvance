<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Autorisation : la route n'est accessible qu'à la fonction donnée en argument.
 * Utilisation dans les routes : ['filter' => ['filtreAuth', 'filtreRole:DE']]
 */
class FiltreRole implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $fonctionsAutorisees = $arguments ?? [];

        if (! in_array(session()->get('fonction'), $fonctionsAutorisees, true)) {
            return redirect()->to(site_url('rattrapage'))
                ->with('error', 'Vous n\'avez pas la permission d\'accéder à cette page.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
