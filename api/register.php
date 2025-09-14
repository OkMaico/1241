<?php
// api/register.php
// Endpoint de registro com verificação da missão no Habblive.

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit;
}

require_once __DIR__ . '/../hk/config/database.php'; // carrega getDB(), hashPassword(), etc.

// Lê JSON do body
$raw = file_get_contents('php://input') ?: '';
$payload = json_decode($raw, true);
if (!is_array($payload)) {
    echo json_encode(['success' => false, 'message' => 'JSON inválido']);
    exit;
}

$username          = isset($payload['username']) ? trim($payload['username']) : '';
$password          = $payload['password'] ?? '';
$habboName         = isset($payload['habbo_name']) ? trim($payload['habbo_name']) : $username;
$verificationCode  = isset($payload['verification_code']) ? trim($payload['verification_code']) : '';

if ($username === '' || $password === '' || $verificationCode === '') {
    echo json_encode(['success' => false, 'message' => 'Campos obrigatórios ausentes']);
    exit;
}

try {
    $db = getDB();

    // Já existe?
    $stmt = $db->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Este usuário já está cadastrado']);
        exit;
    }

    // Verifica missão no Habblive do lado do servidor (sem CORS)
    $apiUrl = 'https://habblive.in/api/user/' . rawurlencode($habboName);
    $ctx = stream_context_create([
        'http' => [
            'method'  => 'GET',
            'timeout' => 10,
            'header'  => "Accept: application/json\r\nUser-Agent: RH-Register/1.0\r\n",
        ]
    ]);
    $response = @file_get_contents($apiUrl, false, $ctx);
    $data = $response ? json_decode($response, true) : null;

    if (!$data || !isset($data['motto'])) {
        echo json_encode(['success' => false, 'message' => 'Usuário não encontrado no Habblive']);
        exit;
    }

    if (stripos((string)$data['motto'], $verificationCode) === false) {
        echo json_encode(['success' => false, 'message' => 'Coloque o código na sua missão e tente novamente']);
        exit;
    }

    // Descobre o role_id do cargo "usuario" automaticamente (evita depender do número exato)
    $roleId = null;
    $stmt = $db->prepare('SELECT id FROM roles WHERE name = ? LIMIT 1');
    $stmt->execute(['usuario']);
    $row = $stmt->fetch();
    if ($row && isset($row['id'])) {
        $roleId = (int)$row['id'];
    } else {
        // Fallback: usa o menor nível de role disponível
        $stmt = $db->query('SELECT id FROM roles ORDER BY level ASC LIMIT 1');
        $row = $stmt->fetch();
        $roleId = $row ? (int)$row['id'] : 1;
    }

    $passwordHash = hashPassword($password);

    // Monta avatar padrão
    $avatarUrl = 'https://habblive.in/imager_radio.php?user=' . rawurlencode($habboName) . '&action=stay&size=l&head_direction=2&direction=2&gesture=sml';

    // Email placeholder (pode ser atualizado depois)
    $email = strtolower(preg_replace('/\s+/', '', $habboName)) . '@habblive.user';

    $stmt = $db->prepare('
        INSERT INTO users (username, password_hash, email, role_id, habbo_name, avatar_url, is_active, created_at)
        VALUES (?, ?, ?, ?, ?, ?, 1, NOW())
    ');
    $ok = $stmt->execute([$username, $passwordHash, $email, $roleId, $habboName, $avatarUrl]);

    if ($ok) {
        echo json_encode([
            'success' => true,
            'message' => 'Conta criada com sucesso! Você já pode fazer login.'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Erro ao criar conta. Tente novamente.']);
    }

} catch (Throwable $e) {
    error_log('Erro no register.php: ' . $e->getMessage());
    $msg = (stripos($e->getMessage(), 'Duplicate entry') !== false)
        ? 'Este usuário já está cadastrado'
        : 'Erro no servidor. Tente novamente mais tarde.';
    echo json_encode(['success' => false, 'message' => $msg]);
}
