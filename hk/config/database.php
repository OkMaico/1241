<?php
// hk/config/database.php
// Configuração do banco de dados

// IMPORTANTE: Atualize estas informações com os dados fornecidos pela Hostinger
define('DB_HOST', 'localhost'); // Ou o host fornecido pela Hostinger
define('DB_NAME', 'u631310492_habblive'); // Nome do banco que você criou
define('DB_USER', 'u631310492_user'); // Usuário do banco
define('DB_PASS', 'Melo31031998'); // Senha do banco
define('SITE_URL', 'https://cornflowerblue-snake-356665.hostingersite.com');
define('DB_CHARSET', 'utf8mb4');

// Configurações do site
define('SITE_URL', 'https://seudominio.com'); // Seu domínio
define('HK_URL', SITE_URL . '/hk');
define('SITE_NAME', 'Rádio Habblive');

// Configurações de segurança
define('SECURE_SESSION', true);
define('SESSION_LIFETIME', 3600); // 1 hora
define('PASSWORD_SALT', 'habblive2025'); // Mude para algo único

// Timezone
date_default_timezone_set('America/Sao_Paulo');

// Níveis de cargo (para comparação hierárquica)
define('ROLE_DEVELOPER', 100);
define('ROLE_CEO', 90);
define('ROLE_DIRETOR', 80);
define('ROLE_ADMIN', 70);
define('ROLE_COORD', 60);
define('ROLE_LOCUTOR', 40);
define('ROLE_REDATOR', 35);
define('ROLE_PROMOTOR', 30);

// Função de conexão com o banco
function getDB() {
    static $db = null;
    
    if ($db === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
            $db = new PDO($dsn, DB_USER, DB_PASS);
            $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $db->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        } catch (PDOException $e) {
            die('Erro de conexão: ' . $e->getMessage());
        }
    }
    
    return $db;
}

// Função para verificar se está logado
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Função para obter dados do usuário logado
function getCurrentUser() {
    if (!isLoggedIn()) return null;
    
    $db = getDB();
    $stmt = $db->prepare('
        SELECT u.*, r.name as role_name, r.display_name as role_display, 
               r.level as role_level, r.color as role_color,
               r.can_access_hk, r.can_manage_users, r.can_manage_news,
               r.can_manage_schedules, r.can_manage_promotions,
               r.can_view_logs, r.can_edit_settings
        FROM users u
        JOIN roles r ON u.role_id = r.id
        WHERE u.id = ? AND u.is_active = 1
    ');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

// Função para verificar permissões específicas
function hasPermission($permission) {
    $user = getCurrentUser();
    if (!$user) return false;
    
    // Developer tem todas as permissões
    if ($user['role_level'] >= ROLE_DEVELOPER) return true;
    
    // Verifica permissão específica
    return isset($user[$permission]) && $user[$permission] == 1;
}

// Função para verificar nível hierárquico
function hasRoleLevel($requiredLevel) {
    $user = getCurrentUser();
    if (!$user) return false;
    
    return $user['role_level'] >= $requiredLevel;
}

// Função para verificar se pode gerenciar outro usuário
function canManageUser($targetUserId) {
    $user = getCurrentUser();
    if (!$user) return false;
    
    // Developer pode gerenciar todos
    if ($user['role_level'] >= ROLE_DEVELOPER) return true;
    
    // Precisa ter permissão de gerenciar usuários
    if (!$user['can_manage_users']) return false;
    
    // Busca o nível do usuário alvo
    $db = getDB();
    $stmt = $db->prepare('
        SELECT r.level 
        FROM users u 
        JOIN roles r ON u.role_id = r.id 
        WHERE u.id = ?
    ');
    $stmt->execute([$targetUserId]);
    $target = $stmt->fetch();
    
    if (!$target) return false;
    
    // Só pode gerenciar usuários de nível inferior
    return $user['role_level'] > $target['level'];
}

// Função para redirecionar
function redirect($url) {
    header("Location: $url");
    exit;
}

// Função para gerar hash de senha
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}

// Função para verificar senha
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Função para sanitizar input
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Função para registrar atividade
function logActivity($action, $description = null) {
    if (!isLoggedIn()) return;
    
    $db = getDB();
    $stmt = $db->prepare('
        INSERT INTO activity_logs (user_id, action, description, ip_address) 
        VALUES (?, ?, ?, ?)
    ');
    $stmt->execute([
        $_SESSION['user_id'],
        $action,
        $description,
        $_SERVER['REMOTE_ADDR'] ?? null
    ]);
}

// Função para formatar data
function formatDate($date, $format = 'd/m/Y H:i') {
    return date($format, strtotime($date));
}

// Função para gerar slug
function generateSlug($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return $text;
}

// Iniciar sessão se não estiver iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}