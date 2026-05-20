<?php
require_once "config.php";

$query = "
    SELECT
        u.id,
        u.name,
        u.color,
        u.start_time,
        u.created_at,
        TIMESTAMPDIFF(SECOND, u.start_time, NOW()) AS elapsed_seconds,
        COUNT(ub.id) AS selected_count,
        GROUP_CONCAT(ub.number ORDER BY ub.number ASC SEPARATOR ',') AS selected_numbers
    FROM users u
    LEFT JOIN user_blocks ub ON ub.user_id = u.id
    GROUP BY u.id, u.name, u.color, u.start_time, u.created_at
    ORDER BY u.id DESC
";

$result = db_query($conn, $query);
$users = [];

while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Submissions</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="admin-page">
        <header class="admin-header">
            <div>
                <h1>Admin Submissions</h1>
                <p class="muted">Total Users: <?php echo count($users); ?></p>
            </div>
            <a class="admin-link" href="index.php">Start Game</a>
        </header>

        <section class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Colour</th>
                        <th>Status</th>
                        <th>Selected</th>
                        <th>Submissions</th>
                        <th>Started</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($users) === 0): ?>
                        <tr>
                            <td colspan="6" class="admin-empty">No users found.</td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($users as $user): ?>
                        <?php
                        $elapsed = max(0, (int) $user["elapsed_seconds"]);
                        $timeLeft = max(0, GAME_DURATION_SECONDS - $elapsed);
                        $isExpired = $timeLeft <= 0;
                        $numbers = $user["selected_numbers"] ? explode(",", $user["selected_numbers"]) : [];
                        ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($user["name"], ENT_QUOTES, "UTF-8"); ?></strong>
                                <span class="admin-user-id">#<?php echo (int) $user["id"]; ?></span>
                            </td>
                            <td>
                                <span class="admin-color">
                                    <span class="color-swatch" style="background-color: <?php echo htmlspecialchars($user["color"], ENT_QUOTES, "UTF-8"); ?>;"></span>
                                    <?php echo htmlspecialchars($user["color"], ENT_QUOTES, "UTF-8"); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($isExpired): ?>
                                    <span class="status-pill expired-pill">Expired</span>
                                <?php else: ?>
                                    <span class="status-pill active-pill"><?php echo $timeLeft; ?> seconds left</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo (int) $user["selected_count"]; ?>/5</td>
                            <td>
                                <?php if (count($numbers) === 0): ?>
                                    <span class="muted">None</span>
                                <?php else: ?>
                                    <div class="admin-number-list">
                                        <?php foreach ($numbers as $number): ?>
                                            <span
                                                class="admin-number"
                                                style="background-color: <?php echo htmlspecialchars($user["color"], ENT_QUOTES, "UTF-8"); ?>;"
                                            >
                                                <?php echo (int) $number; ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($user["start_time"], ENT_QUOTES, "UTF-8"); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>
</body>
</html>
