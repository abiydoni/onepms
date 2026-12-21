<?php

namespace App\Controllers;

use App\Libraries\PmsApiClient;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{
    protected $session;
    protected PmsApiClient $api;
    protected array $viewData = [];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        $this->helpers = ['url', 'form'];

        parent::initController($request, $response, $logger);

        $this->session = service('session');
        $this->api     = new PmsApiClient();

        $this->viewData['sa_nav_active'] = 'dashboard';
        $this->viewData['main_app_url']  = rtrim((string) (env('PMS_MAIN_APP_URL') ?: 'http://localhost:8080'), '/') . '/';
        $this->viewData['sa_stats']      = [
            'active_tenants'     => 0,
            'unpaid_invoices'    => 0,
            'integration_alerts' => 0,
        ];

        if ($this->session->get('sa_logged_in')) {
            $res = $this->api->get('counters');
            if ($res['ok']) {
                $this->viewData['sa_stats'] = array_merge($this->viewData['sa_stats'], $res['data']);
            }
        }
    }
}

