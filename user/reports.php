<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: ../user/index.php?error=unauthorized");
    exit();
}

require_once '../php/config.php';

$username = $_SESSION['username'];
$conn = getDBConnection();

$stmt = $conn->prepare("SELECT userID FROM user WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($userID);
$stmt->fetch();
$stmt->close();

// Fetch distinct batches ordered by prediction date
$stmt = $conn->prepare("
    SELECT prediction_batch_id, MIN(prediction_date) as batch_date 
    FROM predictions 
    WHERE userID = ? 
    GROUP BY prediction_batch_id 
    ORDER BY batch_date DESC
");
$stmt->bind_param("i", $userID);

$stmt->execute();
$result = $stmt->get_result();

$batches = [];
while ($row = $result->fetch_assoc()) {
    $batches[] = $row;
}
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Reports</title>
    <link rel="stylesheet" href="../static/css/userstyle.css" />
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
    <h2>Reports</h2>
    <?php if (empty($batches)): ?>
        <p>No predictions made yet.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($batches as $index => $batch): ?>
                <li style="margin-bottom: 10px">
                    <a href="view_report.php?batch=<?php echo urlencode($batch['prediction_batch_id']); ?>">
                        Batch <?php echo count($batches) - $index; ?> (<?php echo htmlspecialchars($batch['batch_date']); ?>)
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
</body>
</html>
