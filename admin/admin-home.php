<?php

$servername = "localhost";
$username = "root";          
$password = "";              
$dbname = "energy_consumption";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

session_start();

if (!isset($_SESSION['adminID']) || empty($_SESSION['adminID'])) {
    header("Location: admin-login.html");
    exit();
}

// Fetch total users
$sql_users = "SELECT COUNT(*) AS total_users FROM user";
$result_users = $conn->query($sql_users);
$total_users = $result_users->fetch_assoc()['total_users'] ?? 0;

// Fetch total predictions
$sql_predictions = "SELECT COUNT(*) AS total_predictions FROM predictions";
$result_predictions = $conn->query($sql_predictions);
$total_predictions = $result_predictions->fetch_assoc()['total_predictions'] ?? 0;

// Fetch total energy records (user_energy_consumption)
$sql_energy = "SELECT COUNT(*) AS total_energy_records FROM user_energy_consumption";
$result_energy = $conn->query($sql_energy);
$total_energy_records = $result_energy->fetch_assoc()['total_energy_records'] ?? 0;

// For "Active This Month" - e.g., count distinct users with submissions this month
$sql_active = "SELECT COUNT(DISTINCT userID) AS active_this_month 
            FROM user_energy_consumption 
            WHERE YEAR(submission_date) = YEAR(CURDATE()) 
                AND MONTH(submission_date) = MONTH(CURDATE())";
$result_active = $conn->query($sql_active);
$active_this_month = $result_active->fetch_assoc()['active_this_month'] ?? 0;

// ===== Fetch data for CURRENT YEAR =====
$current_year = date("Y");
$sql_current_year = "SELECT 
    AVG(oil_consumption) AS avg_oil,
    AVG(coal_consumption) AS avg_coal,
    AVG(gas_consumption) AS avg_gas
FROM user_energy_consumption
WHERE YEAR(submission_date) = $current_year";

$result_current = $conn->query($sql_current_year);
$current_data = $result_current->fetch_assoc();

// Format current year averages
$current_avg_oil = round($current_data['avg_oil'] ?? 0, 2);
$current_avg_coal = round($current_data['avg_coal'] ?? 0, 2);
$current_avg_gas = round($current_data['avg_gas'] ?? 0, 2);

?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Home</title>
    <link rel="stylesheet" href="/fyp-dev-3/static/css/adminstyle.css?v=1">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        <div class="welcome-card">
            <h2>Welcome back, Admin!</h2>
            <p>Here's your dashboard overview.</p>
        </div>

        <h2>Admin Dashboard</h2>
        <p>Welcome to the Admin Dashboard. </p>


        <div class="summary-cards">
            <div class="summary-card">
                <h3>Users</h3>
                <p><?php echo $total_users; ?></p>
            </div>
            <div class="summary-card">
                <h3>Predictions</h3>
                <p><?php echo $total_predictions; ?></p>
            </div>
            <div class="summary-card">
                <h3>Energy Records</h3>
                <p><?php echo $total_energy_records; ?></p>
            </div>
            <div class="summary-card">
                <h3>Active This Month</h3>
                <p><?php echo $active_this_month; ?></p>
            </div>
        </div>
        
        <div class="quick-links">
            <h3>Quick Actions</h3>
            <ul>
                <li><a href="admin-manage-users.php" class="btn-primary">Manage Users</a></li>
            </ul>
        </div>

        <!-- ===== Bar Chart Only ===== -->
        <div class="chart-container">
            <h3><?php echo $current_year; ?> Average Energy Consumption</h3>
            <canvas id="consumptionChart"></canvas>
        </div>

        <script>
            // Bar Chart for Current Year
            const ctx = document.getElementById('consumptionChart').getContext('2d');
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: ['Oil', 'Coal', 'Gas'],
                    datasets: [{
                        label: 'Average Consumption (Units)',
                        data: [
                            <?php echo $current_avg_oil; ?>,
                            <?php echo $current_avg_coal; ?>,
                            <?php echo $current_avg_gas; ?>
                        ],
                        backgroundColor: [
                            'rgba(255, 99, 132, 0.7)',
                            'rgba(54, 162, 235, 0.7)',
                            'rgba(75, 192, 192, 0.7)'
                        ],
                        borderColor: [
                            'rgba(255, 99, 132, 1)',
                            'rgba(54, 162, 235, 1)',
                            'rgba(75, 192, 192, 1)'
                        ],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Consumption (Units)'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false // Hide legend for single dataset
                        }
                    }
                }
            });
        </script>

    </div>

</body>
</html>