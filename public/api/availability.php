<?php
header('Content-Type: application/json; charset=utf-8');

$checkIn = $_GET['check_in'] ?? '';
$checkOut = $_GET['check_out'] ?? '';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkIn) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkOut) || $checkOut <= $checkIn) {
    http_response_code(400);
    echo json_encode(['error' => 'Please provide valid YYYY-MM-DD check-in and check-out dates.']);
    exit;
}

$endpoint = 'https://app.sigiriheavenvilla.com/api/v1/properties/sigiriyas-heaven-villa/availability?check_in=' . urlencode($checkIn) . '&check_out=' . urlencode($checkOut) . '&adults=1';
$ch = curl_init($endpoint);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 8,
    CURLOPT_HTTPHEADER => [
        'Accept: application/json',
        'X-API-Key: shv_nexa_live_2026',
    ],
]);
$raw = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($raw === false || $code >= 400) {
    http_response_code(502);
    echo json_encode(['error' => 'Unable to verify availability right now.']);
    exit;
}

$data = json_decode($raw, true);
$suites = $data['suites'] ?? [];
$villas = array_map(function ($s, $idx) {
    return [
        'villa_id' => $idx + 1,
        'slug' => $s['slug'],
        'name' => $s['name'],
        'available' => (bool) ($s['is_available'] ?? true),
        'reason' => ($s['is_available'] ?? true) ? null : 'Unavailable for selected dates.',
        'suite_type_id' => $s['id'],
    ];
}, $suites, array_keys($suites));

echo json_encode([
    'check_in' => $checkIn,
    'check_out' => $checkOut,
    'nights' => (int) ($data['nights'] ?? 1),
    'villas' => $villas,
]);
