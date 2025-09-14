<?php
// api/check-habbo.php
// Proxy para a API do Habblive para evitar CORS no navegador.

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$username = isset($_GET['username']) ? trim($_GET['username']) : '';

if ($username === '') {
    echo json_encode(['success' => false, 'message' => 'Username não fornecido']);
    exit;
}

// Monta a URL oficial do Habblive (não permite CORS direto do browser)
$apiUrl = 'https://habblive.in/api/user/' . rawurlencode($username);

// Requisição server-side (sem CORS)
$ctx = stream_context_create([
    'http' => [
        'method'  => 'GET',
        'timeout' => 10,
        'header'  => "Accept: application/json\r\nUser-Agent: RH-Proxy/1.0\r\n",
    ]
]);

$response = @file_get_contents($apiUrl, false, $ctx);

if ($response === false) {
    echo json_encode(['success' => false, 'message' => 'Erro ao consultar a API do Habblive']);
    exit;
}

// Garante JSON válido
$data = json_decode($response, true);
if (!is_array($data) || !isset($data['username'])) {
    echo json_encode(['success' => false, 'message' => 'Usuário não encontrado no Habblive']);
    exit;
}

echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
