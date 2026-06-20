<?php
/**
 * ApexTrade Setup & Diagnostics
 * 
 * This file helps diagnose and recover from deployment issues.
 * It can be accessed directly at: https://osas.infinityfree.me/setup.php
 */

echo "<!DOCTYPE html><html><head><title>ApexTrade Setup</title>";
echo "<style>body { font-family: Arial; margin: 20px; } .pass { color: green; } .fail { color: red; } .warn { color: orange; } pre { background: #f0f0f0; padding: 10px; overflow-x: auto; }</style>";
echo "</head><body>";

echo "<h1>⚙️ ApexTrade Setup & Diagnostics</h1>";

// ============ ENVIRONMENT CHECK ============
echo "<h2>1️⃣ Environment Configuration</h2>";

echo "<p>Script Location: " . __FILE__ . "</p>";
echo "<p>PHP Version: " . phpversion() . "</p>";
echo "<p>Server Software: " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') . "</p>";

// ============ .ENV FILE CHECK ============
echo "<h2>2️⃣ .env File Check</h2>";

$envPath = dirname(__DIR__) . '/.env';
echo "<p><strong>.env Path:</strong> $envPath</p>";

if (!file_exists($envPath)) {
    echo "<p class='fail'>❌ .env file NOT found</p>";
    echo "<p>This file must exist at: <code>$envPath</code></p>";
    echo "<p>The .env file should have been uploaded to the parent directory, not inside public_html/</p>";
} else {
    echo "<p class='pass'>✅ .env file exists</p>";
    
    if (!is_readable($envPath)) {
        echo "<p class='fail'>❌ .env is NOT readable (permission issue)</p>";
    } else {
        echo "<p class='pass'>✅ .env is readable</p>";
        
        // Read and display environment variables
        echo "<h3>Environment Variables Found:</h3>";
        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        echo "<pre>";
        foreach ($lines as $line) {
            // Mask passwords
            if (stripos($line, 'PASSWORD') !== false || stripos($line, 'SECRET') !== false || stripos($line, 'KEY') !== false) {
                $line = preg_replace('/=.*/', '=***HIDDEN***', $line);
            }
            echo htmlspecialchars($line) . "\n";
        }
        echo "</pre>";
    }
}

// ============ PARSE ENV AND LOAD VARIABLES ============
echo "<h2>3️⃣ Parse .env Variables</h2>";

function loadEnv($path) {
    if (!file_exists($path)) {
        return [];
    }
    
    $env = [];
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            
            // Remove quotes
            if (preg_match('/^"(.*)"$/', $value, $matches)) {
                $value = $matches[1];
            } elseif (preg_match("/^'(.*)'$/", $value, $matches)) {
                $value = $matches[1];
            }
            
            $env[$key] = $value;
            $_ENV[$key] = $value;
            putenv("$key=$value");
        }
    }
    
    return $env;
}

$env = loadEnv($envPath);

if (empty($env)) {
    echo "<p class='fail'>❌ No environment variables loaded</p>";
} else {
    echo "<p class='pass'>✅ " . count($env) . " environment variables loaded</p>";
    
    // Display critical variables (masked)
    echo "<h3>Critical Variables:</h3>";
    $critical = ['APP_NAME', 'APP_URL', 'DB_HOST', 'DB_DATABASE', 'DB_USERNAME', 'API_BASE_URL'];
    echo "<ul>";
    foreach ($critical as $var) {
        $value = $env[$var] ?? 'NOT SET';
        if ($var === 'DB_PASSWORD' || $var === 'DB_USERNAME' || stripos($var, 'SECRET') !== false || stripos($var, 'KEY') !== false) {
            $value = '***HIDDEN***';
        }
        $status = ($value !== 'NOT SET') ? 'pass' : 'fail';
        echo "<li class='$status'>$var: $value</li>";
    }
    echo "</ul>";
}

// ============ DATABASE CONNECTION TEST ============
echo "<h2>4️⃣ Database Connection Test</h2>";

if (isset($env['DB_HOST']) && isset($env['DB_DATABASE']) && isset($env['DB_USERNAME'])) {
    echo "<p>Attempting to connect to: " . htmlspecialchars($env['DB_HOST']) . " / " . htmlspecialchars($env['DB_DATABASE']) . "</p>";
    
    try {
        $dsn = 'mysql:host=' . $env['DB_HOST'] . ';dbname=' . $env['DB_DATABASE'] . ';charset=utf8mb4';
        $pdo = new PDO(
            $dsn,
            $env['DB_USERNAME'],
            $env['DB_PASSWORD'] ?? '',
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 5
            ]
        );
        echo "<p class='pass'>✅ Database connection successful!</p>";
        
        // Get database version
        $result = $pdo->query('SELECT VERSION()');
        $version = $result->fetch(PDO::FETCH_NUM)[0];
        echo "<p>MySQL Version: " . htmlspecialchars($version) . "</p>";
        
        // Check if tables exist
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        if (count($tables) > 0) {
            echo "<p class='pass'>✅ Database has " . count($tables) . " tables</p>";
            echo "<pre>" . htmlspecialchars(implode("\n", $tables)) . "</pre>";
        } else {
            echo "<p class='warn'>⚠️ Database exists but is empty - you may need to import the schema</p>";
        }
        
    } catch (PDOException $e) {
        echo "<p class='fail'>❌ Database connection failed</p>";
        echo "<p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    }
} else {
    echo "<p class='fail'>❌ Database configuration incomplete in .env</p>";
}

// ============ REQUIRED FILES CHECK ============
echo "<h2>5️⃣ Required Application Files</h2>";

$appRoot = dirname(__DIR__);
$requiredFiles = [
    'src/autoload.php' => 'PSR-4 Autoloader',
    'config/config.php' => 'Application Configuration',
    'src/Core/Router.php' => 'Router Class',
    'src/Core/Session.php' => 'Session Manager',
    'src/Controllers/AuthController.php' => 'Auth Controller',
    'views/layouts/app.php' => 'App Layout',
];

$allFound = true;
echo "<ul>";
foreach ($requiredFiles as $file => $desc) {
    $fullPath = $appRoot . '/' . $file;
    if (file_exists($fullPath)) {
        echo "<li class='pass'>✅ $file - $desc</li>";
    } else {
        echo "<li class='fail'>❌ $file - $desc (NOT FOUND)</li>";
        $allFound = false;
    }
}
echo "</ul>";

// ============ RECOMMENDATIONS ============
echo "<h2>6️⃣ Next Steps</h2>";

if (!file_exists($envPath)) {
    echo "<p class='warn'><strong>ACTION REQUIRED:</strong> Upload the .env file to " . htmlspecialchars($appRoot . '/.env') . "</p>";
    echo "<p>The .env file should be in the root application directory, NOT in public_html/public/</p>";
    echo "<p>If uploading through InfinityFree file manager:</p>";
    echo "<ol>";
    echo "<li>Navigate to htdocs/life/ directory</li>";
    echo "<li>Upload the .env file to this location</li>";
    echo "<li>Ensure file permissions are set to 644 or 755</li>";
    echo "</ol>";
} else if (empty($env)) {
    echo "<p class='fail'><strong>ACTION REQUIRED:</strong> .env file exists but cannot be parsed</p>";
    echo "<p>Check that the file has proper KEY=VALUE format, one per line</p>";
} else {
    echo "<p class='pass'>✅ Configuration looks good!</p>";
    
    if ($allFound) {
        echo "<p class='pass'>✅ All required application files are present</p>";
        echo "<p><a href='/index.php'>Try accessing the application →</a></p>";
    } else {
        echo "<p class='fail'>⚠️ Some required files are missing - the application may not work correctly</p>";
    }
}

echo "<hr>";
echo "<p><small>Last updated: " . date('Y-m-d H:i:s') . "</small></p>";
echo "</body></html>";
?>
