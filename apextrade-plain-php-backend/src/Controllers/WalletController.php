<?php

namespace ApexTrade\Controllers;

use ApexTrade\Core\Request;
use ApexTrade\Repositories\Table;

class WalletController extends BaseController
{
    public function assets(Request $request): void
    {
        $this->json(['data' => $this->pdo()->query('SELECT * FROM crypto_assets WHERE is_active = 1 ORDER BY symbol')->fetchAll()]);
    }

    public function userWallets(Request $request): void
    {
        $stmt = $this->pdo()->prepare('SELECT w.*, a.symbol, a.name, a.icon_url FROM user_wallets w JOIN crypto_assets a ON a.id = w.crypto_asset_id WHERE w.user_id = ?');
        $stmt->execute([$request->user['id']]);
        $this->json(['data' => $stmt->fetchAll()]);
    }

    public function transactions(Request $request): void
    {
        $this->json($this->paginate('wallet_transactions', ['user_id = ?' => $request->user['id']], 'created_at', 'desc', 20, (int) $request->input('page', 1)));
    }

    public function initDeposit(Request $request): void
    {
        $assetId = $request->input('crypto_asset_id');
        $asset = Table::find('crypto_assets', $assetId);
        if (!$asset) {
            $this->error('Crypto asset not found', 404);
            return;
        }

        $stmt = $this->pdo()->prepare('SELECT * FROM user_wallets WHERE user_id = ? AND crypto_asset_id = ? LIMIT 1');
        $stmt->execute([$request->user['id'], $assetId]);
        $wallet = $stmt->fetch();
        if (!$wallet) {
            $walletId = Table::insert('user_wallets', [
                'user_id' => $request->user['id'],
                'crypto_asset_id' => $assetId,
                'balance' => 0,
                'available_balance' => 0,
                'locked_balance' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $wallet = Table::find('user_wallets', $walletId);
        }

        $stmt = $this->pdo()->prepare('SELECT * FROM deposit_addresses WHERE crypto_asset_id = ? AND is_active = 1 ORDER BY RAND() LIMIT 1');
        $stmt->execute([$assetId]);
        $address = $stmt->fetch()['address'] ?? ('DEMO_ADDRESS_' . bin2hex(random_bytes(16)));
        $this->json(['data' => ['address' => $address, 'asset' => $asset, 'wallet' => $wallet], 'meta' => ['message' => 'Deposit address generated']]);
    }
}

