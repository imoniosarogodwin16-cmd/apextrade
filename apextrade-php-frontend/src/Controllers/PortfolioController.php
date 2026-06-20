<?php

namespace App\Controllers;

use App\Core\ApiClient;
use App\Core\Session;
use App\Core\View;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;

class PortfolioController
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
        
        $response = $this->api->get("/portfolios/{$userId}");
        
        return View::render('portfolio', [
            'portfolio' => $response['data'] ?? null,
        ]);
    }
    
    public function copyTrader(): void
    {
        CsrfMiddleware::handle();
        AuthMiddleware::handle();
        
        $user = Session::get('user');
        $traderId = $_POST['trader_id'] ?? '';
        $allocation = $_POST['allocation'] ?? '';
        $stopLoss = $_POST['stop_loss_percent'] ?? '';
        
        // Validate input
        $errors = [];
        if (empty($traderId) || !is_numeric($traderId)) {
            $errors['trader_id'] = 'Valid trader ID is required';
        }
        if (empty($allocation) || !is_numeric($allocation) || $allocation < 10) {
            $errors['allocation'] = 'Allocation must be at least $10';
        }
        if (empty($stopLoss) || !is_numeric($stopLoss) || $stopLoss < 1 || $stopLoss > 50) {
            $errors['stop_loss_percent'] = 'Stop loss must be between 1% and 50%';
        }
        
        if (!empty($errors)) {
            echo json_encode(['success' => false, 'errors' => $errors]);
            exit;
        }
        
        // Call API
        $response = $this->api->post('/copies', [
            'user_id' => $user['id'],
            'trader_id' => $traderId,
            'allocation' => floatval($allocation),
            'stop_loss_percent' => floatval($stopLoss),
        ]);
        
        if ($response['success']) {
            echo json_encode(['success' => true, 'data' => $response['data']]);
        } else {
            echo json_encode(['success' => false, 'error' => $response['error']]);
        }
        exit;
    }
    
    public function stopCopying(string $copyId): void
    {
        CsrfMiddleware::handle();
        AuthMiddleware::handle();
        
        $response = $this->api->delete("/copies/{$copyId}");
        
        if ($response['success']) {
            Session::set('success', 'Stopped copying trader');
        } else {
            Session::set('errors', ['general' => 'Failed to stop copying']);
        }
        
        header('Location: /apextrade/apextrade-php-frontend/public/portfolio');
        exit;
    }
    
    public function adjustAllocation(string $copyId): void
    {
        CsrfMiddleware::handle();
        AuthMiddleware::handle();
        
        $newAllocation = $_POST['allocation'] ?? '';
        
        if (empty($newAllocation) || !is_numeric($newAllocation) || $newAllocation < 10) {
            Session::set('errors', ['allocation' => 'Allocation must be at least $10']);
            header('Location: /apextrade/apextrade-php-frontend/public/portfolio');
            exit;
        }
        
        $response = $this->api->put("/copies/{$copyId}", [
            'allocation' => floatval($newAllocation),
        ]);
        
        if ($response['success']) {
            Session::set('success', 'Allocation adjusted successfully');
        } else {
            Session::set('errors', ['general' => 'Failed to adjust allocation']);
        }
        
        header('Location: /apextrade/apextrade-php-frontend/public/portfolio');
        exit;
    }
}
