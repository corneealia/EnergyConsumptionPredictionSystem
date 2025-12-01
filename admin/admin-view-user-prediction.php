<?php
session_start();

if (!isset($_SESSION['adminID']) || empty($_SESSION['adminID'])) {
    // Session not started or invalid - redirect to login page
    header("Location: admin-login.html");
    exit();
}

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "energy_consumption";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (!isset($_GET['batch'], $_GET['userID'])) {
    die("Batch ID or User ID not specified.");
}

$batch_id = $_GET['batch'];
$userID = intval($_GET['userID']);

// Get username for display
$stmt = $conn->prepare("SELECT username FROM user WHERE userID = ?");
$stmt->bind_param("i", $userID);
$stmt->execute();
$stmt->bind_result($username);
if (!$stmt->fetch()) {
    die("User not found.");
}
$stmt->close();

// Verify the batch belongs to the user and get prediction_date
$stmt = $conn->prepare("SELECT prediction_date FROM predictions WHERE prediction_batch_id = ? AND userID = ? LIMIT 1");
$stmt->bind_param("si", $batch_id, $userID);
$stmt->execute();
$stmt->bind_result($prediction_date);
if (!$stmt->fetch()) {
    die("Invalid batch or access denied.");
}
$stmt->close();

// Fetch all predictions for this batch
$stmt = $conn->prepare("SELECT year, oil_prediction, coal_prediction, gas_prediction FROM predictions WHERE prediction_batch_id = ? ORDER BY year ASC");
$stmt->bind_param("s", $batch_id);
$stmt->execute();
$result = $stmt->get_result();

$predictions = [];
while ($row = $result->fetch_assoc()) {
    $predictions[] = $row;
}
$stmt->close();

// Fetch user input on energy consumption that triggered this batch
$stmt = $conn->prepare("
    SELECT year, oil_consumption, coal_consumption, gas_consumption, submission_date 
    FROM user_energy_consumption 
    WHERE userID = ? AND submission_date <= ? 
    ORDER BY submission_date DESC LIMIT 1
");
$stmt->bind_param("is", $userID, $prediction_date);
$stmt->execute();
$stmt->bind_result($input_year, $oil_input, $coal_input, $gas_input, $submission_date);
$stmt->fetch();
$stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Batch Report - <?php echo htmlspecialchars($batch_id); ?></title>
    <link rel="stylesheet" href="../static/css/adminstyle.css"/>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

</head>
<body>
<nav class="navbar">
    <div class="navbar-brand">Energy Forecasting - Admin</div>
    <ul class="navbar-nav">
        <li><a href="admin-home.php">Home</a></li>
        <li><a href="admin-predictions.php">Predictions</a></li>
        <li><a href="admin-manage-users.php">Manage Users</a></li>
        <li><a href="admin-my-profile.php">My Profile</a></li>
        <li><a href="../php/logout.php">Logout</a></li>
    </ul>
</nav>

<div class="container">
    <h2>Batch Report Details for User: <?php echo htmlspecialchars($username); ?></h2>

    <h3>Batch Info</h3>
    <ul>
        <li><strong>Batch ID:</strong> <?php echo htmlspecialchars($batch_id); ?></li>
        <li><strong>Prediction Date:</strong> <?php echo htmlspecialchars($prediction_date); ?></li>
        <li><strong>Submission Date:</strong> <?php echo htmlspecialchars($submission_date); ?></li>
    </ul>

    <h3>User Energy Consumption Input</h3>
    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>Year</th>
                <th>Oil Consumption (TwH)</th>
                <th>Coal Consumption (TwH)</th>
                <th>Gas Consumption (TwH)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><?php echo htmlspecialchars($input_year); ?></td>
                <td><?php echo number_format($oil_input, 2); ?></td>
                <td><?php echo number_format($coal_input, 2); ?></td>
                <td><?php echo number_format($gas_input, 2); ?></td>
            </tr>
        </tbody>
    </table>

    <h3>Prediction Results</h3>
    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>Year</th>
                <th>Oil Prediction (TwH)</th>
                <th>Coal Prediction (TwH)</th>
                <th>Gas Prediction (TwH)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($predictions as $p): ?>
                <tr>
                    <td><?php echo htmlspecialchars($p['year']); ?></td>
                    <td><?php echo number_format($p['oil_prediction'], 2); ?></td>
                    <td><?php echo number_format($p['coal_prediction'], 2); ?></td>
                    <td><?php echo number_format($p['gas_prediction'], 2); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <br>
    <h3>Visualised Predictions</h3>
    <canvas id="adminPredictionChart" height="120"></canvas>


    <!-- <p><a href="admin-user-predictions.php?userID=<?php echo $userID; ?>">← Back to User Predictions</a></p> -->
    <p><a href="admin-user-predictions.php?userID=<?php echo $userID; ?>" class="btn-secondary">Back</a></p>

</div>

<script>
const ctx = document.getElementById('adminPredictionChart').getContext('2d');

const years = <?php echo json_encode(array_column($predictions, 'year')); ?>;
const oil = <?php echo json_encode(array_map(fn($p) => floatval($p['oil_prediction']), $predictions)); ?>;
const coal = <?php echo json_encode(array_map(fn($p) => floatval($p['coal_prediction']), $predictions)); ?>;
const gas = <?php echo json_encode(array_map(fn($p) => floatval($p['gas_prediction']), $predictions)); ?>;

new Chart(ctx, {
    type: 'line',
    data: {
        labels: years,
        datasets: [
            {
                label: 'Oil',
                data: oil,
                borderColor: 'rgba(255,99,132,1)',
                backgroundColor: 'rgba(255,99,132,0.2)',
                fill: false,
                tension: 0.3
            },
            {
                label: 'Coal',
                data: coal,
                borderColor: 'rgba(54,162,235,1)',
                backgroundColor: 'rgba(54,162,235,0.2)',
                fill: false,
                tension: 0.3
            },
            {
                label: 'Gas',
                data: gas,
                borderColor: 'rgba(255,206,86,1)',
                backgroundColor: 'rgba(255,206,86,0.2)',
                fill: false,
                tension: 0.3
            }
        ]
    },
    options: {
        responsive: true,
        plugins: {
            title: {
                display: true,
                text: 'Energy Prediction Overview (TwH)'
            }
        },
        scales: {
            x: {
                title: {
                    display: true,
                    text: 'Year'
                }
            },
            y: {
                title: {
                    display: true,
                    text: 'TwH'
                },
                beginAtZero: false
            }
        }
    }
});
</script>


</body>
</html>
