# Avatar Service Configuration Guide

## Overview

The AvatarService generates realistic, professional human avatars for trader profiles. It uses a dual-provider system with deterministic generation to ensure consistency across sessions.

---

## How It Works

### 1. Deterministic Generation
Every trader gets a **consistent avatar** based on their ID:
- Same trader ID → Always generates the same avatar
- Avatar persists across page loads and sessions
- No database storage required

### 2. Dual-Provider System
```
Primary: DiceBear API → Realistic human avatars
  ↓ (if fails)
Fallback: Multiavatar → Geometric avatars
  ↓ (if fails)
Final: Initials-based placeholder
```

### 3. Caching Strategy
- Generated avatar URLs are cached in `/storage/cache/traders/avatars.json`
- Cache never expires (avatars are permanent)
- Ensures fast page loads (no repeated API calls)

---

## Avatar Providers

### Primary: DiceBear API

**Website**: https://dicebear.com  
**Style**: `personas` (realistic human portraits)  
**Free Tier**: Unlimited API calls  
**License**: Free for commercial use  

**Features**:
- Realistic human faces
- Diverse ethnicities and genders
- Professional appearance
- High-quality SVG output
- Deterministic (same seed = same avatar)

**URL Format**:
```
https://api.dicebear.com/7.x/personas/svg?seed={traderId}
```

**Example**:
```
https://api.dicebear.com/7.x/personas/svg?seed=trader_123
```

**Customization Options**:
```php
// With gender hint
$url = "https://api.dicebear.com/7.x/personas/svg?seed={$traderId}&gender=male";

// With background color
$url = "https://api.dicebear.com/7.x/personas/svg?seed={$traderId}&backgroundColor=667eea";

// Multiple options
$url = "https://api.dicebear.com/7.x/personas/svg?seed={$traderId}&gender=female&backgroundColor=10b981";
```

---

### Fallback: Multiavatar

**Website**: https://multiavatar.com  
**Style**: Geometric / Abstract  
**Free Tier**: Unlimited API calls  
**License**: CC Attribution  

**Features**:
- Unique geometric designs
- Colorful and modern
- Deterministic
- SVG output

**URL Format**:
```
https://api.multiavatar.com/{traderId}.svg
```

**Example**:
```
https://api.multiavatar.com/trader_123.svg
```

---

### Final Fallback: Initials Placeholder

If both providers fail, a CSS-based placeholder is used:

```html
<div class="trader-avatar-placeholder">
    M
</div>
```

**Styling**:
```css
.trader-avatar-placeholder {
    width: 56px;
    height: 56px;
    border-radius: 14px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 1.25rem;
}
```

---

## Implementation Details

### AvatarService.php Location
```
apextrade-php-frontend/src/Services/AvatarService.php
```

### Key Methods

#### 1. generateAvatar()
Generates a new avatar URL for a trader.

```php
public function generateAvatar($traderId, ?string $name = null, ?string $gender = null): string
```

**Parameters**:
- `$traderId` (string|int): Unique trader identifier
- `$name` (string|null): Trader name (used for initials fallback)
- `$gender` (string|null): Gender hint ('male', 'female', or null)

**Returns**:
- (string) Avatar URL

**Example**:
```php
$avatarService = new AvatarService();

// Basic usage
$avatarUrl = $avatarService->generateAvatar('trader_123');
// Returns: https://api.dicebear.com/7.x/personas/svg?seed=trader_123

// With gender hint
$avatarUrl = $avatarService->generateAvatar('trader_456', 'Sarah Johnson', 'female');
// Returns: https://api.dicebear.com/7.x/personas/svg?seed=trader_456&gender=female

// With name for fallback
$avatarUrl = $avatarService->generateAvatar('trader_789', 'Marcus Chen');
// If APIs fail, returns initials: 'MC'
```

---

#### 2. getCachedAvatar()
Retrieves cached avatar URL for a trader.

```php
public function getCachedAvatar($traderId): ?string
```

**Parameters**:
- `$traderId` (string|int): Trader identifier

**Returns**:
- (string|null) Cached avatar URL or null if not found

**Example**:
```php
$cachedUrl = $avatarService->getCachedAvatar('trader_123');

if ($cachedUrl) {
    echo "Using cached avatar: " . $cachedUrl;
} else {
    echo "No cached avatar found, generating new one...";
    $cachedUrl = $avatarService->generateAvatar('trader_123');
}
```

---

#### 3. cacheAvatar()
Stores avatar URL in cache.

```php
public function cacheAvatar($traderId, string $avatarUrl): bool
```

**Parameters**:
- `$traderId` (string|int): Trader identifier
- `$avatarUrl` (string): Avatar URL to cache

**Returns**:
- (bool) Success status

**Example**:
```php
$avatarUrl = $avatarService->generateAvatar('trader_123');
$success = $avatarService->cacheAvatar('trader_123', $avatarUrl);

if ($success) {
    echo "Avatar cached successfully!";
} else {
    echo "Failed to cache avatar (permissions issue?)";
}
```

---

## Cache Structure

### Cache File Location
```
apextrade-php-frontend/storage/cache/traders/avatars.json
```

### Cache Format
```json
{
  "trader_1": "https://api.dicebear.com/7.x/personas/svg?seed=trader_1",
  "trader_2": "https://api.dicebear.com/7.x/personas/svg?seed=trader_2",
  "trader_3": "https://api.dicebear.com/7.x/personas/svg?seed=trader_3",
  "bybit_123456": "https://api.dicebear.com/7.x/personas/svg?seed=bybit_123456"
}
```

### Cache Behavior
- **No Expiration**: Avatar URLs never expire
- **Persistent**: Survives server restarts
- **Thread-Safe**: Uses file locking (`LOCK_EX`)
- **Auto-Created**: Creates file if missing

---

## Customization

### Change Avatar Style

Edit `AvatarService.php` to change the DiceBear style:

```php
// Current style (realistic humans)
$style = 'personas';

// Alternative styles
$style = 'avataaars';        // Cartoon avatars
$style = 'big-ears';         // Fun characters
$style = 'bottts';           // Robot avatars
$style = 'identicon';        // Geometric patterns
$style = 'initials';         // Letter-based
$style = 'pixel-art';        // 8-bit style
```

**Example**:
```php
private function buildDiceBearUrl($traderId, ?string $gender = null): string
{
    $style = 'avataaars'; // Changed from 'personas'
    $seed = urlencode($traderId);
    $url = "https://api.dicebear.com/7.x/{$style}/svg?seed={$seed}";
    
    if ($gender) {
        $url .= "&gender=" . urlencode($gender);
    }
    
    return $url;
}
```

---

### Add Background Colors

Customize background colors based on trader performance:

```php
public function generateAvatar($traderId, ?string $name = null, ?string $gender = null, ?float $roi = null): string
{
    // Check cache first
    $cached = $this->getCachedAvatar($traderId);
    if ($cached) {
        return $cached;
    }
    
    // Determine background color from ROI
    $bgColor = 'transparent';
    if ($roi !== null) {
        if ($roi >= 50) {
            $bgColor = '10b981'; // Green for high performers
        } elseif ($roi >= 20) {
            $bgColor = '3b82f6'; // Blue for good performers
        } elseif ($roi >= 0) {
            $bgColor = 'f59e0b'; // Orange for positive
        } else {
            $bgColor = 'ef4444'; // Red for negative
        }
    }
    
    // Try DiceBear with background
    $url = "https://api.dicebear.com/7.x/personas/svg?seed={$traderId}&backgroundColor={$bgColor}";
    
    if ($this->testAvatarUrl($url)) {
        $this->cacheAvatar($traderId, $url);
        return $url;
    }
    
    // Fallback logic...
}
```

---

### Add Accessibility Attributes

In your view template:

```php
<?php if ($avatarUrl): ?>
    <img 
        src="<?= e($avatarUrl) ?>" 
        alt="<?= e($trader['display_name']) ?> avatar" 
        class="trader-avatar"
        referrerpolicy="no-referrer"
        crossorigin="anonymous"
        loading="lazy"
        role="img"
        aria-label="Profile picture of <?= e($trader['display_name']) ?>"
    >
<?php else: ?>
    <div 
        class="trader-avatar-placeholder" 
        role="img"
        aria-label="<?= e($trader['display_name']) ?> initials"
    >
        <?= strtoupper(substr($trader['first_name'] ?? $trader['display_name'], 0, 1)) ?>
    </div>
<?php endif; ?>
```

---

## Diversity and Representation

### Gender Hints
The service supports gender hints for diverse representation:

```php
// Explicitly male
$avatar = $avatarService->generateAvatar('trader_123', 'John Smith', 'male');

// Explicitly female
$avatar = $avatarService->generateAvatar('trader_456', 'Sarah Johnson', 'female');

// Random (no gender hint)
$avatar = $avatarService->generateAvatar('trader_789', 'Alex Chen');
```

### Ethnicity
DiceBear's `personas` style automatically includes diverse ethnicities in the random generation based on the seed.

### Best Practices for Diversity
1. Don't force gender based on name (avoid assumptions)
2. Let the seed randomness handle diversity
3. Only use gender hint when explicitly provided by user data
4. Rotate through different avatar styles for variety

---

## Performance Optimization

### 1. Preload Avatars
Generate avatars in the background:

```php
// In TraderService.php
public function preloadAvatars(array $traders): void
{
    foreach ($traders as $trader) {
        if (!$this->avatarService->getCachedAvatar($trader['id'])) {
            $this->avatarService->generateAvatar(
                $trader['id'],
                $trader['display_name'] ?? null,
                $trader['gender'] ?? null
            );
        }
    }
}
```

---

### 2. Lazy Loading
Use `loading="lazy"` attribute:

```html
<img src="<?= $avatarUrl ?>" loading="lazy" alt="Trader avatar">
```

---

### 3. Image Optimization
Consider using a CDN or image proxy:

```php
public function getOptimizedAvatar($traderId): string
{
    $avatarUrl = $this->generateAvatar($traderId);
    
    // Proxy through CDN for optimization
    $cdnUrl = "https://cdn.apextrade.com/avatars/" . md5($avatarUrl);
    
    return $cdnUrl;
}
```

---

## Troubleshooting

### Problem: "Avatars not loading"
**Symptoms**: Broken image icons or initials showing  
**Causes**:
- DiceBear API is down
- Network firewall blocking external images
- Incorrect avatar URLs

**Solutions**:
1. Test DiceBear manually: Visit https://api.dicebear.com/7.x/personas/svg?seed=test
2. Check network firewall allows HTTPS to api.dicebear.com
3. Verify `referrerpolicy="no-referrer"` attribute is set
4. Check browser console for CORS errors

---

### Problem: "Avatars change on refresh"
**Symptoms**: Different avatar appears each time page loads  
**Causes**:
- Caching is not working
- File permissions issue

**Solutions**:
1. Check `/storage/cache/traders/` has write permissions (755)
2. Verify `avatars.json` exists and is writable
3. Test caching manually:
   ```php
   $service = new AvatarService();
   $url1 = $service->generateAvatar('test_123');
   $url2 = $service->generateAvatar('test_123');
   var_dump($url1 === $url2); // Should be true
   ```

---

### Problem: "Initials showing instead of avatars"
**Symptoms**: All traders show letter placeholders  
**Causes**:
- Both DiceBear and Multiavatar APIs are failing
- Network connectivity issue

**Solutions**:
1. Check internet connection
2. Test API manually:
   ```bash
   curl https://api.dicebear.com/7.x/personas/svg?seed=test
   curl https://api.multiavatar.com/test.svg
   ```
3. Check server firewall allows outbound HTTPS
4. Add error logging to `AvatarService.php`:
   ```php
   error_log("DiceBear failed: " . $url);
   ```

---

## Advanced Usage

### 1. Custom Avatar Sources
Add your own avatar provider:

```php
private function buildCustomAvatarUrl($traderId): string
{
    // Use your own avatar generation service
    $baseUrl = 'https://avatars.yourservice.com';
    return "{$baseUrl}/generate?id={$traderId}&style=professional";
}

public function generateAvatar($traderId, ?string $name = null, ?string $gender = null): string
{
    $cached = $this->getCachedAvatar($traderId);
    if ($cached) return $cached;
    
    // Try custom service first
    $url = $this->buildCustomAvatarUrl($traderId);
    if ($this->testAvatarUrl($url)) {
        $this->cacheAvatar($traderId, $url);
        return $url;
    }
    
    // Fall back to DiceBear...
}
```

---

### 2. Upload Custom Avatars
Allow traders to upload custom avatars:

```php
public function setCustomAvatar($traderId, string $uploadedFilePath): bool
{
    // Validate image
    if (!getimagesize($uploadedFilePath)) {
        return false;
    }
    
    // Move to avatar directory
    $filename = "trader_{$traderId}.jpg";
    $destination = "/storage/avatars/{$filename}";
    move_uploaded_file($uploadedFilePath, $destination);
    
    // Cache the URL
    $avatarUrl = asset("storage/avatars/{$filename}");
    $this->cacheAvatar($traderId, $avatarUrl);
    
    return true;
}
```

---

### 3. Avatar Refresh
Allow manual refresh of avatars:

```php
public function refreshAvatar($traderId, ?string $name = null, ?string $gender = null): string
{
    // Clear cache
    $this->clearCache($traderId);
    
    // Generate new avatar
    return $this->generateAvatar($traderId, $name, $gender);
}

private function clearCache($traderId): void
{
    $cacheFile = $this->cacheDir . '/avatars.json';
    
    if (!file_exists($cacheFile)) {
        return;
    }
    
    $cache = json_decode(file_get_contents($cacheFile), true) ?? [];
    unset($cache[$traderId]);
    
    file_put_contents($cacheFile, json_encode($cache), LOCK_EX);
}
```

---

## API Reference

### DiceBear API

**Base URL**: `https://api.dicebear.com/7.x/{style}/svg`

**Parameters**:
- `seed` (required): Unique identifier for deterministic generation
- `gender` (optional): `male` or `female`
- `backgroundColor` (optional): Hex color code (without #)
- `size` (optional): Image size in pixels
- `radius` (optional): Border radius (0-50)

**Example**:
```
https://api.dicebear.com/7.x/personas/svg?seed=john123&gender=male&backgroundColor=667eea&size=200&radius=50
```

**Documentation**: https://www.dicebear.com/styles/personas/

---

### Multiavatar API

**Base URL**: `https://api.multiavatar.com/{identifier}.svg`

**Parameters**: None (identifier in URL)

**Example**:
```
https://api.multiavatar.com/trader_123.svg
```

**Documentation**: https://multiavatar.com/

---

## Testing

### Manual Tests

#### Test 1: Deterministic Generation
```php
$service = new AvatarService();

$url1 = $service->generateAvatar('test_trader');
$url2 = $service->generateAvatar('test_trader');

assert($url1 === $url2, "Avatars should be identical for same ID");
echo "✅ Test 1 passed: Deterministic generation works\n";
```

#### Test 2: Caching
```php
$service = new AvatarService();

// First call (generates and caches)
$start1 = microtime(true);
$url1 = $service->generateAvatar('cache_test');
$time1 = microtime(true) - $start1;

// Second call (from cache)
$start2 = microtime(true);
$url2 = $service->generateAvatar('cache_test');
$time2 = microtime(true) - $start2;

assert($time2 < $time1, "Cached call should be faster");
echo "✅ Test 2 passed: Caching improves performance\n";
```

#### Test 3: Fallback Logic
```php
$service = new AvatarService();

// Temporarily break DiceBear URL
$brokenUrl = $service->generateAvatar('fallback_test');

// Should fall back to Multiavatar or initials
assert(strpos($brokenUrl, 'multiavatar') !== false || strpos($brokenUrl, 'data:') !== false);
echo "✅ Test 3 passed: Fallback works correctly\n";
```

---

## Conclusion

The AvatarService provides:

✅ **Deterministic** generation (same ID = same avatar)  
✅ **Dual-provider** system for reliability  
✅ **Caching** for performance  
✅ **Diverse** representation  
✅ **Professional** appearance  
✅ **Graceful** fallbacks  

**Next Steps**:
1. Test avatar generation: `$service->generateAvatar('test')`
2. Verify caching works: Check `/storage/cache/traders/avatars.json`
3. Customize styles if needed
4. Add custom avatar upload feature (optional)

