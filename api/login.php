<?php
// api/login.php
// Endpoint para login de usuários

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Trata requisições OPTIONS (preflight CORS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

session_start();
require_once '../hk/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$username = sanitize($input['username'] ?? '');
$password = $input['password'] ?? '';

if (empty($username) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Preencha todos os campos']);
    exit;
}

try {
    $db = getDB();
    
    // Busca o usuário (pode ser username ou habbo_name)
    $stmt = $db->prepare('
        SELECT u.*, r.name as role_name, r.display_name as role_display, 
               r.level as role_level, r.color as role_color
        FROM users u
        JOIN roles r ON u.role_id = r.id
        WHERE (u.username = ? OR u.habbo_name = ?) AND u.is_active = 1
    ');
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();
    
    if ($user && verifyPassword($password, $user['password_hash'])) {
        // Login bem-sucedido
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_role'] = $user['role_name'];
        
        // Atualiza último login
        $stmt = $db->prepare('UPDATE users SET last_login = NOW() WHERE id = ?');
        $stmt->execute([$user['id']]);
        
        // Registra login (comentado se não existir a função)
        // logActivity('login', 'Login via site');
        
        // Retorna dados do usuário (sem senha)
        echo json_encode([
            'success' => true,
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'habbo_name' => $user['habbo_name'],
                'role' => $user['role_display'],
                'role_color' => $user['role_color'],
                'avatar_url' => "https://habblive.in/imager_radio.php?user=" . urlencode($user['habbo_name']) . "&action=stay&size=l&head_direction=2&direction=2&gesture=sml"
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Usuário ou senha incorretos']);
    }
} catch (Exception $e) {
    error_log('Erro no login: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erro no servidor']);
}