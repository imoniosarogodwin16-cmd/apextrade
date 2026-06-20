<?php

namespace ApexTrade\Controllers;

use ApexTrade\Core\Request;
use ApexTrade\Repositories\Table;

class InvestmentController extends BaseController
{
    public function stakingPlans(Request $request): void
    {
        $this->json(['data' => $this->pdo()->query('SELECT p.*, a.symbol, a.name AS asset_name FROM staking_plans p JOIN crypto_assets a ON a.id = p.crypto_asset_id WHERE p.is_active = 1')->fetchAll()]);
    }

    public function userStakings(Request $request): void
    {
        $stmt = $this->pdo()->prepare('SELECT * FROM user_stakings WHERE user_id = ? ORDER BY created_at DESC');
        $stmt->execute([$request->user['id']]);
        $this->json(['data' => $stmt->fetchAll()]);
    }

    public function startStaking(Request $request): void
    {
        $data = $this->requireFields($request, ['staking_plan_id', 'amount']);
        if ($data === null) {
            return;
        }
        $plan = Table::find('staking_plans', $data['staking_plan_id']);
        if (!$plan) {
            $this->error('Staking plan not found', 404);
            return;
        }
        $stmt = $this->pdo()->prepare('SELECT * FROM user_wallets WHERE user_id = ? AND crypto_asset_id = ? LIMIT 1');
        $stmt->execute([$request->user['id'], $plan['crypto_asset_id']]);
        $wallet = $stmt->fetch();
        if (!$wallet || (float) $wallet['available_balance'] < (float) $data['amount']) {
            $this->error('Insufficient balance', 400);
            return;
        }
        $stakingId = Table::insert('user_stakings', [
            'user_id' => $request->user['id'],
            'staking_plan_id' => $plan['id'],
            'user_wallet_id' => $wallet['id'],
            'amount' => $data['amount'],
            'status' => 'active',
            'started_at' => now(),
            'ends_at' => $plan['duration_days'] ? gmdate('Y-m-d H:i:s', strtotime('+' . (int) $plan['duration_days'] . ' days')) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Table::update('user_wallets', $wallet['id'], [
            'available_balance' => (float) $wallet['available_balance'] - (float) $data['amount'],
            'locked_balance' => (float) $wallet['locked_balance'] + (float) $data['amount'],
            'updated_at' => now(),
        ]);
        $this->json(['data' => Table::find('user_stakings', $stakingId), 'meta' => ['message' => 'Staking started']], 201);
    }

    public function dcaPlans(Request $request): void
    {
        $stmt = $this->pdo()->prepare('SELECT * FROM dca_plans WHERE user_id = ? ORDER BY created_at DESC');
        $stmt->execute([$request->user['id']]);
        $this->json(['data' => $stmt->fetchAll()]);
    }

    public function createDcaPlan(Request $request): void
    {
        $data = $this->requireFields($request, ['name', 'crypto_asset_id', 'frequency', 'execution_time', 'amount_per_trade']);
        if ($data === null) {
            return;
        }
        $id = Table::insert('dca_plans', [
            ...$data,
            'user_id' => $request->user['id'],
            'day_of_week' => $request->input('day_of_week'),
            'day_of_month' => $request->input('day_of_month'),
            'next_execution_at' => gmdate('Y-m-d ' . $data['execution_time'], strtotime('+1 day')),
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->json(['data' => Table::find('dca_plans', $id), 'meta' => ['message' => 'DCA plan created']], 201);
    }

    public function thematicBaskets(Request $request): void
    {
        $this->json(['data' => $this->pdo()->query('SELECT * FROM thematic_baskets WHERE is_active = 1 ORDER BY name')->fetchAll()]);
    }
}

