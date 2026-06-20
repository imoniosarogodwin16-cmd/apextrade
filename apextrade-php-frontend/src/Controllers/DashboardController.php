<?php

namespace App\Controllers;

use App\Core\ApiClient;
use App\Core\Session;
use App\Core\View;
use App\Middleware\AuthMiddleware;

class DashboardController
{
    private ApiClient $api;
    
    public function __construct(ApiClient $api)
    {
        $this->api = $api;
    }
    
    public function index(): string
    {
        AuthMiddleware::handle();
        
        $user = Session::get('user');
        $userId = $user['id'];
        
        // Fetch dashboard data in parallel
        $portfolio = $this->api->get("/portfolios/{$userId}");
        $topTraders = $this->api->get('/traders', ['sort' => 'roi_30d', 'per_page' => 5]);
        $markets = $this->api->get('/markets', ['limit' => 5]);
        
        return View::render('dashboard', [
            'portfolio' => $portfolio['data'] ?? null,
            'topTraders' => $topTraders['data'] ?? [],
            'markets' => $markets['data'] ?? [],
        ]);
    }
}
