<?php

namespace ApexTrade\Controllers;

use ApexTrade\Core\Request;
use ApexTrade\Repositories\Table;

class CopyController extends BaseController
{
    public function store(Request $request): void
    {
        $data = $this->requireFields($request, ['user_id', 'trader_id', 'allocation', 'stop_loss_percent']);
        if ($data === null) {
            return;
        }

        $portfolio = Table::firstWhere('portfolios', 'user_id', $data['user_id']);
        $trader = Table::find('traders', $data['trader_id']);
        if (!$portfolio || !$trader) {
            $this->error('Portfolio or trader not found', 404);
            return;
        }
        if ((float) $data['allocation'] < 10 || (float) $data['allocation'] > (float) $portfolio['total_value']) {
            $this->error('Insufficient portfolio value', 422, ['allocation' => ['Allocation must be at least 10 and not exceed portfolio value']]);
            return;
        }

        $stmt = $this->pdo()->prepare('SELECT id FROM copies WHERE portfolio_id = ? AND trader_id = ?');
        $stmt->execute([$portfolio['id'], $trader['id']]);
        if ($stmt->fetch()) {
            $this->error('Already copying this trader', 422, ['trader_id' => ['Already copying this trader']]);
            return;
        }

        $pdo = $this->pdo();
        $pdo->beginTransaction();
        try {
            $copyId = Table::insert('copies', [
                'portfolio_id' => $portfolio['id'],
                'trader_id' => $trader['id'],
                'allocation' => $data['allocation'],
                'current_value' => $data['allocation'],
                'stop_loss_percent' => $data['stop_loss_percent'],
                'auto_protection_enabled' => 1,
                'copy_start_date' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            Table::update('portfolios', $portfolio['id'], [
                'total_value' => (float) $portfolio['total_value'] - (float) $data['allocation'],
                'updated_at' => now(),
            ]);
            $pdo->commit();
            $this->json(['data' => ['copy' => Table::find('copies', $copyId), 'portfolio' => Table::find('portfolios', $portfolio['id'])], 'meta' => ['message' => 'Copy created successfully']]);
        } catch (\Throwable $e) {
            $pdo->rollBack();
            $this->error('Failed to copy trader', 500);
        }
    }

    public function destroy(Request $request, string $copyId): void
    {
        $copy = Table::find('copies', $copyId);
        if (!$copy) {
            $this->error('Copy not found', 404);
            return;
        }
        $portfolio = Table::find('portfolios', $copy['portfolio_id']);
        $this->pdo()->beginTransaction();
        try {
            Table::update('portfolios', $portfolio['id'], ['total_value' => (float) $portfolio['total_value'] + (float) $copy['allocation'], 'updated_at' => now()]);
            Table::delete('copies', $copyId);
            $this->pdo()->commit();
            $this->json(['data' => ['message' => 'Copy stopped successfully']]);
        } catch (\Throwable $e) {
            $this->pdo()->rollBack();
            $this->error('Failed to stop copying', 500);
        }
    }

    public function update(Request $request, string $copyId): void
    {
        $copy = Table::find('copies', $copyId);
        if (!$copy) {
            $this->error('Copy not found', 404);
            return;
        }

        $allocation = $request->input('allocation');
        if (!is_numeric($allocation) || $allocation < 10) {
            $this->error('Validation failed', 422, ['allocation' => ['Allocation must be at least 10']]);
            return;
        }

        $portfolio = Table::find('portfolios', $copy['portfolio_id']);
        $delta = (float) $allocation - (float) $copy['allocation'];
        if ($delta > (float) $portfolio['total_value']) {
            $this->error('Insufficient portfolio value', 422, ['allocation' => ['Insufficient portfolio value']]);
            return;
        }

        $data = ['allocation' => $allocation, 'current_value' => $allocation, 'updated_at' => now()];
        if ($request->input('stop_loss_percent') !== null) {
            $data['stop_loss_percent'] = $request->input('stop_loss_percent');
        }
        Table::update('copies', $copyId, $data);
        Table::update('portfolios', $portfolio['id'], ['total_value' => (float) $portfolio['total_value'] - $delta, 'updated_at' => now()]);
        $this->json(['data' => Table::find('copies', $copyId), 'meta' => ['message' => 'Copy updated successfully']]);
    }
}

