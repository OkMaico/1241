<?php
// hk/index.php
session_start();
require_once 'config/database.php';

// Verifica se está logado
if (!isLoggedIn()) {
    redirect('login.php');
}

// Pega dados do usuário
$user = getCurrentUser();
if (!$user) {
    session_destroy();
    redirect('login.php');
}

// Estatísticas para o dashboard
$db = getDB();

// Total de usuários
$stmt = $db->query("SELECT COUNT(*) as total FROM users WHERE is_active = 1");
$totalUsers = $stmt->fetch()['total'];

// Total de notícias
$stmt = $db->query("SELECT COUNT(*) as total FROM news WHERE is_published = 1");
$totalNews = $stmt->fetch()['total'];

// Programações hoje
$dayOfWeek = date('w'); // 0 = domingo, 6 = sábado
$stmt = $db->prepare("SELECT COUNT(*) as total FROM schedules WHERE day_of_week = ? AND is_active = 1");
$stmt->execute([$dayOfWeek]);
$todaySchedules = $stmt->fetch()['total'];

// Últimas atividades
$stmt = $db->query("
    SELECT a.*, u.username 
    FROM activity_logs a 
    JOIN users u ON a.user_id = u.id 
    ORDER BY a.created_at DESC 
    LIMIT 10
");
$activities = $stmt->fetchAll();

// Busca dados ao vivo da API
$apiData = @file_get_contents('https://jdhfgjdth.onrender.com/');
$liveData = json_decode($apiData, true);
$currentListeners = $liveData['currentListeners'] ?? 0;
$currentDJ = $liveData['streamTitle'] ?? 'Auto DJ';
$currentShow = $liveData['streamGenre'] ?? 'Programação Musical';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - HK Rádio Habblive</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root { --primary:#7C3AED; --primary2:#A855F7; --bg-dark:#0F1F35; }
        body { font-family: 'Poppins', sans-serif; background: #f3f4f6; }
        .sidebar { background: linear-gradient(180deg, #1a1c2e 0%, #0F1F35 100%); }
        .card-hover { transition: all 0.3s; }
        .card-hover:hover { transform: translateY(-4px); box-shadow: 0 20px 40px rgba(0,0,0,0.1); }
        .stat-card { 
            background: white; 
            border-radius: 16px; 
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            transition: all 0.3s;
        }
        .stat-card:hover { 
            transform: scale(1.02); 
            box-shadow: 0 8px 30px rgba(124,58,237,0.15);
        }
        .menu-item {
            transition: all 0.2s;
        }
        .menu-item:hover {
            background: rgba(124,58,237,0.1);
            padding-left: 28px;
        }
        .menu-item.active {
            background: rgba(124,58,237,0.2);
            border-left: 4px solid var(--primary);
        }
    </style>
</head>
<body>
    <div class="flex h-screen">
        <!-- Sidebar -->
        <aside class="sidebar w-64 text-white">
            <div class="p-6">
                <img src="../logo.png" alt="Rádio Habblive" class="w-32 mx-auto mb-6 drop-shadow-[0_0_15px_rgba(255,0,255,0.5)]">
                <div class="text-center mb-8">
                    <p class="font-semibold"><?= htmlspecialchars($user['username']) ?></p>
                    <span class="text-xs px-2 py-1 rounded-full" style="background: <?= $user['role_color'] ?>20; color: <?= $user['role_color'] ?>">
                        <?= htmlspecialchars($user['role_display']) ?>
                    </span>
                </div>
            </div>
            
            <nav class="px-4">
                <a href="index.php" class="menu-item active flex items-center gap-3 text-white p-3 rounded-lg mb-2">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z"/>
                    </svg>
                    Dashboard
                </a>
                
                <?php if (hasPermission('can_manage_users')): ?>
                <a href="users.php" class="menu-item flex items-center gap-3 text-white p-3 rounded-lg mb-2">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M9 6a3 3 0 11-6 0 3 3 0 016 0zM17 6a3 3 0 11-6 0 3 3 0 016 0zM12.93 17c.046-.327.07-.66.07-1a6.97 6.97 0 00-1.5-4.33A5 5 0 0119 16v1h-6.07zM6 11a5 5 0 015 5v1H1v-1a5 5 0 015-5z"/>
                    </svg>
                    Usuários
                </a>
                <?php endif; ?>
                
                <?php if (hasPermission('can_manage_news')): ?>
                <a href="news.php" class="menu-item flex items-center gap-3 text-white p-3 rounded-lg mb-2">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M2 5a2 2 0 012-2h8a2 2 0 012 2v10a2 2 0 002 2H4a2 2 0 01-2-2V5zm3 1h6v4H5V6zm6 6H5v2h6v-2z"/>
                        <path d="M15 7h1a2 2 0 012 2v5.5a1.5 1.5 0 01-3 0V7z"/>
                    </svg>
                    Notícias
                </a>
                <?php endif; ?>
                
                <?php if (hasPermission('can_manage_schedules')): ?>
                <a href="schedules.php" class="menu-item flex items-center gap-3 text-white p-3 rounded-lg mb-2">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z"/>
                    </svg>
                    Programação
                </a>
                <?php endif; ?>
                
                <?php if (hasPermission('can_manage_promotions')): ?>
                <a href="events.php" class="menu-item flex items-center gap-3 text-white p-3 rounded-lg mb-2">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z"/>
                        <path fill-rule="evenodd" d="M4 5a2 2 0 012-2 1 1 0 000 2H6a2 2 0 00-2 2v6a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-1a1 1 0 100-2 2 2 0 012 2v8a2 2 0 01-2 2H6a2 2 0 01-2-2V5z"/>
                    </svg>
                    Eventos
                </a>
                <?php endif; ?>
                
                <?php if (hasPermission('can_view_logs')): ?>
                <a href="logs.php" class="menu-item flex items-center gap-3 text-white p-3 rounded-lg mb-2">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z"/>
                        <path fill-rule="evenodd" d="M4 5a2 2 0 012-2 1 1 0 000 2H6a2 2 0 00-2 2v6a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-1a1 1 0 100-2 2 2 0 012 2v8a2 2 0 01-2 2H6a2 2 0 01-2-2V5z"/>
                    </svg>
                    Relatórios
                </a>
                <?php endif; ?>
                
                <?php if (hasPermission('can_edit_settings')): ?>
                <a href="settings.php" class="menu-item flex items-center gap-3 text-white p-3 rounded-lg mb-2">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M11.49 3.17c-.38-1.56-2.6-1.56-2.98 0a1.532 1.532 0 01-2.286.948c-1.372-.836-2.942.734-2.106 2.106.54.886.061 2.042-.947 2.287-1.561.379-1.561 2.6 0 2.978a1.532 1.532 0 01.947 2.287c-.836 1.372.734 2.942 2.106 2.106a1.532 1.532 0 012.287.947c.379 1.561 2.6 1.561 2.978 0a1.533 1.533 0 012.287-.947c1.372.836 2.942-.734 2.106-2.106a1.533 1.533 0 01.947-2.287c1.561-.379 1.561-2.6 0-2.978a1.532 1.532 0 01-.947-2.287c.836-1.372-.734-2.942-2.106-2.106a1.532 1.532 0 01-2.287-.947zM10 13a3 3 0 100-6 3 3 0 000 6z"/>
                    </svg>
                    Configurações
                </a>
                <?php endif; ?>
            </nav>
            
            <div class="absolute bottom-0 w-full p-4">
                <a href="logout.php" class="flex items-center gap-3 text-white/70 hover:text-white p-3">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M3 3a1 1 0 00-1 1v12a1 1 0 102 0V4a1 1 0 00-1-1zm10.293 9.293a1 1 0 001.414 1.414l3-3a1 1 0 000-1.414l-3-3a1 1 0 10-1.414 1.414L14.586 9H7a1 1 0 100 2h7.586l-1.293 1.293z"/>
                    </svg>
                    Sair
                </a>
            </div>
        </aside>
        
        <!-- Conteúdo Principal -->
        <main class="flex-1 overflow-y-auto">
            <!-- Header -->
            <header class="bg-white shadow-sm border-b px-8 py-4">
                <div class="flex justify-between items-center">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-800">Dashboard</h1>
                        <p class="text-gray-600">Bem-vindo ao painel de controle</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="text-right">
                            <p class="text-sm text-gray-600">São Paulo</p>
                            <p class="text-lg font-semibold"><?= date('H:i') ?></p>
                        </div>
                    </div>
                </div>
            </header>
            
            <!-- Cards de Estatísticas -->
            <div class="p-8">
                <!-- Estatísticas ao vivo -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                    <div class="stat-card p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-600 text-sm">Ouvintes Agora</p>
                                <p class="text-3xl font-bold text-gray-800"><?= $currentListeners ?></p>
                            </div>
                            <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                                <svg class="w-6 h-6 text-purple-600" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M18 3a1 1 0 00-1.196-.98l-10 2A1 1 0 006 5v9.114A4.369 4.369 0 005 14c-1.657 0-3 .895-3 2s1.343 2 3 2 3-.895 3-2V7.82l8-1.6v5.894A4.37 4.37 0 0015 12c-1.657 0-3 .895-3 2s1.343 2 3 2 3-.895 3-2V3z"/>
                                </svg>
                            </div>
                        </div>
                        <p class="text-xs text-gray-500 mt-2">Ao vivo agora</p>
                    </div>
                    
                    <div class="stat-card p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-600 text-sm">Locutor Atual</p>
                                <p class="text-xl font-bold text-gray-800"><?= htmlspecialchars($currentDJ) ?></p>
                            </div>
                            <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                                <svg class="w-6 h-6 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M2 6a2 2 0 012-2h6a2 2 0 012 2v8a2 2 0 01-2 2H4a2 2 0 01-2-2V6zM14.553 7.106A1 1 0 0014 8v4a1 1 0 00.553.894l2 1A1 1 0 0018 13V7a1 1 0 00-1.447-.894l-2 1z"/>
                                </svg>
                            </div>
                        </div>
                        <p class="text-xs text-gray-500 mt-2"><?= htmlspecialchars($currentShow) ?></p>
                    </div>
                    
                    <div class="stat-card p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-600 text-sm">Total Staff</p>
                                <p class="text-3xl font-bold text-gray-800"><?= $totalUsers ?></p>
                            </div>
                            <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                                <svg class="w-6 h-6 text-blue-600" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M13 6a3 3 0 11-6 0 3 3 0 016 0zM18 8a2 2 0 11-4 0 2 2 0 014 0zM14 15a4 4 0 00-8 0v3h8v-3zM6 8a2 2 0 11-4 0 2 2 0 014 0zM16 18v-3a5.972 5.972 0 00-.75-2.906A3.005 3.005 0 0119 15v3h-3zM4.75 12.094A5.973 5.973 0 004 15v3H1v-3a3 3 0 013.75-2.906z"/>
                                </svg>
                            </div>
                        </div>
                        <p class="text-xs text-gray-500 mt-2">Membros ativos</p>
                    </div>
                    
                    <div class="stat-card p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-600 text-sm">Programas Hoje</p>
                                <p class="text-3xl font-bold text-gray-800"><?= $todaySchedules ?></p>
                            </div>
                            <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center">
                                <svg class="w-6 h-6 text-orange-600" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z"/>
                                </svg>
                            </div>
                        </div>
                        <p class="text-xs text-gray-500 mt-2"><?= ['Domingo','Segunda','Terça','Quarta','Quinta','Sexta','Sábado'][$dayOfWeek] ?></p>
                    </div>
                </div>
                
                <!-- Atividades Recentes -->
                <div class="bg-white rounded-xl shadow-sm p-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">Atividades Recentes</h2>
                    <div class="space-y-3">
                        <?php if (empty($activities)): ?>
                            <p class="text-gray-500 text-center py-4">Nenhuma atividade registrada ainda</p>
                        <?php else: ?>
                            <?php foreach ($activities as $activity): ?>
                            <div class="flex items-center justify-between py-2 border-b border-gray-100">
                                <div class="flex items-center gap-3">
                                    <div class="w-2 h-2 bg-purple-500 rounded-full"></div>
                                    <div>
                                        <p class="text-sm font-medium"><?= htmlspecialchars($activity['username']) ?></p>
                                        <p class="text-xs text-gray-500"><?= htmlspecialchars($activity['action']) ?></p>
                                    </div>
                                </div>
                                <span class="text-xs text-gray-400"><?= formatDate($activity['created_at'], 'd/m H:i') ?></span>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        // Atualiza dados ao vivo a cada 30 segundos
        setInterval(() => {
            location.reload();
        }, 30000);
    </script>
</body>
</html>