<?php
// GET /api/countries.php?name=bosnia  ->  {"query":"bosnia","year":2026,"countries":[...]}
require __DIR__ . '/../../vendor/autoload.php';

use App\CountriesClient;
use App\Country;

header('Content-Type: application/json');

$name = trim((string) ($_GET['name'] ?? ''));
if ($name === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Please enter a country name or 2-letter code.']);
    exit;
}

$year = (int) date('Y');
if (isset($_GET['year']) && is_numeric($_GET['year'])) {
    $requestedYear = (int) $_GET['year'];
    if ($requestedYear >= 1975 && $requestedYear <= 2075) {
        $year = $requestedYear;
    }
}

try {
    $raw = (new CountriesClient())->search($name, $year);
    $countries = Country::summarizeList($raw);
    if ($countries === []) {
        http_response_code(404);
        echo json_encode(['error' => 'No countries found matching "' . $name . '".']);
        exit;
    }
    echo json_encode(['query' => $name, 'year' => $year, 'countries' => $countries]);
} catch (Throwable $e) {
    http_response_code(502);                       // 502 Bad Gateway: the API behind us failed
    echo json_encode(['error' => $e->getMessage()]);
}
