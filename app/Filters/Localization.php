<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class Localization implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = service('session');
        $lang = $session->get('lang') ?? config('App')->defaultLocale;
        
        // Sync everything
        config('App')->defaultLocale = $lang;
        service('language')->setLocale($lang);
        
        // Ensure request locale is set (important for database column selection)
        if (method_exists($request, 'setLocale')) {
            $request->setLocale($lang);
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // ...
    }
}
