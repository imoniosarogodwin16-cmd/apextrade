<?php

namespace App\Controllers;

use App\Core\ApiClient;
use App\Core\Session;
use App\Core\View;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GuestMiddleware;

class AuthController
{
    private ApiClient $api;
    
    public function __construct(ApiClient $api)
    {
        $this->api = $api;
    }
    
    public function showLogin(): string
    {
        GuestMiddleware::handle();
        return View::render('login', [], 'guest');
    }
    
    public function showRegister(): string
    {
        GuestMiddleware::handle();
        return View::render('register', [], 'guest');
    }
    
    public function login(): void
    {
        CsrfMiddleware::handle();
        
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        
        // Validate input
        $errors = [];
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Valid email is required';
        }
        if (empty($password)) {
            $errors['password'] = 'Password is required';
        }
        
        if (!empty($errors)) {
            Session::set('errors', $errors);
            Session::set('old', $_POST);
            header('Location: /apextrade/apextrade-php-frontend/public/login');
            exit;
        }
        
        // Call API
        $response = $this->api->post('/auth/login', [
            'email' => $email,
            'password' => $password,
        ]);
        
        if ($response['success']) {
            $token = $response['data']['token'];
            $user = $response['data']['user'];
            
            Session::setAuth($token, $user);
            Session::set('success', 'Login successful');
            Session::remove('errors');
            Session::remove('old');
            
            header('Location: /apextrade/apextrade-php-frontend/public/dashboard');
            exit;
        } else {
            // Try to get a readable error message and validation errors
            $errors = [];
            if (is_array($response['error'])) {
                if (isset($response['error']['message'])) {
                    $errors['general'] = $response['error']['message'];
                }
                if (isset($response['error']['errors'])) {
                    $validationErrors = $response['error']['errors'];
                    foreach ($validationErrors as $field => $fieldErrors) {
                        $errors[$field] = is_array($fieldErrors) ? $fieldErrors[0] : $fieldErrors;
                    }
                }
            } elseif (is_string($response['error'])) {
                $errors['general'] = $response['error'];
            }
            
            if (empty($errors)) {
                $errors['general'] = 'Login failed';
            }
            
            Session::set('errors', $errors);
            Session::set('old', $_POST);
            header('Location: /apextrade/apextrade-php-frontend/public/login');
            exit;
        }
    }
    
    public function register(): void
    {
        CsrfMiddleware::handle();
        
        $firstName = $_POST['first_name'] ?? '';
        $middleName = $_POST['middle_name'] ?? '';
        $lastName = $_POST['last_name'] ?? '';
        $username = $_POST['username'] ?? '';
        $email = $_POST['email'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $gender = $_POST['gender'] ?? '';
        $country = $_POST['country'] ?? '';
        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirmation'] ?? '';
        
        // Validate input
        $errors = [];
        if (empty($firstName)) {
            $errors['first_name'] = 'First name is required';
        }
        if (empty($lastName)) {
            $errors['last_name'] = 'Last name is required';
        }
        if (empty($username)) {
            $errors['username'] = 'Username is required';
        } elseif (strlen($username) > 255) {
            $errors['username'] = 'Username must be less than 255 characters';
        }
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Valid email is required';
        }
        if (empty($phone)) {
            $errors['phone'] = 'Phone number is required';
        }
        if (empty($gender)) {
            $errors['gender'] = 'Gender is required';
        }
        if (empty($country)) {
            $errors['country'] = 'Country is required';
        }
        if (empty($password)) {
            $errors['password'] = 'Password is required';
        } elseif (strlen($password) < 8) {
            $errors['password'] = 'Password must be at least 8 characters';
        } elseif ($password !== $passwordConfirm) {
            $errors['password'] = 'Passwords do not match';
        }
        
        if (!empty($errors)) {
            Session::set('errors', $errors);
            Session::set('old', $_POST);
            header('Location: /apextrade/apextrade-php-frontend/public/register');
            exit;
        }
        
        // Call API
        $response = $this->api->post('/auth/register', [
            'first_name' => $firstName,
            'middle_name' => $middleName,
            'last_name' => $lastName,
            'username' => $username,
            'email' => $email,
            'phone' => $phone,
            'gender' => $gender,
            'country' => $country,
            'password' => $password,
            'password_confirmation' => $passwordConfirm,
        ]);
        
        if ($response['success']) {
            $token = $response['data']['token'];
            $user = $response['data']['user'];
            
            Session::setAuth($token, $user);
            Session::set('success', 'Registration successful');
            Session::remove('errors');
            Session::remove('old');
            
            header('Location: /apextrade/apextrade-php-frontend/public/dashboard');
            exit;
        } else {
            // Try to get a readable error message and validation errors
            $errors = [];
            if (is_array($response['error'])) {
                if (isset($response['error']['message'])) {
                    $errors['general'] = $response['error']['message'];
                }
                if (isset($response['error']['errors'])) {
                    $validationErrors = $response['error']['errors'];
                    foreach ($validationErrors as $field => $fieldErrors) {
                        $errors[$field] = is_array($fieldErrors) ? $fieldErrors[0] : $fieldErrors;
                    }
                }
            } elseif (is_string($response['error'])) {
                $errors['general'] = $response['error'];
            }
            
            if (empty($errors)) {
                $errors['general'] = 'Registration failed';
            }
            
            Session::set('errors', $errors);
            Session::set('old', $_POST);
            header('Location: /apextrade/apextrade-php-frontend/public/register');
            exit;
        }
    }
    
    public function logout(): void
    {
        CsrfMiddleware::handle();
        AuthMiddleware::handle();
        
        // Call API logout endpoint
        $this->api->post('/auth/logout');
        
        // Clear session
        Session::clearAuth();
        Session::set('success', 'Logged out successfully');
        
        header('Location: /apextrade/apextrade-php-frontend/public/');
        exit;
    }
}
