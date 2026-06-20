<?php
// Test if view files are being read correctly

echo "<h1>View System Test</h1>";
echo "<hr>";

// Check if traders.php exists
$tradersFile = __DIR__ . '/../views/pages/traders.php';
if (file_exists($tradersFile)) {
    echo "✅ traders.php exists<br>";
    echo "Last modified: " . date('Y-m-d H:i:s', filemtime($tradersFile)) . "<br>";
    
    // Check for modern CSS
    $content = file_get_contents($tradersFile);
    
    if (strpos($content, 'sparkline.js') !== false) {
        echo "✅ Sparkline JS found<br>";
    } else {
        echo "❌ Sparkline JS NOT found<br>";
    }
    
    if (strpos($content, 'traders.js') !== false) {
        echo "✅ Traders JS found<br>";
    } else {
        echo "❌ Traders JS NOT found<br>";
    }
    
    if (strpos($content, 'TRADERS_DATA') !== false) {
        echo "✅ TRADERS_DATA initialization found<br>";
    } else {
        echo "❌ TRADERS_DATA NOT found<br>";
    }
    
    if (strpos($content, 'data-sparkline') !== false) {
        echo "✅ Sparkline data attributes found<br>";
    } else {
        echo "❌ Sparkline data attributes NOT found<br>";
    }
} else {
    echo "❌ traders.php does NOT exist<br>";
}

echo "<hr>";

// Check layout
$layoutFile = __DIR__ . '/../views/layouts/app.php';
if (file_exists($layoutFile)) {
    echo "✅ app.php layout exists<br>";
    echo "Last modified: " . date('Y-m-d H:i:s', filemtime($layoutFile)) . "<br>";
    
    $content = file_get_contents($layoutFile);
    if (strpos($content, 'traders-modern.css') !== false) {
        echo "✅ traders-modern.css found in layout<br>";
    } else {
        echo "❌ traders-modern.css NOT in layout<br>";
    }
} else {
    echo "❌ app.php layout does NOT exist<br>";
}

echo "<hr>";

// Check CSS file
$cssFile = __DIR__ . '/assets/css/traders-modern.css';
if (file_exists($cssFile)) {
    echo "✅ traders-modern.css file exists<br>";
    echo "Size: " . number_format(filesize($cssFile)) . " bytes<br>";
} else {
    echo "❌ traders-modern.css file does NOT exist<br>";
}

// Check JS files
$jsFile1 = __DIR__ . '/assets/js/sparkline.js';
if (file_exists($jsFile1)) {
    echo "✅ sparkline.js file exists<br>";
    echo "Size: " . number_format(filesize($jsFile1)) . " bytes<br>";
} else {
    echo "❌ sparkline.js file does NOT exist<br>";
}

$jsFile2 = __DIR__ . '/assets/js/traders.js';
if (file_exists($jsFile2)) {
    echo "✅ traders.js file exists<br>";
    echo "Size: " . number_format(filesize($jsFile2)) . " bytes<br>";
} else {
    echo "❌ traders.js file does NOT exist<br>";
}

echo "<hr>";
echo "<p><a href='/apextrade/apextrade-php-frontend/public/traders'>Go to traders page</a></p>";
