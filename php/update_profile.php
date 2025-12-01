<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['userID'])) {
    header("Location: ../user/index.php?error=unauthorized");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userID = $_SESSION['userID'];
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $confirmPassword = $_POST['confirm_password'];

    if ($password !== $confirmPassword) {
        header("Location: ../user/profile.php?error=passwordmismatch");
        exit();
    }


    // Basic validation
    if (empty($email) || empty($username) || empty($password)) {
        header("Location: ../user/profile.php?error=emptyfields");
        exit();
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $conn = getDBConnection();

    // Update user record
    $stmt = $conn->prepare("UPDATE User SET userEmail = ?, username = ?, userPassw = ? WHERE userID = ?");
    $stmt->bind_param("sssi", $email, $username, $hashedPassword, $userID);

    if ($stmt->execute()) {
        
        $_SESSION['userEmail'] = $email;
        $_SESSION['username'] = $username;

        header("Location: ../user/profile.php?success=updated");
        exit();
    } else {
        header("Location: ../user/profile.php?error=updatefail");
        exit();
    }

    $stmt->close();
    $conn->close();
} else {
    header("Location: ../user/profile.php");
    exit();
}
?>
