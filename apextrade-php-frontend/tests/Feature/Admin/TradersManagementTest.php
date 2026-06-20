<?php

namespace Tests\Feature\Admin;

use PHPUnit\Framework\TestCase;

/**
 * Traders Management Feature Test
 * 
 * Tests for Task 6.3: Trader Pause and Resume Actions
 * - Verify traders management page exists and displays correctly
 * - Verify pause modal with reason field
 * - Verify resume confirmation dialog
 * - Verify API methods for pause/resume
 * - Verify page has all required columns and metrics
 */
class TradersManagementTest extends TestCase
{
    /**
     * Test that traders management page exists
     * 
     * Validates: Task 6.3 - Page creation
     */
    public function test_traders_management_page_exists()
    {
        $pagePath = __DIR__ . '/../../public/admin/traders-management.php';
        $this->assertFileExists($pagePath, 'traders-management.php page should exist');
    }
    
    /**
     * Test that traders management actions API exists
     * 
     * Validates: Task 6.3 - API handler creation
     */
    public function test_traders_management_api_handler_exists()
    {
        $apiPath = __DIR__ . '/../../public/admin/api/traders-management-actions.php';
        $this->assertFileExists($apiPath, 'traders-management-actions.php API handler should exist');
    }
    
    /**
     * Test that page includes auth check
     * 
     * Validates: Security requirement
     */
    public function test_page_includes_auth_check()
    {
        $pagePath = __DIR__ . '/../../public/admin/traders-management.php';
        
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('checkAuth()', $contents,
            'Page should include auth check to protect admin-only features');
        $this->assertStringContainsString('Session::start()', $contents,
            'Page should start session before checking auth');
    }
    
    /**
     * Test that page includes pause modal with reason field
     * 
     * Validates: Requirement - Pause Trader button with mandatory reason modal
     */
    public function test_page_includes_pause_modal_with_reason_field()
    {
        $pagePath = __DIR__ . '/../../public/admin/traders-management.php';
        
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('pauseTraderModal', $contents,
            'Page should have pause trader modal');
        $this->assertStringContainsString('pauseReasonTextarea', $contents,
            'Pause modal should have reason textarea field');
        $this->assertStringContainsString('required', $contents,
            'Pause reason field should be required');
    }
    
    /**
     * Test that page includes resume confirmation modal
     * 
     * Validates: Requirement - Resume Trader button with confirmation dialog
     */
    public function test_page_includes_resume_confirmation_modal()
    {
        $pagePath = __DIR__ . '/../../public/admin/traders-management.php';
        
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('resumeTraderConfirmModal', $contents,
            'Page should have resume trader confirmation modal');
        $this->assertStringContainsString('Are you sure', $contents,
            'Resume modal should include confirmation message');
    }
    
    /**
     * Test that page displays traders table with required columns
     * 
     * Validates: Requirement - Display columns: Trader Name, Total Followers, Total Volume, Profit/Loss, Status
     */
    public function test_page_displays_trader_table_with_required_columns()
    {
        $pagePath = __DIR__ . '/../../public/admin/traders-management.php';
        
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('Trader Name', $contents,
            'Table should include Trader Name column');
        $this->assertStringContainsString('Total Followers', $contents,
            'Table should include Total Followers column');
        $this->assertStringContainsString('Total Volume', $contents,
            'Table should include Total Volume column');
        $this->assertStringContainsString('Profit/Loss', $contents,
            'Table should include Profit/Loss column');
        $this->assertStringContainsString('Status', $contents,
            'Table should include Status column');
    }
    
    /**
     * Test that page has pause button for active traders
     * 
     * Validates: Requirement - "Pause Trader" button
     */
    public function test_page_has_pause_button_for_active_traders()
    {
        $pagePath = __DIR__ . '/../../public/admin/traders-management.php';
        
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('Pause', $contents,
            'Page should have Pause button for active traders');
        $this->assertStringContainsString('bi-pause-circle', $contents,
            'Pause button should have pause icon');
        $this->assertStringContainsString('data-bs-toggle="modal"', $contents,
            'Pause button should trigger modal');
    }
    
    /**
     * Test that page has resume button for paused traders
     * 
     * Validates: Requirement - "Resume Trader" button
     */
    public function test_page_has_resume_button_for_paused_traders()
    {
        $pagePath = __DIR__ . '/../../public/admin/traders-management.php';
        
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('Resume', $contents,
            'Page should have Resume button for paused traders');
        $this->assertStringContainsString('bi-play-circle', $contents,
            'Resume button should have play icon');
    }
    
    /**
     * Test that page displays info message about pausing
     * 
     * Validates: Requirement - Show info message that pausing prevents new followers
     */
    public function test_page_displays_pause_info_message()
    {
        $pagePath = __DIR__ . '/../../public/admin/traders-management.php';
        
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('prevents new followers', $contents,
            'Page should inform user that pausing prevents new followers');
        $this->assertStringContainsString('alert alert-info', $contents,
            'Info message should be in an alert box');
    }
    
    /**
     * Test that page includes search filter
     * 
     * Validates: Basic filtering capability
     */
    public function test_page_includes_search_filter()
    {
        $pagePath = __DIR__ . '/../../public/admin/traders-management.php';
        
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('Search Trader', $contents,
            'Page should have search filter');
        $this->assertStringContainsString('name="search"', $contents,
            'Search input should be present');
    }
    
    /**
     * Test that page includes status filter
     * 
     * Validates: Filtering by active/paused/inactive status
     */
    public function test_page_includes_status_filter()
    {
        $pagePath = __DIR__ . '/../../public/admin/traders-management.php';
        
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('Status', $contents,
            'Page should have status filter');
        $this->assertStringContainsString('active', $contents,
            'Filter should include active option');
        $this->assertStringContainsString('paused', $contents,
            'Filter should include paused option');
    }
    
    /**
     * Test that page includes sort options
     * 
     * Validates: Sorting by different metrics
     */
    public function test_page_includes_sort_options()
    {
        $pagePath = __DIR__ . '/../../public/admin/traders-management.php';
        
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('Sort By', $contents,
            'Page should have sort option');
        $this->assertStringContainsString('followers_count', $contents,
            'Sort should include followers count option');
        $this->assertStringContainsString('total_volume', $contents,
            'Sort should include volume option');
        $this->assertStringContainsString('profit_loss', $contents,
            'Sort should include profit/loss option');
    }
    
    /**
     * Test that page includes pagination
     * 
     * Validates: Large dataset handling
     */
    public function test_page_includes_pagination()
    {
        $pagePath = __DIR__ . '/../../public/admin/traders-management.php';
        
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('pagination', $contents,
            'Page should include pagination controls');
        $this->assertStringContainsString('per_page', $contents,
            'Page should use per_page parameter');
    }
    
    /**
     * Test that page displays empty state
     * 
     * Validates: User experience when no traders found
     */
    public function test_page_displays_empty_state()
    {
        $pagePath = __DIR__ . '/../../public/admin/traders-management.php';
        
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('No traders found', $contents,
            'Page should display message when no traders found');
        $this->assertStringContainsString('alert alert-info', $contents,
            'Empty state should be in an info alert');
    }
    
    /**
     * Test that page sets current page variable for sidebar active state
     * 
     * Validates: Navigation highlighting
     */
    public function test_page_sets_current_page_variable()
    {
        $pagePath = __DIR__ . '/../../public/admin/traders-management.php';
        
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('$currentPage = \'traders-management\'', $contents, 
            'Page should set currentPage for sidebar active state');
    }
    
    /**
     * Test that page displays status badges
     * 
     * Validates: Visual status indication
     */
    public function test_page_displays_status_badges()
    {
        $pagePath = __DIR__ . '/../../public/admin/traders-management.php';
        
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('badge', $contents,
            'Page should use badges for status');
        $this->assertStringContainsString('bg-success', $contents,
            'Active status should use success badge color');
        $this->assertStringContainsString('bg-warning', $contents,
            'Paused status should use warning badge color');
    }
    
    /**
     * Test that API handler supports pause action
     * 
     * Validates: API implementation for pause action
     */
    public function test_api_handler_supports_pause_action()
    {
        $apiPath = __DIR__ . '/../../public/admin/api/traders-management-actions.php';
        
        $contents = file_get_contents($apiPath);
        
        $this->assertStringContainsString("case 'pause':", $contents,
            'API handler should support pause action');
        $this->assertStringContainsString('$api->pauseTrader', $contents,
            'API handler should call pauseTrader method');
        $this->assertStringContainsString("'reason'", $contents,
            'Pause action should validate reason parameter');
    }
    
    /**
     * Test that API handler supports resume action
     * 
     * Validates: API implementation for resume action
     */
    public function test_api_handler_supports_resume_action()
    {
        $apiPath = __DIR__ . '/../../public/admin/api/traders-management-actions.php';
        
        $contents = file_get_contents($apiPath);
        
        $this->assertStringContainsString("case 'resume':", $contents,
            'API handler should support resume action');
        $this->assertStringContainsString('$api->resumeTrader', $contents,
            'API handler should call resumeTrader method');
    }
    
    /**
     * Test that API handler validates trader ID
     * 
     * Validates: Input validation for security
     */
    public function test_api_handler_validates_trader_id()
    {
        $apiPath = __DIR__ . '/../../public/admin/api/traders-management-actions.php';
        
        $contents = file_get_contents($apiPath);
        
        $this->assertStringContainsString('trader_id', $contents,
            'API handler should validate trader ID');
        $this->assertStringContainsString('if (!$traderId)', $contents,
            'API handler should check for empty trader ID');
    }
    
    /**
     * Test that API handler returns JSON responses
     * 
     * Validates: Proper API response format
     */
    public function test_api_handler_returns_json()
    {
        $apiPath = __DIR__ . '/../../public/admin/api/traders-management-actions.php';
        
        $contents = file_get_contents($apiPath);
        
        $this->assertStringContainsString("header('Content-Type: application/json')", $contents,
            'API handler should return JSON content type');
        $this->assertStringContainsString('json_encode', $contents,
            'API handler should return JSON-encoded responses');
    }
    
    /**
     * Test that API handler includes CSRF token validation
     * 
     * Validates: Security requirement
     */
    public function test_api_handler_uses_csrf_token()
    {
        $apiPath = __DIR__ . '/../../public/admin/api/traders-management-actions.php';
        
        $contents = file_get_contents($apiPath);
        
        $this->assertStringContainsString('csrf_token', $contents,
            'API handler should use CSRF token for security');
    }
    
    /**
     * Test that page includes filters form submission
     * 
     * Validates: Filter functionality
     */
    public function test_page_includes_filter_form()
    {
        $pagePath = __DIR__ . '/../../public/admin/traders-management.php';
        
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('method="GET"', $contents,
            'Filters should be submitted via GET');
        $this->assertStringContainsString('Apply Filters', $contents,
            'Page should have apply filters button');
        $this->assertStringContainsString('Clear Filters', $contents,
            'Page should have clear filters option');
    }
    
    /**
     * Test that page displays follower count badges
     * 
     * Validates: Follower metrics display
     */
    public function test_page_displays_follower_count_badge()
    {
        $pagePath = __DIR__ . '/../../public/admin/traders-management.php';
        
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('followers_count', $contents,
            'Page should display followers count');
        $this->assertStringContainsString('badge bg-primary', $contents,
            'Follower count should be in a primary badge');
    }
    
    /**
     * Test that page displays profit/loss with color coding
     * 
     * Validates: Profit/Loss visual indication
     */
    public function test_page_displays_profit_loss_with_color()
    {
        $pagePath = __DIR__ . '/../../public/admin/traders-management.php';
        
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('profit_loss', $contents,
            'Page should display profit/loss');
        $this->assertStringContainsString('text-success', $contents,
            'Positive profit should be green');
        $this->assertStringContainsString('text-danger', $contents,
            'Negative profit should be red');
    }
    
    /**
     * Test that page has JavaScript event handlers
     * 
     * Validates: Interactive functionality
     */
    public function test_page_has_javascript_event_handlers()
    {
        $pagePath = __DIR__ . '/../../public/admin/traders-management.php';
        
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('<script>', $contents,
            'Page should include JavaScript');
        $this->assertStringContainsString('DOMContentLoaded', $contents,
            'Page should use DOMContentLoaded event');
        $this->assertStringContainsString('addEventListener', $contents,
            'Page should attach event listeners');
    }
    
    /**
     * Test that pause form validation prevents empty reason
     * 
     * Validates: Client-side validation
     */
    public function test_pause_form_validates_reason()
    {
        $pagePath = __DIR__ . '/../../public/admin/traders-management.php';
        
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('pauseReasonTextarea', $contents,
            'Page should validate pause reason');
        $this->assertStringContainsString('Please enter a reason', $contents,
            'Page should show error message if reason is empty');
    }
    
    /**
     * Test that modals have proper Bootstrap structure
     * 
     * Validates: Frontend framework compliance
     */
    public function test_modals_use_bootstrap_structure()
    {
        $pagePath = __DIR__ . '/../../public/admin/traders-management.php';
        
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('modal fade', $contents,
            'Modals should use Bootstrap modal classes');
        $this->assertStringContainsString('modal-dialog', $contents,
            'Modals should have modal-dialog structure');
        $this->assertStringContainsString('modal-header', $contents,
            'Modals should have header section');
        $this->assertStringContainsString('modal-body', $contents,
            'Modals should have body section');
        $this->assertStringContainsString('modal-footer', $contents,
            'Modals should have footer section');
    }
    
    /**
     * Test that page links to the action API endpoint correctly
     * 
     * Validates: Form action configuration
     */
    public function test_forms_use_correct_api_endpoint()
    {
        $pagePath = __DIR__ . '/../../public/admin/traders-management.php';
        
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('traders-management-actions.php', $contents,
            'Forms should post to traders-management-actions.php');
    }
}
?>
