<?php

namespace App\Controllers;

use App\Core\ApiClient;
use App\Core\Session;
use App\Core\View;
use App\Middleware\AuthMiddleware;

class InvestmentController
{
    private ApiClient $api;

    public function __construct(ApiClient $api)
    {
        $this->api = $api;
    }

    public function index(): string
    {
        AuthMiddleware::handle();

        $stakingPlans = $this->api->get('/staking/plans');
        $userStakings = $this->api->get('/staking');
        $dcaPlans = $this->api->get('/dca');
        $baskets = $this->api->get('/baskets');

        return View::render('investment', [
            'stakingPlans' => $stakingPlans['data'] ?? [],
            'userStakings' => $userStakings['data'] ?? [],
            'dcaPlans' => $dcaPlans['data'] ?? [],
            'baskets' => $baskets['data'] ?? [],
        ], 'app');
    }

    public function staking(): string
    {
        AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $response = $this->api->post('/staking/start', $_POST);
            if (isset($response['data'])) {
                Session::flash('success', 'Staking started successfully!');
                header('Location: /apextrade/apextrade-php-frontend/public/investment/staking');
                exit;
            } else {
                Session::flash('error', $response['message'] ?? 'Failed to start staking');
            }
        }

        $plans = $this->api->get('/staking/plans');
        $userStakings = $this->api->get('/staking');

        return View::render('investment-staking', [
            'plans' => $plans['data'] ?? [],
            'userStakings' => $userStakings['data'] ?? [],
        ], 'app');
    }

    public function dca(): string
    {
        AuthMiddleware::handle();

        $dcaPlans = $this->api->get('/dca');
        $userDcas = $this->api->get('/dca/user');

        return View::render('investment-dca', [
            'dcaPlans' => $dcaPlans['data'] ?? [],
            'userDcas' => $userDcas['data'] ?? [],
        ], 'app');
    }

    public function baskets(): string
    {
        AuthMiddleware::handle();

        $baskets = $this->api->get('/baskets');
        $userBaskets = $this->api->get('/baskets/user');

        return View::render('investment-baskets', [
            'baskets' => $baskets['data'] ?? [],
            'userBaskets' => $userBaskets['data'] ?? [],
        ], 'app');
    }
}
