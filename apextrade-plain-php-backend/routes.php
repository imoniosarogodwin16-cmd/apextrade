<?php

use ApexTrade\Controllers\AdminController;
use ApexTrade\Controllers\AuthController;
use ApexTrade\Controllers\CopyController;
use ApexTrade\Controllers\CopyTradingController;
use ApexTrade\Controllers\InvestmentController;
use ApexTrade\Controllers\KycController;
use ApexTrade\Controllers\MarketController;
use ApexTrade\Controllers\PortfolioController;
use ApexTrade\Controllers\SecurityController;
use ApexTrade\Controllers\TraderController;
use ApexTrade\Controllers\TradersApiController;
use ApexTrade\Controllers\WalletController;
use ApexTrade\Core\Router;

$router = new Router();

$router->get('/api/v1/health', fn () => \ApexTrade\Core\Response::json(['status' => 'ok', 'message' => 'Backend is running']));
$router->get('/api/v1/traders', [TradersApiController::class, 'index']);
$router->get('/api/v1/traders/search', [TraderController::class, 'search']);
$router->get('/api/v1/traders/{id}', [TradersApiController::class, 'show']);
$router->get('/api/v1/traders/{id}/performance', [TraderController::class, 'performance']);
$router->get('/api/v1/traders/{id}/statistics', [TraderController::class, 'statistics']);
$router->get('/api/v1/traders/{id}/positions', [TraderController::class, 'positions']);
$router->get('/api/v1/traders/{id}/history', [TraderController::class, 'tradeHistory']);
$router->get('/api/v1/master-traders', [CopyTradingController::class, 'masterTraders']);
$router->get('/api/v1/master-traders/{id}', [CopyTradingController::class, 'masterTrader']);
$router->get('/api/v1/markets', [MarketController::class, 'index']);
$router->get('/api/v1/markets/{id}', [MarketController::class, 'show']);
$router->post('/api/v1/auth/register', [AuthController::class, 'register']);
$router->post('/api/v1/auth/login', [AuthController::class, 'login']);
$router->get('/api/v1/assets', [WalletController::class, 'assets']);
$router->get('/api/v1/staking/plans', [InvestmentController::class, 'stakingPlans']);
$router->get('/api/v1/baskets', [InvestmentController::class, 'thematicBaskets']);
$router->post('/api/v1/test-json', fn () => \ApexTrade\Core\Response::json(['message' => 'Request passed middleware validation']));

$router->get('/api/v1/auth/user', [AuthController::class, 'user'], true);
$router->post('/api/v1/auth/logout', [AuthController::class, 'logout'], true);
$router->post('/api/v1/portfolio/copy', [TradersApiController::class, 'copy'], true);
$router->get('/api/v1/portfolios/{userId}', [PortfolioController::class, 'show'], true);
$router->post('/api/v1/portfolios/{userId}/update', [PortfolioController::class, 'update'], true);
$router->post('/api/v1/copies', [CopyController::class, 'store'], true);
$router->delete('/api/v1/copies/{id}', [CopyController::class, 'destroy'], true);
$router->put('/api/v1/copies/{id}', [CopyController::class, 'update'], true);
$router->post('/api/v1/copy/follow', [CopyTradingController::class, 'followTrader'], true);
$router->delete('/api/v1/copy/follow/{id}', [CopyTradingController::class, 'unfollowTrader'], true);
$router->get('/api/v1/copy/following', [CopyTradingController::class, 'following'], true);
$router->put('/api/v1/copy/settings/{id}', [CopyTradingController::class, 'updateCopySettings'], true);
$router->get('/api/v1/kyc', [KycController::class, 'show'], true);
$router->post('/api/v1/kyc/submit', [KycController::class, 'submit'], true);
$router->get('/api/v1/security', [SecurityController::class, 'show'], true);
$router->post('/api/v1/security/anti-phishing', [SecurityController::class, 'setAntiPhishingCode'], true);
$router->get('/api/v1/wallets', [WalletController::class, 'userWallets'], true);
$router->get('/api/v1/wallets/transactions', [WalletController::class, 'transactions'], true);
$router->post('/api/v1/wallets/deposit', [WalletController::class, 'initDeposit'], true);
$router->get('/api/v1/staking', [InvestmentController::class, 'userStakings'], true);
$router->post('/api/v1/staking/start', [InvestmentController::class, 'startStaking'], true);
$router->get('/api/v1/dca', [InvestmentController::class, 'dcaPlans'], true);
$router->post('/api/v1/dca/create', [InvestmentController::class, 'createDcaPlan'], true);

$router->get('/api/v1/admin/dashboard', [AdminController::class, 'dashboard'], true, true);
$router->get('/api/v1/admin/users', [AdminController::class, 'users'], true, true);
$router->get('/api/v1/admin/users/{id}', [AdminController::class, 'showUser'], true, true);
$router->put('/api/v1/admin/users/{id}', [AdminController::class, 'updateUser'], true, true);
$router->delete('/api/v1/admin/users/{id}', [AdminController::class, 'deleteUser'], true, true);
$router->post('/api/v1/admin/users/{id}/promote', [AdminController::class, 'promoteToAdmin'], true, true);
$router->post('/api/v1/admin/users/{id}/demote', [AdminController::class, 'demoteFromAdmin'], true, true);
$router->get('/api/v1/admin/kyc/pending', [AdminController::class, 'listPendingKyc'], true, true);
$router->get('/api/v1/admin/kyc/all', [AdminController::class, 'listAllKyc'], true, true);
$router->get('/api/v1/admin/kyc/{id}', [AdminController::class, 'showKyc'], true, true);
$router->post('/api/v1/admin/kyc/{id}/approve', [AdminController::class, 'approveKyc'], true, true);
$router->post('/api/v1/admin/kyc/{id}/reject', [AdminController::class, 'rejectKyc'], true, true);
$router->get('/api/v1/admin/deposit-addresses', [AdminController::class, 'listDepositAddresses'], true, true);
$router->get('/api/v1/admin/deposit-addresses/{id}', [AdminController::class, 'showDepositAddress'], true, true);
$router->post('/api/v1/admin/deposit-addresses', [AdminController::class, 'createDepositAddress'], true, true);
$router->put('/api/v1/admin/deposit-addresses/{id}', [AdminController::class, 'updateDepositAddress'], true, true);
$router->delete('/api/v1/admin/deposit-addresses/{id}', [AdminController::class, 'deleteDepositAddress'], true, true);
$router->get('/api/v1/admin/copy-trading/positions', [AdminController::class, 'getCopyTradingPositions'], true, true);
$router->post('/api/v1/admin/copy-trading/positions/{id}/force-close', [AdminController::class, 'forceClosePosition'], true, true);

return $router;

