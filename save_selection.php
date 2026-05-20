<?php
session_start();
require_once "config.php";

header("Content-Type: application/json");

if (!isset($_SESSION["user_id"])) {
    echo json_encode([
        "status" => "error",
        "message" => "User not logged in"
    ]);
    exit;
}

$user_id = (int) $_SESSION["user_id"];
$number = filter_input(INPUT_POST, "number", FILTER_VALIDATE_INT);

if ($number === false || $number === null || $number < 120 || $number > 280) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid number"
    ]);
    exit;
}

$userQuery = db_prepare($conn, "
    SELECT start_time, TIMESTAMPDIFF(SECOND, start_time, NOW()) AS elapsed_seconds
    FROM users
    WHERE id = ?
");
$userQuery->bind_param("i", $user_id);
$userQuery->execute();
$user = stmt_fetch_assoc($userQuery);

if (!$user) {
    echo json_encode([
        "status" => "error",
        "message" => "User not found"
    ]);
    exit;
}

if ((int) $user["elapsed_seconds"] >= GAME_DURATION_SECONDS) {
    echo json_encode([
        "status" => "expired",
        "message" => "Game time is over"
    ]);
    exit;
}

$checkQuery = db_prepare($conn, "SELECT id FROM user_blocks WHERE user_id = ? AND number = ?");
$checkQuery->bind_param("ii", $user_id, $number);
$checkQuery->execute();
$existing = stmt_fetch_all_assoc($checkQuery);

if (count($existing) > 0) {
    $deleteQuery = db_prepare($conn, "DELETE FROM user_blocks WHERE user_id = ? AND number = ?");
    $deleteQuery->bind_param("ii", $user_id, $number);
    $deleteQuery->execute();

    $action = "unblocked";
} else {
    $countQuery = db_prepare($conn, "SELECT COUNT(*) AS total FROM user_blocks WHERE user_id = ?");
    $countQuery->bind_param("i", $user_id);
    $countQuery->execute();
    $countRow = stmt_fetch_assoc($countQuery);
    $count = (int) $countRow["total"];

    if ($count >= 5) {
        echo json_encode([
            "status" => "limit",
            "message" => "You can block maximum 5 numbers"
        ]);
        exit;
    }

    $insertQuery = db_prepare($conn, "INSERT INTO user_blocks (user_id, number) VALUES (?, ?)");
    $insertQuery->bind_param("ii", $user_id, $number);
    $insertQuery->execute();

    $action = "blocked";
}

$countQuery = db_prepare($conn, "SELECT COUNT(*) AS total FROM user_blocks WHERE user_id = ?");
$countQuery->bind_param("i", $user_id);
$countQuery->execute();
$countRow = stmt_fetch_assoc($countQuery);
$totalSelected = (int) $countRow["total"];

echo json_encode([
    "status" => "success",
    "action" => $action,
    "selected_count" => $totalSelected
]);
?>
