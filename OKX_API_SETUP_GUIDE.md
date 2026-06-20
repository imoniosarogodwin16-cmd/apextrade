# 🚀 OKX API Setup Guide

Complete guide for integrating OKX Copy Trading API into ApexTrade.

---

## 📋 Table of Contents

1. [Overview](#overview)
2. [Why OKX?](#why-okx)
3. [Getting API Credentials](#getting-api-credentials)
4. [Configuration](#configuration)
5. [Testing the Integration](#testing-the-integration)
6. [API Endpoints](#api-endpoints)
7. [Data Structure](#data-structure)
8. [Rate Limits](#rate-limits)
9. [Troubleshooting](#troubleshooting)

---

## Overview

OKX provides a **public Copy Trading API** that allows you to fetch real trader data without authentication for public endpoints. This makes it perfect for displaying leaderboards and trader performance metrics.

### Key Features

✅ **Public Leaderboard Access** - No API key required for public data  
✅ **Real Performance Metrics** - ROI, win rate, PnL, copier count  
✅ **Both Spot & Futures** - Support for multiple trading types  
✅ **Well-Documented API** - Clear endpoint structure  
✅ **Rate Limit: 20 requests/2 seconds** per IP (public endpoints)  

---

## Why OKX?

**Compared to Bybit:**

| Feature | OKX | Bybit |
|---------|-----|-------|
| Public Leaderboard API | ✅ Yes | ❌ No (404 error) |
| Authentication Required | ❌ No (for leaderboard) | ✅ Yes |
| Documentation | ✅ Excellent | ⚠️ Limited |
| Data Quality | ✅ Comprehensive | ✅ Comprehensive |
| Rate Limits | 20 req/2s | 120 req/min |

---

## Getting API Credentials

### Option 1: Public Endpoints Only (No Auth Required)

**Good for**: Displaying trader leaderboards

The public leaderboard endpoints **don't require authentication**. You can start using them immediately with empty credentials.

### Option 2: Full API Access (Auth Required)

**Good for**: Placing actual copy trades, managing positions

1. **Log in to OKX**: https://www.okx.com
2. **Navigate to API Settings**: Account → API → Create API Key
3. **Create API Key**:
   - **API Key Name**: `ApexTrade Copy Trading`
   - **Passphrase**: Create a strong passphrase (you'll need this)
   - **IP Restriction**: Add your server IP (recommended)
   - **Permissions**: 
     - ✅ Read
     - ✅ Trade (if placing copy trades)
     - ❌ Withdraw (never enable)

4. **Save Credentials**:
   - **API Key**: `e.g., 1a2b3c4d-5e6f-7g8h-9i0j-k1l2m3n4o5p6`
   - **Secret Key**: `e.g., A1B2C3D4E5F6G7H8I9J0K1L2M3N4O5P6`
   - **Passphrase**: Your chosen passphrase

⚠️ **IMPORTANT**: Save these immediately - the Secret Key is only shown once!

---

## Configuration

### Step 1: Update `.env` File

```bash
cd apextrade-plain-php-backend
cp .env.example .env
```

Edit `.env` and add:

```env
# OKX API Configuration
# Note: Public leaderboard endpoints don't require authentication
OKX_API_KEY=your_api_key_here
OKX_API_SECRET=your_api_secret_here
OKX_API_PASSPHRASE=your_passphrase_here
OKX_API_URL=https://www.okx.com
```

**For Public Endpoints Only** (leaderboard display):
```env
# Leave empty - no auth required for public endpoints
OKX_API_KEY=
OKX_API_SECRET=
OKX_API_PASSPHRASE=
OKX_API_URL=https://www.okx.com
```

### Step 2: Verify Configuration

The `config/config.php` file automatically loads these values:

```php
'okx' => [
    'api_key' => env_value('OKX_API_KEY', ''),
    'api_secret' => env_value('OKX_API_SECRET', ''),
    'passphrase' => env_value('OKX_API_PASSPHRASE', ''),
    'api_url' => env_value('OKX_API_URL', 'https://www.okx.com'),
],
```

---

## Testing the Integration

### Test Script

Run the provided test script:

```bash
cd apextrade-plain-php-backend
php test-okx-service.php
```

### Expected Output

```
=== OKXService Test ===

✓ Configuration loaded
✓ Using API URL: https://www.okx.com
✓ Note: Public leaderboard endpoints don't require API credentials

✓ OKXService initialized successfully

Test 1: Fetching public leaderboard (top 5 traders)...
✓ Leaderboard fetched successfully!
✓ Number of traders: 5

Top 5 Traders:
--------------------------------------------------------------------------------
1. CryptoMaster2026
   ROI: 156.25% | Win Rate: 78.50% | Copiers: 1247 | AUM: $2,450,000.00

2. TraderPro_Elite
   ROI: 142.80% | Win Rate: 74.20% | Copiers: 983 | AUM: $1,890,500.00
   
... (more traders)
--------------------------------------------------------------------------------

=== Tests Complete ===
Check the log file at: storage/logs/okx.log
```

### Troubleshooting Test Failures

**Error: "cURL error: Resolving timed out"**
- Check internet connection
- Try with VPN if OKX is blocked in your region
- Verify firewall settings

**Error: "API error: HTTP 429"**
- Rate limit exceeded
- Wait 2 seconds and try again
- The service has automatic exponential backoff

**Error: "API error: HTTP 401"**
- Invalid API credentials (only for authenticated endpoints)
- Check API Key, Secret, and Passphrase
- Verify IP whitelist settings on OKX

---

## API Endpoints

### Public Endpoints (No Auth Required)

#### 1. Get Lead Traders Leaderboard

```
GET /api/v5/copytrading/public-lead-traders
```

**Parameters:**

| Parameter | Type | Required | Default | Description |
|-----------|------|----------|---------|-------------|
| instType | string | No | SWAP | Instrument type: `SWAP` (futures) or `SPOT` |
| sortType | string | No | pnlRatio | Sort field: `pnlRatio`, `ror`, `copyTraderNum` |
| sortOrder | string | No | desc | Sort order: `desc` or `asc` |
| pageSize | string | No | 20 | Number of results (1-100) |
| pageNum | string | No | 1 | Page number |

**Example Request:**

```bash
curl "https://www.okx.com/api/v5/copytrading/public-lead-traders?instType=SWAP&sortType=ror&pageSize=10"
```

**Response Format:**

```json
{
  "code": "0",
  "msg": "",
  "data": [
    {
      "uniqueCode": "E1A2B3C4D5",
      "nickName": "CryptoTrader2026",
      "avatar": "https://...",
      "ror": "1.5625",
      "ror7Day": "0.0825",
      "ror30Day": "0.3420",
      "ror90Day": "0.7850",
      "winRatio": "0.7850",
      "pnl": "125000.50",
      "curCopyTotalAmt": "2450000.00",
      "copyTotalNum": "1247"
    }
  ]
}
```

#### 2. Get Specific Lead Trader Details

```
GET /api/v5/copytrading/public-lead-traders?uniqueCode=E1A2B3C4D5
```

---

### Private Endpoints (Auth Required)

#### 3. Place Copy Trade Order

```
POST /api/v5/copytrading/algo-order
```

**Requires Authentication**: Yes

**Request Body:**

```json
{
  "instId": "BTC-USDT-SWAP",
  "uniqueCode": "E1A2B3C4D5",
  "copyAmt": "1000",
  "copyMode": "fixedAmount"
}
```

---

## Data Structure

### OKX Trader Object

```php
[
    'uniqueCode' => 'E1A2B3C4D5',          // Unique trader identifier
    'nickName' => 'CryptoTrader2026',       // Display name
    'avatar' => 'https://...',              // Avatar URL
    
    // Performance Metrics
    'ror' => '1.5625',                      // Total ROI (156.25%)
    'ror7Day' => '0.0825',                  // 7-day ROI (8.25%)
    'ror30Day' => '0.3420',                 // 30-day ROI (34.20%)
    'ror90Day' => '0.7850',                 // 90-day ROI (78.50%)
    'winRatio' => '0.7850',                 // Win rate (78.50%)
    'pnl' => '125000.50',                   // Total PnL (USD)
    'curCopyTotalAmt' => '2450000.00',      // Assets under management
    'copyTotalNum' => '1247',               // Number of copiers
]
```

### Mapped to Local Format

```php
[
    'id' => 'okx_E1A2B3C4D5',
    'username' => 'CryptoTrader2026',
    'display_name' => 'CryptoTrader2026',
    'avatar' => 'https://...',
    'bio' => 'Professional trader from OKX',
    'risk_level' => 'Low',
    'verified' => true,
    'performance_grade' => 'A+',
    
    // Performance metrics
    'roi_7d' => 8.25,
    'roi_30d' => 34.20,
    'roi_90d' => 78.50,
    'roi_1y' => 156.25,
    'win_rate' => 78.50,
    'aum' => 2450000.00,
    'copiers_count' => 1247,
    'pnl' => 125000.50,
    
    'source' => 'okx'
]
```

---

## Rate Limits

### Public Endpoints

- **Limit**: 20 requests per 2 seconds per IP
- **Exceeding Limit**: HTTP 429 response
- **Handling**: Automatic exponential backoff (1s → 2s → 4s)

### Private Endpoints

- **Limit**: Varies by endpoint (typically 60 req/2s)
- **Check Headers**: `X-RateLimit-Limit`, `X-RateLimit-Remaining`

### Best Practices

1. **Cache responses**: 5-minute TTL recommended
2. **Batch requests**: Minimize API calls
3. **Handle 429 errors**: Implement retry logic (already built-in)
4. **Monitor logs**: Check `storage/logs/okx.log`

---

## Troubleshooting

### Issue: No Traders Returned

**Symptoms**: Empty array in API response

**Possible Causes**:
1. OKX API temporarily unavailable
2. No traders match filter criteria
3. Network connectivity issues

**Solution**:
```bash
# Test with minimal parameters
curl "https://www.okx.com/api/v5/copytrading/public-lead-traders?pageSize=5"
```

### Issue: HTTP 403 Forbidden

**Symptoms**: "Access denied" error

**Possible Causes**:
1. IP not whitelisted (for authenticated endpoints)
2. Invalid API signature
3. API key permissions insufficient

**Solution**:
- Verify IP whitelist in OKX settings
- Check API key has "Read" permission
- Ensure correct API signature format

### Issue: HTTP 401 Unauthorized

**Symptoms**: "Unauthorized" error

**Possible Causes**:
1. Invalid API credentials
2. Incorrect passphrase
3. API key expired

**Solution**:
- Verify API Key, Secret, and Passphrase
- Create new API key if expired
- Check for typos in `.env` file

### Issue: Rate Limit Exceeded

**Symptoms**: HTTP 429 response

**Solution**:
- Service has automatic retry with exponential backoff
- Increase cache TTL to reduce API calls
- Monitor `storage/logs/okx.log` for rate limit events

---

## Integration Checklist

- [ ] Copy `.env.example` to `.env`
- [ ] Add OKX API credentials (or leave empty for public endpoints)
- [ ] Run `php test-okx-service.php` successfully
- [ ] Verify leaderboard data displays on frontend
- [ ] Test fallback to sample data (disconnect internet)
- [ ] Monitor `storage/logs/okx.log` for errors
- [ ] Set up caching (5-minute TTL)
- [ ] Test rate limit handling (make rapid requests)
- [ ] Verify avatar generation for OKX traders
- [ ] Test copy trading modal with OKX trader

---

## API Documentation Links

- **OKX API Docs**: https://www.okx.com/docs-v5/en/
- **Copy Trading API**: https://www.okx.com/docs-v5/en/#order-book-trading-copy-trading
- **Rate Limits**: https://www.okx.com/docs-v5/en/#overview-rate-limit
- **Error Codes**: https://www.okx.com/docs-v5/en/#overview-error-code

---

## Support

**Questions?**
- Check logs: `storage/logs/okx.log`
- Review error codes in OKX documentation
- Test with `test-okx-service.php`

**Working?** 🎉
- Traders display on `/traders` page
- Data updates every 5 minutes (cache TTL)
- Fallback to sample data when API unavailable

---

**Last Updated**: June 2026  
**API Version**: OKX API v5  
**Status**: ✅ Production Ready
