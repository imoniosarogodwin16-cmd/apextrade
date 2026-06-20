<?php

namespace ApexTrade\Controllers;

use ApexTrade\Core\Request;
use ApexTrade\Repositories\Table;

class TraderController extends BaseController
{
    public function index(Request $request): void
    {
        $where = [];
        if ($risk = $request->input('risk_level')) {
            $where['LOWER(risk_level) = ?'] = strtolower((string) $risk);
        }
        if ($search = $request->input('search')) {
            $where['username LIKE ?'] = '%' . $search . '%';
        }

        $sort = in_array($request->input('sort'), ['roi_30d', 'pnl', 'win_rate', 'aum', 'copiers_count', 'total_roi'], true)
            ? $request->input('sort')
            : 'roi_30d';

        $this->json($this->paginate('traders', $where, $sort, (string) $request->input('direction', 'desc'), (int) $request->input('per_page', 20), (int) $request->input('page', 1)));
    }

    public function search(Request $request): void
    {
        $term = (string) $request->input('search', '');
        if (strlen($term) < 2) {
            $this->error('Validation failed', 422, ['search' => ['Search must be at least 2 characters']]);
            return;
        }
        $this->json($this->paginate('traders', ['username LIKE ?' => '%' . $term . '%'], 'roi_30d', 'desc', (int) $request->input('per_page', 20), (int) $request->input('page', 1)));
    }

    public function show(Request $request, string $id): void
    {
        $trader = Table::find('traders', $id);
        if (!$trader) {
            $this->error('Trader not found', 404);
            return;
        }
        $trader['performance_history'] = $this->children('performance_history', 'trader_id', $id, 'timestamp DESC');
        $trader['open_positions'] = $this->children('open_positions', 'trader_id', $id, 'entry_time DESC');
        $trader['trade_history'] = $this->children('trade_history', 'trader_id', $id, 'entry_time DESC');
        $this->json(['data' => $trader]);
    }

    public function performance(Request $request, string $id): void
    {
        $days = match ($request->input('timeframe', '30d')) {
            '7d' => 8,
            '90d' => 91,
            default => 31,
        };
        $stmt = $this->pdo()->prepare("SELECT timestamp, value, daily_return FROM performance_history WHERE trader_id = ? ORDER BY timestamp DESC LIMIT {$days}");
        $stmt->execute([$id]);
        $points = array_reverse($stmt->fetchAll());
        $this->json(['data' => ['trader_id' => (int) $id, 'timeframe' => $request->input('timeframe', '30d'), 'data_points' => $points]]);
    }

    public function statistics(Request $request, string $id): void
    {
        $trader = Table::find('traders', $id);
        if (!$trader) {
            $this->error('Trader not found', 404);
            return;
        }

        $totalTrades = $this->count('trade_history', 'trader_id', $id);
        $wins = $this->count('trade_history', 'trader_id', $id, 'pnl > 0');
        $this->json(['data' => [
            'trader' => $trader,
            'statistics' => [
                'total_trades' => $totalTrades,
                'open_positions' => $this->count('open_positions', 'trader_id', $id),
                'copiers_count' => (int) ($trader['copiers_count'] ?? 0),
                'calculated_win_rate' => $totalTrades > 0 ? round(($wins / $totalTrades) * 100, 2) : 0,
                'performance_history' => $this->children('performance_history', 'trader_id', $id, 'timestamp DESC', 30),
            ],
        ]]);
    }

    public function positions(Request $request, string $id): void
    {
        $this->json($this->paginate('open_positions', ['trader_id = ?' => $id], 'entry_time', 'desc', (int) $request->input('per_page', 50), (int) $request->input('page', 1)));
    }

    public function tradeHistory(Request $request, string $id): void
    {
        $where = ['trader_id = ?' => $id];
        if ($side = $request->input('side')) {
            $where['side = ?'] = $side;
        }
        if ($pair = $request->input('pair')) {
            $where['pair LIKE ?'] = '%' . $pair . '%';
        }
        $this->json($this->paginate('trade_history', $where, 'entry_time', 'desc', (int) $request->input('per_page', 50), (int) $request->input('page', 1)));
    }

    private function children(string $table, string $column, string $id, string $order, int $limit = 100): array
    {
        $stmt = $this->pdo()->prepare("SELECT * FROM {$table} WHERE {$column} = ? ORDER BY {$order} LIMIT {$limit}");
        $stmt->execute([$id]);
        return $stmt->fetchAll();
    }

    private function count(string $table, string $column, string $id, string $extra = '1=1'): int
    {
        $stmt = $this->pdo()->prepare("SELECT COUNT(*) FROM {$table} WHERE {$column} = ? AND {$extra}");
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn();
    }
}

