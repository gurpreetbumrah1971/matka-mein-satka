<?php
session_start();
require_once "config.php";

$error = "";
$colorOptions = [
    "#ff4d4d" => "Red",
    "#4d79ff" => "Blue",
    "#28a745" => "Green",
    "#ff9800" => "Orange",
    "#9c27b0" => "Purple",
    "#00bcd4" => "Cyan",
    "#e91e63" => "Pink",
    "#795548" => "Brown",
    "#607d8b" => "Slate",
    "#ffc107" => "Amber",
    "#009688" => "Teal",
    "#3f51b5" => "Indigo",
    "#8bc34a" => "Lime",
    "#ff5722" => "Coral",
    "#111111" => "Black"
];

$takenColors = [];
$colorQuery = $conn->query("SELECT color FROM users");

while ($row = $colorQuery->fetch_assoc()) {
    $takenColors[] = $row["color"];
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $color = $_POST["color"] ?? "";

    if ($name === "" || !array_key_exists($color, $colorOptions)) {
        $error = "Please enter your name and choose a valid colour.";
    } elseif (in_array($color, $takenColors, true)) {
        $error = "This colour is already taken. Please choose another colour.";
    } else {
        $stmt = db_prepare($conn, "INSERT INTO users (name, color, start_time) VALUES (?, ?, NOW())");
        $stmt->bind_param("ss", $name, $color);

        if (!$stmt->execute()) {
            $error = "This colour is already taken. Please choose another colour.";
        } else {
            $_SESSION["user_id"] = $stmt->insert_id;
            $_SESSION["user_color"] = $color;

            header("Location: game.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Number Blocking Game</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="form-box">
        <h1>Start Game</h1>

        <?php if ($error !== ""): ?>
            <p class="error"><?php echo htmlspecialchars($error, ENT_QUOTES, "UTF-8"); ?></p>
        <?php endif; ?>

        <form method="POST">
            <input type="text" name="name" placeholder="Enter your name" maxlength="100" required>

            <fieldset class="color-options">
                <legend>Choose Colour</legend>

                <?php foreach ($colorOptions as $hex => $label): ?>
                    <?php $isTaken = in_array($hex, $takenColors, true); ?>
                    <label class="color-option <?php echo $isTaken ? "taken" : ""; ?>">
                        <input
                            type="radio"
                            name="color"
                            value="<?php echo htmlspecialchars($hex, ENT_QUOTES, "UTF-8"); ?>"
                            required
                            <?php echo $isTaken ? "disabled" : ""; ?>
                        >
                        <span class="color-swatch" style="background-color: <?php echo htmlspecialchars($hex, ENT_QUOTES, "UTF-8"); ?>;"></span>
                        <span><?php echo htmlspecialchars($label, ENT_QUOTES, "UTF-8"); ?></span>
                    </label>
                <?php endforeach; ?>
            </fieldset>

            <button type="submit">Proceed to Game</button>
        </form>
    </main>
</body>
</html>
