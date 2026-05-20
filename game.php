<?php
session_start();
require_once "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

$userQuery = db_prepare($conn, "
    SELECT id, name, color, start_time, TIMESTAMPDIFF(SECOND, start_time, NOW()) AS elapsed_seconds
    FROM users
    WHERE id = ?
");
$userQuery->bind_param("i", $user_id);
$userQuery->execute();
$user = stmt_fetch_assoc($userQuery);

if (!$user) {
    session_destroy();
    header("Location: index.php");
    exit;
}

$game_duration = GAME_DURATION_SECONDS;
$time_elapsed = max(0, (int) $user["elapsed_seconds"]);
$time_left = max(0, min($game_duration, $game_duration - $time_elapsed));
$game_expired = $time_left <= 0;

if ($game_expired) {
    header("Location: submissions.php");
    exit;
}

$blockedNumbers = [];
$blockQuery = db_prepare($conn, "SELECT number FROM user_blocks WHERE user_id = ? ORDER BY number ASC");
$blockQuery->bind_param("i", $user_id);
$blockQuery->execute();
$result = stmt_fetch_all_assoc($blockQuery);

foreach ($result as $row) {
    $blockedNumbers[] = (int) $row["number"];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Game Board</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main>
        <header class="game-header">
            <h1>Welcome, <?php echo htmlspecialchars($user["name"], ENT_QUOTES, "UTF-8"); ?></h1>

            <p>Time Left: <span id="timer"><?php echo $time_left; ?> seconds</span></p>
            <p>Selected Numbers: <span id="selectedCount"><?php echo count($blockedNumbers); ?></span>/5</p>
        </header>

        <section class="board" aria-label="Number board">
            <?php for ($i = 120; $i <= 280; $i++): ?>
                <?php
                $isSelected = in_array($i, $blockedNumbers, true);
                $style = $isSelected ? "background-color: " . htmlspecialchars($user["color"], ENT_QUOTES, "UTF-8") . "; color: #fff;" : "";
                ?>
                <button
                    type="button"
                    class="circle <?php echo $isSelected ? "selected" : ""; ?>"
                    data-number="<?php echo $i; ?>"
                    style="<?php echo $style; ?>"
                    <?php echo $game_expired ? "disabled" : ""; ?>
                >
                    <?php echo $i; ?>
                </button>
            <?php endfor; ?>
        </section>
    </main>

    <script>
        const userColor = <?php echo json_encode($user["color"]); ?>;
        const gameExpired = false;
        const submissionsUrl = "submissions.php";
    </script>
    <script src="script.js"></script>
</body>
</html>
