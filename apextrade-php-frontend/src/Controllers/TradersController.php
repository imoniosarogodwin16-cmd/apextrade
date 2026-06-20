<?php

namespace App\Controllers;

use App\Core\ApiClient;
use App\Core\CacheManager;
use App\Core\View;
use App\Core\Session;
use App\Middleware\AuthMiddleware;
use App\Services\AvatarService;
use App\Services\TraderService;

class TradersController
{
    private ApiClient $api;
    private TraderService $traderService;
    
    public function __construct(ApiClient $api)
    {
        $this->api = $api;
        
        // Initialize TraderService with dependencies
        $cache = new CacheManager();
        $avatarService = new AvatarService();
        $this->traderService = new TraderService($api, $cache, $avatarService);
    }
    
    public function index(): string
    {
        AuthMiddleware::handle();
        
        $params = [
            'search' => $_GET['search'] ?? '',
            'sort' => $_GET['sort'] ?? 'roi_30d',
            'direction' => $_GET['direction'] ?? 'desc',
            'page' => (int)($_GET['page'] ?? 1),
            'per_page' => 20,
            'risk' => $_GET['risk'] ?? '',
        ];
        
        // Use TraderService to fetch traders with caching and avatars
        $result = $this->traderService->fetchTraders($params);
        
        $traders = $result['data'] ?? [];
        $meta = $result['meta'] ?? [];
        $usingFallback = $result['using_fallback'] ?? false;
        
        return View::render('traders', [
            'traders' => $traders,
            'pagination' => $meta['pagination'] ?? null,
            'params' => $params,
            'using_fallback' => $usingFallback,
            'from_cache' => $meta['from_cache'] ?? false,
        ], 'app');
    }
    
    public function show(string $id): string
    {
        AuthMiddleware::handle();
        
        // Use TraderService to fetch single trader
        $trader = $this->traderService->getTrader($id);
        
        if ($trader === null) {
            http_response_code(404);
            return View::render('errors/404', [], 'app');
        }
        
        // Generate mock performance data if returns array exists
        $performance = [];
        if (!empty($trader['returns'])) {
            $dates = [];
            $returns = $trader['returns'];
            $baseDate = strtotime('-6 months');
            
            foreach ($returns as $index => $return) {
                $dates[] = date('Y-m-d', strtotime("+$index months", $baseDate));
            }
            
            // Calculate cumulative returns
            $cumulative = 0;
            $performanceData = [];
            foreach ($returns as $index => $return) {
                $cumulative += $return;
                $performanceData[] = [
                    'date' => $dates[$index],
                    'cumulative_return' => $cumulative
                ];
            }
            $performance = $performanceData;
        }
        
        // Generate mock positions
        $positions = $this->generateMockPositions($trader);
        
        // Generate mock trade history
        $history = $this->generateMockHistory($trader);
        
        return View::render('trader-profile', [
            'trader' => $trader,
            'performance' => $performance,
            'positions' => $positions,
            'history' => $history,
        ], 'app');
    }
    
    /**
     * Generate mock open positions
     */
    private function generateMockPositions(array $trader): array
    {
        $pairs = ['BTC/USDT', 'ETH/USDT', 'SOL/USDT', 'BNB/USDT', 'ADA/USDT'];
        $positions = [];
        
        // Generate 2-5 random positions
        $count = rand(2, 5);
        for ($i = 0; $i < $count; $i++) {
            $side = rand(0, 1) ? 'Long' : 'Short';
            $entryPrice = rand(100, 50000);
            $currentPrice = $entryPrice * (1 + (rand(-15, 25) / 100));
            $amount = rand(100, 10000) / 100;
            $pnl = ($currentPrice - $entryPrice) * $amount * ($side === 'Short' ? -1 : 1);
            
            $positions[] = [
                'pair' => $pairs[$i % count($pairs)],
                'side' => $side,
                'entry_price' => $entryPrice,
                'current_price' => $currentPrice,
                'amount' => $amount,
                'pnl' => $pnl
            ];
        }
        
        return $positions;
    }
    
    /**
     * Generate mock trade history
     */
    private function generateMockHistory(array $trader): array
    {
        $pairs = ['BTC/USDT', 'ETH/USDT', 'SOL/USDT', 'BNB/USDT', 'XRP/USDT', 'DOT/USDT'];
        $history = [];
        
        // Generate 10-20 historical trades
        $count = rand(10, 20);
        $winRate = $trader['win_rate'] ?? 70;
        
        for ($i = 0; $i < $count; $i++) {
            $isWin = (rand(1, 100) <= $winRate);
            $side = rand(0, 1) ? 'Long' : 'Short';
            $entryPrice = rand(100, 50000);
            $exitPrice = $isWin 
                ? $entryPrice * (1 + (rand(2, 15) / 100))
                : $entryPrice * (1 - (rand(2, 10) / 100));
            
            $amount = rand(100, 10000) / 100;
            $pnl = ($exitPrice - $entryPrice) * $amount * ($side === 'Short' ? -1 : 1);
            
            $daysAgo = rand(1, 90);
            $durationHours = rand(2, 72);
            
            $history[] = [
                'pair' => $pairs[rand(0, count($pairs) - 1)],
                'side' => $side,
                'entry_price' => $entryPrice,
                'exit_price' => $exitPrice,
                'pnl' => $pnl,
                'duration' => $this->formatDuration($durationHours),
                'created_at' => date('Y-m-d H:i:s', strtotime("-$daysAgo days"))
            ];
        }
        
        // Sort by date descending
        usort($history, function($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });
        
        return $history;
    }
    
    /**
     * Format duration in hours to human-readable format
     */
    private function formatDuration(int $hours): string
    {
        if ($hours < 24) {
            return $hours . 'h';
        }
        
        $days = floor($hours / 24);
        $remainingHours = $hours % 24;
        
        if ($remainingHours > 0) {
            return $days . 'd ' . $remainingHours . 'h';
        }
        
        return $days . 'd';
    }
}
