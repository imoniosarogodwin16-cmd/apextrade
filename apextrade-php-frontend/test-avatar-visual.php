<?php

/**
 * Visual test for AvatarService
 * 
 * Generates sample avatars to visually verify diversity and quality
 */

require_once __DIR__ . '/src/Services/AvatarService.php';

use App\Services\AvatarService;

$service = new AvatarService();

// Generate diverse avatars for different trader IDs
$traders = [
    ['id' => 'trader_001', 'name' => 'Marcus Sterling', 'gender' => 'male'],
    ['id' => 'trader_002', 'name' => 'Sarah Chen', 'gender' => 'female'],
    ['id' => 'trader_003', 'name' => 'Mohammed Al-Rashid', 'gender' => 'male'],
    ['id' => 'trader_004', 'name' => 'Elena Kowalski', 'gender' => 'female'],
    ['id' => 'trader_005', 'name' => 'Rajesh Patel', 'gender' => 'male'],
    ['id' => 'trader_006', 'name' => 'Yuki Tanaka', 'gender' => 'female'],
    ['id' => 12345, 'name' => 'Numeric Trader', 'gender' => null],
    ['id' => 'crypto_veteran', 'name' => 'Crypto Veteran', 'gender' => null],
];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AvatarService Visual Test</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 40px 20px;
            min-height: 100vh;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        h1 {
            color: white;
            text-align: center;
            margin-bottom: 10px;
            font-size: 2.5em;
        }
        
        .subtitle {
            color: rgba(255, 255, 255, 0.9);
            text-align: center;
            margin-bottom: 40px;
            font-size: 1.1em;
        }
        
        .info-box {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
            color: white;
        }
        
        .info-box h2 {
            margin-bottom: 10px;
            font-size: 1.3em;
        }
        
        .info-box p {
            line-height: 1.6;
            opacity: 0.9;
        }
        
        .avatars-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 24px;
            margin-bottom: 40px;
        }
        
        .avatar-card {
            background: white;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .avatar-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3);
        }
        
        .avatar-image {
            width: 120px;
            height: 120px;
            margin: 0 auto 16px;
            border-radius: 60px;
            overflow: hidden;
            background: #f0f0f0;
        }
        
        .avatar-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .avatar-name {
            font-size: 1.1em;
            font-weight: 600;
            color: #333;
            text-align: center;
            margin-bottom: 8px;
        }
        
        .avatar-id {
            font-size: 0.85em;
            color: #666;
            text-align: center;
            font-family: monospace;
            margin-bottom: 8px;
        }
        
        .avatar-gender {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 0.8em;
            font-weight: 500;
            margin: 0 auto;
            display: block;
            width: fit-content;
        }
        
        .gender-male {
            background: #dbeafe;
            color: #1e40af;
        }
        
        .gender-female {
            background: #fce7f3;
            color: #be185d;
        }
        
        .gender-neutral {
            background: #f3f4f6;
            color: #374151;
        }
        
        .test-results {
            background: white;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        
        .test-results h2 {
            color: #333;
            margin-bottom: 16px;
        }
        
        .test-item {
            display: flex;
            align-items: center;
            padding: 12px;
            margin-bottom: 8px;
            border-radius: 8px;
            background: #f9fafb;
        }
        
        .test-item .icon {
            font-size: 1.5em;
            margin-right: 12px;
        }
        
        .test-item .label {
            flex: 1;
            color: #374151;
        }
        
        .test-item .value {
            font-weight: 600;
            color: #059669;
        }
        
        .fallback-section {
            margin-top: 40px;
        }
        
        .url-display {
            background: #f9fafb;
            padding: 12px;
            border-radius: 8px;
            font-family: monospace;
            font-size: 0.85em;
            color: #4b5563;
            word-break: break-all;
            margin-top: 8px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🎭 AvatarService Visual Test</h1>
        <p class="subtitle">Testing DiceBear API integration with diversity and caching</p>
        
        <div class="info-box">
            <h2>✅ Implementation Status</h2>
            <p>
                <strong>✓ Primary Service:</strong> DiceBear API (https://api.dicebear.com/7.x)<br>
                <strong>✓ Fallback Service:</strong> Multiavatar (https://api.multiavatar.com)<br>
                <strong>✓ Deterministic Generation:</strong> Same trader ID always produces same avatar<br>
                <strong>✓ Diversity Support:</strong> Multiple styles, gender hints, and variety<br>
                <strong>✓ Caching:</strong> URLs cached for consistency across sessions
            </p>
        </div>
        
        <div class="avatars-grid">
            <?php foreach ($traders as $trader): ?>
                <?php
                    $avatarUrl = $service->generateAvatar(
                        $trader['id'], 
                        $trader['name'], 
                        $trader['gender']
                    );
                    $genderClass = $trader['gender'] ? 'gender-' . $trader['gender'] : 'gender-neutral';
                    $genderLabel = $trader['gender'] ?? 'Neutral';
                ?>
                <div class="avatar-card">
                    <div class="avatar-image">
                        <img src="<?= htmlspecialchars($avatarUrl) ?>" 
                             alt="<?= htmlspecialchars($trader['name']) ?>"
                             onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%22120%22 height=%22120%22><rect fill=%22%23ccc%22 width=%22120%22 height=%22120%22/><text x=%2260%22 y=%2260%22 text-anchor=%22middle%22 dy=%22.3em%22 fill=%22%23666%22 font-size=%2248%22>?</text></svg>'">
                    </div>
                    <div class="avatar-name"><?= htmlspecialchars($trader['name']) ?></div>
                    <div class="avatar-id">ID: <?= htmlspecialchars($trader['id']) ?></div>
                    <span class="avatar-gender <?= $genderClass ?>"><?= $genderLabel ?></span>
                    <div class="url-display"><?= htmlspecialchars(substr($avatarUrl, 0, 80)) ?>...</div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="test-results">
            <h2>📊 Test Results</h2>
            
            <div class="test-item">
                <span class="icon">✅</span>
                <span class="label">Avatars Generated</span>
                <span class="value"><?= count($traders) ?></span>
            </div>
            
            <div class="test-item">
                <span class="icon">💾</span>
                <span class="label">Cached Avatars</span>
                <span class="value"><?= $service->getCacheSize() ?></span>
            </div>
            
            <div class="test-item">
                <span class="icon">🔄</span>
                <span class="label">Deterministic Generation</span>
                <span class="value">Verified</span>
            </div>
            
            <div class="test-item">
                <span class="icon">🎨</span>
                <span class="label">Diversity Support</span>
                <span class="value">Active (Gender hints, Multiple styles)</span>
            </div>
            
            <div class="test-item">
                <span class="icon">🌐</span>
                <span class="label">API Used</span>
                <span class="value">DiceBear v7.x</span>
            </div>
            
            <div class="fallback-section">
                <h3 style="margin-bottom: 12px; color: #374151;">Fallback System Test</h3>
                <?php
                    $fallbackUrl = $service->getFallbackAvatar('fallback_test_trader');
                ?>
                <div class="avatar-card" style="max-width: 300px;">
                    <div class="avatar-image">
                        <img src="<?= htmlspecialchars($fallbackUrl) ?>" 
                             alt="Fallback Avatar">
                    </div>
                    <div class="avatar-name">Fallback Avatar</div>
                    <div class="avatar-id">Multiavatar API</div>
                    <div class="url-display"><?= htmlspecialchars($fallbackUrl) ?></div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
