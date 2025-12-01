<?php
session_start();
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['userEmail']);
    $password = $_POST['userPassw'];

    // Validate inputs
    if (empty($email) || empty($password)) {
        header("Location: ../user/index.php?error=emptyfields");
        exit();
    }

    $conn = getDBConnection();

    // Prepare SQL statement
    $stmt = $conn->prepare("SELECT userID, username, userEmail, userPassw FROM User WHERE userEmail = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if (password_verify($password, $user['userPassw'])) {
            // Session variables set here
            $_SESSION['userID'] = $user['userID'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['userEmail'] = $user['userEmail'];

            // Redirect to home 
            header("Location: ../user/home.php");
            exit();
        } else {
            header("Location: ../user/index.php?error=invalidcredentials");
            exit();
        }
    } else {
        header("Location: ../user/index.php?error=invalidcredentials");
        exit();
    }

    $stmt->close();
    $conn->close();
} else {
    header("Location: ../user/index.php");
    exit();
}
