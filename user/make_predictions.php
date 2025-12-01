<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: ../user/index.php?error=unauthorized");
    exit();
}

$username = $_SESSION['username'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Make Predictions</title>
    <link rel="stylesheet" href="../static/css/userstyle.css">

</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">Energy Forecasting</div>
        <ul class="navbar-nav">
            <li><a>Hi, <?php echo htmlspecialchars($username); ?>!</a></li>
            <li><a href="home.php">Home</a></li>
            <li><a href="predictions.php">Predictions</a></li>
            <li><a href="reports.php">Reports</a></li>
            <li><a href="profile.php">Profile</a></li>
            <li><a href="../php/logout.php">Logout</a></li>
        </ul>
    </nav>
    <div class="container">
        <h2>Make Predictions</h2>
        <form id="predictionForm" method="POST" action="../php/run_prediction.php">
            <div class="form-group">
                <label for="oil">Oil (TwH)</label>
                <input type="number" id="oil" name="oil" required>
            </div>
            <div class="form-group">
                <label for="coal">Coal (TwH)</label>
                <input type="number" id="coal" name="coal" required>
            </div>
            <div class="form-group">
                <label for="gas">Gas (TwH)</label>
                <input type="number" id="gas" name="gas" required>
            </div>
            <div class="form-group">
                <label for="years">Number of Years (1-5)</label>
                <input type="number" id="years" name="years" min="1" max="5" required>
            </div>
            <button type="submit" class="btn-primary">Predict</button>
            <button type="button" class="btn-secondary" onclick="window.location.href='predictions.php'">Cancel</button>
        </form>
    </div>
</body>
</html>