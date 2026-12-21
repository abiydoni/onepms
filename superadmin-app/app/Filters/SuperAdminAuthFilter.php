<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class SuperAdminAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $uri      = $request->getUri()->getPath();
        $cleanUri = trim(str_replace('index.php', '', $uri), '/');

        if (
            in_array($cleanUri, ['login', 'login/auth', 'logout'], true)
            || str_starts_with($cleanUri, 'lang/')
        ) {
            return null;
        }

        $session = service('session');
        if (! $session->get('sa_logged_in') || ! $session->get('sa_user_id')) {
            return redirect()->to('/login')->with('error', 'Silakan login sebagai Super Admin terlebih dahulu.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}

