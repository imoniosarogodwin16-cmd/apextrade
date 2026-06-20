# Bybit API Setup Guide

## Overview

This guide explains how to set up the Bybit Copy Trading API integration for the ApexTrade platform.

---

## Prerequisites

- Bybit account (sign up at https://www.bybit.com)
- Verified account (complete KYC)
- API access enabled

---

## Step 1: Create API Keys

### 1.1 Login to Bybit
1. Go to https://www.bybit.com
2. Click "Log In" in the top right
3. Enter your credentials

### 1.2 Navigate to API Management
1. Click your profile icon (top right)
2. Select "API"
3. Click "Create New Key"

### 1.3 Configure API Key
1. **Key Name**: Enter a descriptive name (e.g., "ApexTrade Integration")
2. **API Key Type**: Select "System-generated API Keys"
3. **Permissions**: Enable the following:
   - ✅ **Read** - Required for fetching trader data
   - ❌ **Trade** - Not required (disable for security)
   - ❌ **Withdraw** - Not required (disable for security)
4. **IP Restrictions** (Recommended):
   - Add your server's IP address for enhanced security
   - Example: `123.456.789.0`
5. Click "Submit"

### 1.4 Save API Credentials
**IMPORTANT**: Copy and save these immediately - they will only be shown once!

- **API Key**: `xxxxxxxxxxxxxxxxxxxxxxxxxx`
- **API Secret**: `yyyyyyyyyyyyyyyyyyyyyyyy`

---

## Step 2: Configure Backend

### 2.1 Create .env File
Navigate to your backend directory:
```bash
cd apextrade-plain-php-backend
```

Copy the example environment file:
```bash
copy .env.example .env
```

### 2.2 Add Bybit Credentials
Open `.env` in a text editor and update:

```env
# Bybit API Configuration
BYBIT_API_KEY=your_actual_api_key_here
BYBIT_API_SECRET=your_actual_api_secret_here
BYBIT_API_URL=https://api.bybit.com
```

**Example**:
```env
BYBIT_API_KEY=XRTH2J3K4L5M6N7O8P9Q0R1S
BYBIT_API_SECRET=abc123def456ghi789jkl012mno345pqr678stu901vwx234
BYBIT_API_URL=https://api.bybit.com
```

### 2.3 Verify Configuration
Check that `config/config.php` loads the environment variables:

```php
// config/config.php
return [
    // ... other config ...
    
    'bybit' => [
        'api_key' => $_ENV['BYBIT_API_KEY'] ?? '',
        'api_secret' => $_ENV['BYBIT_API_SECRET'] ?? '',
        'api_url' => $_ENV['BYBIT_API_URL'] ?? 'https://api.bybit.com',
    ],
];
```

---

## Step 3: Test API Connection

### 3.1 Run Test Script
```bash
php test-bybit-service.php
```

### 3.2 Expected Output
```
✅ Bybit API Connection Successful!

Leaderboard Response:
- Found 10 traders
- Trader 1: crypto_master_01 (ROI: +24.8%)
- Trader 2: trading_pro_99 (ROI: +18.3%)
...

✅ All tests passed!
```

### 3.3 Error Messages

#### "Invalid API key"
**Cause**: API key is incorrect or doesn't exist  
**Solution**: Double-check the API key in `.env`

#### "Invalid signature"
**Cause**: API secret is incorrect  
**Solution**: Double-check the API secret in `.env`

#### "IP not allowed"
**Cause**: Your server IP is not whitelisted  
**Solution**: Add your server IP to the API key's IP whitelist in Bybit

#### "Rate limit exceeded"
**Cause**: Too many requests in a short time  
**Solution**: Wait 60 seconds and try again

---

## API Rate Limits

### Bybit Copy Trading API Limits

| Endpoint | Limit | Time Window |
|----------|-------|-------------|
| `/v5/copytrading/list-traders` | 120 requests | 1 minute |
| `/v5/copytrading/trader-details` | 120 requests | 1 minute |

### How We Handle Rate Limits

The `BybitService` class implements intelligent rate limiting:

1. **Exponential Backoff**: Automatically retries with increasing delays
   - 1st retry: 1 second delay
   - 2nd retry: 2 seconds delay
   - 3rd retry: 4 seconds delay
   - 4th retry: 8 seconds delay

2. **Max Retries**: 3 attempts before giving up

3. **Graceful Fallback**: Returns sample trader data if API fails

4. **Logging**: All rate limit events are logged to `/storage/logs/bybit.log`

### Best Practices

✅ **DO**:
- Implement caching (we cache for 5 minutes)
- Use exponential backoff on failures
- Log all API errors
- Provide fallback data for users

❌ **DON'T**:
- Make more than 120 requests/minute
- Retry immediately after rate limit error
- Show users raw API error messages
- Store API keys in version control

---

## API Endpoints Used

### 1. Get Leaderboard
**Endpoint**: `GET /v5/copytrading/list-traders`

**Purpose**: Fetch top-performing traders

**Parameters**:
- `limit` (integer): Number of traders to return (default: 20)
- `offset` (integer): Pagination offset (default: 0)
- `sort` (string): Sort field (`roi`, `aum`, `winRate`, `followers`)
- `timeframe` (string): Time period (`7d`, `30d`, `90d`, `1y`)

**Example Request**:
```
GET https://api.bybit.com/v5/copytrading/list-traders?limit=10&sort=roi&timeframe=30d
```

**Example Response**:
```json
{
  "retCode": 0,
  "retMsg": "OK",
  "result": {
    "list": [
      {
        "traderUid": "123456",
        "traderName": "crypto_master",
        "roi": {
          "roi7d": 12.5,
          "roi30d": 24.8,
          "roi90d": 68.5,
          "roi1y": 156.2
        },
        "pnl": {
          "totalPnl": 125000.50,
          "winRate": 74.2
        },
        "aum": 4520000,
        "followers": 2847,
        "totalTrades": 1234,
        "maxDrawDown": -14.2
      }
    ]
  }
}
```

### 2. Get Trader Details
**Endpoint**: `GET /v5/copytrading/trader-details`

**Purpose**: Fetch detailed information for a specific trader

**Parameters**:
- `traderId` (string): Bybit trader UID

**Example Request**:
```
GET https://api.bybit.com/v5/copytrading/trader-details?traderId=123456
```

---

## Security Best Practices

### 1. API Key Security
- ✅ Store API keys in `.env` (not in code)
- ✅ Add `.env` to `.gitignore`
- ✅ Use read-only permissions
- ✅ Restrict IP addresses
- ✅ Rotate keys every 90 days
- ❌ Never commit API keys to version control
- ❌ Never share API secrets publicly

### 2. Environment Variables
```env
# .env (NEVER COMMIT THIS FILE)
BYBIT_API_KEY=your_key_here
BYBIT_API_SECRET=your_secret_here
```

```gitignore
# .gitignore (ALWAYS COMMIT THIS)
.env
.env.local
.env.production
```

### 3. Production vs Development
Use separate API keys for different environments:

```env
# Development (.env)
BYBIT_API_KEY=dev_key_here
BYBIT_API_SECRET=dev_secret_here
BYBIT_API_URL=https://api-testnet.bybit.com

# Production (.env.production)
BYBIT_API_KEY=prod_key_here
BYBIT_API_SECRET=prod_secret_here
BYBIT_API_URL=https://api.bybit.com
```

---

## Troubleshooting

### Problem: "Connection timeout"
**Symptoms**: API requests take >5 seconds and fail  
**Causes**:
- Network connectivity issues
- Firewall blocking outbound HTTPS
- Bybit API is down

**Solutions**:
1. Check internet connection: `ping api.bybit.com`
2. Check firewall rules allow HTTPS (port 443)
3. Check Bybit status: https://status.bybit.com
4. Increase timeout in `BybitService.php` (currently 5 seconds)

---

### Problem: "Invalid JSON response"
**Symptoms**: Error parsing API response  
**Causes**:
- Bybit API returned non-JSON response
- Network interference (proxy, firewall)

**Solutions**:
1. Check logs: `storage/logs/bybit.log`
2. Verify API endpoint URL is correct
3. Test manually with `curl`:
   ```bash
   curl -v https://api.bybit.com/v5/copytrading/list-traders
   ```

---

### Problem: "Traders not loading"
**Symptoms**: /traders page shows only sample data  
**Causes**:
- Bybit API credentials missing or incorrect
- API quota exceeded
- Bybit API is down

**Solutions**:
1. Check `.env` file has correct credentials
2. Check logs: `storage/logs/bybit.log`
3. Verify API key permissions (Read should be enabled)
4. Test API connection: `php test-bybit-service.php`

---

### Problem: "Rate limit exceeded"
**Symptoms**: HTTP 429 errors in logs  
**Causes**:
- Too many API requests (>120/minute)
- Multiple servers using same API key

**Solutions**:
1. Increase cache TTL (currently 5 minutes)
2. Implement request queuing
3. Use separate API keys per server
4. Monitor request rate: check `storage/logs/bybit.log`

---

## Monitoring and Logging

### Log Location
All Bybit API logs are written to:
```
apextrade-plain-php-backend/storage/logs/bybit.log
```

### Log Format
```
[2024-01-15 14:32:10] INFO: Fetching leaderboard - {"limit":20,"timeframe":"30d"}
[2024-01-15 14:32:11] SUCCESS: Received 10 traders from Bybit API
[2024-01-15 14:32:45] WARNING: Rate limit hit, backing off - {"attempt":1,"delay_seconds":1}
[2024-01-15 14:33:20] ERROR: API error response - {"endpoint":"/v5/copytrading/list-traders","status":429}
```

### Monitoring Metrics
Track these metrics for production monitoring:

1. **API Success Rate**:
   - Target: >95%
   - Alert if <90%

2. **Cache Hit Rate**:
   - Target: >80%
   - Alert if <60%

3. **Average Response Time**:
   - Target: <2 seconds
   - Alert if >5 seconds

4. **Rate Limit Events**:
   - Target: 0 per hour
   - Alert if >5 per hour

---

## Support

### Bybit Support
- **Help Center**: https://www.bybit.com/en-US/help-center/
- **API Documentation**: https://bybit-exchange.github.io/docs/
- **Live Chat**: Available 24/7 on Bybit website
- **Email**: api@bybit.com

### ApexTrade Support
- Check logs: `storage/logs/bybit.log`
- Review code: `src/Services/BybitService.php`
- Test connection: `php test-bybit-service.php`

---

## Appendix: Full Configuration Example

### apextrade-plain-php-backend/.env
```env
# Application
APP_NAME=ApexTrade
APP_ENV=production
APP_DEBUG=false
APP_URL=https://apextrade.com

# Database
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=apextrade_prod
DB_USERNAME=apextrade_user
DB_PASSWORD=secure_password_here

# Bybit API
BYBIT_API_KEY=your_production_api_key_here
BYBIT_API_SECRET=your_production_api_secret_here
BYBIT_API_URL=https://api.bybit.com

# CORS
CORS_ALLOWED_ORIGINS=https://apextrade.com

# Security
TOKEN_EXPIRES_DAYS=30
```

### apextrade-plain-php-backend/config/config.php
```php
<?php

return [
    'app' => [
        'name' => $_ENV['APP_NAME'] ?? 'ApexTrade',
        'env' => $_ENV['APP_ENV'] ?? 'production',
        'debug' => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
        'url' => $_ENV['APP_URL'] ?? 'http://localhost:8080',
    ],
    
    'database' => [
        'host' => $_ENV['DB_HOST'] ?? '127.0.0.1',
        'port' => (int)($_ENV['DB_PORT'] ?? 3306),
        'database' => $_ENV['DB_DATABASE'] ?? 'apextrade',
        'username' => $_ENV['DB_USERNAME'] ?? 'root',
        'password' => $_ENV['DB_PASSWORD'] ?? '',
    ],
    
    'bybit' => [
        'api_key' => $_ENV['BYBIT_API_KEY'] ?? '',
        'api_secret' => $_ENV['BYBIT_API_SECRET'] ?? '',
        'api_url' => $_ENV['BYBIT_API_URL'] ?? 'https://api.bybit.com',
    ],
    
    'cors' => [
        'allowed_origins' => explode(',', $_ENV['CORS_ALLOWED_ORIGINS'] ?? 'http://localhost:8080'),
    ],
    
    'security' => [
        'token_expires_days' => (int)($_ENV['TOKEN_EXPIRES_DAYS'] ?? 30),
    ],
];
```

---

## Conclusion

You should now have a fully configured Bybit API integration. The system will:

✅ Fetch real trader data from Bybit  
✅ Cache responses for 5 minutes  
✅ Handle rate limits gracefully  
✅ Fall back to sample data if API fails  
✅ Log all errors for monitoring  

**Next Steps**:
1. Test the integration: `php test-bybit-service.php`
2. Navigate to `/traders` and verify data loads
3. Monitor logs: `storage/logs/bybit.log`
4. Set up monitoring alerts for production

