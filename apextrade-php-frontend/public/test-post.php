<?php
echo "<h1>POST Request Test</h1>";

echo "<h2>Current Request:</h2>";
echo "<pre>";
echo "Method: " . $_SERVER['REQUEST_METHOD'] . "\n";
echo "URI: " . $_SERVER['REQUEST_URI'] . "\n";
echo "Script: " . $_SERVER['SCRIPT_NAME'] . "\n";
echo "</pre>";

echo "<h2>Test Form (should post to /login):</h2>";
?>
<form method="POST" action="/apextrade/apextrade-php-frontend/public/login">
    <input type="text" name="email" placeholder="your@email.com" value="">
    <input type="password" name="password" placeholder="Your Password" value="">
    <button type="submit">Submit POST to /login</button>
</form>

<h2>POST Data Received:</h2>
<pre>
<?php print_r($_POST); ?>
</pre>
