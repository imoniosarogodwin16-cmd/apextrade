# BybitService Documentation

## Overview

The `BybitService` class provides a robust interface for integrating with the Bybit Copy Trading API. It handles authentication, rate limiting, timeout management, and comprehensive error logging.

## Features

- **HMAC SHA256 Authentication**: Secure API request signing
- **Rate Limit Handling**: Automatic retry with exponential backoff (1s, 2s, 4s, 8s)
- **Timeout Management**: 5-second timeout for all API requests
- **Comprehensive Error Logging**: Detailed logs for monitoring and debugging
- **Retry Logic**: Automatic retry for transient failures (up to 3 attempts)
- **Graceful Degradation**: Returns error information instead of throwing exceptions

## Installation

The service is located at:
```
apextrade-plain-php-backend/app/Services/BybitService.php
```

## Configuration

Add the following to your `.env` file:

```env
BYBIT_API_KEY=your_api_key_here
BYBIT_API_SECRET=your_api_secret_here
BYBIT_API_URL=https://api.bybit.com
```

## Usage

### Basic Initialization

```php
use ApexTrade\Services\BybitService;

$apiKey = $_ENV['BYBIT_API_KEY'];
$apiSecret = $_ENV['BYBIT_API_SECRET'];

$bybitService = new BybitService($apiKey, $apiSecret);
```

### Get Leaderboard

Fetch the top traders from Bybit Copy Trading:

```php
$leaderboard = $bybitService->getLeaderboard([
    'limit' => 20,
    'offset' => 0,
    'sort' => 'roi',
    'timeframe' => '30d'
]);

if ($leaderboard['success']) {
    $traders = $leaderboard['data']['list'];
    foreach ($traders as $trader) {
        echo "Trader: " . $trader['traderName'] . "\n";
        echo "ROI (30d): " . $trader['roi']['roi30d'] . "%\n";
    }
} else {
    echo "Error: " . $leaderboard['error'];
}
```

### Get Trader Details

Fetch detailed information about a specific trader:

```php
$traderId = '123456';
$details = $bybitService->getTraderDetails($traderId);

if ($details['success']) {
    $trader = $details['data'];
    echo "Trader: " . $trader['traderName'] . "\n";
    echo "Total PnL: $" . $trader['pnl']['totalPnl'] . "\n";
    echo "Win Rate: " . $trader['pnl']['winRate'] . "%\n";
} else {
    echo "Error: " . $details['error'];
}
```

## API Methods

### `getLeaderboard(array $params = []): array`

Fetches the leaderboard of top traders.

**Parameters:**
- `limit` (int, default: 20): Number of traders to fetch
- `offset` (int, default: 0): Pagination offset
- `sort` (string, default: 'roi'): Sort criteria
- `timeframe` (string, default: '30d'): Time period for ROI calculation

**Returns:**
```php
[
    'success' => true,
    'data' => [
        'list' => [
            [
                'traderUid' => '123456',
                'traderName' => 'crypto_trader_01',
                'roi' => [
                    'roi7d' => 12.5,
                    'roi30d' => 24.8,
                    'roi90d' => 68.5,
                    'roi1y' => 156.2
                ],
                'pnl' => [
                    'totalPnl' => 125000.50,
                    'winRate' => 74.2
                ],
                'aum' => 4520000,
                'followers' => 2847,
                'totalTrades' => 1234,
                'maxDrawDown' => -14.2
            ],
            // ... more traders
        ]
    ]
]
```

### `getTraderDetails(string $traderId): array`

Fetches detailed information for a specific trader.

**Parameters:**
- `traderId` (string): The Bybit trader ID

**Returns:**
```php
[
    'success' => true,
    'data' => [
        'traderUid' => '123456',
        'traderName' => 'crypto_trader_01',
        'roi' => [...],
        'pnl' => [...],
        'aum' => 4520000,
        'followers' => 2847,
        // ... additional trader details
    ]
]
```

## Error Handling

The service returns a consistent error structure:

```php
[
    'success' => false,
    'error' => 'Error message describing what went wrong',
    'data' => [] // or null for trader details
]
```

### Common Error Scenarios

1. **Rate Limit Exceeded**: Automatically retries with exponential backoff
2. **Timeout**: Request exceeds 5 seconds, service returns cached/fallback data
3. **Invalid Credentials**: API returns authentication error
4. **Network Failure**: cURL error, service logs and returns error response
5. **Malformed Response**: Invalid JSON, service logs and returns error

## Rate Limiting

The service implements intelligent rate limiting:

- **Bybit Limit**: 120 requests per minute
- **Retry Strategy**: Exponential backoff
  - Attempt 1: Immediate
  - Attempt 2: Wait 1 second
  - Attempt 3: Wait 2 seconds
  - Attempt 4: Wait 4 seconds (max)
- **Max Retries**: 3 attempts

## Logging

All API interactions are logged to:
```
storage/logs/bybit.log
```

### Log Format

```
[2024-01-01 12:00:00] INFO: API request - {"endpoint":"/v5/copytrading/list-traders","attempt":1,"duration":"0.523s","http_code":200}
[2024-01-01 12:05:00] WARNING: Rate limit exceeded - {"attempt":3,"max_retries":3}
[2024-01-01 12:10:00] ERROR: Failed to fetch leaderboard - {"error":"Request timeout after 5s","params":{...}}
```

### Log Levels

- **INFO**: Successful API requests and backoff actions
- **WARNING**: Rate limits, retries, and recoverable errors
- **ERROR**: Failed requests and unrecoverable errors

## Testing

Run the test script to verify the service:

```bash
cd apextrade-plain-php-backend
php test-bybit-service.php
```

The test will:
1. Verify API credentials are configured
2. Test leaderboard fetching
3. Test trader details fetching
4. Create log entries in `storage/logs/bybit.log`

## Security

- **API Keys**: Never commit actual API keys to version control
- **HMAC Signing**: All requests are signed with SHA256
- **Timeout Protection**: Prevents hanging requests
- **Log Security**: Credentials are never logged, only endpoints and errors

## Integration Example

Example integration with a controller:

```php
namespace ApexTrade\Controllers;

use ApexTrade\Services\BybitService;
use ApexTrade\Core\Request;

class TradersApiController extends BaseController
{
    private BybitService $bybitService;
    
    public function __construct()
    {
        $this->bybitService = new BybitService(
            $_ENV['BYBIT_API_KEY'],
            $_ENV['BYBIT_API_SECRET']
        );
    }
    
    public function index(Request $request): void
    {
        // Fetch from Bybit
        $bybitData = $this->bybitService->getLeaderboard([
            'limit' => 20
        ]);
        
        if ($bybitData['success']) {
            // Merge with sample data, apply caching, etc.
            $traders = $this->processTraders($bybitData['data']);
            $this->json(['data' => $traders]);
        } else {
            // Use fallback data
            $this->json(['data' => $this->getSampleTraders()]);
        }
    }
}
```

## Troubleshooting

### Issue: "cURL error: ..."
- **Cause**: Network connectivity issue
- **Solution**: Check internet connection, verify API URL is accessible

### Issue: "Rate limit exceeded after all retries"
- **Cause**: Too many API requests
- **Solution**: Implement caching, reduce request frequency

### Issue: "Request timeout after 5s"
- **Cause**: Bybit API is slow or unresponsive
- **Solution**: Service automatically falls back, check Bybit API status

### Issue: "API error (HTTP 401): Invalid API key"
- **Cause**: Incorrect API credentials
- **Solution**: Verify BYBIT_API_KEY and BYBIT_API_SECRET in .env

## Best Practices

1. **Always check `success` flag** before using data
2. **Implement caching** to reduce API calls (recommended: 5 minutes)
3. **Have fallback data** ready for when API is unavailable
4. **Monitor logs** regularly for errors and rate limiting
5. **Use appropriate timeframes** based on your use case
6. **Handle errors gracefully** in the UI

## API Endpoints Used

The service uses the following Bybit endpoints:

- `GET /v5/copytrading/list-traders` - Leaderboard
- `GET /v5/copytrading/trader-details` - Trader details

For complete Bybit API documentation, visit:
https://bybit-exchange.github.io/docs/v5/intro

## License

This service is part of the ApexTrade platform.
