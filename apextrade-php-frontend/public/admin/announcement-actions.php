<?php
/**
 * Announcement Actions Handler
 * 
 * Handles create, edit, and delete actions for announcements
 */

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../../src/Helpers/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

use App\Core\Session;
use App\Services\AdminApiClient;

Session::start();
checkAuth();

$api = new AdminApiClient();

// Verify CSRF token
$csrfToken = $_POST['csrf_token'] ?? '';
if (empty($csrfToken) || $csrfToken !== ($_SESSION['csrf_token'] ?? '')) {
    Session::set('error', 'CSRF token validation failed');
    header('Location: ' . url('admin/announcements.php'));
    exit;
}

$action = $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'create':
            handleCreateAnnouncement($api);
            break;
        case 'edit':
            handleEditAnnouncement($api);
            break;
        case 'delete':
            handleDeleteAnnouncement($api);
            break;
        case 'toggle-status':
            handleToggleAnnouncementStatus($api);
            break;
        default:
            Session::set('error', 'Invalid action');
    }
} catch (Exception $e) {
    Session::set('error', 'Error: ' . $e->getMessage());
}

header('Location: ' . url('admin/announcements.php'));
exit;

/**
 * Handle announcement creation
 */
function handleCreateAnnouncement($api) {
    $data = [
        'title' => trim($_POST['title'] ?? ''),
        'content' => trim($_POST['content'] ?? ''),
        'type' => trim($_POST['type'] ?? 'info'),
        'priority' => (int)($_POST['priority'] ?? 0),
        'start_date' => !empty($_POST['start_date']) ? $_POST['start_date'] : null,
        'end_date' => !empty($_POST['end_date']) ? $_POST['end_date'] : null,
        'is_active' => 1
    ];
    
    // Validate required fields
    if (empty($data['title'])) {
        throw new Exception('Title is required');
    }
    if (empty($data['content'])) {
        throw new Exception('Content is required');
    }
    if (empty($data['type'])) {
        throw new Exception('Type is required');
    }
    
    // Validate type
    $validTypes = ['info', 'warning', 'success', 'danger'];
    if (!in_array($data['type'], $validTypes)) {
        throw new Exception('Invalid type');
    }
    
    $result = $api->createAnnouncement($data);
    
    if ($api->hasError()) {
        throw new Exception($api->getLastError());
    }
    
    Session::set('success', 'Announcement created successfully');
}

/**
 * Handle announcement editing
 */
function handleEditAnnouncement($api) {
    $announcementId = (int)($_POST['id'] ?? 0);
    
    if ($announcementId <= 0) {
        throw new Exception('Invalid announcement ID');
    }
    
    $data = [
        'title' => trim($_POST['title'] ?? ''),
        'content' => trim($_POST['content'] ?? ''),
        'type' => trim($_POST['type'] ?? 'info'),
        'priority' => (int)($_POST['priority'] ?? 0),
        'start_date' => !empty($_POST['start_date']) ? $_POST['start_date'] : null,
        'end_date' => !empty($_POST['end_date']) ? $_POST['end_date'] : null,
        'is_active' => isset($_POST['is_active']) ? 1 : 0
    ];
    
    // Validate required fields
    if (empty($data['title'])) {
        throw new Exception('Title is required');
    }
    if (empty($data['content'])) {
        throw new Exception('Content is required');
    }
    if (empty($data['type'])) {
        throw new Exception('Type is required');
    }
    
    // Validate type
    $validTypes = ['info', 'warning', 'success', 'danger'];
    if (!in_array($data['type'], $validTypes)) {
        throw new Exception('Invalid type');
    }
    
    $result = $api->updateAnnouncement($announcementId, $data);
    
    if ($api->hasError()) {
        throw new Exception($api->getLastError());
    }
    
    Session::set('success', 'Announcement updated successfully');
}

/**
 * Handle announcement deletion
 */
function handleDeleteAnnouncement($api) {
    $announcementId = (int)($_POST['id'] ?? 0);
    
    if ($announcementId <= 0) {
        throw new Exception('Invalid announcement ID');
    }
    
    $result = $api->deleteAnnouncement($announcementId);
    
    if ($api->hasError()) {
        throw new Exception($api->getLastError());
    }
    
    Session::set('success', 'Announcement deleted successfully');
}

/**
 * Handle announcement status toggle (enable/disable)
 */
function handleToggleAnnouncementStatus($api) {
    $announcementId = (int)($_POST['id'] ?? 0);
    
    if ($announcementId <= 0) {
        throw new Exception('Invalid announcement ID');
    }
    
    $result = $api->toggleAnnouncementStatus($announcementId);
    
    if ($api->hasError()) {
        throw new Exception($api->getLastError());
    }
    
    Session::set('success', 'Announcement status updated successfully');
}
