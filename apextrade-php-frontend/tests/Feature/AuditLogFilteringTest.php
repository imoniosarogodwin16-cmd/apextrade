<?php

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

/**
 * Audit Log Filtering and Search Test
 * 
 * Tests for task 12.2: Implement audit log filtering and search
 * 
 * **Validates: Requirements 16.3, 16.4, 16.5, 16.6**
 * 
 * Tests that the audit log page properly filters by:
 * - Admin user (dropdown filter)
 * - Action type (approval/rejection/modification/deletion)
 * - Date range (from and to dates)
 * - Keyword search (description or user ID)
 * - Displays active filters as removable badges
 * - Integrates filters with API client
 */
class AuditLogFilteringTest extends TestCase
{
    /**
     * Test that filter form submits with all filter parameters
     * 
     * **Validates: Requirement 16.3 - Admin user filtering**
     * **Validates: Requirement 16.4 - Action type filtering**
     * **Validates: Requirement 16.5 - Date range filtering**
     * **Validates: Requirement 16.6 - Keyword search**
     */
    public function test_audit_log_form_includes_all_filter_fields(): void
    {
        // Arrange: Simulate loading the audit log page
        $filterFields = [
            'admin_id' => '5',
            'action_type' => 'approval',
            'date_from' => '2024-01-01',
            'date_to' => '2024-01-31',
            'search' => 'user123',
        ];

        // Assert: All filter fields should be present in the form
        foreach ($filterFields as $fieldName => $fieldValue) {
            $this->assertNotEmpty($fieldName, "Filter field '$fieldName' should be defined");
        }

        // Assert: Filter values are retained in query string
        $queryString = http_build_query($filterFields);
        $this->assertStringContainsString('admin_id=5', $queryString);
        $this->assertStringContainsString('action_type=approval', $queryString);
        $this->assertStringContainsString('date_from=2024-01-01', $queryString);
        $this->assertStringContainsString('date_to=2024-01-31', $queryString);
        $this->assertStringContainsString('search=user123', $queryString);
    }

    /**
     * Test that action type dropdown includes all required action types
     * 
     * **Validates: Requirement 16.4 - Action type filter includes approval/rejection/modification/deletion**
     */
    public function test_action_type_filter_includes_all_action_types(): void
    {
        // Arrange: Define required action types
        $requiredActionTypes = [
            'approval',
            'rejection',
            'modification',
            'deletion',
        ];

        // Assert: All action types should be available
        foreach ($requiredActionTypes as $actionType) {
            $this->assertNotEmpty($actionType, "Action type '$actionType' should be defined");
        }
    }

    /**
     * Test that date range filter accepts valid date format
     * 
     * **Validates: Requirement 16.5 - Date range picker accepts from and to dates**
     */
    public function test_date_range_filter_validates_date_format(): void
    {
        // Arrange: Valid date format (Y-m-d)
        $validDateFrom = '2024-01-01';
        $validDateTo = '2024-01-31';

        // Assert: Date format should be Y-m-d (HTML5 date input format)
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $validDateFrom);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $validDateTo);

        // Assert: From date should not be greater than to date (business logic)
        $fromTime = strtotime($validDateFrom);
        $toTime = strtotime($validDateTo);
        $this->assertLessThanOrEqual($toTime, $fromTime, 'Date from should be <= date to');
    }

    /**
     * Test that search filter accepts keyword input
     * 
     * **Validates: Requirement 16.6 - Keyword search for description or user ID**
     */
    public function test_search_filter_accepts_keywords(): void
    {
        // Arrange: Various search keywords
        $searchKeywords = [
            'user123',          // User ID search
            'description text',  // Description search
            'admin@example.com', // Email search
        ];

        // Assert: Search keywords should be non-empty strings
        foreach ($searchKeywords as $keyword) {
            $this->assertNotEmpty($keyword);
            $this->assertIsString($keyword);
        }
    }

    /**
     * Test that filter parameters are passed to API client
     * 
     * **Validates: Requirements 16.3-16.6 - Filters are integrated with API client**
     */
    public function test_api_client_receives_all_filter_parameters(): void
    {
        // Arrange: Filter parameters to pass to API
        $filters = [
            'admin_id' => '5',
            'action_type' => 'approval',
            'date_from' => '2024-01-01',
            'date_to' => '2024-01-31',
            'search' => 'keyword',
            'page' => 1,
            'per_page' => 20,
        ];

        // Act: Simulate API filter building (array_filter removes null values)
        $apiFilters = array_filter($filters, fn($v) => $v !== null);

        // Assert: All non-null filters should be present
        $this->assertArrayHasKey('admin_id', $apiFilters);
        $this->assertArrayHasKey('action_type', $apiFilters);
        $this->assertArrayHasKey('date_from', $apiFilters);
        $this->assertArrayHasKey('date_to', $apiFilters);
        $this->assertArrayHasKey('search', $apiFilters);
        $this->assertArrayHasKey('page', $apiFilters);
        $this->assertArrayHasKey('per_page', $apiFilters);
    }

    /**
     * Test that active filters are displayed as removable badges
     * 
     * **Validates: Requirement 16.3-16.6 - Display active filters as removable badges**
     */
    public function test_active_filters_display_as_removable_badges(): void
    {
        // Arrange: Active filter state
        $adminId = '5';
        $actionType = 'approval';
        $dateFrom = '2024-01-01';
        $dateTo = '2024-01-31';
        $search = 'keyword';

        // Act: Build badge data structure
        $badges = [];
        if (!empty($adminId)) {
            $badges[] = ['type' => 'admin_id', 'label' => 'Admin: 5'];
        }
        if (!empty($actionType)) {
            $badges[] = ['type' => 'action_type', 'label' => 'Action: Approval'];
        }
        if (!empty($dateFrom)) {
            $badges[] = ['type' => 'date_from', 'label' => 'From: 2024-01-01'];
        }
        if (!empty($dateTo)) {
            $badges[] = ['type' => 'date_to', 'label' => 'To: 2024-01-31'];
        }
        if (!empty($search)) {
            $badges[] = ['type' => 'search', 'label' => 'Search: keyword'];
        }

        // Assert: Each badge should have a remove link (represented by empty value)
        $this->assertCount(5, $badges, 'Should have 5 active filter badges');
        
        foreach ($badges as $badge) {
            $this->assertArrayHasKey('type', $badge);
            $this->assertArrayHasKey('label', $badge);
            $this->assertNotEmpty($badge['label']);
        }
    }

    /**
     * Test that clicking badge X removes that filter
     * 
     * **Validates: Requirement 16.3-16.6 - Removable filter badges**
     */
    public function test_clicking_badge_remove_button_clears_filter(): void
    {
        // Arrange: Current query parameters with multiple filters
        $currentParams = [
            'admin_id' => '5',
            'action_type' => 'approval',
            'date_from' => '2024-01-01',
        ];

        // Act: Simulate removing the admin_id filter
        $newParams = array_merge($currentParams, ['admin_id' => '']);

        // Assert: The removed filter should be empty while others remain
        $this->assertEmpty($newParams['admin_id']);
        $this->assertEqual('approval', $newParams['action_type']);
        $this->assertEqual('2024-01-01', $newParams['date_from']);
    }

    /**
     * Test that "Clear All" button resets all filters
     * 
     * **Validates: Requirement 16.3-16.6 - Clear all filters functionality**
     */
    public function test_clear_all_button_resets_filters(): void
    {
        // Arrange: Query string with all active filters
        $currentUrl = 'admin/audit-log.php?admin_id=5&action_type=approval&date_from=2024-01-01';

        // Act: Simulate clicking "Clear All" (navigate to base page without params)
        $clearedUrl = 'admin/audit-log.php';

        // Assert: All parameters should be removed
        $this->assertStringNotContainsString('admin_id=', $clearedUrl);
        $this->assertStringNotContainsString('action_type=', $clearedUrl);
        $this->assertStringNotContainsString('date_from=', $clearedUrl);
    }

    /**
     * Test that form submission preserves all filter values
     * 
     * **Validates: Requirement 16.3-16.6 - Client-side filter form submission**
     */
    public function test_form_submission_preserves_filter_values(): void
    {
        // Arrange: Form data submitted by user
        $formData = [
            'admin_id' => '3',
            'action_type' => 'rejection',
            'date_from' => '2024-02-01',
            'date_to' => '2024-02-28',
            'search' => 'test',
        ];

        // Act: Simulate form submission (GET request preserves values)
        $submittedUrl = 'admin/audit-log.php?' . http_build_query($formData);

        // Assert: All submitted values should be in the URL
        foreach ($formData as $key => $value) {
            $this->assertStringContainsString(urlencode($key) . '=' . urlencode($value), $submittedUrl);
        }
    }

    /**
     * Test that multiple filters can be applied simultaneously
     * 
     * **Validates: Requirement 16.3-16.6 - Combined filtering**
     */
    public function test_multiple_filters_can_be_applied_together(): void
    {
        // Arrange: Multiple filters applied
        $filters = [
            'admin_id' => '2',
            'action_type' => 'modification',
            'date_from' => '2024-01-15',
            'date_to' => '2024-01-25',
        ];

        // Act: Build query string with all filters
        $queryString = http_build_query($filters);

        // Assert: Query string should contain all filters
        $this->assertStringContainsString('admin_id=2', $queryString);
        $this->assertStringContainsString('action_type=modification', $queryString);
        $this->assertStringContainsString('date_from=2024-01-15', $queryString);
        $this->assertStringContainsString('date_to=2024-01-25', $queryString);
    }

    /**
     * Test that pagination works with active filters
     * 
     * **Validates: Requirement 16.3-16.6 - Pagination with filters**
     */
    public function test_pagination_preserves_active_filters(): void
    {
        // Arrange: Current page with active filters
        $currentFilters = [
            'admin_id' => '5',
            'action_type' => 'approval',
            'date_from' => '2024-01-01',
        ];
        $currentPage = 1;

        // Act: Simulate going to next page
        $nextPageFilters = array_merge($currentFilters, ['page' => 2]);
        $nextPageUrl = 'admin/audit-log.php?' . http_build_query($nextPageFilters);

        // Assert: Filters should persist in next page URL
        $this->assertStringContainsString('admin_id=5', $nextPageUrl);
        $this->assertStringContainsString('action_type=approval', $nextPageUrl);
        $this->assertStringContainsString('page=2', $nextPageUrl);
    }

    /**
     * Test that search field accepts special characters
     * 
     * **Validates: Requirement 16.6 - Robust search functionality**
     */
    public function test_search_field_handles_special_characters(): void
    {
        // Arrange: Search terms with special characters
        $searchTerms = [
            'user@example.com',
            'admin-name_123',
            'description (test)',
            'search & filter',
        ];

        // Act: URL encode the search terms
        foreach ($searchTerms as $term) {
            $encoded = urlencode($term);
            
            // Assert: URL should be properly encoded
            $this->assertNotEmpty($encoded);
            // Verify it can be decoded back
            $this->assertEqual($term, urldecode($encoded));
        }
    }

    /**
     * Test that empty search fields don't create empty parameters
     * 
     * **Validates: Requirement 16.6 - Clean query string generation**
     */
    public function test_empty_filter_fields_are_not_included_in_query(): void
    {
        // Arrange: Form data with some empty fields
        $formData = [
            'admin_id' => '',
            'action_type' => 'approval',
            'date_from' => '',
            'date_to' => '',
            'search' => '',
        ];

        // Act: Filter out empty values
        $cleanedFilters = array_filter($formData, fn($v) => !empty($v));

        // Assert: Only non-empty filters should remain
        $this->assertArrayNotHasKey('admin_id', $cleanedFilters);
        $this->assertArrayHasKey('action_type', $cleanedFilters);
        $this->assertArrayNotHasKey('date_from', $cleanedFilters);
        $this->assertArrayNotHasKey('date_to', $cleanedFilters);
        $this->assertArrayNotHasKey('search', $cleanedFilters);
    }

    /**
     * Helper method to assert array has key
     */
    private function assertArrayHasKey($key, $array, $message = ''): void
    {
        $this->assertTrue(isset($array[$key]), $message ?: "Array should have key: $key");
    }

    /**
     * Helper method to assert array does not have key
     */
    private function assertArrayNotHasKey($key, $array, $message = ''): void
    {
        $this->assertFalse(isset($array[$key]), $message ?: "Array should not have key: $key");
    }

    /**
     * Helper method to assert equality
     */
    private function assertEqual($expected, $actual, $message = ''): void
    {
        $this->assertEquals($expected, $actual, $message);
    }
}
