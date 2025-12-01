<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: ../user/index.php?error=unauthorized");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $oil = floatval($_POST['oil']);
    $coal = floatval($_POST['coal']);
    $gas = floatval($_POST['gas']);
    $years = intval($_POST['years']);
    $username = $_SESSION['username'];
    $batch_id = uniqid('batch_', true); // Unique ID for this prediction batch

    require_once '../php/config.php';
    $conn = getDBConnection();

    // Get user ID
    $stmt = $conn->prepare("SELECT userID FROM user WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->bind_result($userID);
    $stmt->fetch();
    $stmt->close();

    // Save input
    $now = date('Y-m-d H:i:s');
    $stmt = $conn->prepare("INSERT INTO user_energy_consumption (userID, year, oil_consumption, coal_consumption, gas_consumption, submission_date) VALUES (?, YEAR(CURDATE()), ?, ?, ?, ?)");
    $stmt->bind_param("iddds", $userID, $oil, $coal, $gas, $now);
    $stmt->execute();
    $stmt->close();

    // Run prediction script
    $cmd = '"C:\\Program Files\\Python312\\python.exe" "C:\\xampp\\htdocs\\fyp-dev-3\\model\\predict_from_input.py"';

    $args = escapeshellarg($oil) . ' ' . escapeshellarg($coal) . ' ' . escapeshellarg($gas) . ' ' . escapeshellarg($years);
    putenv("PYTHONPATH=C:\\Users\\tuf\\AppData\\Roaming\\Python\\Python312\\site-packages");
    $output = shell_exec("$cmd $args 2>&1");

    // Run explanation script
$explainCmd = '"C:\\Program Files\\Python312\\python.exe" "C:\\xampp\\htdocs\\fyp-dev-3\\model\\explain_prediction.py"';
$explainArgs = escapeshellarg($oil) . ' ' . escapeshellarg($coal) . ' ' . escapeshellarg($gas);
$explanationOutput = shell_exec("$explainCmd $explainArgs 2>&1");

// Log raw output for debugging
error_log("Explanation script output: " . $explanationOutput);

// Initialize default values
$explanationImg = false;
$insights = [
    'coal_impact' => 'N/A',
    'oil_impact' => 'N/A',
    'gas_impact' => 'N/A',
    'dominant_fuel' => 'N/A'
];

try {
    $explanationData = json_decode(trim($explanationOutput), true);
    
    if (!$explanationData) {
        throw new Exception("Invalid JSON response from explanation script");
    }

    if ($explanationData['success']) {
        // Process successful explanation
        $insights = $explanationData['insights'];
        
        if (!empty($explanationData['image_path']) && file_exists($explanationData['image_path'])) {
            $explanationImg = str_replace(
                ['C:\\xampp\\htdocs', '\\'],
                ['', '/'],
                $explanationData['image_path']
            );
        }
    } else {
        error_log("Explanation failed: " . ($explanationData['error'] ?? 'Unknown error'));
    }
} catch (Exception $e) {
    error_log("Explanation processing failed: " . $e->getMessage());
    
    // Final fallback - basic calculation in PHP
    $total = $oil + $coal + $gas;
    if ($total > 0) {
        $insights = [
            'coal_impact' => round(($coal / $total) * 100, 1),
            'oil_impact' => round(($oil / $total) * 100, 1),
            'gas_impact' => round(($gas / $total) * 100, 1),
            'dominant_fuel' => ($oil >= $coal && $oil >= $gas) ? 'oil' : 
                             (($coal >= $oil && $coal >= $gas) ? 'coal' : 'gas')
        ];
    }
}
    // Parse prediction output
    $lines = explode("\n", trim($output));
    $predictions = [];
    foreach ($lines as $line) {
        if (strpos($line, ':') !== false) {
            list($fuel, $values) = explode(':', $line);
            $predictions[trim($fuel)] = array_map('floatval', explode(',', $values));
        }
    }

    // Save predictions with batch ID 
    for ($i = 0; $i < $years; $i++) {
        $predicted_year = date('Y') + $i + 1;

        // ✅ Check if the model gave valid predictions
        if (
            isset($predictions['oil_consumption'][$i]) &&
            isset($predictions['coal_consumption'][$i]) &&
            isset($predictions['gas_consumption'][$i])
        ) {
            $stmt = $conn->prepare("INSERT INTO predictions (userID, year, oil_prediction, coal_prediction, gas_prediction, prediction_date, prediction_batch_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param(
                "iddddss",
                $userID,
                $predicted_year,
                $predictions['oil_consumption'][$i],
                $predictions['coal_consumption'][$i],
                $predictions['gas_consumption'][$i],
                $now,
                $batch_id
            );
            $stmt->execute();
            $stmt->close();
        } else {
            // ❌ Model didn't return expected values – stop and show the output
            echo "<pre style='color: red;'>⚠️ Prediction data is incomplete or broken.\n";
            echo "Raw model output:\n" . htmlspecialchars($output) . "</pre>";
            exit();
        }
    }


    // $stmt->close();
    $conn->close();
?>

    <!DOCTYPE html>
    <html lang="en">
    <head>
        <title>Prediction Results</title>
        <link rel="stylesheet" href="../static/css/userstyle.css">
    </head>
    <body>
        <nav class="navbar">
            <div class="navbar-brand">Energy Forecasting</div>
            <ul class="navbar-nav">
                <li><a>Hi, <?php echo htmlspecialchars($username); ?>!</a></li>
                <li><a href="../user/home.php">Home</a></li>
                <li><a href="../user/predictions.php">Predictions</a></li>
                <li><a href="../user/reports.php">Reports</a></li>
                <li><a href="../user/profile.php">Profile</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
        <div class="container">
            <h2>Prediction Results (<?php echo $years; ?> Year<?php echo $years > 1 ? 's' : ''; ?>)</h2>
            
            <!-- Chart.js Line Graph for Prediction -->
            <h3>Energy Forecast Chart</h3>
            <canvas id="energyChart" width="800" height="400"></canvas>

            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
            <script>
                const ctx = document.getElementById('energyChart').getContext('2d');

                // Data from PHP
                const predictionYears = <?php echo json_encode(array_map(function($i) {
                    return date('Y') + $i + 1;
                }, range(0, $years - 1))); ?>;

                const oilPredictions = <?php echo json_encode($predictions['oil_consumption']); ?>;
                const coalPredictions = <?php echo json_encode($predictions['coal_consumption']); ?>;
                const gasPredictions = <?php echo json_encode($predictions['gas_consumption']); ?>;

                const userInputYear = <?php echo json_encode(date('Y')); ?>;
                const oilInput = <?php echo json_encode(floatval($oil)); ?>;
                const coalInput = <?php echo json_encode(floatval($coal)); ?>;
                const gasInput = <?php echo json_encode(floatval($gas)); ?>;

                // Combine years and data
                const labels = [userInputYear, ...predictionYears];
                const oilData = [oilInput, ...oilPredictions];
                const coalData = [coalInput, ...coalPredictions];
                const gasData = [gasInput, ...gasPredictions];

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
                        plugins: {
                            legend: {
                                position: 'top'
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
                                    text: 'Energy Consumption (TwH)'
                                }
                            }
                        }
                    }
                });
            </script>

            <table class="table" aria-label="Prediction Results Table">
                <thead>
                    <tr>
                        <th scope="col">Year</th>
                        <th scope="col">Oil (TWh)</th>
                        <th scope="col">Coal (TWh)</th>
                        <th scope="col">Gas (TWh)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php for ($i = 0; $i < $years; $i++): ?>
                        <tr>
                            <td><?php echo date('Y') + $i + 1; ?></td>
                            <td><?php echo number_format($predictions['oil_consumption'][$i], 2); ?></td>
                            <td><?php echo number_format($predictions['coal_consumption'][$i], 2); ?></td>
                            <td><?php echo number_format($predictions['gas_consumption'][$i], 2); ?></td>
                        </tr>
                    <?php endfor; ?>
                </tbody>
            </table>
            <br>
            <!-- Explanatory -->
            <div class="explanation-section">
                <h3>Input Composition</h3>
                
                <?php if ($explanationImg): ?>
                    <div class="explanation-visual">
                        <img src="<?php echo $explanationImg; ?>" alt="Prediction explanation">
                        <p class="caption">Feature importance analysis</p>
                    </div>
                <?php endif; ?>
                
                <div class="explanation-text">
                    <!-- <h4>Key Factors:</h4> -->
                    <ul>
                        <li><strong><?php echo $insights['oil_impact']; ?>%</strong> influence from oil usage</li>
                        <li><strong><?php echo $insights['coal_impact']; ?>%</strong> influence from coal consumption</li>
                        <li><strong><?php echo $insights['gas_impact']; ?>%</strong> influence from gas consumption</li>
                        <li>Most significant factor: <strong><?php echo ucfirst($insights['dominant_fuel']); ?></strong></li>
                    </ul>
                    
        
                </div>
            </div>

            <p> </p>
            <br>
            <a href="../user/make_predictions.php" class="btn-secondary">Back</a>
        </div>
    </body>
    </html>
<?php
} else {
    header("Location: ../user/make_predictions.php");
    exit();
}
?>