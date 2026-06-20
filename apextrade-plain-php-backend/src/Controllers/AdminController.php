<?php

namespace ApexTrade\Controllers;

use ApexTrade\Core\Request;
use ApexTrade\Repositories\Table;

class AdminController extends BaseController
{
    public function dashboard(Request $request): void
    {
        $this->json(['data' => [
            'total_users' => (int) $this->pdo()->query('SELECT COUNT(*) FROM users')->fetchColumn(),
            'active_users' => (int) $this->pdo()->query('SELECT COUNT(DISTINCT user_id) FROM user_wallets')->fetchColumn(),
            'total_volume' => 0,
        ]]);
    }

    public function users(Request $request): void
    {
        $this->json($this->paginate('users', [], 'created_at', 'desc', 20, (int) $request->input('page', 1)));
    }

    public function showUser(Request $request, string $id): void
    {
        $user = Table::find('users', $id);
        $user ? $this->json(['data' => public_user($user)]) : $this->error('User not found', 404);
    }

    public function updateUser(Request $request, string $id): void
    {
        $data = $request->only(['first_name', 'middle_name', 'last_name', 'email', 'username', 'phone', 'gender', 'country', 'is_admin']);
        if ($request->input('password')) {
            $data['password'] = password_hash((string) $request->input('password'), PASSWORD_BCRYPT);
        }
        $data['updated_at'] = now();
        Table::update('users', $id, $data);
        $this->json(['data' => public_user(Table::find('users', $id)), 'meta' => ['message' => 'User updated successfully']]);
    }

    public function deleteUser(Request $request, string $id): void
    {
        Table::delete('users', $id);
        $this->json(['meta' => ['message' => 'User deleted successfully']]);
    }

    public function promoteToAdmin(Request $request, string $id): void
    {
        Table::update('users', $id, ['is_admin' => 1, 'updated_at' => now()]);
        $this->json(['data' => public_user(Table::find('users', $id)), 'meta' => ['message' => 'User promoted to admin successfully']]);
    }

    public function demoteFromAdmin(Request $request, string $id): void
    {
        Table::update('users', $id, ['is_admin' => 0, 'updated_at' => now()]);
        $this->json(['data' => public_user(Table::find('users', $id)), 'meta' => ['message' => 'User demoted from admin successfully']]);
    }

    public function listPendingKyc(Request $request): void
    {
        $this->json($this->paginate('kyc_verifications', ['status = ?' => 'pending'], 'submitted_at', 'asc', 20, (int) $request->input('page', 1)));
    }

    public function listAllKyc(Request $request): void
    {
        $this->json($this->paginate('kyc_verifications', [], 'created_at', 'desc', 20, (int) $request->input('page', 1)));
    }

    public function showKyc(Request $request, string $id): void
    {
        $kyc = Table::find('kyc_verifications', $id);
        $kyc ? $this->json(['data' => $kyc]) : $this->error('KYC application not found', 404);
    }

    public function approveKyc(Request $request, string $id): void
    {
        Table::update('kyc_verifications', $id, ['status' => 'approved', 'reviewed_at' => now(), 'reviewed_by' => $request->user['id'], 'admin_notes' => $request->input('admin_notes'), 'updated_at' => now()]);
        $this->json(['data' => Table::find('kyc_verifications', $id), 'meta' => ['message' => 'KYC application approved successfully']]);
    }

    public function rejectKyc(Request $request, string $id): void
    {
        Table::update('kyc_verifications', $id, ['status' => 'rejected', 'reviewed_at' => now(), 'reviewed_by' => $request->user['id'], 'admin_notes' => $request->input('admin_notes'), 'updated_at' => now()]);
        $this->json(['data' => Table::find('kyc_verifications', $id), 'meta' => ['message' => 'KYC application rejected successfully']]);
    }

    public function listDepositAddresses(Request $request): void
    {
        $this->json($this->paginate('deposit_addresses', [], 'created_at', 'desc', 20, (int) $request->input('page', 1)));
    }

    public function showDepositAddress(Request $request, string $id): void
    {
        $address = Table::find('deposit_addresses', $id);
        $address ? $this->json(['data' => $address]) : $this->error('Deposit address not found', 404);
    }

    public function createDepositAddress(Request $request): void
    {
        $data = $this->requireFields($request, ['crypto_asset_id', 'address']);
        if ($data === null) {
            return;
        }
        $id = Table::insert('deposit_addresses', [...$data, 'label' => $request->input('label'), 'is_active' => (int) (bool) $request->input('is_active', true), 'created_at' => now(), 'updated_at' => now()]);
        $this->json(['data' => Table::find('deposit_addresses', $id), 'meta' => ['message' => 'Deposit address created successfully']], 201);
    }

    public function updateDepositAddress(Request $request, string $id): void
    {
        $data = $request->only(['crypto_asset_id', 'address', 'label', 'is_active']);
        $data['updated_at'] = now();
        Table::update('deposit_addresses', $id, $data);
        $this->json(['data' => Table::find('deposit_addresses', $id), 'meta' => ['message' => 'Deposit address updated successfully']]);
    }

    public function deleteDepositAddress(Request $request, string $id): void
    {
        Table::delete('deposit_addresses', $id);
        $this->json(['meta' => ['message' => 'Deposit address deleted successfully']]);
    }

    public function getCopyTradingPositions(Request $request): void
    {
        $filters = [];
        $page = (int) $request->input('page', 1);
        $perPage = (int) $request->input('per_page', 20);

        // Build WHERE conditions based on filters
        $traderId = $request->input('trader_id');
        $followerId = $request->input('follower_id');
        $status = $request->input('status');

        if ($traderId) {
            $filters['master_trader_id = ?'] = $traderId;
        }
        if ($followerId) {
            $filters['user_id = ?'] = $followerId;
        }
        if ($status) {
            $filters['copy_followers.is_active = ?'] = $status === 'active' ? 1 : 0;
        }

        // Use raw query to join with users and master_traders tables
        $where = '';
        $bindings = [];

        if (!empty($filters)) {
            $conditions = [];
            foreach ($filters as $condition => $value) {
                $conditions[] = $condition;
                $bindings[] = $value;
            }
            $where = 'WHERE ' . implode(' AND ', $conditions);
        }

        $countStmt = $this->pdo()->prepare(
            'SELECT COUNT(*) FROM copy_followers cf 
             JOIN master_traders mt ON mt.id = cf.master_trader_id 
             JOIN users trader ON trader.id = mt.user_id 
             JOIN users follower ON follower.id = cf.user_id ' .
            $where
        );
        $countStmt->execute($bindings);
        $total = (int) $countStmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $dataStmt = $this->pdo()->prepare(
            'SELECT 
                cf.id,
                cf.user_id as follower_id,
                cf.master_trader_id as trader_id,
                cf.allocated_amount as copy_amount,
                cf.copy_percentage,
                cf.is_active,
                cf.created_at,
                cf.followed_at,
                trader.id as trader_id_check,
                trader.first_name as trader_first_name,
                trader.last_name as trader_last_name,
                trader.email as trader_email,
                follower.id as follower_id_check,
                follower.first_name as follower_first_name,
                follower.last_name as follower_last_name,
                follower.email as follower_email
             FROM copy_followers cf 
             JOIN master_traders mt ON mt.id = cf.master_trader_id 
             JOIN users trader ON trader.id = mt.user_id 
             JOIN users follower ON follower.id = cf.user_id ' .
            $where . ' 
             ORDER BY cf.created_at DESC 
             LIMIT ? OFFSET ?'
        );

        $bindings[] = $perPage;
        $bindings[] = $offset;
        $dataStmt->execute($bindings);
        $positions = [];

        foreach ($dataStmt->fetchAll() as $row) {
            $positions[] = [
                'id' => $row['id'],
                'trader_id' => $row['trader_id'],
                'follower_id' => $row['follower_id'],
                'copy_amount' => $row['copy_amount'],
                'copy_percentage' => $row['copy_percentage'] ?? null,
                'status' => $row['is_active'] ? 'active' : 'inactive',
                'created_at' => $row['created_at'],
                'trader' => [
                    'id' => $row['trader_id_check'],
                    'first_name' => $row['trader_first_name'],
                    'last_name' => $row['trader_last_name'],
                    'email' => $row['trader_email']
                ],
                'follower' => [
                    'id' => $row['follower_id_check'],
                    'first_name' => $row['follower_first_name'],
                    'last_name' => $row['follower_last_name'],
                    'email' => $row['follower_email']
                ]
            ];
        }

        $lastPage = (int) ceil($total / $perPage);

        $this->json([
            'data' => $positions,
            'meta' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => $lastPage
            ]
        ]);
    }

    public function forceClosePosition(Request $request, string $id): void
    {
        $reason = $request->input('reason');
        if (!$reason) {
            $this->error('Reason is required', 400);
            return;
        }

        $position = Table::find('copy_followers', $id);
        if (!$position) {
            $this->error('Copy trading position not found', 404);
            return;
        }

        if (!$position['is_active']) {
            $this->error('Position is already inactive', 400);
            return;
        }

        // Force close by marking as inactive
        Table::update('copy_followers', $id, [
            'is_active' => 0,
            'updated_at' => now()
        ]);

        // Log the action in audit log if table exists
        $this->logAuditEntry($request, 'force_close', 'copy_followers', $id, "Force closed copy trading position. Reason: {$reason}");

        $updatedPosition = Table::find('copy_followers', $id);

        $this->json([
            'data' => $updatedPosition,
            'meta' => [
                'message' => 'Copy trading position force closed successfully',
                'reason' => $reason
            ]
        ]);
    }

    private function logAuditEntry(Request $request, string $actionType, string $targetType, string $targetId, string $description): void
    {
        try {
            $stmt = $this->pdo()->prepare(
                'INSERT INTO audit_logs (admin_id, action_type, action_description, target_type, target_id, ip_address, created_at) 
                 VALUES (?, ?, ?, ?, ?, ?, NOW())'
            );
            $stmt->execute([
                $request->user['id'] ?? null,
                $actionType,
                $description,
                $targetType,
                $targetId,
                $_SERVER['REMOTE_ADDR'] ?? 'unknown'
            ]);
        } catch (\Exception $e) {
            // Log audit entries are nice to have but shouldn't break the main operation
            error_log('Failed to log audit entry: ' . $e->getMessage());
        }
    }
}

