# OKX API Setup Guide

## Overview

This document provides instructions for setting up and using the OKX Copy Trading API integration in the ApexTrade platform. The backend uses OKX's public API to fetch real trader data for the copy trading feature.

## API Endpoint

The OKX Copy Trading API endpoint used:
- **URL**: `https://www.okx.com/api/v5/copytrading/public-lead-traders`
- **Method**: GET
- **Authentication**: None required (public endpoint)

## Configuration

### Backend Configuration

The OKX API configuration is stored in the backend `.env` file:

```env
# OKX API Configuration
OKX_API_URL=https://www.okx.com
OKX_API_TIMEOUT=5000
```

### Implementation Location

- **Service**: `apextrade-plain-php-backend/src/Services/OKXService.php`
- **Controller**: `apextrade-plain-php-backend/src/Controllers/TradersApiController.php`
- **Config**: `apextrade-plain-php-backend/config/config.php`

## API Response Format

### Successful Response

```json
{
  "code": "0",
  "msg": "",
  "data": [
    {
      "uniqueCode": "7C2RAC82",
      "nickName": "CryptoTrader",
      "copyTotalPnl": "125000.50",
      "copyTotalPnlRatio": "0.248",
      "copyRoi7D": "0.125",
      "copyRoi30D": "0.248",
      "copyRoi90D": "0.685",
      "copyRoi1Y": "1.562",
      "winRatio": "0.742",
      "pnlRatio": "0.248",
      "currentFollowers": "2847",
      "totalLeadOrders": "1234"
    }
  ]
}
```

### Error Response

```json
{
  "code": "50000",
  "msg": "System error",
  "data": []
}
```

## Rate Limits

### OKX Public API Limits

- **Rate Limit**: 20 requests per 2 seconds per IP
- **Burst Limit**: Up to 120 requests in short burst
- **Handling**: Automatic exponential backoff (1s, 2s, 4s, 8s)
- **Max Retries**: 3 attempts

### Caching Strategy

To minimize API calls and respect rate limits:

- **Cache Duration**: 5 minutes (300 seconds)
- **Cache Location**: Frontend file-based cache (`/storage/cache/traders/`)
- **Cache Key Format**: `traders_{params_hash}.json`
- **Fallback**: Sample traders data when API unavailable

## Data Mapping

The OKXService maps OKX API response to local format:

| OKX Field | Local Field | Transformation |
|-----------|-------------|----------------|
| `uniqueCode` | `id` | Direct mapping |
| `nickName` | `display_name`, `username` | Direct mapping |
| `copyRoi7D` | `roi_7d` | Multiply by 100 for percentage |
| `copyRoi30D` | `roi_30d` | Multiply by 100 for percentage |
| `copyRoi90D` | `roi_90d` | Multiply by 100 for percentage |
| `copyRoi1Y` | `roi_1y` | Multiply by 100 for percentage |
| `winRatio` | `win_rate` | Multiply by 100 for percentage |
| `currentFollowers` | `copiers_count` | Parse as integer |
| `totalLeadOrders` | `total_trades` | Parse as integer |
| `copyTotalPnl` | `aum` | Parse as float |

## Error Handling

### Connection Timeout

**Scenario**: API request exceeds 5 seconds

```php
// Handled automatically by OKXService
if ($timeout > 5000) {
    // Log error
    error_log("OKX API timeout after 5s");
    // Return cached data or empty result
    return ['success' => false, 'error' => 'timeout'];
}
```

### Rate Limit Exceeded

**Scenario**: Too many requests to OKX API

```php
// Exponential backoff strategy
$retryAttempt = 0;
while ($retryAttempt < 3) {
    $response = $this->request($endpoint);
    if ($response['code'] === '50011') { // Rate limit
        sleep(pow(2, $retryAttempt)); // 1s, 2s, 4s
        $retryAttempt++;
    } else {
        break;
    }
}
```

### Invalid Response

**Scenario**: Malformed JSON or unexpected structure

```php
// Validate response structure
if (!isset($response['code']) || !isset($response['data'])) {
    error_log("Invalid OKX API response structure");
    return $this->getFallbackData();
}
```

## Troubleshooting

### Issue: No traders returned

**Causes**:
- OKX API temporarily unavailable
- Network connectivity issues
- Rate limit exceeded

**Solution**:
1. Check error logs at `/storage/logs/traders.log`
2. Verify cache is working correctly
3. Confirm fallback to sample traders is functioning
4. Check OKX API status at https://www.okx.com/status

### Issue: Stale data displayed

**Causes**:
- Cache not expiring correctly
- Cache TTL too long

**Solution**:
1. Clear cache: `rm -rf storage/cache/traders/*`
2. Verify cache TTL is set to 300 seconds (5 minutes)
3. Check cache timestamps in cached files

### Issue: Incorrect ROI values

**Causes**:
- Missing multiplication by 100 for percentage conversion
- OKX changed response format

**Solution**:
1. Verify data mapping in `OKXService::mapOKXToLocal()`
2. Check OKX API documentation for format changes
3. Review recent API response samples

## Monitoring

### Key Metrics to Monitor

1. **API Success Rate**: Track successful vs. failed API calls
2. **Cache Hit Rate**: Measure cache effectiveness (target: >80%)
3. **Average Response Time**: Monitor API latency
4. **Error Frequency**: Track error types and patterns

### Log Format

```
[2024-01-01 12:00:00] INFO: OKX API call successful
- Endpoint: /api/v5/copytrading/public-lead-traders
- Response time: 245ms
- Traders returned: 1

[2024-01-01 12:05:00] ERROR: OKX API timeout
- Endpoint: /api/v5/copytrading/public-lead-traders
- Timeout: 5000ms
- Action: Using cached data (age: 2min)
```

## Best Practices

1. **Always implement caching**: Minimize API calls with aggressive caching
2. **Use exponential backoff**: Handle rate limits gracefully
3. **Implement fallback data**: Ensure UI remains functional when API fails
4. **Log all errors**: Track API issues for debugging and monitoring
5. **Test error scenarios**: Verify graceful degradation

## Security Notes

- **Public API**: No authentication required for leaderboard endpoint
- **No sensitive data**: Public trader statistics only
- **Rate limiting**: Respect OKX rate limits to avoid IP blocking
- **HTTPS only**: Always use secure connections

## API Documentation

For the latest OKX API documentation, visit:
- **Copy Trading API**: https://www.okx.com/docs-v5/en/#copy-trading-public-data
- **Public Endpoints**: https://www.okx.com/docs-v5/en/#public-data

## Support

For API-related issues:
- **OKX Support**: https://www.okx.com/support
- **API Status**: https://www.okx.com/status
- **Developer Forum**: https://www.okx.com/community
