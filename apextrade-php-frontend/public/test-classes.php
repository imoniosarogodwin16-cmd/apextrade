<?php
// Test if all classes can be loaded

require_once __DIR__ . '/../src/autoload.php';

echo "<h1>Class Loading Test</h1>";

$classes = [
    'App\Core\CacheManager',
    'App\Services\AvatarService',
    'App\Services\TraderService',
    'App\Controllers\TradersController'
];

foreach ($classes as $class) {
    if (class_exists($class)) {
        echo "✅ <strong>$class</strong> - Found<br>";
    } else {
        echo "❌ <strong>$class</strong> - NOT FOUND<br>";
    }
}

echo "<hr>";
echo "<h2>Autoloader Paths</h2>";
echo "<pre>";
print_r([
    'Services' => __DIR__ . '/../src/Services/',
    'Core' => __DIR__ . '/../src/Core/',
    'Controllers' => __DIR__ . '/../src/Controllers/',
]);
echo "</pre>";

echo "<hr>";
echo "<h2>Test Instantiation</h2>";

try {
    $cache = new \App\Core\CacheManager();
    echo "✅ CacheManager instantiated<br>";
} catch (Exception $e) {
    echo "❌ CacheManager error: " . $e->getMessage() . "<br>";
}

try {
    $avatar = new \App\Services\AvatarService();
    echo "✅ AvatarService instantiated<br>";
} catch (Exception $e) {
    echo "❌ AvatarService error: " . $e->getMessage() . "<br>";
}

echo "<hr>";
echo "<p>If all tests pass, the classes are working correctly!</p>";
