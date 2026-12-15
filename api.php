<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Access-Control-Expose-Headers: X-Auth-Role');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$viewPass  = getenv('VIEW_PASSWORD') ?: '';
$adminPass = getenv('ADMIN_PASSWORD') ?: '';

if ($viewPass === '' || $adminPass === '') {
    http_response_code(500);
    echo json_encode(['error' => 'Passwörter sind in Coolify noch nicht gesetzt']);
    exit;
}

$headers  = function_exists('getallheaders') ? array_change_key_case(getallheaders(), CASE_LOWER) : [];
$provided = $_SERVER['HTTP_X_AUTH_PASSWORD'] ?? $headers['x-auth-password'] ?? '';

$role = null;
if ($provided !== '' && hash_equals($adminPass, $provided)) {
    $role = 'admin';
} elseif ($provided !== '' && hash_equals($viewPass, $provided)) {
    $role = 'guest';
}

if ($role === null) {
    http_response_code(401);
    echo json_encode(['error' => 'Falsches Passwort']);
    exit;
}

header('X-Auth-Role: ' . $role);
$file = '/data/data.json';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $saved = null;
    if (file_exists($file)) {
        $decoded = json_decode((string) file_get_contents($file), true);
        if (json_last_error() === JSON_ERROR_NONE) {
            $saved = $decoded;
        }
    }

    if ($saved === null) {
        echo json_encode([
            'role'    => $role,
            'data'    => null,
            'entries' => [],
            'grades'  => [],
            'bonuses' => [],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (is_array($saved) && !array_is_list($saved)) {
        $saved['role'] = $role;
        echo json_encode($saved, JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode(['role' => $role, 'data' => $saved], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($role !== 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Admin-Passwort erforderlich']);
        exit;
    }

    $raw = file_get_contents('php://input');
    $decoded = json_decode((string) $raw, true);
    if ($raw === '' || json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400);
        echo json_encode(['error' => 'Ungültiges JSON']);
        exit;
    }

    if (is_array($decoded) && !array_is_list($decoded)) {
        unset($decoded['role']);
        $raw = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    if (file_put_contents($file, $raw, LOCK_EX) === false) {
        http_response_code(500);
        echo json_encode(['error' => 'Schreibfehler auf /data/data.json']);
        exit;
    }

    echo json_encode(['status' => 'ok', 'role' => $role]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Methode nicht erlaubt']);
