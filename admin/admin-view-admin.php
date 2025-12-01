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

$adminID = isset($_GET['adminID']) ? intval($_GET['adminID']) : 0;
if ($adminID <= 0) {
    die("Invalid admin ID.");
}

$successMessage = '';
$errorMessage = '';

// Handle update form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $email = $_POST['email'] ?? '';
    $usernameInput = $_POST['username'] ?? '';
    $passwordInput = $_POST['password'] ?? '';

    if ($email && $usernameInput && $passwordInput) {
        // Hash password before saving
        $hashedPass = password_hash($passwordInput, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("UPDATE admins SET adminEmail = ?, adminUsername = ?, adminPassw = ? WHERE adminID = ?");
        $stmt->bind_param("sssi", $email, $usernameInput, $hashedPass, $adminID);
        if ($stmt->execute()) {
            $successMessage = "Admin updated successfully.";
        } else {
            $errorMessage = "Error updating admin: " . $conn->error;
        }
        $stmt->close();
    } else {
        $errorMessage = "Please fill in all fields.";
    }
}

// Handle delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $stmt = $conn->prepare("DELETE FROM admins WHERE adminID = ?");
    $stmt->bind_param("i", $adminID);
    if ($stmt->execute()) {
        // Redirect to manage admins after deletion
        header("Location: admin-manage-users.php?msg=Admin+deleted#manageAdmins");
        exit();
    } else {
        $errorMessage = "Error deleting admin: " . $conn->error;
    }
    $stmt->close();
}

// Fetch admin data
$stmt = $conn->prepare("SELECT adminUsername, adminEmail, adminPassw FROM admins WHERE adminID = ?");
$stmt->bind_param("i", $adminID);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    die("Admin not found.");
}

$stmt->bind_result($username, $email, $hashedPassword);
$stmt->fetch();
$stmt->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?php echo htmlspecialchars($username); ?>'s Admin Profile</title>
    <link rel="stylesheet" href="../static/css/adminstyle.css" />
    <style>
        /* Minimal inline styles for buttons */
        .btn-primary { background-color: #007bff; color: white; padding: 5px 10px; border: none; cursor: pointer; }
        .btn-secondary { background-color: #dc3545; color: white; padding: 5px 10px; border: none; cursor: pointer; }
        .btn-secondary:hover, .btn-primary:hover { opacity: 0.8; }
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
        <h2><?php echo htmlspecialchars($username); ?>'s Admin Profile</h2>

        <?php if ($successMessage): ?>
            <p style="color:green;"><?php echo htmlspecialchars($successMessage); ?></p>
        <?php endif; ?>

        <?php if ($errorMessage): ?>
            <p style="color:red;"><?php echo htmlspecialchars($errorMessage); ?></p>
        <?php endif; ?>

        <div id="profileInfo">
            <p><strong>Email:</strong> <span id="profileEmail"><?php echo htmlspecialchars($email); ?></span></p>
            <p><strong>Username:</strong> <span id="profileUsername"><?php echo htmlspecialchars($username); ?></span></p>
            <p><strong>Password:</strong> <span id="profilePassword">••••••••</span></p>
            <button id="editProfileBtn" class="btn-primary">Edit</button>

            <form method="POST" onsubmit="return confirm('Are you sure you want to delete this admin?');" style="display:inline;">
                <input type="hidden" name="action" value="delete" />
                <button type="submit" class="btn-secondary">Delete</button>
            </form>
        </div>

        <div id="editProfileForm" style="display: none;">
            <form id="profileForm" method="POST">
                <input type="hidden" name="action" value="update" />
                <div class="form-group">
                    <label for="editEmail">Email</label>
                    <input type="email" id="editEmail" name="email" value="<?php echo htmlspecialchars($email); ?>" required />
                </div>
                <div class="form-group">
                    <label for="editUsername">Username</label>
                    <input type="text" id="editUsername" name="username" value="<?php echo htmlspecialchars($username); ?>" required />
                </div>
                <div class="form-group">
                    <label for="editPassword">Password</label>
                    <input type="password" id="editPassword" name="password" placeholder="Enter new password" required />
                </div>
                <div class="form-group">
                    <label for="editConfirmPassword">Confirm Password</label>
                    <input type="password" id="editConfirmPassword" name="confirm_password" placeholder="Confirm new password" required />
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

        document.getElementById('profileForm').addEventListener('submit', function(e) {
            const password = document.getElementById('editPassword').value;
            const confirmPassword = document.getElementById('editConfirmPassword').value;
            if (password !== confirmPassword) {
                e.preventDefault();
                alert("Passwords do not match. Please try again.");
            }
        });
    </script>
</body>
</html>

<?php
$conn->close();
?>
