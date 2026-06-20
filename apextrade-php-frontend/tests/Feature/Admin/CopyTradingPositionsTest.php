<?php

namespace Tests\Feature\Admin;

use PHPUnit\Framework\TestCase;

/**
 * Copy Trading Positions Monitoring Test
 * 
 * Tests for Task 6.1: Create copy trading positions monitoring page
 * Requirements: 10.1, 10.2, 10.3
 */
class CopyTradingPositionsTest extends TestCase
{
    /**
     * Test that copy-trading-positions.php page exists
     * 
     * Validates: Requirement 10.1 (Create page with header, sidebar, main content)
     */
    public function test_page_exists()
    {
        $pagePath = __DIR__ . '/../../public/admin/copy-trading-positions.php';
        $this->assertFileExists($pagePath, 'copy-trading-positions.php page should exist');
    }
    
    /**
     * Test that page includes required authentication check
     * 
     * Validates: Security requirement (auth check on protected pages)
     */
    public function test_page_includes_auth_check()
    {
        $pagePath = __DIR__ . '/../../public/admin/copy-trading-positions.php';
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('checkAuth()', $contents, 'Page should include authentication check');
        $this->assertStringContainsString('require_once', $contents, 'Page should include auth file');
    }
    
    /**
     * Test that page fetches copy trading positions from API
     * 
     * Validates: Requirement 10.1 (Fetch positions via API endpoint /admin/copy-trading/positions)
     */
    public function test_page_fetches_positions_from_api()
    {
        $pagePath = __DIR__ . '/../../public/admin/copy-trading-positions.php';
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('getCopyTradingPositions', $contents, 
            'Page should call getCopyTradingPositions API method');
        $this->assertStringContainsString('$positionsResponse', $contents);
        $this->assertStringContainsString("'data'", $contents, 'Page should extract data from response');
    }
    
    /**
     * Test that page displays table with required columns
     * 
     * Validates: Requirement 10.1 (Table columns: ID, Trader Name, Follower Name, Copy Amount, Status, Start Date)
     */
    public function test_page_displays_required_columns()
    {
        $pagePath = __DIR__ . '/../../public/admin/copy-trading-positions.php';
        $contents = file_get_contents($pagePath);
        
        // Check for table header columns
        $this->assertStringContainsString('<th>ID</th>', $contents);
        $this->assertStringContainsString('<th>Trader Name</th>', $contents);
        $this->assertStringContainsString('<th>Follower Name</th>', $contents);
        $this->assertStringContainsString('<th>Copy Amount</th>', $contents);
        $this->assertStringContainsString('<th>Status</th>', $contents);
        $this->assertStringContainsString('<th>Start Date</th>', $contents);
    }
    
    /**
     * Test that page includes trader filter
     * 
     * Validates: Requirement 10.2 (Filter by trader - autocomplete search)
     */
    public function test_page_includes_trader_filter()
    {
        $pagePath = __DIR__ . '/../../public/admin/copy-trading-positions.php';
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('traderIdInput', $contents, 'Page should have trader search input');
        $this->assertStringContainsString('trader', $contents, 'Page should reference trader in filters');
        $this->assertStringContainsString('name="trader_id"', $contents, 'Page should have trader_id parameter');
    }
    
    /**
     * Test that page includes follower filter
     * 
     * Validates: Requirement 10.2 (Filter by follower - autocomplete search)
     */
    public function test_page_includes_follower_filter()
    {
        $pagePath = __DIR__ . '/../../public/admin/copy-trading-positions.php';
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('followerIdInput', $contents, 'Page should have follower search input');
        $this->assertStringContainsString('follower', $contents, 'Page should reference follower in filters');
        $this->assertStringContainsString('name="follower_id"', $contents, 'Page should have follower_id parameter');
    }
    
    /**
     * Test that page includes status filter
     * 
     * Validates: Requirement 10.3 (Status filter: active/paused/closed)
     */
    public function test_page_includes_status_filter()
    {
        $pagePath = __DIR__ . '/../../public/admin/copy-trading-positions.php';
        $contents = file_get_contents($pagePath);
        
        // Check for status filter dropdown
        $this->assertStringContainsString('statusSelect', $contents);
        $this->assertStringContainsString('name="status"', $contents);
        
        // Check for status options
        $this->assertStringContainsString('active', $contents);
        $this->assertStringContainsString('paused', $contents);
        $this->assertStringContainsString('closed', $contents);
    }
    
    /**
     * Test that page displays active filters as badges
     * 
     * Validates: Requirement 3.14 (from users.php pattern - display active filters as removable badges)
     */
    public function test_page_displays_active_filters()
    {
        $pagePath = __DIR__ . '/../../public/admin/copy-trading-positions.php';
        $contents = file_get_contents($pagePath);
        
        // Check for active filters display
        $this->assertStringContainsString('badge', $contents, 'Page should display filters as badges');
        $this->assertStringContainsString('Trader:', $contents, 'Should show trader filter badge');
        $this->assertStringContainsString('Follower:', $contents, 'Should show follower filter badge');
        $this->assertStringContainsString('Status:', $contents, 'Should show status filter badge');
    }
    
    /**
     * Test that page includes action buttons
     * 
     * Validates: Future requirement 10.4 (View Details and Force Close buttons)
     */
    public function test_page_includes_action_buttons()
    {
        $pagePath = __DIR__ . '/../../public/admin/copy-trading-positions.php';
        $contents = file_get_contents($pagePath);
        
        // Check for View button
        $this->assertStringContainsString('copy-trading-position-detail.php', $contents, 
            'Page should link to detail page');
        $this->assertStringContainsString('View', $contents);
        
        // Check for Force Close button (future task 6.2)
        $this->assertStringContainsString('Force Close', $contents);
        $this->assertStringContainsString('forceCloseModal', $contents);
    }
    
    /**
     * Test that API client has getCopyTradingPositions method
     * 
     * Validates: Requirement 10.1 (API integration)
     */
    public function test_api_client_has_get_positions_method()
    {
        $this->assertTrue(class_exists('App\Services\AdminApiClient'));
        
        $reflection = new \ReflectionClass('App\Services\AdminApiClient');
        
        $this->assertTrue(
            $reflection->hasMethod('getCopyTradingPositions'),
            'AdminApiClient should have getCopyTradingPositions method'
        );
    }
    
    /**
     * Test that API client has forceClosePosition method
     * 
     * Validates: Requirement 10.4 (Force close action - task 6.2 support)
     */
    public function test_api_client_has_force_close_method()
    {
        $this->assertTrue(class_exists('App\Services\AdminApiClient'));
        
        $reflection = new \ReflectionClass('App\Services\AdminApiClient');
        
        $this->assertTrue(
            $reflection->hasMethod('forceClosePosition'),
            'AdminApiClient should have forceClosePosition method'
        );
    }
    
    /**
     * Test that API client has pauseTrader method
     * 
     * Validates: Requirement 10.5 (Pause trader - task 6.3 support)
     */
    public function test_api_client_has_pause_trader_method()
    {
        $this->assertTrue(class_exists('App\Services\AdminApiClient'));
        
        $reflection = new \ReflectionClass('App\Services\AdminApiClient');
        
        $this->assertTrue(
            $reflection->hasMethod('pauseTrader'),
            'AdminApiClient should have pauseTrader method'
        );
    }
    
    /**
     * Test that API client has resumeTrader method
     * 
     * Validates: Requirement 10.6 (Resume trader - task 6.3 support)
     */
    public function test_api_client_has_resume_trader_method()
    {
        $this->assertTrue(class_exists('App\Services\AdminApiClient'));
        
        $reflection = new \ReflectionClass('App\Services\AdminApiClient');
        
        $this->assertTrue(
            $reflection->hasMethod('resumeTrader'),
            'AdminApiClient should have resumeTrader method'
        );
    }
    
    /**
     * Test force close action handler exists
     * 
     * Validates: Requirement 10.4 (Force close action)
     */
    public function test_force_close_action_handler_exists()
    {
        $handlerPath = __DIR__ . '/../../public/admin/api/copy-trading-actions.php';
        $this->assertFileExists($handlerPath, 'copy-trading-actions.php handler should exist');
    }
    
    /**
     * Test force close modal has reason field
     * 
     * Validates: Requirement 10.4 (Mandatory reason textarea)
     */
    public function test_force_close_modal_has_reason_field()
    {
        $pagePath = __DIR__ . '/../../public/admin/copy-trading-positions.php';
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('forceCloseReason', $contents);
        $this->assertStringContainsString('name="reason"', $contents);
        $this->assertStringContainsString('mandatory', $contents);
        $this->assertStringContainsString('required', $contents);
    }
    
    /**
     * Test page has pagination support
     * 
     * Validates: Requirement 3.1 (paginated list with 20 items per page)
     */
    public function test_page_has_pagination()
    {
        $pagePath = __DIR__ . '/../../public/admin/copy-trading-positions.php';
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('pagination', $contents);
        $this->assertStringContainsString('First', $contents);
        $this->assertStringContainsString('Previous', $contents);
        $this->assertStringContainsString('Next', $contents);
        $this->assertStringContainsString('Last', $contents);
    }
    
    /**
     * Test page displays empty state message
     * 
     * Validates: Good UX (show message when no records found)
     */
    public function test_page_displays_empty_state()
    {
        $pagePath = __DIR__ . '/../../public/admin/copy-trading-positions.php';
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('No copy trading positions found', $contents);
        $this->assertStringContainsString('alert-info', $contents);
    }
    
    /**
     * Test page displays sidebar badges for pending items
     * 
     * Validates: Requirement 19.3 (Display badge counters for pending items)
     */
    public function test_page_displays_pending_counts()
    {
        $pagePath = __DIR__ . '/../../public/admin/copy-trading-positions.php';
        $contents = file_get_contents($pagePath);
        
        // Should fetch pending counts for sidebar badges
        $this->assertStringContainsString('pendingDeposits', $contents);
        $this->assertStringContainsString('pendingKyc', $contents);
        $this->assertStringContainsString('pendingWithdrawals', $contents);
    }
    
    /**
     * Test page sets currentPage variable for sidebar highlighting
     * 
     * Validates: Requirement 19.3 (Active link highlighting)
     */
    public function test_page_sets_current_page_variable()
    {
        $pagePath = __DIR__ . '/../../public/admin/copy-trading-positions.php';
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('$currentPage = \'copy-trading-positions\'', $contents, 
            'Page should set currentPage for sidebar active state');
    }
    
    /**
     * Test page displays trader status badges
     * 
     * Validates: Good UX (visual status indicators)
     */
    public function test_page_displays_status_badges()
    {
        $pagePath = __DIR__ . '/../../public/admin/copy-trading-positions.php';
        $contents = file_get_contents($pagePath);
        
        $this->assertStringContainsString('badge', $contents, 'Page should use badges for status');
        $this->assertStringContainsString('bg-success', $contents, 'Active status should be green');
        $this->assertStringContainsString('bg-warning', $contents, 'Paused status should be yellow');
        $this->assertStringContainsString('bg-secondary', $contents, 'Closed status should be gray');
    }
    
    /**
     * Test that handler verifies CSRF token
     * 
     * Validates: Security requirement 21.5 (CSRF protection)
     */
    public function test_force_close_handler_verifies_csrf()
    {
        $handlerPath = __DIR__ . '/../../public/admin/api/copy-trading-actions.php';
        $contents = file_get_contents($handlerPath);
        
        $this->assertStringContainsString('csrf', strtolower($contents), 
            'Handler should reference CSRF token verification');
    }
}
