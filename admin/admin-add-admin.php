<?php

session_start();

if (!isset($_SESSION['adminID']) || empty($_SESSION['adminID'])) {
    // Session not started or invalid - redirect to login page
    header("Location: admin-login.html");
    exit();
}

// DB connection parameters
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "energy_consumption";

// Create DB connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Initialize error/success messages
$error = '';
$success = '';

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get and sanitize input
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $pass = $_POST['password'];

    if (empty($email) || empty($username) || empty($pass)) {
        $error = "Please fill in all fields.";
    } else {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT adminID FROM admins WHERE adminEmail = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = "This email is already registered.";
        } else {
            // Hash the password
            $hashedPass = password_hash($pass, PASSWORD_DEFAULT);

            // Insert new admin
            $stmt = $conn->prepare("INSERT INTO admins (adminEmail, adminUsername, adminPassw) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $email, $username, $hashedPass);

            if ($stmt->execute()) {
                $success = "Admin added successfully!";
            } else {
                $error = "Error: " . $conn->error;
            }
        }
        $stmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Add Admin</title>
    <link rel="stylesheet" href="../static/css/adminstyle.css" />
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
        <h2>Add Admin</h2>

        <?php if ($error): ?>
            <p style="color: red;"><?php echo htmlspecialchars($error); ?></p>
        <?php elseif ($success): ?>
            <p style="color: green;"><?php echo htmlspecialchars($success); ?></p>
        <?php endif; ?>

        <form id="addAdminForm" method="POST" action="">
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>">
            </div>
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn-primary">Add Admin</button>
        </form>
    </div>
</body>
</html>
