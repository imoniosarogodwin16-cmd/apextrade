<?php

namespace ApexTrade\Controllers;

use ApexTrade\Core\Request;
use ApexTrade\Repositories\Table;

class MarketController extends BaseController
{
    public function index(Request $request): void
    {
        $where = [];
        if ($request->input('filter') === 'gainers') {
            $where['change_24h > ?'] = 0;
        }
        if ($request->input('filter') === 'losers') {
            $where['change_24h < ?'] = 0;
        }
        if ($search = $request->input('search')) {
            $where['(symbol LIKE ? OR name LIKE ?)'] = ['%' . $search . '%', '%' . $search . '%'];
        }

        $sort = in_array($request->input('sort'), ['price', 'change_24h', 'volume_24h', 'market_cap', 'symbol'], true)
            ? $request->input('sort')
            : 'symbol';

        $this->json($this->paginate('market_pairs', $where, $sort, (string) $request->input('direction', 'asc'), (int) $request->input('per_page', 50), (int) $request->input('page', 1)));
    }

    public function show(Request $request, string $id): void
    {
        $pair = Table::find('market_pairs', $id);
        $pair ? $this->json(['data' => $pair]) : $this->error('Market pair not found', 404);
    }
}

