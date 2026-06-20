<?php

namespace App\Controllers;

use App\Core\ApiClient;
use App\Core\View;
use App\Middleware\AuthMiddleware;

class MarketsController
{
    private ApiClient $api;
    
    public function __construct(ApiClient $api)
    {
        $this->api = $api;
    }
    
    public function index(): string
    {
        AuthMiddleware::handle();
        
        $params = [
            'filter' => $_GET['filter'] ?? '',
            'search' => $_GET['search'] ?? '',
            'sort' => $_GET['sort'] ?? 'symbol',
            'direction' => $_GET['direction'] ?? 'asc',
            'page' => $_GET['page'] ?? 1,
            'per_page' => 50,
        ];
        
        $response = $this->api->get('/markets', $params);
        
        return View::render('markets', [
            'markets' => $response['data'] ?? [],
            'pagination' => $response['meta']['pagination'] ?? null,
            'params' => $params,
        ]);
    }
}
