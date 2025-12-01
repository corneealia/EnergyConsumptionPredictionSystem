<?php
session_start();

// Check admin login, adapt as needed
if (!isset($_SESSION['adminID'])) {
    header("Location: ../user/index.php?error=unauthorized");
    exit();
}

file_put_contents('debug_post.txt', print_r($_POST, true));


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['model_id'], $_POST['arima_model_path'], $_POST['lstm_model_path'])) {
    $model_id = intval($_POST['model_id']);
    $arima_model_path = $_POST['arima_model_path'];
    $lstm_model_path = $_POST['lstm_model_path'];

    require_once 'config.php';
    $conn = getDBConnection();

    // Check if an active model entry exists
    $result = $conn->query("SELECT COUNT(*) as count FROM active_model");
    if (!$result) {
        $error = $conn->error;
        header("Location: ../admin/admin-predictions.php?error=db_error&msg=" . urlencode($error));
        exit();
    }

    $row = $result->fetch_assoc();

    if ($row['count'] > 0) {
        // Update existing active model
        $stmt = $conn->prepare("UPDATE active_model SET model_id = ?, arima_model_path = ?, lstm_model_path = ?, updated_at = NOW() WHERE id = 1");
        $stmt->bind_param("iss", $model_id, $arima_model_path, $lstm_model_path);
    } else {
        // Insert new active model record
        $stmt = $conn->prepare("INSERT INTO active_model (id, model_id, arima_model_path, lstm_model_path, updated_at) VALUES (1, ?, ?, ?, NOW())");
        $stmt->bind_param("iss", $model_id, $arima_model_path, $lstm_model_path);
    }

    if ($stmt->execute()) {
        $stmt->close();
        $conn->close();
        header("Location: ../admin/admin-predictions.php?success=active_model_set");
        exit();
    } else {
        $stmt->close();
        $conn->close();
        header("Location: ../admin/admin-predictions.php?error=db_error");
        exit();
    }
} else {
    header("Location: ../admin/admin-predictions.php?error=invalid_request");
    exit();
}

?>
