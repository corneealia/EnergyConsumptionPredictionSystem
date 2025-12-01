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
    <title>Home</title>
    <link rel="stylesheet" href="../static/css/userstyle.css">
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
        <h2>Welcome to Energy Consumption Forecasting</h2>
        <p align="justify">
            This system allows you to predict future energy consumption in Malaysia using advanced machine learning models.
            You can input data for oil, coal, and gas consumption, and the system will generate predictions based on the
            hybrid ARIMA and LSTM models.
        </p>
        <hr>
        <h3>Utility Energy Consumption Chart</h3>

        <label for="utility">Select Utility:</label>
        <select id="utility">
            <option value="TNB">TNB</option>
            <option value="SESB">SESB</option>
            <option value="SEB">SEB</option>
        </select>

        <label for="sector">Select Sector:</label>
        <select id="sector">
            <option value="Domestic">Domestic</option>
            <option value="Commercial">Commercial</option>
            <option value="Industrial">Industrial</option>
            <option value="Public Lighting">Public Lighting</option>
        </select>

        <div class="chart-container">
            <canvas id="energyChart"></canvas>
            <p class="chart-source" align="center"><b>Source: MyEnergyStats</b></p>
        </div>

        <div class="quick-links" style="margin-bottom: 50px">
            <h3>Quick Links</h3>
            <ul>
                <li><a href="predictions.php" class="btn-primary">Make Predictions</a></li>
                <li><a href="reports.php" class="btn-primary">View Reports</a></li>
                <li><a href="profile.php" class="btn-primary">Update Profile</a></li>
            </ul>
        </div>

        <h3>Latest Global Climate News</h3>
        <div id="rss-feed" style="height: 300px; overflow-y: scroll; padding: 10px; border: 1px solid #ccc; background-color: #f9f9f9;"></div>

        <script>
        fetch('https://api.rss2json.com/v1/api.json?rss_url=https://www.climatechangenews.com/feed/')
        .then(response => response.json())
        .then(data => {
            let output = '<ul>';
            data.items.forEach(item => {
            output += `
                <li style="margin-bottom: 15px;">
                <a href="${item.link}" target="_blank" style="font-weight: bold; color: #006699;">${item.title}</a><br>
                <span style="color: #333;">${item.description.substring(0, 120)}...</span>
                </li>
            `;
            });
            output += '</ul>';

            // "Click here for more" link and source credit
            output += `
            <div style="margin-top: 20px;">
                <a href="https://www.climatechangenews.com/" target="_blank" style="font-weight: bold; color: #3366cc;">Click here for more</a><br>
                <small style="color: #888;">Source: <a href="https://www.climatechangenews.com/" target="_blank" style="color: #888;">Climate Change News</a></small>
            </div>
            `;

            document.getElementById('rss-feed').innerHTML = output;
        });
        </script>

    </div>
    <script>
        const ctx = document.getElementById('energyChart').getContext('2d');
        let chart;

        function parseNumber(value) {
            return parseFloat(value.replace(/,/g, ''));
        }

        function fetchData(utility, sector) {
            fetch(`../php/get_energy_data.php?utility=${utility}`)
                .then(response => response.json())
                .then(data => {
                    const years = data.map(item => item.Year).reverse();
                    const sectorData = data.map(item => parseNumber(item[sector])).reverse();

                    if (chart) chart.destroy();

                    chart = new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: years,
                            datasets: [{
                                label: `${utility} ${sector} Energy Consumption (GWh)`,
                                data: sectorData,
                                backgroundColor: 'rgba(75, 192, 192, 0.2)',
                                borderColor: 'rgba(75, 192, 192, 1)',
                                borderWidth: 2,
                                fill: true,
                                tension: 0.3
                            }]
                        },
                        options: {
                            responsive: true,
                            plugins: {
                                legend: {
                                    position: 'top',
                                },
                                title: {
                                    display: true,
                                    text: `${sector} Electricity Consumption Over Time`
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: false
                                }
                            }
                        }
                    });
                });
        }

        // Initial chart with default selections
        const utilitySelect = document.getElementById('utility');
        const sectorSelect = document.getElementById('sector');
        fetchData(utilitySelect.value, sectorSelect.value);

        // Update chart when utility changes
        utilitySelect.addEventListener('change', () => {
            fetchData(utilitySelect.value, sectorSelect.value);
        });

        // Update chart when sector changes
        sectorSelect.addEventListener('change', () => {
            fetchData(utilitySelect.value, sectorSelect.value);
        });
    </script>
</body>
</html>