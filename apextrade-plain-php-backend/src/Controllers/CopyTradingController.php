<?php

namespace ApexTrade\Controllers;

use ApexTrade\Core\Request;
use ApexTrade\Repositories\Table;

class CopyTradingController extends BaseController
{
    public function masterTraders(Request $request): void
    {
        $this->json($this->paginate('master_traders', ['is_public = ?' => 1], 'created_at', 'desc', 20, (int) $request->input('page', 1)));
    }

    public function masterTrader(Request $request, string $id): void
    {
        $trader = Table::find('master_traders', $id);
        if (!$trader) {
            $this->error('Master trader not found', 404);
            return;
        }
        $stmt = $this->pdo()->prepare('SELECT * FROM master_positions WHERE master_trader_id = ? ORDER BY opened_at DESC');
        $stmt->execute([$id]);
        $trader['positions'] = $stmt->fetchAll();
        $this->json(['data' => $trader]);
    }

    public function followTrader(Request $request): void
    {
        $data = $this->requireFields($request, ['master_trader_id', 'copy_mode', 'allocated_amount', 'leverage_multiplier']);
        if ($data === null) {
            return;
        }
        $trader = Table::find('master_traders', $data['master_trader_id']);
        if (!$trader) {
            $this->error('Master trader not found', 404);
            return;
        }
        if ((int) $request->user['id'] === (int) $trader['user_id']) {
            $this->error('Cannot follow yourself', 400);
            return;
        }

        $stmt = $this->pdo()->prepare('SELECT id FROM copy_followers WHERE user_id = ? AND master_trader_id = ? LIMIT 1');
        $stmt->execute([$request->user['id'], $trader['id']]);
        $existingId = $stmt->fetchColumn();
        $payload = [
            'copy_mode' => $data['copy_mode'],
            'allocated_amount' => $data['allocated_amount'],
            'fixed_amount_per_trade' => $request->input('fixed_amount_per_trade'),
            'leverage_multiplier' => $data['leverage_multiplier'],
            'equity_stop_percent' => $request->input('equity_stop_percent'),
            'max_slippage_percent' => $request->input('max_slippage_percent'),
            'max_daily_positions' => $request->input('max_daily_positions'),
            'is_active' => 1,
            'updated_at' => now(),
        ];

        if ($existingId) {
            Table::update('copy_followers', $existingId, $payload);
            $id = (int) $existingId;
        } else {
            $id = Table::insert('copy_followers', [
                ...$payload,
                'user_id' => $request->user['id'],
                'master_trader_id' => $trader['id'],
                'followed_at' => now(),
                'created_at' => now(),
            ]);
        }

        $this->json(['data' => Table::find('copy_followers', $id), 'meta' => ['message' => 'Successfully following trader']], 201);
    }

    public function unfollowTrader(Request $request, string $id): void
    {
        $follower = Table::find('copy_followers', $id);
        if (!$follower || (int) $follower['user_id'] !== (int) $request->user['id']) {
            $this->error('Copy follower not found', 404);
            return;
        }
        Table::update('copy_followers', $id, ['is_active' => 0, 'updated_at' => now()]);
        $this->json(['meta' => ['message' => 'Successfully unfollowed trader']]);
    }

    public function following(Request $request): void
    {
        $stmt = $this->pdo()->prepare('SELECT f.*, m.display_name, m.strategy_name FROM copy_followers f JOIN master_traders m ON m.id = f.master_trader_id WHERE f.user_id = ?');
        $stmt->execute([$request->user['id']]);
        $this->json(['data' => $stmt->fetchAll()]);
    }

    public function updateCopySettings(Request $request, string $id): void
    {
        $allowed = ['copy_mode', 'allocated_amount', 'fixed_amount_per_trade', 'leverage_multiplier', 'equity_stop_percent', 'max_slippage_percent', 'max_daily_positions', 'is_active'];
        $data = $request->only($allowed);
        if ($data === []) {
            $this->error('No settings supplied', 422);
            return;
        }
        $data['updated_at'] = now();
        Table::update('copy_followers', $id, $data);
        $this->json(['data' => Table::find('copy_followers', $id), 'meta' => ['message' => 'Copy settings updated']]);
    }
}

