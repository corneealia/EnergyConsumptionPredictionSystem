<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: ../user/index.php?error=unauthorized");
    exit();
}

require_once '../php/config.php';

$username = $_SESSION['username'];
$conn = getDBConnection();

if (!isset($_GET['batch'])) {
    die("Batch ID not specified.");
}

$batch_id = $_GET['batch'];

// Get userID
$stmt = $conn->prepare("SELECT userID FROM user WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($userID);
$stmt->fetch();
$stmt->close();

// Verify if the batch belongs to the user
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

// Fetch user input energy consumption that triggered this batch


// Get the input year from the first prediction 
$year = $predictions[0]['year'];

$stmt = $conn->prepare("
    SELECT year, oil_consumption, coal_consumption, gas_consumption, submission_date
    FROM user_energy_consumption 
    WHERE userID = ? AND submission_date <= ? 
    ORDER BY submission_date DESC 
    LIMIT 1
");
$stmt->bind_param("is", $userID, $prediction_date);
$stmt->execute();
$stmt->bind_result($input_year, $oil_input, $coal_input, $gas_input, $submission_date);
$hasInput = $stmt->fetch();
$stmt->close();


$conn->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Batch Report - <?php echo htmlspecialchars($batch_id); ?></title>
    <link rel="stylesheet" href="../static/css/userstyle.css"/>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
    <h2>Batch Report Details</h2>

    <h3>Batch Info</h3>
    <ul>
        <li><strong>Batch ID:</strong> <?php echo htmlspecialchars($batch_id); ?></li>
        <li><strong>Prediction Date:</strong> <?php echo htmlspecialchars($prediction_date); ?></li>
        <li><strong>Submission Date:</strong> <?php echo htmlspecialchars($submission_date); ?></li>
    </ul>

        <div class="report-flex">
        <!-- Tables on the left -->
        <div class="report-tables">
            <h3>User Energy Consumption Input</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>Year</th>
                        <th>Oil (TwH)</th>
                        <th>Coal (TwH)</th>
                        <th>Gas (TwH)</th>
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
            <table class="table">
                <thead>
                    <tr>
                        <th>Year</th>
                        <th>Oil Prediction</th>
                        <th>Coal Prediction</th>
                        <th>Gas Prediction</th>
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
        </div>
        <br><br>

        <!-- Chart on the right -->
        <div class="report-chart">
            <canvas id="energyChart"></canvas>
        </div>
    </div>

    <!-- <p><a href="reports.php">← Back to Reports</a></p> -->
    <p><a><button type="button" class="btn-secondary" onclick="window.location.href='reports.php'">Back</button></a></p>
</div>


<script>
    const ctx = document.getElementById('energyChart').getContext('2d');
    const years = <?php echo json_encode(array_column($predictions, 'year')); ?>;
    const oilPredictions = <?php echo json_encode(array_map(fn($p) => floatval($p['oil_prediction']), $predictions)); ?>;
    const coalPredictions = <?php echo json_encode(array_map(fn($p) => floatval($p['coal_prediction']), $predictions)); ?>;
    const gasPredictions = <?php echo json_encode(array_map(fn($p) => floatval($p['gas_prediction']), $predictions)); ?>;

    const oilInput = <?php echo json_encode(floatval($oil_input)); ?>;
    const coalInput = <?php echo json_encode(floatval($coal_input)); ?>;
    const gasInput = <?php echo json_encode(floatval($gas_input)); ?>;
    const inputYear = <?php echo json_encode($input_year); ?>;

    const chartLabels = [inputYear, ...years];
    const oilData = [oilInput, ...oilPredictions];
    const coalData = [coalInput, ...coalPredictions];
    const gasData = [gasInput, ...gasPredictions];

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: chartLabels,
            datasets: [
                {
                    label: 'Oil',
                    data: oilData,
                    borderColor: 'rgba(255,99,132,1)',
                    backgroundColor: 'rgba(255,99,132,0.2)',
                    fill: false,
                    tension: 0.2
                },
                {
                    label: 'Coal',
                    data: coalData,
                    borderColor: 'rgba(54,162,235,1)',
                    backgroundColor: 'rgba(54,162,235,0.2)',
                    fill: false,
                    tension: 0.2
                },
                {
                    label: 'Gas',
                    data: gasData,
                    borderColor: 'rgba(255,206,86,1)',
                    backgroundColor: 'rgba(255,206,86,0.2)',
                    fill: false,
                    tension: 0.2
                }
            ]
        },
        options: {
            responsive: true,
            plugins: {
                title: {
                    display: true,
                    text: 'Input vs Prediction (TwH)'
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
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'TwH'
                    }
                }
            }
        }
    });
</script>


</body>
</html>
