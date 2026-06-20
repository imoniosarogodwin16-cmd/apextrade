<?php

namespace ApexTrade\Controllers;

use ApexTrade\Core\Request;
use ApexTrade\Repositories\Table;

class PortfolioController extends BaseController
{
    public function show(Request $request, string $userId): void
    {
        $portfolio = Table::firstWhere('portfolios', 'user_id', $userId);
        if (!$portfolio) {
            $this->error('Portfolio not found', 404);
            return;
        }

        $stmt = $this->pdo()->prepare('SELECT c.*, t.username AS trader_username FROM copies c JOIN traders t ON t.id = c.trader_id WHERE c.portfolio_id = ?');
        $stmt->execute([$portfolio['id']]);
        $portfolio['copies'] = $stmt->fetchAll();
        $this->json(['data' => $portfolio]);
    }

    public function update(Request $request, string $userId): void
    {
        $total = $request->input('total_value');
        if (!is_numeric($total) || $total < 0) {
            $this->error('Validation failed', 422, ['total_value' => ['Total value must be a positive number']]);
            return;
        }

        $portfolio = Table::firstWhere('portfolios', 'user_id', $userId);
        if (!$portfolio) {
            $this->error('Portfolio not found', 404);
            return;
        }

        Table::update('portfolios', $portfolio['id'], ['total_value' => $total, 'updated_at' => now()]);
        $this->json(['data' => Table::find('portfolios', $portfolio['id']), 'meta' => ['message' => 'Portfolio updated successfully']]);
    }
}

