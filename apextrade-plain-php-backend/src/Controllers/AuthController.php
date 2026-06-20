<?php

namespace ApexTrade\Controllers;

use ApexTrade\Core\Auth;
use ApexTrade\Core\Request;
use ApexTrade\Repositories\Table;

class AuthController extends BaseController
{
    public function register(Request $request): void
    {
        $data = $this->requireFields($request, ['first_name', 'last_name', 'email', 'password', 'username', 'phone', 'gender', 'country']);
        if ($data === null) {
            return;
        }

        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $this->error('Validation failed', 422, ['email' => ['Invalid email address']]);
            return;
        }

        if (Table::firstWhere('users', 'email', $data['email'])) {
            $this->error('Validation failed', 422, ['email' => ['Email already exists']]);
            return;
        }

        $pdo = $this->pdo();
        $pdo->beginTransaction();
        try {
            $userId = Table::insert('users', [
                'first_name' => $data['first_name'],
                'middle_name' => $request->input('middle_name'),
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'username' => $data['username'],
                'phone' => $data['phone'],
                'gender' => $data['gender'],
                'country' => $data['country'],
                'password' => password_hash($data['password'], PASSWORD_BCRYPT),
                'is_admin' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            Table::insert('portfolios', [
                'user_id' => $userId,
                'total_value' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $token = Auth::createToken($userId);
            $pdo->commit();

            $this->json([
                'data' => ['user' => public_user(Table::find('users', $userId)), 'token' => $token],
                'meta' => ['message' => 'Registration successful'],
            ], 201);
        } catch (\Throwable $e) {
            $pdo->rollBack();
            $this->error('Registration failed', 500);
        }
    }

    public function login(Request $request): void
    {
        $data = $this->requireFields($request, ['email', 'password']);
        if ($data === null) {
            return;
        }

        $user = Table::firstWhere('users', 'email', $data['email']);
        if (!$user || !password_verify($data['password'], $user['password'])) {
            $this->error('Invalid credentials', 401);
            return;
        }

        $this->json([
            'data' => ['user' => public_user($user), 'token' => Auth::createToken((int) $user['id'])],
            'meta' => ['message' => 'Login successful'],
        ]);
    }

    public function user(Request $request): void
    {
        $this->json(['data' => public_user($request->user)]);
    }

    public function logout(Request $request): void
    {
        Auth::logout($request);
        $this->json(['data' => ['message' => 'Logged out successfully']]);
    }
}

