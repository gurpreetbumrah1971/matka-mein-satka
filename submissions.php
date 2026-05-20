<?php
session_start();
require_once "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

$userQuery = db_prepare($conn, "SELECT id, name, color, start_time FROM users WHERE id = ?");
$userQuery->bind_param("i", $user_id);
$userQuery->execute();
$user = stmt_fetch_assoc($userQuery);

if (!$user) {
    session_destroy();
    header("Location: index.php");
    exit;
}

$blockQuery = db_prepare($conn, "SELECT number, created_at FROM user_blocks WHERE user_id = ? ORDER BY number ASC");
$blockQuery->bind_param("i", $user_id);
$blockQuery->execute();
$submissions = stmt_fetch_all_assoc($blockQuery);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Submissions</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="submissions-page">
        <section class="submissions-box">
            <h1>Your Submissions</h1>
            <p class="muted">Name: <?php echo htmlspecialchars($user["name"], ENT_QUOTES, "UTF-8"); ?></p>

            <?php if (count($submissions) === 0): ?>
                <p class="empty-state">No numbers were selected.</p>
            <?php else: ?>
                <div class="submission-list" aria-label="Selected numbers">
                    <?php foreach ($submissions as $submission): ?>
                        <span
                            class="submission-number"
                            style="background-color: <?php echo htmlspecialchars($user["color"], ENT_QUOTES, "UTF-8"); ?>;"
                        >
                            <?php echo (int) $submission["number"]; ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
