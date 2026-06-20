<?php

namespace App\Controllers;

use App\Core\ApiClient;
use App\Core\Session;
use App\Core\View;
use App\Middleware\AuthMiddleware;

class AdminController
{
    private ApiClient $api;

    public function __construct(ApiClient $api)
    {
        $this->api = $api;
    }

    public function index()
    {
        AuthMiddleware::handle();

        try {
            $dashboardData = $this->api->get('/admin/dashboard');
        } catch (\Exception $e) {
            $dashboardData = ['data' => []];
        }

        try {
            $usersData = $this->api->get('/admin/users');
        } catch (\Exception $e) {
            $usersData = ['data' => []];
        }

        try {
            $depositAddresses = $this->api->get('/admin/deposit-addresses');
        } catch (\Exception $e) {
            $depositAddresses = ['data' => []];
        }

        return View::render('admin/index', [
            'dashboard' => $dashboardData['data'] ?? [],
            'users' => $usersData['data'] ?? [],
            'depositAddresses' => $depositAddresses['data'] ?? [],
            'title' => 'Admin Dashboard'
        ]);
    }

    /**
     * Task 1.1: User Management - List with Filtering
     */
    public function users()
    {
        AuthMiddleware::handle();

        $params = [];
        $filters = [];

        // Collect filter parameters
        if (!empty($_GET['status'])) {
            $params['status'] = $_GET['status'];
            $filters['status'] = $_GET['status'];
        }

        if (!empty($_GET['min_balance']) || !empty($_GET['max_balance'])) {
            if (!empty($_GET['min_balance'])) {
                $params['min_balance'] = $_GET['min_balance'];
                $filters['min_balance'] = $_GET['min_balance'];
            }
            if (!empty($_GET['max_balance'])) {
                $params['max_balance'] = $_GET['max_balance'];
                $filters['max_balance'] = $_GET['max_balance'];
            }
        }

        if (!empty($_GET['created_from']) || !empty($_GET['created_to'])) {
            if (!empty($_GET['created_from'])) {
                $params['created_from'] = $_GET['created_from'];
                $filters['created_from'] = $_GET['created_from'];
            }
            if (!empty($_GET['created_to'])) {
                $params['created_to'] = $_GET['created_to'];
                $filters['created_to'] = $_GET['created_to'];
            }
        }

        if (!empty($_GET['search'])) {
            $params['search'] = $_GET['search'];
            $filters['search'] = $_GET['search'];
        }

        if (!empty($_GET['page'])) {
            $params['page'] = $_GET['page'];
        }

        try {
            $response = $this->api->get('/admin/users', $params);
            $users = $response['data'] ?? [];
            $pagination = $response['pagination'] ?? null;
        } catch (\Exception $e) {
            Session::flash('error', 'Failed to load users');
            $users = [];
            $pagination = null;
        }

        return View::render('admin/users', [
            'users' => $users,
            'pagination' => $pagination,
            'filters' => $filters,
            'title' => 'User Management'
        ], 'app');
    }

    /**
     * Task 1.1 & 1.2: User Detail Page - View and Actions
     */
    public function userDetail($id)
    {
        AuthMiddleware::handle();

        try {
            $response = $this->api->get("/admin/users/{$id}");
            $user = $response['data'] ?? null;

            if (!$user) {
                Session::flash('error', 'User not found');
                header('Location: /admin/users');
                exit;
            }
        } catch (\Exception $e) {
            Session::flash('error', 'Failed to load user details');
            header('Location: /admin/users');
            exit;
        }

        return View::render('admin/user-detail', [
            'user' => $user,
            'title' => 'User Details - ' . ($user['first_name'] ?? 'Unknown')
        ], 'app');
    }

    /**
     * Task 1.2: Suspend User
     */
    public function suspendUser($id)
    {
        AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        $reason = $_POST['reason'] ?? '';

        if (empty($reason)) {
            Session::flash('error', 'Reason is required');
            header("Location: /admin/users/{$id}");
            exit;
        }

        try {
            $this->api->post("/admin/users/{$id}/suspend", ['reason' => $reason]);
            Session::flash('success', 'User suspended successfully');
        } catch (\Exception $e) {
            Session::flash('error', 'Failed to suspend user');
        }

        header("Location: /admin/users/{$id}");
        exit;
    }

    /**
     * Task 1.2: Ban User
     */
    public function banUser($id)
    {
        AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        $reason = $_POST['reason'] ?? '';

        if (empty($reason)) {
            Session::flash('error', 'Reason is required');
            header("Location: /admin/users/{$id}");
            exit;
        }

        try {
            $this->api->post("/admin/users/{$id}/ban", ['reason' => $reason]);
            Session::flash('success', 'User banned successfully');
        } catch (\Exception $e) {
            Session::flash('error', 'Failed to ban user');
        }

        header("Location: /admin/users/{$id}");
        exit;
    }

    /**
     * Task 1.2: Reactivate User
     */
    public function reactivateUser($id)
    {
        AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        try {
            $this->api->post("/admin/users/{$id}/reactivate", []);
            Session::flash('success', 'User reactivated successfully');
        } catch (\Exception $e) {
            Session::flash('error', 'Failed to reactivate user');
        }

        header("Location: /admin/users/{$id}");
        exit;
    }

    /**
     * Task 1.3: Get User Transactions (AJAX)
     */
    public function userTransactions($id)
    {
        AuthMiddleware::handle();
        header('Content-Type: application/json');

        try {
            $params = [];
            if (!empty($_GET['page'])) {
                $params['page'] = $_GET['page'];
            }

            $response = $this->api->get("/admin/users/{$id}/transactions", $params);
            echo json_encode($response['data'] ?? []);
        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to load transactions']);
        }
        exit;
    }

    /**
     * Task 1.3: Get User Trades (AJAX)
     */
    public function userTrades($id)
    {
        AuthMiddleware::handle();
        header('Content-Type: application/json');

        try {
            $params = [];
            if (!empty($_GET['page'])) {
                $params['page'] = $_GET['page'];
            }

            $response = $this->api->get("/admin/users/{$id}/trades", $params);
            echo json_encode($response['data'] ?? []);
        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to load trades']);
        }
        exit;
    }

    /**
     * Task 2.1: Deposits Management - List with Filtering
     */
    public function deposits()
    {
        AuthMiddleware::handle();

        $params = [];
        $filters = [];

        if (!empty($_GET['status'])) {
            $params['status'] = $_GET['status'];
            $filters['status'] = $_GET['status'];
        } else {
            $params['status'] = 'pending';
            $filters['status'] = 'pending';
        }

        if (!empty($_GET['crypto'])) {
            $params['crypto'] = $_GET['crypto'];
            $filters['crypto'] = $_GET['crypto'];
        }

        if (!empty($_GET['date_from']) || !empty($_GET['date_to'])) {
            if (!empty($_GET['date_from'])) {
                $params['date_from'] = $_GET['date_from'];
                $filters['date_from'] = $_GET['date_from'];
            }
            if (!empty($_GET['date_to'])) {
                $params['date_to'] = $_GET['date_to'];
                $filters['date_to'] = $_GET['date_to'];
            }
        }

        if (!empty($_GET['page'])) {
            $params['page'] = $_GET['page'];
        }

        try {
            $response = $this->api->get('/admin/deposits', $params);
            $deposits = $response['data'] ?? [];
            $pagination = $response['pagination'] ?? null;
        } catch (\Exception $e) {
            Session::flash('error', 'Failed to load deposits');
            $deposits = [];
            $pagination = null;
        }

        return View::render('admin/deposits', [
            'deposits' => $deposits,
            'pagination' => $pagination,
            'filters' => $filters,
            'title' => 'Deposit Management'
        ], 'app');
    }

    /**
     * Task 2.1 & 2.2: Deposit Detail
     */
    public function depositDetail($id)
    {
        AuthMiddleware::handle();

        try {
            $response = $this->api->get("/admin/deposits/{$id}");
            $deposit = $response['data'] ?? null;

            if (!$deposit) {
                Session::flash('error', 'Deposit not found');
                header('Location: /admin/deposits');
                exit;
            }
        } catch (\Exception $e) {
            Session::flash('error', 'Failed to load deposit details');
            header('Location: /admin/deposits');
            exit;
        }

        return View::render('admin/deposit-detail', [
            'deposit' => $deposit,
            'title' => 'Deposit Details'
        ], 'app');
    }

    /**
     * Task 2.2: Approve Deposit
     */
    public function approveDeposit($id)
    {
        AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        try {
            $this->api->post("/admin/deposits/{$id}/approve", []);
            Session::flash('success', 'Deposit approved successfully');
        } catch (\Exception $e) {
            Session::flash('error', 'Failed to approve deposit');
        }

        header("Location: /admin/deposits");
        exit;
    }

    /**
     * Task 2.2: Reject Deposit
     */
    public function rejectDeposit($id)
    {
        AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        $reason = $_POST['reason'] ?? '';

        if (empty($reason)) {
            Session::flash('error', 'Reason is required');
            header("Location: /admin/deposits/{$id}");
            exit;
        }

        try {
            $this->api->post("/admin/deposits/{$id}/reject", ['reason' => $reason]);
            Session::flash('success', 'Deposit rejected successfully');
        } catch (\Exception $e) {
            Session::flash('error', 'Failed to reject deposit');
        }

        header("Location: /admin/deposits");
        exit;
    }

    /**
     * Task 3.1: Withdrawals Management - List with Filtering
     */
    public function withdrawals()
    {
        AuthMiddleware::handle();

        $params = [];
        $filters = [];

        if (!empty($_GET['status'])) {
            $params['status'] = $_GET['status'];
            $filters['status'] = $_GET['status'];
        } else {
            $params['status'] = 'pending';
            $filters['status'] = 'pending';
        }

        if (!empty($_GET['crypto'])) {
            $params['crypto'] = $_GET['crypto'];
            $filters['crypto'] = $_GET['crypto'];
        }

        if (!empty($_GET['date_from']) || !empty($_GET['date_to'])) {
            if (!empty($_GET['date_from'])) {
                $params['date_from'] = $_GET['date_from'];
                $filters['date_from'] = $_GET['date_from'];
            }
            if (!empty($_GET['date_to'])) {
                $params['date_to'] = $_GET['date_to'];
                $filters['date_to'] = $_GET['date_to'];
            }
        }

        if (!empty($_GET['page'])) {
            $params['page'] = $_GET['page'];
        }

        try {
            $response = $this->api->get('/admin/withdrawals', $params);
            $withdrawals = $response['data'] ?? [];
            $pagination = $response['pagination'] ?? null;
        } catch (\Exception $e) {
            Session::flash('error', 'Failed to load withdrawals');
            $withdrawals = [];
            $pagination = null;
        }

        return View::render('admin/withdrawals', [
            'withdrawals' => $withdrawals,
            'pagination' => $pagination,
            'filters' => $filters,
            'title' => 'Withdrawal Management'
        ], 'app');
    }

    /**
     * Task 3.1 & 3.2: Withdrawal Detail
     */
    public function withdrawalDetail($id)
    {
        AuthMiddleware::handle();

        try {
            $response = $this->api->get("/admin/withdrawals/{$id}");
            $withdrawal = $response['data'] ?? null;

            if (!$withdrawal) {
                Session::flash('error', 'Withdrawal not found');
                header('Location: /admin/withdrawals');
                exit;
            }
        } catch (\Exception $e) {
            Session::flash('error', 'Failed to load withdrawal details');
            header('Location: /admin/withdrawals');
            exit;
        }

        return View::render('admin/withdrawal-detail', [
            'withdrawal' => $withdrawal,
            'title' => 'Withdrawal Details'
        ], 'app');
    }

    /**
     * Task 3.2: Approve Withdrawal
     */
    public function approveWithdrawal($id)
    {
        AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        try {
            $this->api->post("/admin/withdrawals/{$id}/approve", []);
            Session::flash('success', 'Withdrawal approved successfully');
        } catch (\Exception $e) {
            Session::flash('error', 'Failed to approve withdrawal');
        }

        header("Location: /admin/withdrawals");
        exit;
    }

    /**
     * Task 3.2: Reject Withdrawal
     */
    public function rejectWithdrawal($id)
    {
        AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }

        $reason = $_POST['reason'] ?? '';

        if (empty($reason)) {
            Session::flash('error', 'Reason is required');
            header("Location: /admin/withdrawals/{$id}");
            exit;
        }

        try {
            $this->api->post("/admin/withdrawals/{$id}/reject", ['reason' => $reason]);
            Session::flash('success', 'Withdrawal rejected successfully');
        } catch (\Exception $e) {
            Session::flash('error', 'Failed to reject withdrawal');
        }

        header("Location: /admin/withdrawals");
        exit;
    }

    /**
     * Task 4.1 & 4.2: Balance Adjustments (AJAX endpoint)
     */
    public function adjustBalance($id)
    {
        AuthMiddleware::handle();
        header('Content-Type: application/json');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            exit;
        }

        $data = json_decode(file_get_contents('php://input'), true);

        $crypto = $data['crypto'] ?? '';
        $amount = $data['amount'] ?? 0;
        $reason = $data['reason'] ?? '';

        if (empty($crypto) || empty($amount) || empty($reason)) {
            http_response_code(400);
            echo json_encode(['error' => 'Missing required fields']);
            exit;
        }

        try {
            $response = $this->api->post("/admin/users/{$id}/adjust-balance", [
                'crypto' => $crypto,
                'amount' => $amount,
                'reason' => $reason
            ]);

            if ($response['success']) {
                echo json_encode(['success' => true, 'message' => 'Balance adjusted successfully']);
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'Failed to adjust balance']);
            }
        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error']);
        }
        exit;
    }

    /**
     * Task 4.2: Get Balance Adjustment History (AJAX)
     */
    public function balanceAdjustmentHistory($id)
    {
        AuthMiddleware::handle();
        header('Content-Type: application/json');

        try {
            $params = [];
            if (!empty($_GET['page'])) {
                $params['page'] = $_GET['page'];
            }

            $response = $this->api->get("/admin/users/{$id}/balance-adjustments", $params);
            echo json_encode($response['data'] ?? []);
        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to load balance adjustments']);
        }
        exit;
    }

    public function depositAddresses()
    {
        AuthMiddleware::handle();

        try {
            $assetsData = $this->api->get('/assets');
        } catch (\Exception $e) {
            $assetsData = ['data' => []];
        }

        try {
            $depositAddresses = $this->api->get('/admin/deposit-addresses');
        } catch (\Exception $e) {
            $depositAddresses = ['data' => []];
        }

        return View::render('admin/deposit-addresses', [
            'assets' => $assetsData['data'] ?? [],
            'addresses' => $depositAddresses['data'] ?? []
        ]);
    }

    public function createDepositAddress()
    {
        AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->api->post('/admin/deposit-addresses', $_POST);
                Session::flash('success', 'Deposit address created!');
            } catch (\Exception $e) {
                Session::flash('error', 'API unavailable. Please try again later.');
            }
            header('Location: /admin/deposit-addresses');
            exit;
        }
    }

    public function deleteDepositAddress($id)
    {
        AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->api->delete('/admin/deposit-addresses/' . $id);
                Session::flash('success', 'Deposit address deleted!');
            } catch (\Exception $e) {
                Session::flash('error', 'API unavailable. Please try again later.');
            }
            header('Location: /admin/deposit-addresses');
            exit;
        }
    }

    public function updateDepositAddress($id)
    {
        AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->api->put('/admin/deposit-addresses/' . $id, $_POST);
                Session::flash('success', 'Deposit address updated!');
            } catch (\Exception $e) {
                Session::flash('error', 'API unavailable. Please try again later.');
            }
            header('Location: /admin/deposit-addresses');
            exit;
        }
    }
}

    public function depositAddresses()
    {
        AuthMiddleware::handle();

        try {
            $assetsData = $this->api->get('/assets');
        } catch (\Exception $e) {
            $assetsData = ['data' => []];
        }

        try {
            $depositAddresses = $this->api->get('/admin/deposit-addresses');
        } catch (\Exception $e) {
            $depositAddresses = ['data' => []];
        }

        return View::render('admin/deposit-addresses', [
            'assets' => $assetsData['data'] ?? [],
            'addresses' => $depositAddresses['data'] ?? []
        ]);
    }

    public function createDepositAddress()
    {
        AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->api->post('/admin/deposit-addresses', $_POST);
                Session::flash('success', 'Deposit address created!');
            } catch (\Exception $e) {
                Session::flash('error', 'API unavailable. Please try again later.');
            }
            header('Location: /apextrade/apextrade-php-frontend/public/admin/deposit-addresses');
            exit;
        }
    }

    public function deleteDepositAddress($id)
    {
        AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->api->delete('/admin/deposit-addresses/' . $id);
                Session::flash('success', 'Deposit address deleted!');
            } catch (\Exception $e) {
                Session::flash('error', 'API unavailable. Please try again later.');
            }
            header('Location: /apextrade/apextrade-php-frontend/public/admin/deposit-addresses');
            exit;
        }
    }

    public function updateDepositAddress($id)
    {
        AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->api->put('/admin/deposit-addresses/' . $id, $_POST);
                Session::flash('success', 'Deposit address updated!');
            } catch (\Exception $e) {
                Session::flash('error', 'API unavailable. Please try again later.');
            }
            header('Location: /apextrade/apextrade-php-frontend/public/admin/deposit-addresses');
            exit;
        }
    }
}
