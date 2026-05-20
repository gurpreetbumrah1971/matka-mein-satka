<?php
mysqli_report(MYSQLI_REPORT_OFF);

$dbConfig = [
    "host" => getenv("DB_HOST") ?: "localhost",
    "user" => getenv("DB_USER") ?: "root",
    "password" => getenv("DB_PASSWORD") ?: "",
    "database" => getenv("DB_NAME") ?: "game_db",
];

$localConfig = __DIR__ . "/db_config.php";
if (is_file($localConfig)) {
    $override = require $localConfig;
    if (is_array($override)) {
        $dbConfig = array_merge($dbConfig, $override);
    }
}

$conn = @new mysqli(
    $dbConfig["host"],
    $dbConfig["user"],
    $dbConfig["password"],
    $dbConfig["database"]
);

if ($conn->connect_error) {
    http_response_code(500);
    error_log("Database connection failed: " . $conn->connect_error);
    die("Database connection failed. Please check the server database settings.");
}

if (!$conn->set_charset("utf8mb4")) {
    error_log("Database charset error: " . $conn->error);
}

define("GAME_DURATION_SECONDS", 2 * 60);

function db_fail($message, $detail = "")
{
    http_response_code(500);
    if ($detail !== "") {
        error_log($message . ": " . $detail);
    }
    die($message . ". Please check the server database setup.");
}

function db_query(mysqli $conn, $sql)
{
    $result = $conn->query($sql);
    if (!$result) {
        db_fail("Database query failed", $conn->error);
    }

    return $result;
}

function db_prepare(mysqli $conn, $sql)
{
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        db_fail("Database query failed", $conn->error . " | SQL: " . preg_replace("/\s+/", " ", trim($sql)));
    }

    return $stmt;
}

$schemaQueries = [
    "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        color VARCHAR(20) NOT NULL,
        start_time DATETIME NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_user_color (color)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    "CREATE TABLE IF NOT EXISTS user_blocks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        number INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_user_number (user_id, number),
        CONSTRAINT fk_user_blocks_user
            FOREIGN KEY (user_id) REFERENCES users(id)
            ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];

foreach ($schemaQueries as $schemaQuery) {
    db_query($conn, $schemaQuery);
}

function db_column_exists(mysqli $conn, $table, $column)
{
    $table = $conn->real_escape_string($table);
    $column = $conn->real_escape_string($column);
    $result = db_query($conn, "SHOW COLUMNS FROM `$table` LIKE '$column'");

    return $result->num_rows > 0;
}

function db_ensure_column(mysqli $conn, $table, $column, $definition)
{
    if (!db_column_exists($conn, $table, $column)) {
        db_query($conn, "ALTER TABLE `$table` ADD COLUMN `$column` $definition");
    }
}

db_ensure_column($conn, "users", "name", "VARCHAR(100) NOT NULL");
db_ensure_column($conn, "users", "color", "VARCHAR(20) NOT NULL");
db_ensure_column($conn, "users", "start_time", "DATETIME NOT NULL");
db_ensure_column($conn, "users", "created_at", "TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
db_ensure_column($conn, "user_blocks", "user_id", "INT NOT NULL");
db_ensure_column($conn, "user_blocks", "number", "INT NOT NULL");
db_ensure_column($conn, "user_blocks", "created_at", "TIMESTAMP DEFAULT CURRENT_TIMESTAMP");

function stmt_fetch_assoc(mysqli_stmt $stmt)
{
    if (method_exists($stmt, "get_result")) {
        $result = $stmt->get_result();
        return $result ? $result->fetch_assoc() : null;
    }

    $metadata = $stmt->result_metadata();
    if (!$metadata) {
        return null;
    }

    $row = [];
    $binds = [];
    while ($field = $metadata->fetch_field()) {
        $row[$field->name] = null;
        $binds[] = &$row[$field->name];
    }

    call_user_func_array([$stmt, "bind_result"], $binds);

    if (!$stmt->fetch()) {
        return null;
    }

    return array_map(static function ($value) {
        return $value;
    }, $row);
}

function stmt_fetch_all_assoc(mysqli_stmt $stmt)
{
    if (method_exists($stmt, "get_result")) {
        $result = $stmt->get_result();
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    $metadata = $stmt->result_metadata();
    if (!$metadata) {
        return [];
    }

    $row = [];
    $binds = [];
    while ($field = $metadata->fetch_field()) {
        $row[$field->name] = null;
        $binds[] = &$row[$field->name];
    }

    call_user_func_array([$stmt, "bind_result"], $binds);

    $rows = [];
    while ($stmt->fetch()) {
        $rows[] = array_map(static function ($value) {
            return $value;
        }, $row);
    }

    return $rows;
}
?>
