<?php

use PHPUnit\Framework\TestCase;
use App\Services\TraderService;
use App\Services\AvatarService;
use App\Core\ApiClient;
use App\Core\CacheManager;

/**
 * TraderService Tests
 * 
 * Tests the TraderService data orchestration functionality
 * including API integration, caching, data merging, and mapping.
 */
class TraderServiceTest extends TestCase
{
    private TraderService $service;
    private ApiClient $apiClient;
    private CacheManager $cache;
    private AvatarService $avatarService;
    private string $testCacheDir;

    protected function setUp(): void
    {
        // Create temporary cache directory for tests
        $this->testCacheDir = sys_get_temp_dir() . '/apextrade_test_cache_' . uniqid();
        @mkdir($this->testCacheDir, 0755, true);

        // Create mock dependencies
        $this->apiClient = $this->createMock(ApiClient::class);
        $this->cache = new CacheManager($this->testCacheDir);
        $this->avatarService = new AvatarService($this->testCacheDir);

        // Create service instance
        $this->service = new TraderService(
            $this->apiClient,
            $this->cache,
            $this->avatarService
        );
    }

    protected function tearDown(): void
    {
        // Clean up test cache directory
        if (is_dir($this->testCacheDir)) {
            $this->deleteDirectory($this->testCacheDir);
        }
    }

    /**
     * Test: fetchTraders returns cached data on cache hit
     */
    public function testFetchTradersReturnsCachedDataOnCacheHit(): void
    {
        // Prepare cached data
        $cachedData = [
            'data' => [
                [
                    'id' => 1,
                    'username' => 'test_trader',
                    'display_name' => 'Test Trader',
                    'roi_30d' => 20.5
                ]
            ],
            'meta' => ['pagination' => ['current_page' => 1]],
            'using_fallback' => false
        ];

        // Set cache
        $cacheKey = 'traders_' . md5(json_encode([]));
        $this->cache->set($cacheKey, $cachedData, 300);

        // API should not be called when cache hits
        $this->apiClient->expects($this->never())->method('get');

        // Fetch traders
        $result = $this->service->fetchTraders([]);

        // Verify cached data is returned
        $this->assertArrayHasKey('data', $result);
        $this->assertArrayHasKey('meta', $result);
        $this->assertCount(1, $result['data']);
        $this->assertEquals('test_trader', $result['data'][0]['username']);
        $this->assertTrue($result['meta']['from_cache']);
    }

    /**
     * Test: fetchTraders calls API on cache miss and caches result
     */
    public function testFetchTradersCallsApiOnCacheMissAndCachesResult(): void
    {
        // Mock API response with Bybit traders
        $apiResponse = [
            'success' => true,
            'status' => 200,
            'data' => [
                'bybit_traders' => [
                    [
                        'traderUid' => 'bybit123',
                        'traderName' => 'crypto_pro',
                        'roi' => [
                            'roi7d' => 5.0,
                            'roi30d' => 20.0,
                            'roi90d' => 60.0,
                            'roi1y' => 150.0
                        ],
                        'pnl' => ['winRate' => 75.0],
                        'aum' => 1000000,
                        'followers' => 500,
                        'totalTrades' => 100,
                        'maxDrawDown' => -10.0
                    ]
                ],
                'meta' => ['pagination' => ['current_page' => 1]]
            ]
        ];

        $this->apiClient->expects($this->once())
            ->method('get')
            ->with('/api/v1/traders', [])
            ->willReturn($apiResponse);

        // Fetch traders
        $result = $this->service->fetchTraders([]);

        // Verify result structure
        $this->assertArrayHasKey('data', $result);
        $this->assertArrayHasKey('meta', $result);
        $this->assertFalse($result['using_fallback']);

        // Verify Bybit trader was mapped correctly
        $traders = $result['data'];
        $bybitTrader = null;
        foreach ($traders as $trader) {
            if ($trader['source'] === 'bybit') {
                $bybitTrader = $trader;
                break;
            }
        }

        $this->assertNotNull($bybitTrader, 'Bybit trader should be present in merged results');
        $this->assertEquals('bybit123', $bybitTrader['id']);
        $this->assertEquals('crypto_pro', $bybitTrader['username']);
        $this->assertEquals(20.0, $bybitTrader['roi_30d']);
        $this->assertEquals(75.0, $bybitTrader['win_rate']);
        $this->assertArrayHasKey('avatar', $bybitTrader, 'Avatar should be assigned');
    }

    /**
     * Test: fetchTraders returns sample data on API failure
     */
    public function testFetchTradersReturnsSampleDataOnApiFailure(): void
    {
        // Mock API failure
        $apiResponse = [
            'success' => false,
            'status' => 500,
            'error' => 'API unavailable'
        ];

        $this->apiClient->expects($this->once())
            ->method('get')
            ->willReturn($apiResponse);

        // Fetch traders
        $result = $this->service->fetchTraders([]);

        // Verify fallback data is returned
        $this->assertArrayHasKey('data', $result);
        $this->assertTrue($result['using_fallback']);
        $this->assertNotEmpty($result['data'], 'Should return sample traders on API failure');

        // Verify all traders have avatars
        foreach ($result['data'] as $trader) {
            $this->assertArrayHasKey('avatar', $trader);
            $this->assertNotEmpty($trader['avatar']);
        }
    }

    /**
     * Test: getTrader returns single trader with avatar
     */
    public function testGetTraderReturnsSingleTraderWithAvatar(): void
    {
        // Mock API response
        $apiResponse = [
            'success' => true,
            'status' => 200,
            'data' => [
                'id' => 123,
                'username' => 'test_trader',
                'display_name' => 'Test Trader',
                'roi_30d' => 25.5
            ]
        ];

        $this->apiClient->expects($this->once())
            ->method('get')
            ->with('/api/v1/traders/123')
            ->willReturn($apiResponse);

        // Get trader
        $trader = $this->service->getTrader(123);

        // Verify trader data
        $this->assertIsArray($trader);
        $this->assertEquals(123, $trader['id']);
        $this->assertEquals('test_trader', $trader['username']);
        $this->assertArrayHasKey('avatar', $trader);
        $this->assertNotEmpty($trader['avatar']);
    }

    /**
     * Test: getTrader returns null for non-existent trader
     */
    public function testGetTraderReturnsNullForNonExistentTrader(): void
    {
        // Mock API failure
        $apiResponse = [
            'success' => false,
            'status' => 404,
            'error' => 'Trader not found'
        ];

        $this->apiClient->expects($this->once())
            ->method('get')
            ->willReturn($apiResponse);

        // Get trader
        $trader = $this->service->getTrader(99999);

        // Verify null is returned
        $this->assertNull($trader);
    }

    /**
     * Test: mapBybitToLocal correctly maps all fields
     */
    public function testMapBybitToLocalMapsAllFields(): void
    {
        // Use reflection to access private method
        $reflection = new ReflectionClass(TraderService::class);
        $method = $reflection->getMethod('mapBybitToLocal');
        $method->setAccessible(true);

        // Bybit trader data
        $bybitTrader = [
            'traderUid' => 'bybit789',
            'traderName' => 'crypto_wizard',
            'roi' => [
                'roi7d' => 8.5,
                'roi30d' => 32.0,
                'roi90d' => 85.0,
                'roi1y' => 180.0
            ],
            'pnl' => [
                'totalPnl' => 250000,
                'winRate' => 78.5
            ],
            'aum' => 5000000,
            'followers' => 1200,
            'totalTrades' => 450,
            'maxDrawDown' => -15.5
        ];

        // Map to local format
        $mapped = $method->invoke($this->service, $bybitTrader);

        // Verify all fields are mapped correctly
        $this->assertEquals('bybit789', $mapped['id']);
        $this->assertEquals('crypto_wizard', $mapped['username']);
        $this->assertEquals(8.5, $mapped['roi_7d']);
        $this->assertEquals(32.0, $mapped['roi_30d']);
        $this->assertEquals(85.0, $mapped['roi_90d']);
        $this->assertEquals(180.0, $mapped['roi_1y']);
        $this->assertEquals(78.5, $mapped['win_rate']);
        $this->assertEquals(450, $mapped['total_trades']);
        $this->assertEquals(5000000, $mapped['aum']);
        $this->assertEquals(1200, $mapped['copiers_count']);
        $this->assertEquals(-15.5, $mapped['max_drawdown']);
        $this->assertEquals('bybit', $mapped['source']);
        $this->assertEquals('bybit789', $mapped['bybit_id']);
        $this->assertArrayHasKey('returns', $mapped);
        $this->assertCount(6, $mapped['returns'], 'Should have 6 months of returns');
    }

    /**
     * Test: mergeBybitWithSamples merges correctly
     */
    public function testMergeBybitWithSamplesMergesCorrectly(): void
    {
        // Use reflection to access private method
        $reflection = new ReflectionClass(TraderService::class);
        $method = $reflection->getMethod('mergeBybitWithSamples');
        $method->setAccessible(true);

        $bybitTraders = [
            ['id' => 1, 'username' => 'bybit_trader_1', 'source' => 'bybit'],
            ['id' => 2, 'username' => 'bybit_trader_2', 'source' => 'bybit']
        ];

        $sampleTraders = [
            ['id' => 1, 'username' => 'sample_trader_1', 'source' => 'sample'], // Duplicate ID - should be skipped
            ['id' => 3, 'username' => 'sample_trader_3', 'source' => 'sample'], // Unique - should be added
            ['id' => 4, 'username' => 'sample_trader_4', 'source' => 'sample']  // Unique - should be added
        ];

        // Merge traders
        $merged = $method->invoke($this->service, $bybitTraders, $sampleTraders);

        // Verify merge results
        $this->assertCount(4, $merged, 'Should have 2 Bybit + 2 sample (1 duplicate removed)');

        // Verify Bybit traders come first
        $this->assertEquals('bybit', $merged[0]['source']);
        $this->assertEquals('bybit', $merged[1]['source']);

        // Verify sample traders without conflicts are added
        $ids = array_column($merged, 'id');
        $this->assertContains(1, $ids);
        $this->assertContains(2, $ids);
        $this->assertContains(3, $ids);
        $this->assertContains(4, $ids);

        // Verify trader with ID 1 is from Bybit (takes precedence)
        $trader1 = array_filter($merged, fn($t) => $t['id'] === 1)[0];
        $this->assertEquals('bybit_trader_1', $trader1['username']);
    }

    /**
     * Helper: Delete directory recursively
     */
    private function deleteDirectory(string $dir): bool
    {
        if (!is_dir($dir)) {
            return false;
        }

        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . DIRECTORY_SEPARATOR . $file;
            is_dir($path) ? $this->deleteDirectory($path) : @unlink($path);
        }

        return @rmdir($dir);
    }
}
