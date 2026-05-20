<?php
mysqli_report(MYSQLI_REPORT_OFF);

$configPath = __DIR__ . "/db_config.php";

header("Content-Type: text/plain; charset=UTF-8");

if (!is_file($configPath)) {
    http_response_code(500);
    echo "db_config.php: missing\n";
    echo "Expected path: " . $configPath . "\n";
    exit;
}

$config = require $configPath;

if (!is_array($config)) {
    http_response_code(500);
    echo "db_config.php: invalid return value\n";
    exit;
}

$host = $config["host"] ?? "";
$user = $config["user"] ?? "";
$password = $config["password"] ?? "";
$database = $config["database"] ?? "";

echo "db_config.php: found\n";
echo "host: " . ($host !== "" ? $host : "missing") . "\n";
echo "user: " . ($user !== "" ? $user : "missing") . "\n";
echo "database: " . ($database !== "" ? $database : "missing") . "\n";

$conn = @new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    http_response_code(500);
    echo "connection: failed\n";
    echo "mysql_error: " . $conn->connect_error . "\n";
    exit;
}

echo "connection: ok\n";
$conn->close();
?>
