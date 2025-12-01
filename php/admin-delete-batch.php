<?php
session_start();

if (!isset($_SESSION['adminID']) || empty($_SESSION['adminID'])) {
    header("Location: admin-login.html");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['batch_id'], $_POST['userID'])) {
        die("Invalid request.");
    }

    $batch_id = $_POST['batch_id'];
    $userID = intval($_POST['userID']);

    $conn = new mysqli("localhost", "root", "", "energy_consumption");
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Delete all predictions with this batch id for the user
    $stmt = $conn->prepare("DELETE FROM predictions WHERE prediction_batch_id = ? AND userID = ?");
    $stmt->bind_param("si", $batch_id, $userID);
    $stmt->execute();
    $stmt->close();

    $conn->close();

    // Redirect back to user predictions page
    header("Location: ../admin/admin-user-predictions.php?userID=" . $userID);
    exit();
} else {
    die("Invalid request method.");
}
?>
