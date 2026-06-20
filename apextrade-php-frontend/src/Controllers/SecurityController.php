<?php

namespace App\Controllers;

use App\Core\ApiClient;
use App\Core\Session;
use App\Core\View;
use App\Middleware\AuthMiddleware;

class SecurityController
{
    private ApiClient $api;

    public function __construct(ApiClient $api)
    {
        $this->api = $api;
    }

    public function index(): string
    {
        AuthMiddleware::handle();

        $security = $this->api->get('/security');

        return View::render('security', [
            'security' => $security['data'] ?? null,
        ]);
    }

    public function updateAntiPhishing(): string
    {
        AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $response = $this->api->post('/security/anti-phishing', $_POST);
            if (isset($response['data'])) {
                Session::flash('success', 'Anti-phishing code updated!');
            }
        }

        header('Location: /apextrade/apextrade-php-frontend/public/security');
        exit;
    }
}
