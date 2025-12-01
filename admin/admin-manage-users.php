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

$deleteMessage = '';
$errorMessage = '';

// Handle delete user action
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete_user_id'])) {
    $delete_user_id = intval($_POST['delete_user_id']);

    // Delete the user by ID
    $stmt = $conn->prepare("DELETE FROM user WHERE userID = ?");
    $stmt->bind_param("i", $delete_user_id);
    if ($stmt->execute()) {
        $deleteMessage = "User deleted successfully.";
    } else {
        $errorMessage = "Error deleting user: " . $conn->error;
    }
    $stmt->close();
}

// Handle delete admin action
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete_admin_id'])) {
    $delete_admin_id = intval($_POST['delete_admin_id']);

    $stmt = $conn->prepare("DELETE FROM admins WHERE adminID = ?");
    $stmt->bind_param("i", $delete_admin_id);
    if ($stmt->execute()) {
        $deleteMessage = "Admin deleted successfully.";
    } else {
        $errorMessage = "Error deleting admin: " . $conn->error;
    }
    $stmt->close();
}


// Fetch all users
$result = $conn->query("SELECT userID, username, userEmail FROM user ORDER BY username ASC");

// Fetch all admins
$adminResult = $conn->query("SELECT adminID, adminUsername, adminEmail FROM admins ORDER BY adminUsername ASC");

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Manage Users</title>
    <link rel="stylesheet" href="../static/css/adminstyle.css" />
    <style>
        /* Minimal inline styles for buttons */
        .btn-primary { background-color:rgb(10, 59, 111); color: white; padding: 5px 10px; border: none; cursor: pointer; }
        .btn-secondary { background-color:rgb(158, 36, 48); color: white; padding: 5px 10px; border: none; cursor: pointer; }
        .btn-secondary:hover, .btn-primary:hover { opacity: 0.8; }
        form.inline { display: inline; }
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
        <h2>Manage Users</h2>
        <?php if ($deleteMessage): ?>
            <p style="color: green;"><?php echo htmlspecialchars($deleteMessage); ?></p>
        <?php endif; ?>
        <?php if ($errorMessage): ?>
            <p style="color: red;"><?php echo htmlspecialchars($errorMessage); ?></p>
        <?php endif; ?>

        <table class="data-table" border="1" cellpadding="8" cellspacing="0" width="100%">
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['username']); ?></td>
                        <td><?php echo htmlspecialchars($row['userEmail']); ?></td>
                        <td>
                            <a href="admin-view-user.php?userID=<?php echo $row['userID']; ?>" class="btn-primary">View</a>

                            <a href="admin-user-predictions.php?userID=<?php echo $row['userID']; ?>" class="btn-primary" style="background-color:rgb(22, 129, 47); margin-left: 5px;">Predictions</a>

                            <form class="inline" method="POST" action="" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                <input type="hidden" name="delete_user_id" value="<?php echo $row['userID']; ?>" />
                                <button type="submit" class="btn-secondary">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="3">No users found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="container" style="margin-top: 40px;">
        <h2>Manage Admins</h2>
        <table class="data-table" border="1" cellpadding="8" cellspacing="0" width="100%">
            <thead>
                <tr>
                    <th>Admin Username</th>
                    <th>Email</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($adminResult->num_rows > 0): ?>
                    <?php while ($admin = $adminResult->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($admin['adminUsername']); ?></td>
                        <td><?php echo htmlspecialchars($admin['adminEmail']); ?></td>
                        <td>
                            <a href="admin-view-admin.php?adminID=<?php echo $admin['adminID']; ?>" class="btn-primary">View</a>
                            <form class="inline" method="POST" action="" onsubmit="return confirm('Are you sure you want to delete this admin?');" style="display:inline;">
                                <input type="hidden" name="delete_admin_id" value="<?php echo $admin['adminID']; ?>" />
                                <button type="submit" class="btn-secondary">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="3">No admins found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <a href="admin-add-admin.php" class="btn-primary" style="margin-top: 20px; display: inline-block;">Add Admin</a>
    </div>


</body>
</html>

<?php
$conn->close();
?>
