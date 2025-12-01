<?php
header('Content-Type: application/json');

// Get parameters from GET request
$utility = $_GET['utility'] ?? 'TNB';
$sectorParam = $_GET['sector'] ?? 'Domestic';

// Map sector param to exact column name
switch (strtolower($sectorParam)) {
    case 'domestic':
        $sector = 'Domestic';
        break;
    case 'commercial':
        $sector = 'Commercial';
        break;
    case 'industrial':
        $sector = 'Industrial';
        break;
    case 'public lighting':
    case 'public_lighting':
        $sector = 'Public Lighting';
        break;
    default:
        $sector = 'Domestic';
        break;
}

// Determine the CSV file based on utility
switch ($utility) {
    case 'SESB':
        $filename = '../data/SESB_FinalEnergyConsumption.csv';
        break;
    case 'SEB':
        $filename = '../data/SEB_FinalEnergyConsumption.csv';
        break;
    default:
        $filename = '../data/TNB_FinalEnergyConsumption.csv';
        break;
}

if (!file_exists($filename)) {
    http_response_code(404);
    echo json_encode(['error' => "File not found: $filename"]);
    exit();
}

// Read CSV file and parse it
$data = array_map('str_getcsv', file($filename));

// Remove BOM and trim headers
$headers = array_map(function($h) {
    return trim(str_replace("\xEF\xBB\xBF", '', $h));
}, array_shift($data));

$json = [];
foreach ($data as $row) {
    $entry = array_combine($headers, $row);

    // Optional: filter out rows that don't have sector key or set default value
    if (!isset($entry[$sector])) {
        $entry[$sector] = null;
    }

    $json[] = $entry;
}

echo json_encode($json);
?>
