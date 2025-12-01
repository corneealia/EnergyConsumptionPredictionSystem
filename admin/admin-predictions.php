<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "energy_consumption";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

session_start();

if (!isset($_SESSION['adminID']) || empty($_SESSION['adminID'])) {
    header("Location: admin-login.html");
    exit();
}

$rmseFile = "C:/xampp/htdocs/fyp-dev-3/model/saved_models/rmse_results.json";
$plotPaths = [
    "oil_consumption" => "../static/plots/oil_consumption_training_accuracy.png",
    "coal_consumption" => "../static/plots/coal_consumption_training_accuracy.png",
    "gas_consumption" => "../static/plots/gas_consumption_training_accuracy.png"
];

$plotTimestamps = [];
foreach ($plotPaths as $fuel => $path) {
    $plotTimestamps[$fuel] = file_exists($path) ? filemtime($path) : time();
}

$trainSuccess = false;
$trainMessage = "";

if (isset($_GET['status'])) {
    if ($_GET['status'] === 'success') {
        $trainSuccess = true;
        $trainMessage = "Model training completed successfully.";
        if (file_exists($rmseFile)) {
            $rmseData = json_decode(file_get_contents($rmseFile), true);
        }
    } elseif ($_GET['status'] === 'error') {
        $trainMessage = "Error occurred during model training:<br><pre>" . htmlspecialchars($_GET['msg']) . "</pre>";
    }
}

$plotsExist = true;
foreach ($plotPaths as $plot) {
    if (!file_exists($plot)) {
        $plotsExist = false;
        break;
    }
}

$rmseData = [];
if (file_exists($rmseFile)) {
    $rmseData = json_decode(file_get_contents($rmseFile), true);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Admin Predictions</title>
    <link rel="stylesheet" href="../static/css/adminstyle.css" />
    <style>
        .rmse-box {
            background: #f5f5f5;
            border-radius: 6px;
            padding: 12px;
            margin-top: 6px;
            width: 280px;
            font-family: Arial, sans-serif;
        }
        .plot-container {
            display: flex;
            gap: 30px;
            flex-wrap: wrap;
        }
        .plot-item {
            text-align: center;
        }
        .plot-item img {
            max-width: 600px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .rmse-title {
            font-weight: bold;
            margin-bottom: 6px;
        }
        .train-message.success {
            color: green;
            margin-top: 10px;
        }
        .train-message.error {
            color: red;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">Energy Forecasting</div>
        <ul class="navbar-nav">
            <li><a href="admin-home.php">Home</a></li>
            <li><a href="admin-predictions.php">Predictions</a></li>
            <li><a href="admin-manage-users.php">Manage Users</a></li>
            <li><a href="admin-my-profile.php">My Profile</a></li>
            <li><a href="../php/logout.php">Logout</a></li>
        </ul>
    </nav>

    <div class="container">
        <h2>Prediction Insights</h2>
        <form method="post" action="train_models_handler.php">
            <button type="submit" name="train_model" class="train-btn">Train Model</button>
        </form>

        <?php if (!empty($trainMessage)): ?>
            <div class="train-message <?php echo $trainSuccess ? 'success' : 'error'; ?>">
                <?php echo $trainMessage; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($rmseData) && $plotsExist): ?>
            <h3>Training Accuracy Plots</h3>
            <div class="plot-container">
                <?php foreach ($plotPaths as $fuel => $path): ?>
                    <div class="plot-item">
                        <img src="<?php echo $path . '?ts=' . $plotTimestamps[$fuel]; ?>" alt="<?php echo ucfirst(str_replace('_', ' ', $fuel)); ?> Training Accuracy" />
                        <?php if (!empty($rmseData[$fuel])): ?>
                            <div class="rmse-box">
                                <div class="rmse-title">Metrics for <?php echo ucfirst(str_replace('_', ' ', $fuel)); ?>:</div>
                                <table style="width:100%; border-collapse: collapse; font-size: 14px;">
                                    <thead>
                                        <tr style="background-color: #ddd;">
                                            <th style="border: 1px solid #ccc; padding: 6px;">Model</th>
                                            <th style="border: 1px solid #ccc; padding: 6px;">RMSE</th>
                                            <th style="border: 1px solid #ccc; padding: 6px;">MAE</th>
                                            <th style="border: 1px solid #ccc; padding: 6px;">R²</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach (['ARIMA', 'LSTM', 'Hybrid'] as $model): ?>
                                            <tr>
                                                <td style="border: 1px solid #ccc; padding: 6px;"><?php echo $model; ?></td>
                                                <td style="border: 1px solid #ccc; padding: 6px;"><?php echo $rmseData[$fuel][$model]['RMSE']; ?></td>
                                                <td style="border: 1px solid #ccc; padding: 6px;"><?php echo $rmseData[$fuel][$model]['MAE']; ?></td>
                                                <td style="border: 1px solid #ccc; padding: 6px;"><?php echo $rmseData[$fuel][$model]['R2']; ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                        <?php else: ?>
                            <p>RMSE data not available.</p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php elseif (!$plotsExist): ?>
            <p>Plots not found. Please click <strong>Train Model</strong> to generate updated insights.</p>
        <?php endif; ?>
    </div>
</body>
</html>
