<?php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method Not Allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data || empty($data['name']) || empty($data['phone'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Name and phone are required.']);
    exit;
}

// Replace this with your exact API-Key from the Leadrat Excel sheet (Header row)
$apiKey = 'OGZkNjNkMjYtNTFmYi00ZWJmLWEwMzUtNThlMjBjNDk0YWQz';
$endpoint = 'https://connect.leadrat.com/api/v1/integration/Website';

// Format current IST date & time: dd-mm-yy & hh:mm:ss
date_default_timezone_set('Asia/Kolkata');
$submittedDate = date('d-m-y');
$submittedTime = date('H:i:s');

// Map configuration dropdown from index.html
$config = $data['config'] ?? '';
$is4Bhk = strpos($config, '4 Bed') !== false;
$numericBudget = $is4Bhk ? '28500000' : '21000000';
$noOfBhk = $is4Bhk ? '4' : '3';

$mobile = substr(preg_replace('/\D/', '', (string)$data['phone']), -10);
$view = $data['view'] ?? '';
$req = $data['req'] ?? 'Website Enquiry';

// Leadrat Website API requires a JSON array [ { ... } ]
$payload = [
    [
        'name' => $data['name'],
        'state' => 'Maharashtra',
        'city' => 'Pune',
        'location' => 'Wakad',
        'budget' => $numericBudget,
        'notes' => "Request: $req | Config: $config | View: $view",
        'email' => '',
        'countryCode' => '91',
        'mobile' => $mobile,
        'project' => 'Krisala Grand Deco Wakad',
        'property' => 'Apartment',
        'leadExpectedBudget' => $numericBudget,
        'propertyType' => 'Flat',
        'submittedDate' => $submittedDate,
        'submittedTime' => $submittedTime,
        'project' => 'Krisala Grand Deco Wakad',
        'source' => 'Krisala Grand Deco Wakad',
        'subSource' => 'Krisala Grand Deco Wakad',
        'CampaignName' => !empty($data['utmCampaign']) ? $data['utmCampaign'] : 'Krisala Grand Deco Wakad',

        'additionalProperties' => [
            'EnquiredFor' => 'Buy',
            'BHKType' => 'Others',
            'NoOfBHK' => $noOfBhk,
            'PreferredView' => $view,
            'RequestType' => $req,
            'SourceUrl' => $data['sourceUrl'] ?? ''
        ]
    ]
];

$ch = curl_init($endpoint);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'API-Key: ' . $apiKey
    ],
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_TIMEOUT => 15
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $curlError]);
    exit;
}

http_response_code($httpCode >= 200 && $httpCode < 300 ? 200 : $httpCode);
echo json_encode([
    'success' => ($httpCode >= 200 && $httpCode < 300),
    'status' => $httpCode,
    'response' => $response
]);
