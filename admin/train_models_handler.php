<?php
// train_models_handler.php

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['train_model'])) {
    // $python = "C:\\Users\\tuf\\AppData\\Local\\Programs\\Python\\Python312\\python.exe";
    $python = "C:\Program Files\Python312\python.exe";
    $script = "C:\\xampp\\htdocs\\fyp-dev-3\\model\\train_models.py";

    exec("\"$python\" \"$script\" 2>&1", $output, $return_var);

    if ($return_var === 0) {
        header("Location: admin-predictions.php?status=success");
        exit();
    } else {
        $error_msg = urlencode(implode("\n", $output));
        header("Location: admin-predictions.php?status=error&msg=$error_msg");
        exit();
    }
} else {
    header("Location: admin-predictions.php");
    exit();
}

?>
