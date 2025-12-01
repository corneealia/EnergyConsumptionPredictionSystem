<?php
session_start();

if (!isset($_SESSION['adminID']) || empty($_SESSION['adminID'])) {
    // Session not started or invalid - redirect to login page
    header("Location: admin-login.html");
    exit();
}

$servername = "localhost";
$db_username = "root";
$db_password = "";
$dbname = "energy_consumption";

// Create connection
$conn = mysqli_connect($servername, $db_username, $db_password, $dbname);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Check if admin is logged in
if (!isset($_SESSION['adminID'])) {
    header('Location: admin-login.html');
    exit;
}

$adminID = $_SESSION['adminID'];
$message = "";

// Fetch admin data
$sql = "SELECT adminEmail, adminUsername FROM admins WHERE adminID = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $adminID);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $email, $username);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

if (!$email) {
    die("Admin user not found.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_email = trim($_POST['email']);
    $new_username = trim($_POST['username']);
    $new_password = $_POST['password'];

    if (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email format.";
    } elseif (empty($new_username)) {
        $message = "Username cannot be empty.";
    } elseif (empty($new_password)) {
        $message = "Password cannot be empty.";
    } else {
        // Hash the new password
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

        $update_sql = "UPDATE admins SET adminEmail = ?, adminUsername = ?, adminPassw = ? WHERE adminID = ?";
        $update_stmt = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param($update_stmt, "sssi", $new_email, $new_username, $hashed_password, $adminID);

        if (mysqli_stmt_execute($update_stmt)) {
            $message = "Profile updated successfully!";
            $email = $new_email;
            $username = $new_username;
        } else {
            $message = "Error updating profile.";
        }

        mysqli_stmt_close($update_stmt);
    }
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>My Profile</title>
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
    <h2>My Profile</h2>
    <?php if ($message): ?>
        <p style="color: green;"><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>
    <div id="profileInfo">
        <p><strong>Email:</strong> <span id="profileEmail"><?php echo htmlspecialchars($email); ?></span></p>
        <p><strong>Username:</strong> <span id="profileUsername"><?php echo htmlspecialchars($username); ?></span></p>
        <p><strong>Password:</strong> <span id="profilePassword">••••••••</span></p>
        <button id="editProfileBtn" class="btn-primary">Edit</button>
    </div>

    <div id="editProfileForm" style="display: none;">
        <form id="profileForm" method="POST" action="admin-my-profile.php">
            <div class="form-group">
                <label for="editEmail">Email</label>
                <input type="email" id="editEmail" name="email" required value="<?php echo htmlspecialchars($email); ?>">
            </div>
            <div class="form-group">
                <label for="editUsername">Username</label>
                <input type="text" id="editUsername" name="username" required value="<?php echo htmlspecialchars($username); ?>">
            </div>
            <div class="form-group">
                <label for="editPassword">Password</label>
                <input type="password" id="editPassword" name="password" required placeholder="Enter new password">
            </div>
            <button type="submit" class="btn-primary">Save</button>
            <button type="button" id="cancelEditBtn" class="btn-secondary">Cancel</button>
        </form>
    </div>
</div>

<script>
    document.getElementById('editProfileBtn').addEventListener('click', function() {
        document.getElementById('profileInfo').style.display = 'none';
        document.getElementById('editProfileForm').style.display = 'block';
    });
    document.getElementById('cancelEditBtn').addEventListener('click', function() {
        document.getElementById('profileInfo').style.display = 'block';
        document.getElementById('editProfileForm').style.display = 'none';
    });
</script>
</body>
</html>
