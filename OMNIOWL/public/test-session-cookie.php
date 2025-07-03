<?php
session_start();

// Set a test session variable
$_SESSION['test'] = 'Session Test Value';

echo "Session variable set. Check if a cookie is received in the browser.";
echo "<br>Session ID: " . session_id();
echo "<br>Session Data: " . print_r($_SESSION, true);

// Output headers for debugging
echo "<br><br>Response Headers (for debugging):<br>";
foreach (headers_list() as $header) {
	echo $header . "<br>";
}
