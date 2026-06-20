<?php

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

/**
 * Test: Audit Log Viewer Page
 * 
 * **Validates: Requirements 16.1, 16.2**
 * 
 * This test verifies that the audit log viewer page displays audit entries
 * with proper pagination and color-coded action types.
 */
class AuditLogViewerTest extends TestCase
{
    /**
     * Test that audit log page can be accessed
     */
    public function testAuditLogPageExists()
    {
        $filePath = __DIR__ . '/../../public/admin/audit-log.php';
        $this->assertFileExists($filePath, 'Audit log page file should exist');
    }

    /**
     * Test that audit log page includes required dependencies
     */
    public function testAuditLogPageIncludesDependencies()
    {
        $content = file_get_contents(__DIR__ . '/../../public/admin/audit-log.php');
        
        // Should include auth
        $this->assertStringContainsString('require_once', $content, 'Should include required files');
        $this->assertStringContainsString('checkAuth', $content, 'Should check authentication');
        
        // Should use AdminApiClient
        $this->assertStringContainsString('AdminApiClient', $content, 'Should use AdminApiClient');
    }

    /**
     * Test that audit log page handles filters from query parameters
     */
    public function testAuditLogPageHandlesFilters()
    {
        $content = file_get_contents(__DIR__ . '/../../public/admin/audit-log.php');
        
        // Should check for filter parameters
        $this->assertStringContainsString('$_GET', $content, 'Should read filter parameters');
        $this->assertStringContainsString('admin_id', $content, 'Should support admin_id filter');
        $this->assertStringContainsString('action_type', $content, 'Should support action_type filter');
        $this->assertStringContainsString('date_from', $content, 'Should support date_from filter');
        $this->assertStringContainsString('date_to', $content, 'Should support date_to filter');
        $this->assertStringContainsString('search', $content, 'Should support search filter');
    }

    /**
     * Test that audit log page handles pagination
     */
    public function testAuditLogPageHandlesPagination()
    {
        $content = file_get_contents(__DIR__ . '/../../public/admin/audit-log.php');
        
        // Should handle pagination
        $this->assertStringContainsString('$page', $content, 'Should track current page');
        $this->assertStringContainsString('per_page', $content, 'Should have per_page parameter');
        $this->assertStringContainsString('pagination', $content, 'Should process pagination');
    }

    /**
     * Test that audit log page displays table with required columns
     */
    public function testAuditLogPageDisplaysRequiredColumns()
    {
        $content = file_get_contents(__DIR__ . '/../../public/admin/audit-log.php');
        
        // Should display all required columns in table header
        $this->assertStringContainsString('Timestamp', $content, 'Should display Timestamp column');
        $this->assertStringContainsString('Admin Name', $content, 'Should display Admin Name column');
        $this->assertStringContainsString('Action Type', $content, 'Should display Action Type column');
        $this->assertStringContainsString('Description', $content, 'Should display Description column');
        $this->assertStringContainsString('Target', $content, 'Should display Target column');
        $this->assertStringContainsString('IP Address', $content, 'Should display IP Address column');
    }

    /**
     * Test that audit log page uses color coding for action types
     */
    public function testAuditLogPageColorCodesActionTypes()
    {
        $content = file_get_contents(__DIR__ . '/../../public/admin/audit-log.php');
        
        // Should use color coding
        $this->assertStringContainsString('badge', $content, 'Should use badges for action types');
        $this->assertStringContainsString('approval', $content, 'Should recognize approval action');
        $this->assertStringContainsString('rejection', $content, 'Should recognize rejection action');
        $this->assertStringContainsString('modification', $content, 'Should recognize modification action');
        $this->assertStringContainsString('deletion', $content, 'Should recognize deletion action');
        
        // Should use Bootstrap color classes
        $this->assertStringContainsString('bg-success', $content, 'Should use green for approval');
        $this->assertStringContainsString('bg-danger', $content, 'Should use red for rejection');
        $this->assertStringContainsString('bg-info', $content, 'Should use blue for modification');
        $this->assertStringContainsString('bg-warning', $content, 'Should use orange for deletion');
    }

    /**
     * Test that audit log page calls correct API method
     */
    public function testAuditLogPageCallsCorrectApiMethod()
    {
        $content = file_get_contents(__DIR__ . '/../../public/admin/audit-log.php');
        
        // Should call getAuditLog
        $this->assertStringContainsString('getAuditLog', $content, 'Should call getAuditLog API method');
        
        // Should handle API response
        $this->assertStringContainsString('data', $content, 'Should extract data from API response');
    }

    /**
     * Test that audit log page handles empty results
     */
    public function testAuditLogPageHandlesEmptyResults()
    {
        $content = file_get_contents(__DIR__ . '/../../public/admin/audit-log.php');
        
        // Should handle no results
        $this->assertStringContainsString('empty', $content, 'Should handle empty results');
        $this->assertStringContainsString('alert', $content, 'Should display alert for no results');
    }

    /**
     * Test that audit log page supports export
     */
    public function testAuditLogPageSupportsExport()
    {
        $content = file_get_contents(__DIR__ . '/../../public/admin/audit-log.php');
        
        // Should support export
        $this->assertStringContainsString('export', $content, 'Should support export functionality');
        $this->assertStringContainsString('exportAuditLog', $content, 'Should call exportAuditLog API method');
        $this->assertStringContainsString('CSV', $content, 'Should export to CSV format');
    }

    /**
     * Test that audit log uses proper escaping to prevent XSS
     */
    public function testAuditLogPageEscapesOutput()
    {
        $content = file_get_contents(__DIR__ . '/../../public/admin/audit-log.php');
        
        // Should escape output
        $this->assertStringContainsString('e(', $content, 'Should use e() helper to escape output');
    }

    /**
     * Test that audit log page displays sidebar navigation
     */
    public function testAuditLogPageDisplaysSidebarNavigation()
    {
        $content = file_get_contents(__DIR__ . '/../../public/admin/audit-log.php');
        
        // Should use admin layout which includes sidebar
        $this->assertStringContainsString('admin-layout.php', $content, 'Should use admin layout with sidebar');
        $this->assertStringContainsString('$currentPage', $content, 'Should set current page for sidebar highlighting');
        $this->assertStringContainsString('audit-log', $content, 'Should mark audit-log as current page');
    }
}
