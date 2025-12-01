<?php
session_start();

if (!isset($_SESSION['adminID']) || empty($_SESSION['adminID'])) {
    // Session not started or invalid - redirect to login page
    header("Location: admin-login.html");
    exit();
}

// DB connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "energy_consumption";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (!isset($_GET['userID'])) {
    die("User ID not specified.");
}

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

// Fetch distinct prediction batches for selected user
$stmt = $conn->prepare("
    SELECT prediction_batch_id, prediction_date
    FROM predictions
    WHERE userID = ?
    GROUP BY prediction_batch_id, prediction_date
    ORDER BY prediction_date DESC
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
    <title>Predictions for <?php echo htmlspecialchars($username); ?></title>
    <link rel="stylesheet" href="../static/css/adminstyle.css" />
    <style>
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }
        table thead {
            background-color:rgb(13, 45, 59);
            color: white;
        }
        table th, table td {
            padding: 12px 15px;
            text-align: left;
            border: 1px solid #ddd;
        }
        table tbody tr:hover {
            background-color: #f1f1f1;
        }
        .btn-delete {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: background-color 0.3s ease;
        }
        .btn-delete:hover {
            background-color: #c82333;
        }
        a.batch-link {
            color:rgb(10, 39, 71);
            text-decoration: none;
            font-weight: 600;
        }
        a.batch-link:hover {
            text-decoration: underline;
        }
        .back-link {
            display: inline-block;
            margin-top: 15px;
            color: #555;
            text-decoration: none;
            font-weight: 500;
        }
        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<script>
        function confirmDelete(batchId) {
            if (confirm("Are you sure you want to delete this batch? This action cannot be undone.")) {
                document.getElementById('deleteForm-' + batchId).submit();
            }
        }
    </script>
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
        <h2>Predictions for User: <?php echo htmlspecialchars($username); ?></h2>
        <?php if (empty($batches)): ?>
            <p>No predictions found for this user.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Batch ID</th>
                        <th>Prediction Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($batches as $index => $batch): ?>
                    <tr>
                        <td><?php echo count($batches) - $index; ?></td>
                        <td>
                            <a class="batch-link" href="admin-view-user-prediction.php?batch=<?php echo urlencode($batch['prediction_batch_id']); ?>&userID=<?php echo $userID; ?>">
                                <?php echo htmlspecialchars($batch['prediction_batch_id']); ?>
                            </a>
                        </td>
                        <td><?php echo htmlspecialchars($batch['prediction_date']); ?></td>
                        <td>
                            <form id="deleteForm-<?php echo htmlspecialchars($batch['prediction_batch_id']); ?>" method="post" action="../php/admin-delete-batch.php" style="display:inline;">
                                <input type="hidden" name="batch_id" value="<?php echo htmlspecialchars($batch['prediction_batch_id']); ?>">
                                <input type="hidden" name="userID" value="<?php echo $userID; ?>">
                                <button type="button" class="btn-delete" onclick="confirmDelete('<?php echo htmlspecialchars($batch['prediction_batch_id']); ?>')">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <!-- <a href="admin-manage-users.php" class="back-link">← Back to Manage Users</a> -->
        <p><a href="admin-manage-users.php" class="btn-secondary">Back</a></p>
    </div>
</body>
</html>
