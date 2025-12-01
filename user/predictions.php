<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: ../user/index.php?error=unauthorized");
    exit();
}

require_once '../php/config.php';  // Your DB connection file

$username = $_SESSION['username'];
$conn = getDBConnection();

// Get userID from username
$stmt = $conn->prepare("SELECT userID FROM user WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($userID);
$stmt->fetch();
$stmt->close();

$latest_batch_id = null;
$latest_prediction_date = null;

// Get latest prediction batch for this user
$stmt = $conn->prepare("SELECT prediction_batch_id, prediction_date FROM predictions WHERE userID = ? ORDER BY prediction_date DESC LIMIT 1");
$stmt->bind_param("i", $userID);
$stmt->execute();
$stmt->bind_result($latest_batch_id, $latest_prediction_date);
$stmt->fetch();
$stmt->close();

$predictions = [];
$input_data = [];

if ($latest_batch_id) {
    // Fetch predictions for the latest batch
    $stmt = $conn->prepare("SELECT year, oil_prediction, coal_prediction, gas_prediction FROM predictions WHERE prediction_batch_id = ? ORDER BY year ASC");
    $stmt->bind_param("s", $latest_batch_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $predictions[] = $row;
    }
    $stmt->close();

    // Fetch user input data closest to or before the prediction date
    $stmt = $conn->prepare("SELECT year, oil_consumption, coal_consumption, gas_consumption FROM user_energy_consumption WHERE userID = ? AND submission_date <= ? ORDER BY submission_date DESC LIMIT 1");
    $stmt->bind_param("is", $userID, $latest_prediction_date);
    $stmt->execute();
    $stmt->bind_result($input_year, $oil_input, $coal_input, $gas_input);
    $stmt->fetch();
    $stmt->close();

    $input_data = [
        'year' => $input_year,
        'oil' => $oil_input,
        'coal' => $coal_input,
        'gas' => $gas_input,
    ];
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Predictions</title>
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
    <h2>Predictions</h2>

    <?php if (!$latest_batch_id): ?>
        <p><strong>No latest predictions made.</strong></p>
    <?php else: ?>
        <h3>Your Latest Predictions (Batch ID: <?php echo htmlspecialchars($latest_batch_id); ?>)</h3>
        <canvas id="energyChart" width="800" height="400"></canvas>

        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            const ctx = document.getElementById('energyChart').getContext('2d');

            const predictionYears = <?php echo json_encode(array_column($predictions, 'year')); ?>;
            const oilPredictions = <?php echo json_encode(array_map(fn($p) => floatval($p['oil_prediction']), $predictions)); ?>;
            const coalPredictions = <?php echo json_encode(array_map(fn($p) => floatval($p['coal_prediction']), $predictions)); ?>;
            const gasPredictions = <?php echo json_encode(array_map(fn($p) => floatval($p['gas_prediction']), $predictions)); ?>;

            const userInputYear = <?php echo json_encode($input_data['year'] ?? null); ?>;
            const oilInput = <?php echo json_encode(floatval($input_data['oil'] ?? 0)); ?>;
            const coalInput = <?php echo json_encode(floatval($input_data['coal'] ?? 0)); ?>;
            const gasInput = <?php echo json_encode(floatval($input_data['gas'] ?? 0)); ?>;

            // Combine years for labels, input year first if exists
            let labels = userInputYear ? [userInputYear, ...predictionYears] : predictionYears;

            // Combine data for user input + predictions
            let oilData = userInputYear ? [oilInput, ...oilPredictions] : oilPredictions;
            let coalData = userInputYear ? [coalInput, ...coalPredictions] : coalPredictions;
            let gasData = userInputYear ? [gasInput, ...gasPredictions] : gasPredictions;

            const energyChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Oil Consumption',
                            data: oilData,
                            borderColor: 'rgba(255, 99, 132, 1)',
                            backgroundColor: 'rgba(255, 99, 132, 0.2)',
                            fill: false,
                            tension: 0.1
                        },
                        {
                            label: 'Coal Consumption',
                            data: coalData,
                            borderColor: 'rgba(54, 162, 235, 1)',
                            backgroundColor: 'rgba(54, 162, 235, 0.2)',
                            fill: false,
                            tension: 0.1
                        },
                        {
                            label: 'Gas Consumption',
                            data: gasData,
                            borderColor: 'rgba(255, 206, 86, 1)',
                            backgroundColor: 'rgba(255, 206, 86, 0.2)',
                            fill: false,
                            tension: 0.1
                        }
                    ]
                },
                options: {
                    responsive: true,
                    scales: {
                        x: {
                            title: { display: true, text: 'Year' }
                        },
                        y: {
                            title: { display: true, text: 'Energy Consumption (TwH)' },
                            beginAtZero: true
                        }
                    }
                }
            });
        </script>
    <?php endif; ?>
    <p>Click the button below to make predictions.</p>
    <a href="make_predictions.php" class="btn-primary">Make Predictions</a>
    <!-- <p>Try this Simulation feature!</p>
    <a href="simulate_prediction.php" class="btn-primary">Try Simulation</a> -->
</div>
</body>
</html>
