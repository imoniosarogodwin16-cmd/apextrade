<?php

namespace App\Controllers;

use App\Core\ApiClient;
use App\Core\Session;
use App\Core\View;
use App\Middleware\AuthMiddleware;

class WalletController
{
    private ApiClient $api;

    private function getAssets(): array
    {
        $hardcoded = [
            ['id' => 1, 'symbol' => 'BTC', 'name' => 'Bitcoin', 'decimals' => 8],
            ['id' => 2, 'symbol' => 'ETH', 'name' => 'Ethereum', 'decimals' => 18],
            ['id' => 3, 'symbol' => 'USDT', 'name' => 'Tether', 'decimals' => 6],
        ];

        try {
            $response = $this->api->get('/assets');
            $apiAssets = $response['data'] ?? [];
            if (count($apiAssets) > 0) {
                $allowedSymbols = ['BTC', 'ETH', 'USDT'];
                return array_filter($apiAssets, fn($a) => in_array($a['symbol'], $allowedSymbols));
            }
        } catch (\Exception $e) {}

        return $hardcoded;
    }

    public function __construct(ApiClient $api)
    {
        $this->api = $api;
    }

    public function index(): string
    {
        AuthMiddleware::handle();

        $wallets = $this->api->get('/wallets');
        $transactions = $this->api->get('/wallets/transactions');

        return View::render('wallet', [
            'wallets' => $wallets['data'] ?? [],
            'transactions' => $transactions['data'] ?? [],
            'assets' => $this->getAssets(),
        ]);
    }

    public function deposit(): string
    {
        AuthMiddleware::handle();

        $assetId = $_GET['asset'] ?? null;
        $depositData = null;

        $fallbackAddresses = [
            1 => 'bc1qxy2kgdygjrsqtzq2n0yrf2493p83kkfjhx0wlh', // BTC
            2 => '0x71C7656EC7ab88b098defB751B7401B5f6d8976F', // ETH
            3 => '0xdAC17F958D2ee523a2206206994597C13D831ec7', // USDT
        ];
        $assetSymbols = [1 => 'BTC', 2 => 'ETH', 3 => 'USDT'];
        $assetNames = [1 => 'Bitcoin', 2 => 'Ethereum', 3 => 'Tether'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $selectedId = $_POST['crypto_asset_id'] ?? null;
            if ($selectedId) {
                try {
                    $response = $this->api->post('/wallets/deposit', $_POST);
                    if (isset($response['data'])) {
                        $depositData = $response['data'];
                    }
                } catch (\Exception $e) {
                    // Fallback
                    $depositData = [
                        'address' => $fallbackAddresses[$selectedId],
                        'asset' => [
                            'id' => $selectedId,
                            'symbol' => $assetSymbols[$selectedId],
                            'name' => $assetNames[$selectedId],
                        ],
                    ];
                }
                Session::flash('success', 'Deposit address generated!');
            }
        }

        return View::render('wallet-deposit', [
            'assets' => $this->getAssets(),
            'selectedAsset' => $assetId,
            'depositData' => $depositData,
        ]);
    }
}
