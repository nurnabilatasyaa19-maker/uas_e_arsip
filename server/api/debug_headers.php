<?php
header('Content-Type: text/plain');

echo "=== Headers ===\n";
$headers = getallheaders();
foreach ($headers as $name => $value) {
    echo "$name: $value\n";
}

echo "\n=== \$_GET ===\n";
print_r($_GET);

echo "\n=== \$_SERVER ===\n";
foreach ($_SERVER as $name => $value) {
    if (strpos($name, 'HTTP_') === 0 || $name === 'create_categoryREQUEST_URI' || $name === 'REDIRECT_HTTP_AUTHORIZATION') {
        echo "$name: $value\n";
    }
}

echo "\n=== Authorization Checks ===\n";
$auth = null;
if (isset($headers['Authorization'])) {
    $auth = $headers['Authorization'];
    echo "Authorization found in headers: $auth\n";
} elseif (isset($_SERVER['HTTP_AUTHORIZATION'])) {
    $auth = $_SERVER['HTTP_AUTHORIZATION'];
    echo "Authorization found in HTTP_AUTHORIZATION: $auth\n";
} else {
    echo "Authorization header NOT FOUND\n";
}
