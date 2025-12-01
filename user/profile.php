<?php
session_start();
require_once '../php/config.php'; // adjust path if needed

if (!isset($_SESSION['userID'])) {
    header("Location: ../user/index.php?error=unauthorized");
    exit();
}

$userID = $_SESSION['userID'];
$conn = getDBConnection();

// Fetch user info from database
$stmt = $conn->prepare("SELECT userEmail, username, userPassw FROM User WHERE userID = ?");
$stmt->bind_param("i", $userID);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();
    $email = $user['userEmail'];
    $username = $user['username'];
    $password = $user['userPassw']; // hashed, do not show directly
} else {
    // Fallback if user not found
    header("Location: ../user/index.php?error=usernotfound");
    exit();
}

$stmt->close();
$conn->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Profile</title>
    <link rel="stylesheet" href="../static/css/userstyle.css" />
</head>
<body>
    <?php
    if (isset($_GET['success']) && $_GET['success'] === 'updated') {
        echo "<p style='color: green;'>Profile updated successfully.</p>";
    } elseif (isset($_GET['error'])) {
        echo "<p style='color: red;'>Error: " . htmlspecialchars($_GET['error']) . "</p>";
    }
    ?>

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
        <h2>Profile</h2>
        <div id="profileInfo">
            <p><strong>Email:</strong> <span id="profileEmail"><?php echo htmlspecialchars($email); ?></span></p>
            <p><strong>Username:</strong> <span id="profileUsername"><?php echo htmlspecialchars($username); ?></span></p>
            <p><strong>Password:</strong> <span id="profilePassword">********</span></p>

            <button id="editProfileBtn" class="btn-primary">Edit</button>
        </div>

        <div id="editProfileForm" style="display: none;">
            <form id="profileForm" method="POST" action="../php/update_profile.php">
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
                    <!-- Changed to type text for custom masking -->
                    <input
                        type="password"
                        id="editPassword"
                        name="password"
                        placeholder="Enter new password"
                        autocomplete="new-password"
                        required
                    />
                </div>
                <div class="form-group" id="confirmPasswordGroup" style="display: none;">
                    <label for="confirmPassword">Confirm New Password</label>
                    <input
                        type="password"
                        id="confirmPassword"
                        name="confirm_password"
                        placeholder="Re-enter new password"
                    />
                </div>
                <button type="submit" class="btn-primary">Save</button>
                <button type="button" id="cancelEditBtn" class="btn-secondary">Cancel</button>
            </form>
        </div>
    </div>

    <script>
        // Toggle edit form visibility
        document.getElementById('editProfileBtn').addEventListener('click', function () {
            document.getElementById('profileInfo').style.display = 'none';
            document.getElementById('editProfileForm').style.display = 'block';
            document.getElementById('confirmPasswordGroup').style.display = 'block';
        });

        document.getElementById('cancelEditBtn').addEventListener('click', function () {
            document.getElementById('profileInfo').style.display = 'block';
            document.getElementById('editProfileForm').style.display = 'none';
            document.getElementById('confirmPasswordGroup').style.display = 'none';
        });

        
    </script>
</body>
</html>
