<?php
// Simple routing debug test - access this directly to see routing variables

echo "<h1>Routing Debug Test</h1>";
echo "<pre>";
echo "REQUEST_URI: " . $_SERVER['REQUEST_URI'] . "\n";
echo "SCRIPT_NAME: " . $_SERVER['SCRIPT_NAME'] . "\n";
echo "PHP_SELF: " . $_SERVER['PHP_SELF'] . "\n";
echo "DOCUMENT_ROOT: " . $_SERVER['DOCUMENT_ROOT'] . "\n";
echo "\n";

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
echo "Parsed URI: $uri\n";

$scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
echo "Script Dir: $scriptDir\n";

if ($scriptDir !== '' && strpos($uri, $scriptDir) === 0) {
    $cleanUri = substr($uri, strlen($scriptDir));
    echo "Clean URI after stripping: $cleanUri\n";
} else {
    echo "No stripping needed\n";
    $cleanUri = $uri;
}

echo "\n\nFinal URI that would be sent to router: " . (empty($cleanUri) ? '/' : $cleanUri);
echo "</pre>";
