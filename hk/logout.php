<?php
// hk/logout.php
session_start();
require_once 'config/database.php';

// Registra o logout
if (isLoggedIn()) {
    logActivity('logout', 'Logout realizado');
    
    // Remove sessão do banco
    $db = getDB();
    $stmt = $db->prepare('DELETE FROM sessions WHERE id = ?');
    $stmt->execute([session_id()]);
}

// Destroi a sessão
session_destroy();

// Redireciona para login
header('Location: login.php');
exit;