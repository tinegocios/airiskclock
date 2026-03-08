<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class ThrottleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $throttle = service('throttler');
        if ($throttle->check($request->getIPAddress(), 60, MINUTE) === false) {
            return service('response')
                ->setStatusCode(429)
                ->setJSON([
                    'success' => false,
                    'message' => 'Demasiadas solicitudes. Intenta de nuevo en un momento.',
                ]);
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
