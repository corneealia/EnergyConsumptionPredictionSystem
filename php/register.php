<?php
session_start();
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  
    $email = filter_var(trim($_POST['userEmail']), FILTER_SANITIZE_EMAIL);
    $username = trim($_POST['username']);
    $password = $_POST['userPassw'];
    $confirmPassword = $_POST['confirmPassw'];

    // Check for empty fields
    if (empty($email) || empty($username) || empty($password) || empty($confirmPassword)) {
        $_SESSION['error'] = 'emptyfields';
        header("Location: ../user/register.php");
        exit();
    }

    // Check if passwords match
    if ($password !== $confirmPassword) {
        $_SESSION['error'] = 'passwordmismatch';
        header("Location: ../user/register.php");
        exit();
    }

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = 'invalidemail';
        header("Location: ../user/register.php");
        exit();
    }

    // Check password length
    if (strlen($password) < 8) {
        $_SESSION['error'] = 'passwordweak';
        header("Location: ../user/register.php");
        exit();
    }

    // Connect to DB
    $conn = getDBConnection();

    // Check if user exists
    $stmt = $conn->prepare("SELECT userID FROM User WHERE userEmail = ? OR username = ?");
    $stmt->bind_param("ss", $email, $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $_SESSION['error'] = 'userexists';
        header("Location: ../user/register.php");
        exit();
    }

    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Insert new user
    $stmt = $conn->prepare("INSERT INTO User (username, userEmail, userPassw) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $username, $email, $hashedPassword);

    if ($stmt->execute()) {
        $_SESSION['success'] = 'registered';
        header("Location: ../user/register.php");
        exit();
    } else {
        $_SESSION['error'] = 'dberror';
        header("Location: ../user/register.php");
        exit();
    }

    $stmt->close();
    $conn->close();
} else {
    // Not a POST request, just redirect to form
    header("Location: ../user/register.php");
    exit();
}
?>
