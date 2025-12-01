<?php
session_start(); 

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

// Check if form data sent via POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $pass = $_POST['password'];

    // Simple input validation
    if (empty($email) || empty($pass)) {
        header("Location: ../admin/admin-login.html?error=emptyfields");
        exit();
    }

    // Prepare and bind to prevent SQL injection
    $stmt = $conn->prepare("SELECT adminID, adminUsername, adminPassw FROM admins WHERE adminEmail = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows == 1) {
        $stmt->bind_result($adminID, $adminUsername, $hashedPass);
        $stmt->fetch();


        // Verify password 
        if (password_verify($pass, $hashedPass)) {
            // Login success - save session variables or redirect
            $_SESSION['adminID'] = $adminID;
            $_SESSION['adminUsername'] = $adminUsername;
            header("Location: ../admin/admin-home.php"); // your admin page
            exit();
        } else {
            header("Location: ../admin/admin-login.html?error=invalidcredentials");
            exit();
        }
    } else {
        header("Location: ../admin/admin-login.html?error=invalidcredentials");
        exit();
    }
    
    $stmt->close();
}
$conn->close();
?>
