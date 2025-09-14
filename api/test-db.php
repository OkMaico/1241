<?php
// api/test-db.php
// Testa conexão e exibe tabelas básicas (NÃO DEIXE EM PRODUÇÃO).

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../hk/config/database.php';

try {
    $db = getDB();
    $tables = [];
    foreach ($db->query("SHOW TABLES") as $row) {
        $tables[] = array_values($row)[0];
    }
    echo json_encode(['ok' => true, 'tables' => $tables], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
