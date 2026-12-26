<?php
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON request.']);
    exit;
}

$villaId = (int) ($input['villa_id'] ?? 1);
$slug = $villaId === 2 ? 'villa-02' : 'villa-01';
$checkIn = (string) ($input['check_in'] ?? '');
$checkOut = (string) ($input['check_out'] ?? '');
$adults = (int) ($input['adults'] ?? 2);
$children = (int) ($input['children'] ?? 0);
$guestName = trim((string) ($input['guest_name'] ?? ''));
$guestEmail = trim((string) ($input['guest_email'] ?? ''));
$guestPhone = trim((string) ($input['guest_phone'] ?? ''));

if (!$checkIn || !$checkOut || $checkOut <= $checkIn || strlen($guestName) < 2 || !filter_var($guestEmail, FILTER_VALIDATE_EMAIL) || strlen($guestPhone) < 6) {
    http_response_code(400);
    echo json_encode(['error' => 'Please complete all required dates and guest details.']);
    exit;
}

// Resolve suite_type_id from app.sigiriheavenvilla.com
$availUrl = 'https://app.sigiriheavenvilla.com/api/v1/properties/sigiriyas-heaven-villa/availability?check_in=' . urlencode($checkIn) . '&check_out=' . urlencode($checkOut) . '&adults=' . $adults;
$ch = curl_init($availUrl);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 8,
    CURLOPT_HTTPHEADER => ['Accept: application/json', 'X-API-Key: shv_nexa_live_2026'],
]);
$availRaw = curl_exec($ch);
curl_close($ch);
$avail = json_decode($availRaw ?: '{}', true);

$suiteId = null;
$suiteName = $villaId === 2 ? 'Villa 02' : 'Villa 01';
foreach (($avail['suites'] ?? []) as $s) {
    if ($s['slug'] === $slug) {
        $suiteId = $s['id'];
        $suiteName = $s['name'];
        break;
    }
}
if (!$suiteId && !empty($avail['suites'][0]['id'])) {
    $suiteId = $avail['suites'][0]['id'];
    $suiteName = $avail['suites'][0]['name'];
}
if (!$suiteId) {
    http_response_code(502);
    echo json_encode(['error' => 'Booking engine did not return a matching villa.']);
    exit;
}

$notes = [];
if (!empty($input['special_requests'])) $notes[] = 'Guest notes: ' . $input['special_requests'];
if (!empty($input['dietary_requirements'])) $notes[] = 'Dietary: ' . $input['dietary_requirements'];
if (!empty($input['estimated_arrival'])) $notes[] = 'Estimated arrival: ' . $input['estimated_arrival'];
if (!empty($input['services']) && is_array($input['services'])) {
    $svcLines = [];
    foreach ($input['services'] as $svc) {
        $line = $svc['name'] ?? ('Service #' . ($svc['serviceId'] ?? ''));
        if (!empty($svc['preferredDate'])) $line .= ' · date: ' . $svc['preferredDate'];
        if (!empty($svc['participants'])) $line .= ' · guests: ' . $svc['participants'];
        if (!empty($svc['notes'])) $line .= ' · ' . $svc['notes'];
        $svcLines[] = $line;
    }
    if ($svcLines) $notes[] = "Requested experiences & meals:\n" . implode("\n", $svcLines);
}

$payload = [
    'suite_type_id' => $suiteId,
    'check_in' => $checkIn,
    'check_out' => $checkOut,
    'adults' => $adults,
    'children' => $children,
    'guest' => [
        'full_name' => $guestName,
        'email' => $guestEmail,
        'phone' => $guestPhone,
        'country' => $input['guest_country'] ?? null,
    ],
    'include_breakfast' => array_key_exists('include_breakfast', $input) ? (bool) $input['include_breakfast'] : true,
    'special_requests' => implode("\n\n", $notes) ?: null,
];

$postCh = curl_init('https://app.sigiriheavenvilla.com/api/v1/properties/sigiriyas-heaven-villa/bookings');
curl_setopt_array($postCh, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Accept: application/json',
        'X-API-Key: shv_nexa_live_2026',
    ],
]);
$resRaw = curl_exec($postCh);
$code = curl_getinfo($postCh, CURLINFO_HTTP_CODE);
curl_close($postCh);

$resData = json_decode($resRaw ?: '{}', true);
if ($code < 200 || $code >= 300 || empty($resData['booking'])) {
    http_response_code($code >= 400 ? $code : 502);
    echo json_encode(['error' => $resData['message'] ?? 'Unable to submit booking request.']);
    exit;
}

$b = $resData['booking'];
http_response_code(201);
echo json_encode([
    'booking' => [
        'reference' => $b['reference'],
        'status' => 'New Request',
        'villa_name' => $suiteName,
        'check_in' => $checkIn,
        'check_out' => $checkOut,
        'nights' => (int) ($b['nights'] ?? 1),
        'guest_name' => $guestName,
        'guest_email' => $guestEmail,
        'services' => array_map(fn($s) => ['service_name' => $s['name'] ?? 'Requested service'], $input['services'] ?? []),
    ],
    'message' => 'Your booking request has been received. It is pending review and confirmation by the property.',
]);
