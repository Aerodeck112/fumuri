<?php
/**
 * Server Stripe simulat pentru testele automate (NU face parte din aplicatie).
 *   php -S 127.0.0.1:8093 tests/mock-stripe.php
 */
$store = sys_get_temp_dir() . '/fumuri-mock-stripe.json';
$db = is_file($store) ? (json_decode((string)file_get_contents($store), true) ?: []) : [];
$save = static function () use (&$db, $store): void { file_put_contents($store, json_encode($db), LOCK_EX); };
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];
header('Content-Type: application/json');
$out = static function ($data, int $code = 200): bool { http_response_code($code); echo json_encode($data); return true; };

if (str_starts_with($path, '/v1/') && !preg_match('/^Bearer (sk|rk)_test_/', $_SERVER['HTTP_AUTHORIZATION'] ?? '')) {
    return $out(['error' => ['message' => 'Invalid API Key provided']], 401);
}
if ($path === '/v1/balance') {
    return $out(['object' => 'balance', 'livemode' => false]);
}
if ($path === '/v1/checkout/sessions' && $method === 'POST') {
    $key = $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? '';
    foreach ($db as $s) {
        if ($key !== '' && ($s['_idem'] ?? '') === $key) {
            return $out($s);
        }
    }
    $id = 'cs_test_' . bin2hex(random_bytes(12));
    $db[$id] = [
        'id' => $id, 'object' => 'checkout.session', 'livemode' => false, 'status' => 'open', 'payment_status' => 'unpaid',
        'amount_total' => (int)($_POST['line_items'][0]['price_data']['unit_amount'] ?? 0),
        'currency' => $_POST['line_items'][0]['price_data']['currency'] ?? '',
        'metadata' => $_POST['metadata'] ?? [], 'customer_email' => $_POST['customer_email'] ?? null,
        'client_reference_id' => $_POST['client_reference_id'] ?? null, 'expires_at' => (int)($_POST['expires_at'] ?? 0),
        'payment_intent' => null, 'url' => 'http://127.0.0.1:8093/pay/' . $id,
        'success_url' => $_POST['success_url'] ?? '', 'cancel_url' => $_POST['cancel_url'] ?? '', '_idem' => $key,
    ];
    $save();
    return $out($db[$id]);
}
if (preg_match('#^/v1/checkout/sessions/(cs_test_[a-f0-9]+)(/expire)?$#', $path, $m)) {
    if (!isset($db[$m[1]])) {
        return $out(['error' => ['message' => 'No such checkout.session']], 404);
    }
    if (!empty($m[2])) {
        if ($db[$m[1]]['status'] === 'open') {
            $db[$m[1]]['status'] = 'expired';
            $save();
        }
    }
    return $out($db[$m[1]]);
}
// Control pentru teste: marcheaza sesiunea ca platita / modifica suma.
if (preg_match('#^/_test/pay/(cs_test_[a-f0-9]+)$#', $path, $m) && isset($db[$m[1]])) {
    $db[$m[1]]['status'] = 'complete';
    $db[$m[1]]['payment_status'] = 'paid';
    $db[$m[1]]['payment_intent'] ??= 'pi_test_' . bin2hex(random_bytes(8));
    if (isset($_GET['amount'])) {
        $db[$m[1]]['amount_total'] = (int)$_GET['amount'];
    }
    $save();
    return $out($db[$m[1]]);
}
// IndexNow simulat: retine ultima trimitere, ca testele sa o poata citi.
$indexNowStore = sys_get_temp_dir() . '/fumuri-mock-indexnow.json';
if ($path === '/indexnow' && $method === 'POST') {
    file_put_contents($indexNowStore, (string)file_get_contents('php://input'), LOCK_EX);
    return $out(['ok' => true], 202);
}
if ($path === '/_test/indexnow') {
    return $out(is_file($indexNowStore) ? (json_decode((string)file_get_contents($indexNowStore), true) ?: []) : []);
}
if ($path === '/_test/reset') {
    @unlink($indexNowStore);
    $db = [];
    $save();
    return $out(['ok' => true]);
}
return $out(['error' => ['message' => 'Unknown mock endpoint ' . $path]], 404);
