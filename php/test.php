<?php
$DB_HOST = "localhost"; 
$DB_USER = "root";      
$DB_PASS = ""; 
$DB_NAME = "energy_consumption";

// Enable strict error reporting
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    echo "Success! Connected to MySQL.";

    // Test query
    $tables = mysqli_query($conn, "SHOW TABLES;");
    while ($table = mysqli_fetch_row($tables)) {
        echo "<br>Table: " . $table[0];
    }

    mysqli_close($conn);
} catch (Exception $e) {
    die("MySQL Error: " . $e->getMessage());
}
?>