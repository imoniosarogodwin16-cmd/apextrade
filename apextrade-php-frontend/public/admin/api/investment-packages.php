<?php
/**
 * Investment Packages API Endpoint
 * 
 * Provides AJAX endpoints for investment package operations:
 * - GET /api/admin/investment-packages/{id} - Fetch single package details
 * - GET /api/admin/investment-packages/{id}?action=check-active-investments - Check if package has active investments
 * - POST /api/admin/investment-packages - Create new package
 * - PUT /api/admin/investment-packages/{id} - Update package
 * - PUT /api/admin/investment-packages/{id}?action=toggle-status - Toggle package status (enable/disable)
 * - DELETE /api/admin/investment-packages/{id} - Delete package
 * 
 * Task 7.3: Implement delete and enable/disable package actions
 * Requirements: 11.4, 11.5, 11.6
 */

require_once __DIR__ . '/../../../src/autoload.php';
require_once __DIR__ . '/../../../src/Helpers/functions.php';
require_once __DIR__ . '/../../../includes/auth.php';

use App\Core\Session;
use App\Services\AdminApiClient;

Session::start();
checkAuth();

header('Content-Type: application/json');

$api = new AdminApiClient();
$response = ['success' => false, 'data' => null, 'message' => null, 'error' => null];

try {
    $method = $_SERVER['REQUEST_METHOD'];
    $packageId = $_GET['id'] ?? null;
    $action = $_GET['action'] ?? null;
    
    // Handle GET request for single package
    if ($method === 'GET' && !empty($packageId) && is_numeric($packageId)) {
        $packageId = (int)$packageId;
        
        // Check if package has active investments
        if ($action === 'check-active-investments') {
            // Fetch the package first
            $packageResult = $api->getInvestmentPackage($packageId);
            
            if ($api->hasError()) {
                $response['error'] = $api->getLastError();
                $response['message'] = 'Failed to fetch package details';
                http_response_code(400);
            } else {
                $packageData = $packageResult['data'] ?? $packageResult;
                
                // Check if package has active investments
                // The API should return has_active_investments flag or we check via investments endpoint
                $hasActiveInvestments = $packageData['has_active_investments'] ?? false;
                
                // If flag not provided, check via investments endpoint
                if (!isset($packageData['has_active_investments'])) {
                    $investmentsResult = $api->getInvestments(['package_id' => $packageId, 'status' => 'active']);
                    $activeInvestments = $investmentsResult['data'] ?? [];
                    $hasActiveInvestments = !empty($activeInvestments) && count($activeInvestments) > 0;
                }
                
                $response['success'] = true;
                $response['data'] = [
                    'id' => $packageData['id'] ?? $packageId,
                    'name' => $packageData['name'] ?? '',
                    'has_active_investments' => $hasActiveInvestments,
                    'active_investment_count' => count($activeInvestments ?? [])
                ];
            }
        } else {
            // Fetch package details
            $result = $api->getInvestmentPackage($packageId);
            
            if ($api->hasError()) {
                $response['error'] = $api->getLastError();
                $response['message'] = 'Failed to fetch package details';
                http_response_code(400);
            } else {
                $response['success'] = true;
                $response['data'] = $result['data'] ?? $result;
            }
        }
    }
    // Handle POST request for creating new package
    elseif ($method === 'POST' && (empty($packageId) || !is_numeric($packageId))) {
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Validate required fields
        $errors = [];
        if (empty($input['name'])) {
            $errors[] = 'Package name is required';
        }
        if (!isset($input['roi_percentage']) || $input['roi_percentage'] === '') {
            $errors[] = 'ROI percentage is required';
        } elseif (!is_numeric($input['roi_percentage']) || $input['roi_percentage'] < 0 || $input['roi_percentage'] > 100) {
            $errors[] = 'ROI percentage must be between 0 and 100';
        }
        if (empty($input['duration_days']) || !is_numeric($input['duration_days']) || $input['duration_days'] < 1) {
            $errors[] = 'Duration must be at least 1 day';
        }
        if (!isset($input['min_amount']) || $input['min_amount'] === '' || !is_numeric($input['min_amount'])) {
            $errors[] = 'Minimum amount is required and must be a valid number';
        }
        if (!isset($input['max_amount']) || $input['max_amount'] === '' || !is_numeric($input['max_amount'])) {
            $errors[] = 'Maximum amount is required and must be a valid number';
        }
        
        // Validate logical constraints
        if (isset($input['min_amount']) && isset($input['max_amount']) && 
            is_numeric($input['min_amount']) && is_numeric($input['max_amount']) && 
            $input['max_amount'] < $input['min_amount']) {
            $errors[] = 'Maximum amount must be greater than or equal to minimum amount';
        }
        
        if (!empty($errors)) {
            $response['error'] = implode('; ', $errors);
            $response['message'] = 'Validation failed';
            http_response_code(422);
        } else {
            // Prepare data for API
            $createData = [
                'name' => trim($input['name']),
                'roi_percentage' => (float)$input['roi_percentage'],
                'duration_days' => (int)$input['duration_days'],
                'min_amount' => (float)$input['min_amount'],
                'max_amount' => (float)$input['max_amount']
            ];
            
            $result = $api->createInvestmentPackage($createData);
            
            if ($api->hasError()) {
                $response['error'] = $api->getLastError();
                $response['message'] = 'Failed to create investment package';
                http_response_code(400);
            } else {
                $response['success'] = true;
                $response['data'] = $result['data'] ?? $result;
                $response['message'] = 'Investment package created successfully';
                http_response_code(201);
            }
        }
    }
    // Handle PUT request for updating package or toggling status
    elseif ($method === 'PUT' && !empty($packageId) && is_numeric($packageId)) {
        $packageId = (int)$packageId;
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Toggle package status (enable/disable)
        if ($action === 'toggle-status') {
            $isActive = $input['is_active'] ?? true;
            
            $updateData = [
                'is_active' => (bool)$isActive
            ];
            
            $result = $api->updateInvestmentPackage($packageId, $updateData);
            
            if ($api->hasError()) {
                $response['error'] = $api->getLastError();
                $response['message'] = 'Failed to update package status';
                http_response_code(400);
            } else {
                $response['success'] = true;
                $response['data'] = $result['data'] ?? $result;
                $response['message'] = 'Package status updated successfully';
            }
        } else {
            // Regular package update
            // Validate required fields
            $errors = [];
            if (empty($input['name'])) {
                $errors[] = 'Package name is required';
            }
            if (!isset($input['roi_percentage']) || $input['roi_percentage'] === '') {
                $errors[] = 'ROI percentage is required';
            } elseif (!is_numeric($input['roi_percentage']) || $input['roi_percentage'] < 0 || $input['roi_percentage'] > 100) {
                $errors[] = 'ROI percentage must be between 0 and 100';
            }
            if (empty($input['duration_days']) || !is_numeric($input['duration_days']) || $input['duration_days'] < 1) {
                $errors[] = 'Duration must be at least 1 day';
            }
            if (!isset($input['min_amount']) || $input['min_amount'] === '' || !is_numeric($input['min_amount'])) {
                $errors[] = 'Minimum amount is required and must be a valid number';
            }
            if (!isset($input['max_amount']) || $input['max_amount'] === '' || !is_numeric($input['max_amount'])) {
                $errors[] = 'Maximum amount is required and must be a valid number';
            }
            
            // Validate logical constraints
            if (isset($input['min_amount']) && isset($input['max_amount']) && 
                is_numeric($input['min_amount']) && is_numeric($input['max_amount']) && 
                $input['max_amount'] < $input['min_amount']) {
                $errors[] = 'Maximum amount must be greater than or equal to minimum amount';
            }
            
            if (!empty($errors)) {
                $response['error'] = implode('; ', $errors);
                $response['message'] = 'Validation failed';
                http_response_code(422);
            } else {
                // Prepare data for API
                $updateData = [
                    'name' => trim($input['name']),
                    'roi_percentage' => (float)$input['roi_percentage'],
                    'duration_days' => (int)$input['duration_days'],
                    'min_amount' => (float)$input['min_amount'],
                    'max_amount' => (float)$input['max_amount']
                ];
                
                $result = $api->updateInvestmentPackage($packageId, $updateData);
                
                if ($api->hasError()) {
                    $response['error'] = $api->getLastError();
                    $response['message'] = 'Failed to update investment package';
                    http_response_code(400);
                } else {
                    $response['success'] = true;
                    $response['data'] = $result['data'] ?? $result;
                    $response['message'] = 'Investment package updated successfully';
                }
            }
        }
    }
    // Handle DELETE request
    elseif ($method === 'DELETE' && !empty($packageId) && is_numeric($packageId)) {
        $packageId = (int)$packageId;
        $result = $api->deleteInvestmentPackage($packageId);
        
        if ($api->hasError()) {
            // Check if error is due to active investments
            $error = $api->getLastError();
            if (stripos($error, 'active') !== false || stripos($error, 'investment') !== false) {
                $response['error'] = $error;
                $response['message'] = 'Cannot delete: Package has active investments. Complete or cancel all investments first.';
                http_response_code(409); // Conflict status code
            } else {
                $response['error'] = $error;
                $response['message'] = 'Failed to delete investment package';
                http_response_code(400);
            }
        } else {
            $response['success'] = true;
            $response['data'] = $result['data'] ?? $result;
            $response['message'] = 'Investment package deleted successfully';
        }
    } else {
        $response['error'] = 'Invalid request method or parameters';
        $response['message'] = 'Bad request';
        http_response_code(400);
    }
} catch (Exception $e) {
    $response['error'] = $e->getMessage();
    $response['message'] = 'An error occurred processing your request';
    http_response_code(500);
}

echo json_encode($response);
