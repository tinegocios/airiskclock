<?php

namespace App\Controllers;

use CodeIgniter\Controller;

abstract class BaseController extends Controller
{
    /**
     * Helpers que se cargarán automáticamente en este controlador.
     *
     * @var list<string>
     */
    protected $helpers = ['form', 'url'];

    protected function jsonResponse(array $payload, int $status = 200)
    {
        return $this->response
            ->setStatusCode($status)
            ->setHeader('X-CSRF-TOKEN', csrf_hash())
            ->setJSON($payload);
    }
}
