<?php
// ====================================================================
// APLICAÇÃO WEB PRINCIPAL (SPA) - NORTEVO GESTÃO
// ====================================================================

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

$isLoggedIn = isset($_SESSION['usuario_id']);
$userRole = $_SESSION['usuario_role'] ?? '';
$userEmail = $_SESSION['usuario_email'] ?? '';

// Buscar configurações dinâmicas do banco
$whatsappSuporte = '5594992950857'; // Fallback padrão
$faviconUrl = 'https://i.ibb.co/4ZLKScrW/modelo-verde.png'; // Fallback padrão
try {
    $stmtConfig = $pdo->query("SELECT chave, valor FROM config");
    while ($rowConfig = $stmtConfig->fetch()) {
        if ($rowConfig['chave'] === 'whatsapp_suporte') {
            $whatsappSuporte = $rowConfig['valor'];
        } elseif ($rowConfig['chave'] === 'favicon_url') {
            $faviconUrl = $rowConfig['valor'];
        }
    }
} catch (Exception $e) {
    // Silencioso
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Gestão de Consultório Premium - NortEvo</title>
    <!-- Favicon com fallback -->
    <link rel="icon" href="<?php echo htmlspecialchars($faviconUrl); ?>">
    
    <!-- Bibliotecas Front-end de Alta Qualidade -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    
    <script>
        // Configuração de cores personalizadas e harmônicas via Tailwind
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        emerald: {
                            800: '#003329',
                            900: '#00261f',
                            DEFAULT: '#004D40'
                        },
                        gold: {
                            100: '#fef7e0',
                            400: '#E5C158',
                            500: '#D4AF37',
                            600: '#B08E27',
                            DEFAULT: '#D4AF37'
                        },
                        bege: {
                            50: '#FDFBF7',
                            100: '#F5EFE6',
                            200: '#EADBC8',
                            DEFAULT: '#FAEBD7'
                        },
                        slate: {
                            800: '#2F4F4F',
                            900: '#1F3F3F'
                        }
                    },
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'Outfit', 'sans-serif']
                    }
                }
            }
        }
    </script>
    
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #FAEBD7;
            transition: background-color 0.3s, color 0.3s;
        }
        body.dark {
            background-color: #121212 !important;
            color: #e5e5e5;
        }
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: transparent;
        }
        ::-webkit-scrollbar-thumb {
            background: #D4AF37;
            border-radius: 10px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #B08E27;
        }
        .glass-login {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.4);
        }
        .dark .glass-login {
            background: rgba(26, 26, 26, 0.85);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        .active-tab {
            background: rgba(0, 77, 64, 0.08);
            border-left: 4px solid #D4AF37;
            color: #004D40;
            font-weight: 600;
        }
        .dark .active-tab {
            background: rgba(212, 175, 55, 0.08);
            border-left: 4px solid #D4AF37;
            color: #D4AF37;
            font-weight: 600;
        }
    </style>
</head>
<body class="h-screen overflow-hidden <?php echo isset($_COOKIE['theme']) && $_COOKIE['theme'] === 'dark' ? 'dark' : ''; ?>">

    <!-- TELA DE LOGIN GLASSMORPHISM (EXIBIDA SE NÃO ESTIVER AUTENTICADO) -->
    <?php if (!$isLoggedIn): ?>
    <div id="login-screen" class="fixed inset-0 z-50 flex items-center justify-center bg-gradient-to-br from-emerald-800 to-emerald-950 px-4">
        <!-- Background Decorativo -->
        <div class="absolute w-72 h-72 bg-gold rounded-full opacity-20 filter blur-3xl -top-12 -left-12"></div>
        <div class="absolute w-96 h-96 bg-emerald rounded-full opacity-20 filter blur-3xl -bottom-24 -right-24"></div>

        <div class="glass-login max-w-md w-full rounded-3xl shadow-2xl p-8 transition-all duration-300 relative z-10">
            <!-- Header do Login -->
            <div class="text-center mb-8">
                <div class="w-20 h-20 mx-auto mb-4 bg-emerald-800 p-2 rounded-2xl border border-gold-500 shadow-lg flex items-center justify-center">
                    <img src="https://i.ibb.co/7NgQVHB7/Logo-Nort-Evo-1.png" alt="Logo" class="rounded-xl w-full h-full object-cover">
                </div>
                <h2 class="text-2xl font-extrabold text-emerald-800 dark:text-gold-500">NortEvo</h2>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 uppercase tracking-widest font-semibold">Sistema de Gestão Empresarial</p>
            </div>

            <!-- Formulário de Login -->
            <form id="form-login" onsubmit="handleLogin(event)" class="space-y-5">
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-2">E-mail Corporativo</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                            <i class="bi bi-envelope"></i>
                        </span>
                        <input type="email" id="login-email" required class="block w-full pl-10 pr-4 py-3 border border-gray-300 dark:border-gray-700 rounded-xl bg-white dark:bg-zinc-800 text-gray-900 dark:text-white text-sm focus:outline-none focus:ring-2 focus:ring-gold-500" placeholder="exemplo@gmail.com">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-2">Senha de Acesso</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                            <i class="bi bi-shield-lock"></i>
                        </span>
                        <input type="password" id="login-password" class="block w-full pl-10 pr-4 py-3 border border-gray-300 dark:border-gray-700 rounded-xl bg-white dark:bg-zinc-800 text-gray-900 dark:text-white text-sm focus:outline-none focus:ring-2 focus:ring-gold-500" placeholder="••••••••">
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs text-gray-500">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" checked class="rounded border-gray-300 text-gold-500 focus:ring-gold-500">
                        Manter conectado
                    </label>
                    <a href="https://wa.me/5594981459500" target="_blank" class="hover:text-gold-500 transition-colors">Esqueceu a senha? Suporte</a>
                </div>

                <button type="submit" class="w-full py-3 bg-emerald hover:bg-emerald-800 text-white font-bold rounded-xl shadow-lg hover:shadow-xl transition-all flex items-center justify-center gap-2 uppercase text-xs tracking-wider border border-gold-500/20">
                    Entrar no Sistema
                    <i class="bi bi-arrow-right-short text-lg"></i>
                </button>
            </form>
            
            <div class="mt-6 text-center text-xs text-gray-400">
                Acesso seguro via SSL de ponta-a-ponta.
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- INTERFACE DO SISTEMA PRINCIPAL (SPA) -->
    <div class="flex h-screen overflow-hidden bg-bege-100 dark:bg-zinc-950 transition-colors">
        
        <!-- SIDEBAR DE NAVEGAÇÃO -->
        <aside class="w-64 bg-white dark:bg-zinc-900 border-r border-gray-200 dark:border-zinc-800 flex flex-col justify-between z-20 shrink-0">
            <!-- Header Sidebar -->
            <div class="p-6 border-b border-gray-100 dark:border-zinc-800">
                <div class="flex items-center gap-3">
                    <img src="https://i.ibb.co/7NgQVHB7/Logo-Nort-Evo-1.png" alt="Logo" class="w-12 h-12 rounded-xl object-cover border border-gold-500 shadow-md">
                    <div>
                        <h1 class="font-extrabold text-lg text-emerald dark:text-gold-500 leading-tight">NortEvo</h1>
                        <span class="text-[10px] text-gray-400 dark:text-gray-500 tracking-widest uppercase font-bold">Painel de Gestão</span>
                    </div>
                </div>
            </div>

            <!-- Links de Navegação -->
            <nav id="sidebar-nav" class="flex-1 py-4 overflow-y-auto space-y-1">
                <button onclick="switchTab('dashboard')" class="sidebar-link w-full flex items-center gap-3 px-6 py-3 text-sm text-gray-600 dark:text-gray-400 hover:bg-emerald-800/5 hover:text-emerald dark:hover:text-gold-500 transition-all text-left">
                    <i class="bi bi-grid text-base"></i>
                    Dashboard Estatístico
                </button>
                <button onclick="switchTab('clientes')" class="sidebar-link w-full flex items-center gap-3 px-6 py-3 text-sm text-gray-600 dark:text-gray-400 hover:bg-emerald-800/5 hover:text-emerald dark:hover:text-gold-500 transition-all text-left">
                    <i class="bi bi-people text-base"></i>
                    Clientes
                </button>
                <button onclick="switchTab('atendimentos')" class="sidebar-link w-full flex items-center gap-3 px-6 py-3 text-sm text-gray-600 dark:text-gray-400 hover:bg-emerald-800/5 hover:text-emerald dark:hover:text-gold-500 transition-all text-left">
                    <i class="bi bi-heart-pulse text-base"></i>
                    Atendimentos
                </button>
                <button onclick="switchTab('leads')" class="sidebar-link w-full flex items-center gap-3 px-6 py-3 text-sm text-gray-600 dark:text-gray-400 hover:bg-emerald-800/5 hover:text-emerald dark:hover:text-gold-500 transition-all text-left">
                    <i class="bi bi-megaphone text-base"></i>
                    Leads Recebidos
                </button>
                <button onclick="switchTab('consultorias')" class="sidebar-link w-full flex items-center gap-3 px-6 py-3 text-sm text-gray-600 dark:text-gray-400 hover:bg-emerald-800/5 hover:text-emerald dark:hover:text-gold-500 transition-all text-left">
                    <i class="bi bi-briefcase text-base"></i>
                    Consultorias
                </button>
                <button onclick="switchTab('notas_fiscais')" class="sidebar-link w-full flex items-center gap-3 px-6 py-3 text-sm text-gray-600 dark:text-gray-400 hover:bg-emerald-800/5 hover:text-emerald dark:hover:text-gold-500 transition-all text-left">
                    <i class="bi bi-file-earmark-text text-base"></i>
                    Notas Fiscais
                </button>
                <button onclick="switchTab('despesas')" class="sidebar-link w-full flex items-center gap-3 px-6 py-3 text-sm text-gray-600 dark:text-gray-400 hover:bg-emerald-800/5 hover:text-emerald dark:hover:text-gold-500 transition-all text-left">
                    <i class="bi bi-cash-stack text-base"></i>
                    Despesas Financeiras
                </button>
                <button onclick="switchTab('boletos')" class="sidebar-link w-full flex items-center gap-3 px-6 py-3 text-sm text-gray-600 dark:text-gray-400 hover:bg-emerald-800/5 hover:text-emerald dark:hover:text-gold-500 transition-all text-left">
                    <i class="bi bi-barcode text-base"></i>
                    Boletos e Cobranças
                </button>
                <button onclick="switchTab('visitas')" class="sidebar-link w-full flex items-center gap-3 px-6 py-3 text-sm text-gray-600 dark:text-gray-400 hover:bg-emerald-800/5 hover:text-emerald dark:hover:text-gold-500 transition-all text-left">
                    <i class="bi bi-geo-alt text-base"></i>
                    Visitas Técnicas
                </button>
                <button onclick="switchTab('documentos')" class="sidebar-link w-full flex items-center gap-3 px-6 py-3 text-sm text-gray-600 dark:text-gray-400 hover:bg-emerald-800/5 hover:text-emerald dark:hover:text-gold-500 transition-all text-left">
                    <i class="bi bi-file-earmark-arrow-up text-base"></i>
                    Documentos Upload
                </button>

                <!-- Menus Administrativos Restritos -->
                <?php if ($userRole === 'admin' || $userRole === 'desenvolvedor'): ?>
                <div class="pt-4 mt-4 border-t border-gray-100 dark:border-zinc-800">
                    <span class="px-6 text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest">Painel Admin</span>
                    <button onclick="switchTab('usuarios')" class="sidebar-link w-full flex items-center gap-3 px-6 py-3 text-sm text-gray-600 dark:text-gray-400 hover:bg-emerald-800/5 hover:text-emerald dark:hover:text-gold-500 transition-all text-left">
                        <i class="bi bi-shield-lock text-base"></i>
                        Usuários do Sistema
                    </button>
                    <button onclick="switchTab('logs')" class="sidebar-link w-full flex items-center gap-3 px-6 py-3 text-sm text-gray-600 dark:text-gray-400 hover:bg-emerald-800/5 hover:text-emerald dark:hover:text-gold-500 transition-all text-left">
                        <i class="bi bi-list-columns-reverse text-base"></i>
                        Logs do Sistema
                    </button>
                </div>
                <?php endif; ?>
            </nav>

            <!-- Footer Sidebar com Informações do Usuário -->
            <div class="p-4 border-t border-gray-100 dark:border-zinc-800 bg-gray-50 dark:bg-zinc-900/50">
                <div class="flex items-center gap-3 mb-3">
                    <?php if (!empty($_SESSION['usuario_foto_url'])): ?>
                        <img src="<?php echo htmlspecialchars($_SESSION['usuario_foto_url']); ?>" alt="Avatar" class="w-8 h-8 rounded-full object-cover border border-gold-500 shadow-md shrink-0">
                    <?php else: ?>
                        <div class="w-8 h-8 rounded-full bg-emerald-800 flex items-center justify-center text-white text-xs font-bold border border-gold-500 shadow-inner shrink-0">
                            <?php echo strtoupper(substr(!empty($_SESSION['usuario_nome']) ? $_SESSION['usuario_nome'] : $userEmail, 0, 2)); ?>
                        </div>
                    <?php endif; ?>
                    <div class="overflow-hidden">
                        <h4 class="text-xs font-bold text-gray-800 dark:text-gray-200 truncate leading-tight"><?php echo htmlspecialchars(!empty($_SESSION['usuario_nome']) ? $_SESSION['usuario_nome'] : $userEmail); ?></h4>
                        <span class="text-[9px] uppercase font-bold text-gold-500 tracking-wider"><?php echo htmlspecialchars($userRole); ?></span>
                    </div>
                </div>
                <button onclick="triggerLogout()" class="w-full py-2 bg-red-50 hover:bg-red-100 dark:bg-red-950/20 dark:hover:bg-red-950/40 text-red-600 hover:text-red-700 font-bold text-xs uppercase tracking-wide rounded-lg transition-all flex items-center justify-center gap-2 border border-red-200 dark:border-red-950/30">
                    <i class="bi bi-box-arrow-left text-sm"></i>
                    Sair do Painel
                </button>
            </div>
        </aside>

        <!-- CONTEÚDO PRINCIPAL DIREITA -->
        <main class="flex-1 flex flex-col overflow-hidden">
            <!-- Barra Superior -->
            <header class="h-16 border-b border-gray-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 flex justify-between items-center px-8 z-10">
                <div class="flex items-center gap-4">
                    <button class="md:hidden text-gray-500 hover:text-emerald focus:outline-none">
                        <i class="bi bi-list text-2xl"></i>
                    </button>
                    <h2 id="page-title" class="text-lg font-bold text-emerald-800 dark:text-gold-500">Dashboard Estatístico</h2>
                </div>

                <div class="flex items-center gap-4">
                    <!-- Toggle Tema Dark/Light -->
                    <button onclick="toggleTheme()" class="w-10 h-10 rounded-full border border-gray-200 dark:border-zinc-800 bg-gray-50 dark:bg-zinc-800/50 text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-zinc-800 transition-all flex items-center justify-center">
                        <i id="theme-icon" class="bi bi-moon-stars"></i>
                    </button>
                    <!-- Alerta retorno rápido -->
                    <div id="badge-retorno" class="hidden relative">
                        <button onclick="switchTab('dashboard')" class="w-10 h-10 rounded-full border border-red-200 bg-red-50 dark:bg-red-950/10 text-red-500 hover:bg-red-100 transition-all flex items-center justify-center">
                            <i class="bi bi-bell-fill"></i>
                        </button>
                        <span id="badge-count" class="absolute -top-1 -right-1 w-5 h-5 bg-red-600 border border-white text-white text-[10px] font-bold rounded-full flex items-center justify-center shadow-md">0</span>
                    </div>
                    <!-- Data Atual Formatada -->
                    <div class="text-xs text-gray-500 dark:text-gray-400 hidden sm:block bg-gray-50 dark:bg-zinc-800/30 px-3 py-2 rounded-lg border border-gray-100 dark:border-zinc-800">
                        <i class="bi bi-calendar3 mr-2 text-gold-500"></i>
                        <span id="header-date">Carregando...</span>
                    </div>
                </div>
            </header>

            <!-- Área de Scroll de Conteúdo Reativo -->
            <div id="content-scroll" class="flex-1 overflow-y-auto p-8">
                
                <!-- ------------------------------------------------------------- -->
                <!-- ABA 1: DASHBOARD ESTATÍSTICO -->
                <!-- ------------------------------------------------------------- -->
                <section id="tab-dashboard" class="tab-content hidden space-y-8">
                    <!-- Filtro do Período -->
                    <div class="bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 p-6 rounded-2xl flex flex-wrap gap-4 items-center justify-between shadow-sm">
                        <div>
                            <h3 class="font-extrabold text-emerald dark:text-gold-500 text-lg">Período de Análise</h3>
                            <p class="text-xs text-gray-400 dark:text-gray-500">Mude o filtro para visualizar dados históricos consolidados.</p>
                        </div>
                        <div class="flex gap-2">
                            <select id="filtro-mes" class="px-3 py-2 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 text-sm focus:outline-none focus:ring-2 focus:ring-gold-500">
                                <option value="0">Ano Completo</option>
                                <option value="1">Janeiro</option>
                                <option value="2">Fevereiro</option>
                                <option value="3">Março</option>
                                <option value="4">Abril</option>
                                <option value="5">Maio</option>
                                <option value="6">Junho</option>
                                <option value="7">Julho</option>
                                <option value="8">Agosto</option>
                                <option value="9">Setembro</option>
                                <option value="10">Outubro</option>
                                <option value="11">Novembro</option>
                                <option value="12">Dezembro</option>
                            </select>
                            <select id="filtro-ano" class="px-3 py-2 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 text-sm focus:outline-none focus:ring-2 focus:ring-gold-500">
                                <option value="2026">2026</option>
                                <option value="2025">2025</option>
                            </select>
                            <button onclick="carregarDashboard()" class="px-4 py-2 bg-emerald hover:bg-emerald-800 text-white font-bold rounded-xl text-xs uppercase tracking-wider transition-all border border-gold-500/20 flex items-center gap-2">
                                <i class="bi bi-funnel"></i> Filtrar
                            </button>
                        </div>
                    </div>

                    <!-- KPIs Superiores -->
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6">
                        <!-- KPI 1 -->
                        <div class="bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 p-6 rounded-2xl shadow-sm hover:shadow-md transition-all flex items-center gap-4">
                            <div class="w-12 h-12 bg-emerald-800/10 dark:bg-gold-500/10 text-emerald dark:text-gold-500 rounded-xl flex items-center justify-center text-xl font-bold shrink-0">
                                <i class="bi bi-cash-coin text-2xl"></i>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider">Faturamento Período</span>
                                <h3 id="kpi-faturamento" class="text-2xl font-black text-gray-800 dark:text-white leading-tight">R$ 0,00</h3>
                            </div>
                        </div>
                        <!-- KPI 2 -->
                        <div class="bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 p-6 rounded-2xl shadow-sm hover:shadow-md transition-all flex items-center gap-4">
                            <div class="w-12 h-12 bg-red-100 dark:bg-red-950/15 text-red-500 rounded-xl flex items-center justify-center text-xl font-bold shrink-0">
                                <i class="bi bi-wallet2 text-2xl"></i>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider">Despesas Totais</span>
                                <h3 id="kpi-despesas" class="text-2xl font-black text-gray-800 dark:text-white leading-tight">R$ 0,00</h3>
                            </div>
                        </div>
                        <!-- KPI 3 -->
                        <div class="bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 p-6 rounded-2xl shadow-sm hover:shadow-md transition-all flex items-center gap-4">
                            <div class="w-12 h-12 bg-green-100 dark:bg-green-950/15 text-green-500 rounded-xl flex items-center justify-center text-xl font-bold shrink-0">
                                <i class="bi bi-currency-dollar text-2xl"></i>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider">Lucro Estimado</span>
                                <h3 id="kpi-lucro" class="text-2xl font-black text-gray-800 dark:text-white leading-tight">R$ 0,00</h3>
                            </div>
                        </div>
                        <!-- KPI 4 -->
                        <div class="bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 p-6 rounded-2xl shadow-sm hover:shadow-md transition-all flex items-center gap-4">
                            <div class="w-12 h-12 bg-amber-100 dark:bg-amber-950/15 text-amber-500 rounded-xl flex items-center justify-center text-xl font-bold shrink-0">
                                <i class="bi bi-people-fill text-2xl"></i>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider">Total de Clientes</span>
                                <h3 id="kpi-clientes" class="text-2xl font-black text-gray-800 dark:text-white leading-tight">0</h3>
                            </div>
                        </div>
                    </div>

                    <!-- Seção de Alertas Críticos (Sem Retorno) -->
                    <div id="container-alerta-ausentes" class="hidden bg-gradient-to-r from-red-500/10 to-amber-500/10 border border-red-200 dark:border-red-950/20 p-6 rounded-2xl shadow-inner">
                        <div class="flex items-center gap-3 mb-4">
                            <span class="w-10 h-10 rounded-xl bg-red-600 text-white flex items-center justify-center shadow-lg"><i class="bi bi-exclamation-triangle-fill"></i></span>
                            <div>
                                <h4 class="font-extrabold text-red-700 dark:text-red-400">Atenção: Clientes sem Consulta há mais de 45 dias!</h4>
                                <p class="text-xs text-red-500">Estes clientes precisam de contato ativo para pós-atendimento ou reagendamento.</p>
                            </div>
                        </div>
                        <div id="tabela-ausentes" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <!-- Inserido dinamicamente via JS -->
                        </div>
                    </div>

                    <!-- Bloco de Gráficos Otimizados -->
                    <div class="grid grid-cols-1 xl:grid-cols-2 gap-8">
                        <!-- Gráfico 1 -->
                        <div class="bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 p-6 rounded-2xl shadow-sm">
                            <h4 class="font-bold text-emerald dark:text-gold-500 mb-4 flex items-center gap-2"><i class="bi bi-graph-up-arrow"></i> Faturamento vs Despesa</h4>
                            <div class="h-[280px]">
                                <canvas id="chart-faturamento"></canvas>
                            </div>
                        </div>
                        <!-- Gráfico 2 -->
                        <div class="bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 p-6 rounded-2xl shadow-sm">
                            <h4 class="font-bold text-emerald dark:text-gold-500 mb-4 flex items-center gap-2"><i class="bi bi-funnel"></i> Origem de Leads (Total)</h4>
                            <div class="h-[280px]">
                                <canvas id="chart-leads"></canvas>
                            </div>
                        </div>
                        <!-- Gráfico 3 -->
                        <div class="bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 p-6 rounded-2xl shadow-sm">
                            <h4 class="font-bold text-emerald dark:text-gold-500 mb-4 flex items-center gap-2"><i class="bi bi-pie-chart"></i> Despesas por Categoria</h4>
                            <div class="h-[280px]">
                                <canvas id="chart-despesas-cat"></canvas>
                            </div>
                        </div>
                        <!-- Gráfico 4 -->
                        <div class="bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 p-6 rounded-2xl shadow-sm">
                            <h4 class="font-bold text-emerald dark:text-gold-500 mb-4 flex items-center gap-2"><i class="bi bi-check2-circle"></i> Clientes Novos vs Recorrentes</h4>
                            <div class="h-[280px]">
                                <canvas id="chart-clientes-recorrencia"></canvas>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- ------------------------------------------------------------- -->
                <!-- ABA 2: CLIENTES -->
                <!-- ------------------------------------------------------------- -->
                <section id="tab-clientes" class="tab-content hidden space-y-6">
                    <div class="flex justify-between items-center bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 p-6 rounded-2xl shadow-sm">
                        <div class="flex items-center gap-3 w-1/2">
                            <i class="bi bi-search text-gray-400"></i>
                            <input type="text" id="busca-clientes" onkeyup="filtrarTabela('clientes')" class="w-full py-2 bg-transparent text-sm focus:outline-none text-gray-900 dark:text-white" placeholder="Pesquisar por nome, CPF/CNPJ, cidade...">
                        </div>
                        <button onclick="abrirModalCadastro('clientes')" class="px-4 py-2 bg-emerald hover:bg-emerald-800 text-white font-bold rounded-xl text-xs uppercase tracking-wider transition-all border border-gold-500/20 flex items-center gap-2">
                            <i class="bi bi-plus-circle"></i> Novo Cliente
                        </button>
                    </div>

                    <div class="bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 rounded-2xl shadow-sm overflow-hidden">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-50 dark:bg-zinc-800/50 text-gray-500 font-bold border-b border-gray-200 dark:border-zinc-800 text-center">
                                <tr>
                                    <th class="py-4 px-6 text-center">ID</th>
                                    <th class="py-4 px-6">Nome</th>
                                    <th class="py-4 px-6">CPF/CNPJ</th>
                                    <th class="py-4 px-6">Telefone</th>
                                    <th class="py-4 px-6">Cidade</th>
                                    <th class="py-4 px-6">Status</th>
                                    <th class="py-4 px-6 text-center">Ações</th>
                                </tr>
                            </thead>
                            <tbody id="tabela-clientes-corpo" class="divide-y divide-gray-100 dark:divide-zinc-800/50 text-center">
                                <!-- Inserido dinamicamente via JS -->
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- ------------------------------------------------------------- -->
                <!-- ABA 3: ATENDIMENTOS -->
                <!-- ------------------------------------------------------------- -->
                <section id="tab-atendimentos" class="tab-content hidden space-y-6">
                    <div class="flex justify-between items-center bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 p-6 rounded-2xl shadow-sm">
                        <div class="flex items-center gap-3 w-1/2">
                            <i class="bi bi-search text-gray-400"></i>
                            <input type="text" id="busca-atendimentos" onkeyup="filtrarTabela('atendimentos')" class="w-full py-2 bg-transparent text-sm focus:outline-none text-gray-900 dark:text-white" placeholder="Pesquisar por paciente, plano, forma de pagamento...">
                        </div>
                        <button onclick="abrirModalCadastro('atendimentos')" class="px-4 py-2 bg-emerald hover:bg-emerald-800 text-white font-bold rounded-xl text-xs uppercase tracking-wider transition-all border border-gold-500/20 flex items-center gap-2">
                            <i class="bi bi-plus-circle"></i> Novo Atendimento
                        </button>
                    </div>

                    <div class="bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 rounded-2xl shadow-sm overflow-hidden">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-50 dark:bg-zinc-800/50 text-gray-500 font-bold border-b border-gray-200 dark:border-zinc-800 text-center">
                                <tr>
                                    <th class="py-4 px-6 text-center">ID</th>
                                    <th class="py-4 px-6">Paciente</th>
                                    <th class="py-4 px-6">Data</th>
                                    <th class="py-4 px-6">Tipo</th>
                                    <th class="py-4 px-6">Plano</th>
                                    <th class="py-4 px-6">Valor Total</th>
                                    <th class="py-4 px-6 text-center">Ações</th>
                                </tr>
                            </thead>
                            <tbody id="tabela-atendimentos-corpo" class="divide-y divide-gray-100 dark:divide-zinc-800/50 text-center">
                                <!-- Inserido dinamicamente via JS -->
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Outras Abas Básicas Criadas Dinamicamente pelo SPA -->
                <section id="tab-leads" class="tab-content hidden space-y-6">
                    <div class="flex justify-between items-center bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 p-6 rounded-2xl shadow-sm">
                        <div class="flex items-center gap-3 w-1/2">
                            <i class="bi bi-search text-gray-400"></i>
                            <input type="text" id="busca-leads" onkeyup="filtrarTabela('leads')" class="w-full py-2 bg-transparent text-sm focus:outline-none text-gray-900 dark:text-white" placeholder="Pesquisar leads por origem ou interesse...">
                        </div>
                        <button onclick="abrirModalCadastro('leads')" class="px-4 py-2 bg-emerald hover:bg-emerald-800 text-white font-bold rounded-xl text-xs uppercase tracking-wider transition-all border border-gold-500/20 flex items-center gap-2">
                            <i class="bi bi-plus-circle"></i> Lançar Leads Diários
                        </button>
                    </div>

                    <div class="bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 rounded-2xl shadow-sm overflow-hidden">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-50 dark:bg-zinc-800/50 text-gray-500 font-bold border-b border-gray-200 dark:border-zinc-800 text-center">
                                <tr>
                                    <th class="py-4 px-6 text-center">ID</th>
                                    <th class="py-4 px-6">Data</th>
                                    <th class="py-4 px-6">Origem do Lead</th>
                                    <th class="py-4 px-6">Interesse</th>
                                    <th class="py-4 px-6">Leads Recebidos</th>
                                    <th class="py-4 px-6">Agendados</th>
                                    <th class="py-4 px-6">Remarcados</th>
                                    <th class="py-4 px-6 text-center">Ações</th>
                                </tr>
                            </thead>
                            <tbody id="tabela-leads-corpo" class="divide-y divide-gray-100 dark:divide-zinc-800/50 text-center">
                                <!-- Inserido dinamicamente via JS -->
                            </tbody>
                        </table>
                    </div>
                </section>

                <section id="tab-consultorias" class="tab-content hidden space-y-6">
                    <div class="flex justify-between items-center bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 p-6 rounded-2xl shadow-sm">
                        <div class="flex items-center gap-3 w-1/2">
                            <i class="bi bi-search text-gray-400"></i>
                            <input type="text" id="busca-consultorias" onkeyup="filtrarTabela('consultorias')" class="w-full py-2 bg-transparent text-sm focus:outline-none text-gray-900 dark:text-white" placeholder="Pesquisar por paciente, tipo de consultoria ou status...">
                        </div>
                        <button onclick="abrirModalCadastro('consultorias')" class="px-4 py-2 bg-emerald hover:bg-emerald-800 text-white font-bold rounded-xl text-xs uppercase tracking-wider transition-all border border-gold-500/20 flex items-center gap-2">
                            <i class="bi bi-plus-circle"></i> Nova Consultoria
                        </button>
                    </div>

                    <div class="bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 rounded-2xl shadow-sm overflow-hidden">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-50 dark:bg-zinc-800/50 text-gray-500 font-bold border-b border-gray-200 dark:border-zinc-800 text-center">
                                <tr>
                                    <th class="py-4 px-6 text-center">ID</th>
                                    <th class="py-4 px-6">Nome do Paciente</th>
                                    <th class="py-4 px-6">Tipo de Consultoria</th>
                                    <th class="py-4 px-6">Data de Início</th>
                                    <th class="py-4 px-6">Data de Término</th>
                                    <th class="py-4 px-6">Status</th>
                                    <th class="py-4 px-6 text-center">Ações</th>
                                </tr>
                            </thead>
                            <tbody id="tabela-consultorias-corpo" class="divide-y divide-gray-100 dark:divide-zinc-800/50 text-center">
                                <!-- Inserido dinamicamente via JS -->
                            </tbody>
                        </table>
                    </div>
                </section>

                <section id="tab-notas_fiscais" class="tab-content hidden space-y-6">
                    <div class="flex justify-between items-center bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 p-6 rounded-2xl shadow-sm">
                        <div class="flex items-center gap-3 w-1/2">
                            <i class="bi bi-search text-gray-400"></i>
                            <input type="text" id="busca-notas_fiscais" onkeyup="filtrarTabela('notas_fiscais')" class="w-full py-2 bg-transparent text-sm focus:outline-none text-gray-900 dark:text-white" placeholder="Pesquisar por paciente, número da NF ou status...">
                        </div>
                        <button onclick="abrirModalCadastro('notas_fiscais')" class="px-4 py-2 bg-emerald hover:bg-emerald-800 text-white font-bold rounded-xl text-xs uppercase tracking-wider transition-all border border-gold-500/20 flex items-center gap-2">
                            <i class="bi bi-plus-circle"></i> Emitir NF
                        </button>
                    </div>

                    <div class="bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 rounded-2xl shadow-sm overflow-hidden">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-50 dark:bg-zinc-800/50 text-gray-500 font-bold border-b border-gray-200 dark:border-zinc-800 text-center">
                                <tr>
                                    <th class="py-4 px-6 text-center">ID Nota</th>
                                    <th class="py-4 px-6">Data Registro</th>
                                    <th class="py-4 px-6">Nome do Paciente</th>
                                    <th class="py-4 px-6">Nº NF</th>
                                    <th class="py-4 px-6">Valor NF</th>
                                    <th class="py-4 px-6">Status NF</th>
                                    <th class="py-4 px-6 text-center">Ações</th>
                                </tr>
                            </thead>
                            <tbody id="tabela-notas_fiscais-corpo" class="divide-y divide-gray-100 dark:divide-zinc-800/50 text-center">
                                <!-- Inserido dinamicamente via JS -->
                            </tbody>
                        </table>
                    </div>
                </section>

                <section id="tab-despesas" class="tab-content hidden space-y-6">
                    <div class="flex justify-between items-center bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 p-6 rounded-2xl shadow-sm">
                        <div class="flex items-center gap-3 w-1/2">
                            <i class="bi bi-search text-gray-400"></i>
                            <input type="text" id="busca-despesas" onkeyup="filtrarTabela('despesas')" class="w-full py-2 bg-transparent text-sm focus:outline-none text-gray-900 dark:text-white" placeholder="Pesquisar por categoria, valor, descrição...">
                        </div>
                        <button onclick="abrirModalCadastro('despesas')" class="px-4 py-2 bg-emerald hover:bg-emerald-800 text-white font-bold rounded-xl text-xs uppercase tracking-wider transition-all border border-gold-500/20 flex items-center gap-2">
                            <i class="bi bi-plus-circle"></i> Nova Despesa
                        </button>
                    </div>

                    <div class="bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 rounded-2xl shadow-sm overflow-hidden">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-50 dark:bg-zinc-800/50 text-gray-500 font-bold border-b border-gray-200 dark:border-zinc-800 text-center">
                                <tr>
                                    <th class="py-4 px-6 text-center">ID</th>
                                    <th class="py-4 px-6">Data</th>
                                    <th class="py-4 px-6">Categoria</th>
                                    <th class="py-4 px-6">Valor</th>
                                    <th class="py-4 px-6">Descrição</th>
                                    <th class="py-4 px-6 text-center">Ações</th>
                                </tr>
                            </thead>
                            <tbody id="tabela-despesas-corpo" class="divide-y divide-gray-100 dark:divide-zinc-800/50 text-center">
                                <!-- Inserido dinamicamente via JS -->
                            </tbody>
                        </table>
                    </div>
                </section>

                <section id="tab-boletos" class="tab-content hidden space-y-6">
                    <div class="flex justify-between items-center bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 p-6 rounded-2xl shadow-sm">
                        <div class="flex items-center gap-3 w-1/2">
                            <i class="bi bi-search text-gray-400"></i>
                            <input type="text" id="busca-boletos" onkeyup="filtrarTabela('boletos')" class="w-full py-2 bg-transparent text-sm focus:outline-none text-gray-900 dark:text-white" placeholder="Pesquisar boletos...">
                        </div>
                        <button onclick="abrirModalCadastro('boletos')" class="px-4 py-2 bg-emerald hover:bg-emerald-800 text-white font-bold rounded-xl text-xs uppercase tracking-wider transition-all border border-gold-500/20 flex items-center gap-2">
                            <i class="bi bi-plus-circle"></i> Novo Boleto
                        </button>
                    </div>

                    <div class="bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 rounded-2xl shadow-sm overflow-hidden">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-50 dark:bg-zinc-800/50 text-gray-500 font-bold border-b border-gray-200 dark:border-zinc-800 text-center">
                                <tr>
                                    <th class="py-4 px-6 text-center">ID</th>
                                    <th class="py-4 px-6">Número Boleto</th>
                                    <th class="py-4 px-6">Valor</th>
                                    <th class="py-4 px-6">Data Vencimento</th>
                                    <th class="py-4 px-6">Data Pagamento</th>
                                    <th class="py-4 px-6">Status</th>
                                    <th class="py-4 px-6 text-center">Ações</th>
                                </tr>
                            </thead>
                            <tbody id="tabela-boletos-corpo" class="divide-y divide-gray-100 dark:divide-zinc-800/50 text-center">
                                <!-- Inserido dinamicamente via JS -->
                            </tbody>
                        </table>
                    </div>
                </section>

                <section id="tab-visitas" class="tab-content hidden space-y-6">
                    <div class="flex justify-between items-center bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 p-6 rounded-2xl shadow-sm">
                        <div class="flex items-center gap-3 w-1/2">
                            <i class="bi bi-search text-gray-400"></i>
                            <input type="text" id="busca-visitas" onkeyup="filtrarTabela('visitas')" class="w-full py-2 bg-transparent text-sm focus:outline-none text-gray-900 dark:text-white" placeholder="Pesquisar visitas por local ou observações...">
                        </div>
                        <button onclick="abrirModalCadastro('visitas')" class="px-4 py-2 bg-emerald hover:bg-emerald-800 text-white font-bold rounded-xl text-xs uppercase tracking-wider transition-all border border-gold-500/20 flex items-center gap-2">
                            <i class="bi bi-plus-circle"></i> Agendar Visita
                        </button>
                    </div>

                    <div class="bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 rounded-2xl shadow-sm overflow-hidden">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-50 dark:bg-zinc-800/50 text-gray-500 font-bold border-b border-gray-200 dark:border-zinc-800 text-center">
                                <tr>
                                    <th class="py-4 px-6 text-center">ID</th>
                                    <th class="py-4 px-6">Data Visita</th>
                                    <th class="py-4 px-6">Tipo Visita</th>
                                    <th class="py-4 px-6">Local</th>
                                    <th class="py-4 px-6">Latitude / Longitude</th>
                                    <th class="py-4 px-6 text-center">Ações</th>
                                </tr>
                            </thead>
                            <tbody id="tabela-visitas-corpo" class="divide-y divide-gray-100 dark:divide-zinc-800/50 text-center">
                                <!-- Inserido dinamicamente via JS -->
                            </tbody>
                        </table>
                    </div>
                </section>

                <section id="tab-documentos" class="tab-content hidden space-y-6">
                    <div class="flex justify-between items-center bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 p-6 rounded-2xl shadow-sm">
                        <div class="flex items-center gap-3 w-1/2">
                            <i class="bi bi-search text-gray-400"></i>
                            <input type="text" id="busca-documentos" onkeyup="filtrarTabela('documentos')" class="w-full py-2 bg-transparent text-sm focus:outline-none text-gray-900 dark:text-white" placeholder="Pesquisar por nome de arquivo ou observações...">
                        </div>
                    </div>

                    <div class="bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 rounded-2xl shadow-sm overflow-hidden">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-50 dark:bg-zinc-800/50 text-gray-500 font-bold border-b border-gray-200 dark:border-zinc-800 text-center">
                                <tr>
                                    <th class="py-4 px-6 text-center">ID</th>
                                    <th class="py-4 px-6">Entidade (Aba)</th>
                                    <th class="py-4 px-6">Nome do Arquivo</th>
                                    <th class="py-4 px-6">Data Upload</th>
                                    <th class="py-4 px-6 text-center">Link / Download</th>
                                </tr>
                            </thead>
                            <tbody id="tabela-documentos-corpo" class="divide-y divide-gray-100 dark:divide-zinc-800/50 text-center">
                                <!-- Inserido dinamicamente via JS -->
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Abas exclusivas de administradores -->
                <?php if ($userRole === 'admin' || $userRole === 'desenvolvedor'): ?>
                <section id="tab-usuarios" class="tab-content hidden space-y-6">
                    <div class="flex justify-between items-center bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 p-6 rounded-2xl shadow-sm">
                        <h3 class="font-bold text-emerald dark:text-gold-500">Usuários Ativos no Sistema</h3>
                        <button onclick="abrirModalCadastro('usuarios')" class="px-4 py-2 bg-emerald hover:bg-emerald-800 text-white font-bold rounded-xl text-xs uppercase tracking-wider transition-all border border-gold-500/20 flex items-center gap-2">
                            <i class="bi bi-person-plus"></i> Novo Usuário com Senha
                        </button>
                    </div>

                    <div class="bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 rounded-2xl shadow-sm overflow-hidden">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-50 dark:bg-zinc-800/50 text-gray-500 font-bold border-b border-gray-200 dark:border-zinc-800 text-center">
                                <tr>
                                    <th class="py-4 px-6">E-mail Corporativo</th>
                                    <th class="py-4 px-6">Role / Perfil</th>
                                    <th class="py-4 px-6">Criado em</th>
                                    <th class="py-4 px-6 text-center">Ações</th>
                                </tr>
                            </thead>
                            <tbody id="tabela-usuarios-corpo" class="divide-y divide-gray-100 dark:divide-zinc-800/50 text-center">
                                <!-- Inserido dinamicamente via JS -->
                            </tbody>
                        </table>
                    </div>
                </section>

                <section id="tab-logs" class="tab-content hidden space-y-6">
                    <div class="flex justify-between items-center bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 p-6 rounded-2xl shadow-sm">
                        <div>
                            <h3 class="font-bold text-emerald dark:text-gold-500">Logs e Auditoria Completa</h3>
                            <p class="text-xs text-gray-400">Rastreamento de ações críticas e IP de acesso.</p>
                        </div>
                        <button onclick="resetarTabelaPlanilha()" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-bold rounded-xl text-xs uppercase tracking-wider transition-all border border-red-500/20 flex items-center gap-2 shadow-md">
                            <i class="bi bi-trash3-fill"></i> Resetar Planilha Integral
                        </button>
                    </div>

                    <div class="bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-800 rounded-2xl shadow-sm overflow-hidden">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-50 dark:bg-zinc-800/50 text-gray-500 font-bold border-b border-gray-200 dark:border-zinc-800 text-center">
                                <tr>
                                    <th class="py-4 px-6">Data Hora</th>
                                    <th class="py-4 px-6">Usuário</th>
                                    <th class="py-4 px-6">Ação</th>
                                    <th class="py-4 px-6">Detalhes do Evento</th>
                                    <th class="py-4 px-6">Endereço IP</th>
                                </tr>
                            </thead>
                            <tbody id="tabela-logs-corpo" class="divide-y divide-gray-100 dark:divide-zinc-800/50 text-center">
                                <!-- Inserido dinamicamente via JS -->
                            </tbody>
                        </table>
                    </div>
                </section>
                <?php endif; ?>

            </div>

            <!-- Footer Principal -->
            <footer class="h-10 border-t border-gray-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 flex justify-between items-center px-8 text-[11px] text-gray-400 dark:text-gray-500 shrink-0">
                <span>NortEvo &copy; 2026 - Todos os direitos reservados.</span>
                <span class="flex items-center gap-2">
                    Versão 2.0 (PHP MySQL) 
                    <span class="w-2 h-2 bg-green-500 rounded-full inline-block animate-ping"></span>
                    Online
                </span>
            </footer>
        </main>
    </div>

    <!-- ------------------------------------------------------------- -->
    <!-- MODAL DE CADASTRO UNIFICADO / REATIVO -->
    <!-- ------------------------------------------------------------- -->
    <div id="modal-cadastro" class="fixed inset-0 z-40 bg-black/60 backdrop-blur-sm hidden items-center justify-center p-4">
        <div class="bg-white dark:bg-zinc-900 w-full max-w-2xl rounded-3xl shadow-2xl border border-gray-200 dark:border-zinc-800 overflow-hidden flex flex-col max-h-[90vh]">
            <!-- Header Modal -->
            <div class="px-6 py-4 bg-gradient-to-r from-emerald-800 to-emerald-950 text-white flex justify-between items-center border-b border-gold-500/20">
                <div>
                    <h3 id="modal-titulo" class="font-bold text-base text-gold-500">Cadastro de Registro</h3>
                    <p id="modal-subtitulo" class="text-[10px] text-gray-300 dark:text-gray-400">Preencha os dados necessários com atenção.</p>
                </div>
                <button onclick="fecharModalCadastro()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-all">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <!-- Corpo do Modal com scroll interno -->
            <div id="modal-corpo" class="flex-1 overflow-y-auto p-6 space-y-6">
                <!-- Conteúdo renderizado via JS dinamicamente -->
            </div>

            <!-- Rodapé Modal -->
            <div class="px-6 py-4 border-t border-gray-100 dark:border-zinc-800 bg-gray-50 dark:bg-zinc-900/50 flex justify-end gap-3 shrink-0">
                <button onclick="fecharModalCadastro()" class="px-4 py-2 border border-gray-300 dark:border-zinc-800 rounded-xl text-gray-700 dark:text-gray-300 text-xs font-bold uppercase hover:bg-gray-100 dark:hover:bg-zinc-800 transition-all">
                    Cancelar
                </button>
                <button id="modal-btn-salvar" onclick="submitFormCadastro()" class="px-6 py-2 bg-emerald hover:bg-emerald-800 text-white font-bold rounded-xl text-xs uppercase tracking-wider transition-all border border-gold-500/20 shadow-md">
                    Salvar Registro
                </button>
            </div>
        </div>
    </div>

    <!-- TOAST CONTAINER PARA MENSAGENS FLUTUANTES -->
    <div id="toast-container" class="fixed bottom-6 right-6 z-50 flex flex-col gap-3"></div>

    <!-- FLOAT WHATSAPP DE SUPORTE -->
    <a href="https://wa.me/<?php echo urlencode($whatsappSuporte); ?>" target="_blank" class="fixed bottom-6 left-6 z-30 w-12 h-12 bg-[#25D366] text-white rounded-full flex items-center justify-center shadow-lg hover:scale-110 transition-transform">
        <i class="bi bi-whatsapp text-2xl"></i>
    </a>

    <!-- ------------------------------------------------------------- -->
    <!-- MOTOR DE LIGAÇÃO E PONTE LEGADA DE APPS SCRIPT PARA PHP/MYSQL -->
    <!-- ------------------------------------------------------------- -->
    <script>
        const WHATSAPP_SUPORTE = "<?php echo $whatsappSuporte; ?>";

        // Data Atual formatada
        document.getElementById('header-date').innerText = new Date().toLocaleDateString('pt-BR', {
            weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
        });

        // -------------------------------------------------------------
        // PONTE INTERCEPTORA DOS PROCESSOS LEGADOS DO FRONT APPS SCRIPT
        // -------------------------------------------------------------
        window.google = {
            script: {
                run: {
                    withSuccessHandler: function(successCallback) {
                        return {
                            withFailureHandler: function(failureCallback) {
                                return window.google.script.run._makeCaller(successCallback, failureCallback);
                            },
                            ...window.google.script.run._makeCaller(successCallback, console.error)
                        };
                    },
                    withFailureHandler: function(failureCallback) {
                        return {
                            withSuccessHandler: function(successCallback) {
                                return window.google.script.run._makeCaller(successCallback, failureCallback);
                            },
                            ...window.google.script.run._makeCaller(console.log, failureCallback)
                        };
                    },
                    _makeCaller: function(successCallback, failureCallback) {
                        const caller = {};
                        const serverFunctions = [
                            'getUserProfileFront', 'verificarLoginFront', 'verificarLoginComSenha',
                            'getClientes', 'getClientesJSON', 'saveCliente',
                            'salvarRegistro', 'excluirRegistro', 'getDadosDashboardComFiltro',
                            'getPacientesSemRetorno', 'getProximoNumeroSequencial',
                            'baixarExcelBase64', 'exportarCSV', 'resetPlanilha',
                            'adicionarUsuario', 'editarUsuario', 'getUsuarios', 'excluirUsuario', 'uploadArquivo'
                        ];
                        
                        serverFunctions.forEach(fn => {
                            caller[fn] = function(...args) {
                                fetch('api/endpoints.php?action=' + fn, {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json' },
                                    body: JSON.stringify({ args: args })
                                })
                                .then(res => res.json())
                                .then(data => {
                                    if (data.success === false && data.message && (data.message.includes('Sessão expirada') || data.message.includes('Faça login novamente'))) {
                                        showToast('Sessão expirada. Redirecionando para login...', 'error');
                                        setTimeout(() => { window.location.reload(); }, 1500);
                                        return;
                                    }
                                    if (data.success === false) {
                                        failureCallback(new Error(data.message || 'Erro no servidor'));
                                    } else {
                                        // Alguns retornos do Apps Script legador são strings codificadas em JSON
                                        let resVal = data.result;
                                        successCallback(resVal);
                                    }
                                })
                                .catch(err => {
                                    failureCallback(err);
                                });
                            };
                        });
                        return caller;
                    }
                }
            }
        };

        // -------------------------------------------------------------
        // VARIÁVEIS GLOBAIS DE ESTADO DO SPA
        // -------------------------------------------------------------
        let currentTab = 'dashboard';
        let dbState = {};
        let charts = {};
        let activeEntity = null; // Armazena a entidade ativa sendo cadastrada no modal

        // Tema Escuro / Claro
        function toggleTheme() {
            const body = document.body;
            body.classList.toggle('dark');
            const isDark = body.classList.contains('dark');
            document.cookie = "theme=" + (isDark ? "dark" : "light") + "; path=/; max-age=31536000";
            
            // Ícone
            const themeIcon = document.getElementById('theme-icon');
            if (isDark) {
                themeIcon.className = "bi bi-sun";
            } else {
                themeIcon.className = "bi bi-moon-stars";
            }
            
            // Recria gráficos para atualizar cores no tema escuro
            if (currentTab === 'dashboard') {
                carregarDashboard();
            }
        }

        // Exibe Toasts (Mensagens flutuantes)
        function showToast(message, type = 'success') {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            const colors = {
                success: 'border-l-4 border-emerald text-emerald bg-white dark:bg-zinc-900',
                error: 'border-l-4 border-red-500 text-red-500 bg-white dark:bg-zinc-900',
                info: 'border-l-4 border-blue-500 text-blue-500 bg-white dark:bg-zinc-900'
            };
            
            toast.className = `p-4 rounded-xl shadow-lg border border-gray-100 dark:border-zinc-800 flex items-center gap-3 text-xs font-bold tracking-wide transition-all translate-y-2 opacity-0 duration-300 ${colors[type]}`;
            toast.innerHTML = `
                <i class="bi ${type === 'success' ? 'bi-check-circle-fill text-green-500' : type === 'error' ? 'bi-x-circle-fill text-red-500' : 'bi-info-circle-fill text-blue-500'} text-base"></i>
                <div>${message}</div>
            `;
            
            container.appendChild(toast);
            setTimeout(() => {
                toast.classList.remove('translate-y-2', 'opacity-0');
            }, 50);
            
            setTimeout(() => {
                toast.classList.add('translate-y-2', 'opacity-0');
                setTimeout(() => { toast.remove(); }, 300);
            }, 3000);
        }

        // Controle de Sessão no login
        function handleLogin(event) {
            event.preventDefault();
            const email = document.getElementById('login-email').value;
            const password = document.getElementById('login-password').value;
            
            google.script.run
                .withSuccessHandler(function(responseRaw) {
                    const res = typeof responseRaw === 'string' ? JSON.parse(responseRaw) : responseRaw;
                    if (res.success) {
                        showToast('Login efetuado com sucesso!', 'success');
                        setTimeout(() => {
                            window.location.reload();
                        }, 800);
                    } else {
                        showToast(res.message || 'Erro ao efetuar login.', 'error');
                    }
                })
                .withFailureHandler(function(err) {
                    showToast(err.message, 'error');
                })
                .verificarLoginComSenha(email, password);
        }

        function triggerLogout() {
            fetch('api/endpoints.php?action=logout', { method: 'POST' })
                .then(res => res.json())
                .then(data => {
                    showToast('Você encerrou a sessão.', 'info');
                    setTimeout(() => { window.location.reload(); }, 800);
                });
        }

        // Navegação SPA por abas
        function switchTab(tabId) {
            document.querySelectorAll('.tab-content').forEach(section => {
                section.classList.add('hidden');
            });
            document.querySelectorAll('.sidebar-link').forEach(link => {
                link.classList.remove('active-tab');
            });
            
            const targetSec = document.getElementById('tab-' + tabId);
            if (targetSec) targetSec.classList.remove('hidden');
            
            // Destaca botão na sidebar
            const activeBtn = Array.from(document.querySelectorAll('.sidebar-link')).find(btn => btn.getAttribute('onclick').includes(tabId));
            if (activeBtn) activeBtn.classList.add('active-tab');
            
            currentTab = tabId;
            
            // Define título da barra superior
            const titles = {
                dashboard: 'Dashboard Estatístico',
                clientes: 'Clientes e Parceiros',
                atendimentos: 'Atendimentos Médicos / Consultas',
                leads: 'Leads e Agendamentos Diários',
                consultorias: 'Consultorias Premium e Comuns',
                notas_fiscais: 'Emissões de Notas Fiscais',
                despesas: 'Despesas Financeiras Corporativas',
                boletos: 'Boletos de Clientes',
                visitas: 'Visitas Técnicas / Mapeamento',
                documentos: 'Documentos e Arquivos Salvos',
                usuarios: 'Administração de Usuários',
                logs: 'Auditoria de Logs de Sistema'
            };
            document.getElementById('page-title').innerText = titles[tabId] || 'NortEvo Painel';
            
            // Carrega dados da aba específica
            if (tabId === 'dashboard') {
                carregarDashboard();
            } else {
                carregarTabelaAba(tabId);
            }
        }

        // -------------------------------------------------------------
        // CARREGAMENTO DE DADOS DO DASHBOARD
        // -------------------------------------------------------------
        function carregarDashboard() {
            const mes = document.getElementById('filtro-mes').value;
            const ano = document.getElementById('filtro-ano').value;
            
            google.script.run
                .withSuccessHandler(function(responseRaw) {
                    const response = typeof responseRaw === 'string' ? JSON.parse(responseRaw) : responseRaw;
                    if (!response.success) {
                        showToast('Erro ao ler estatísticas.', 'error');
                        return;
                    }
                    
                    const data = response.data;
                    dbState = data; // Armazena dados globalmente
                    
                    // Preenche os KPIs
                    document.getElementById('kpi-faturamento').innerText = formatarMoeda(data.faturamentoMes);
                    document.getElementById('kpi-despesas').innerText = formatarMoeda(data.despesasMes);
                    document.getElementById('kpi-lucro').innerText = formatarMoeda(data.lucroMes);
                    document.getElementById('kpi-clientes').innerText = data.totalClientes;
                    
                    // Alerta de clientes sem retorno
                    carregarAlertaClientesAusentes();

                    // Renderiza gráficos com dados atualizados
                    renderizarGraficos(data);
                })
                .withFailureHandler(function(err) {
                    showToast(err.message, 'error');
                })
                .getDadosDashboardComFiltro(mes, ano);
        }

        function carregarAlertaClientesAusentes() {
            google.script.run
                .withSuccessHandler(function(ausentes) {
                    const badge = document.getElementById('badge-retorno');
                    const badgeCount = document.getElementById('badge-count');
                    const container = document.getElementById('container-alerta-ausentes');
                    const grid = document.getElementById('tabela-ausentes');
                    
                    if (ausentes && ausentes.length > 0) {
                        badge.classList.remove('hidden');
                        badgeCount.innerText = ausentes.length;
                        container.classList.remove('hidden');
                        
                        grid.innerHTML = ausentes.map(c => `
                            <div class="bg-white dark:bg-zinc-900 border border-red-200 dark:border-red-950/20 p-4 rounded-xl shadow-sm flex justify-between items-center gap-2">
                                <div>
                                    <h5 class="text-xs font-bold text-gray-800 dark:text-gray-200 truncate">${c.nome}</h5>
                                    <p class="text-[10px] text-gray-400">Consulta há: <span class="text-red-500 font-bold">${c.dias} dias</span></p>
                                </div>
                                <a href="https://wa.me/${WHATSAPP_SUPORTE}?text=Olá, ${encodeURIComponent(c.nome)}! Notamos que faz algum tempo desde a sua última consulta (${c.ultimaConsulta}). Gostaríamos de saber como você está e se deseja agendar um retorno." target="_blank" class="w-8 h-8 rounded-full bg-green-500 text-white flex items-center justify-center text-xs shadow-md hover:scale-110 transition-transform">
                                    <i class="bi bi-whatsapp"></i>
                                </a>
                            </div>
                        `).join('');
                    } else {
                        badge.classList.add('hidden');
                        container.classList.add('hidden');
                    }
                })
                .getPacientesSemRetorno();
        }

        // Renderizador de Gráficos Otimizado via Chart.js
        function renderizarGraficos(data) {
            const isDark = document.body.classList.contains('dark');
            const gridColor = isDark ? 'rgba(255, 255, 255, 0.05)' : 'rgba(0, 0, 0, 0.05)';
            const textColor = isDark ? '#b0b0b0' : '#6c757d';
            
            // Limpa gráficos anteriores se existirem
            Object.values(charts).forEach(c => c.destroy());
            
            // 1. Gráfico Faturamento vs Despesa (Line Chart)
            const ctx1 = document.getElementById('chart-faturamento').getContext('2d');
            charts.faturamento = new Chart(ctx1, {
                type: 'line',
                data: {
                    labels: ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'],
                    datasets: [
                        {
                            label: 'Faturamento',
                            data: data.atendimentosPorMes.map((count, i) => count * 350), // Faturamento simulado por mês para plotagem linear ou real acumulado
                            borderColor: '#D4AF37',
                            backgroundColor: 'rgba(212, 175, 55, 0.1)',
                            fill: true,
                            tension: 0.4
                        },
                        {
                            label: 'Lucro Líquido',
                            data: data.lucroAcumulado,
                            borderColor: '#004D40',
                            backgroundColor: 'rgba(0, 77, 64, 0.1)',
                            fill: true,
                            tension: 0.4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { labels: { color: textColor } } },
                    scales: {
                        x: { grid: { color: gridColor }, ticks: { color: textColor } },
                        y: { grid: { color: gridColor }, ticks: { color: textColor } }
                    }
                }
            });

            // 2. Gráfico Leads por Origem (Doughnut Chart)
            const ctx2 = document.getElementById('chart-leads').getContext('2d');
            const leadLabels = Object.keys(data.origemLeads);
            const leadValues = Object.values(data.origemLeads);
            charts.leads = new Chart(ctx2, {
                type: 'doughnut',
                data: {
                    labels: leadLabels.length ? leadLabels : ['Sem Leads'],
                    datasets: [{
                        data: leadValues.length ? leadValues : [1],
                        backgroundColor: ['#004D40', '#D4AF37', '#2F4F4F', '#B08E27', '#E5C158']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'right', labels: { color: textColor } } }
                }
            });

            // 3. Gráfico Despesas por Categoria (Bar Chart)
            const ctx3 = document.getElementById('chart-despesas-cat').getContext('2d');
            const despesaLabels = Object.keys(data.despesasPorCategoria);
            const despesaValues = Object.values(data.despesasPorCategoria);
            charts.despesas = new Chart(ctx3, {
                type: 'bar',
                data: {
                    labels: despesaLabels.length ? despesaLabels : ['Sem Despesas'],
                    datasets: [{
                        label: 'Despesas por Categoria',
                        data: despesaValues.length ? despesaValues : [0],
                        backgroundColor: '#B08E27',
                        borderRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { grid: { color: gridColor }, ticks: { color: textColor } },
                        y: { grid: { color: gridColor }, ticks: { color: textColor } }
                    }
                }
            });

            // 4. Clientes Novos vs Recorrentes (Pie Chart)
            const ctx4 = document.getElementById('chart-clientes-recorrencia').getContext('2d');
            charts.clientesRecorrencia = new Chart(ctx4, {
                type: 'pie',
                data: {
                    labels: ['Pacientes Novos', 'Pacientes Recorrentes'],
                    datasets: [{
                        data: [data.pacientesNovos, data.pacientesRecorrentes],
                        backgroundColor: ['#D4AF37', '#004D40']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'right', labels: { color: textColor } } }
                }
            });
        }

        // -------------------------------------------------------------
        // SISTEMA CRUD DE CARREGAMENTO DE TABELAS
        // -------------------------------------------------------------
        function carregarTabelaAba(abaId) {
            const tableBody = document.getElementById(`tabela-${abaId}-corpo`);
            if (!tableBody) return;
            
            tableBody.innerHTML = `<tr><td colspan="10" class="py-8 text-center text-xs text-gray-400 font-bold"><i class="bi bi-arrow-clockwise animate-spin text-lg mr-2 inline-block"></i> Carregando registros...</td></tr>`;
            
            if (abaId === 'clientes') {
                google.script.run
                    .withSuccessHandler(function(response) {
                        const clientes = typeof response === 'string' ? JSON.parse(response) : response;
                        if (!clientes || clientes.length === 0) {
                            tableBody.innerHTML = `<tr><td colspan="7" class="py-8 text-center text-xs text-gray-400 font-bold">Nenhum cliente cadastrado.</td></tr>`;
                            return;
                        }
                        
                        tableBody.innerHTML = clientes.map(c => `
                            <tr class="hover:bg-gray-50 dark:hover:bg-zinc-900/40 transition-colors">
                                <td class="py-3 px-6 text-center font-bold text-gray-800 dark:text-gray-200">#${c.id}</td>
                                <td class="py-3 px-6 text-left font-semibold text-emerald-800 dark:text-gold-500">${c.nome}</td>
                                <td class="py-3 px-6">${formatarCPF(c.cpf)}</td>
                                <td class="py-3 px-6">${formatarTelefone(c.contato)}</td>
                                <td class="py-3 px-6 font-medium">${c.cidade}</td>
                                <td class="py-3 px-6">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold ${c.status === 'Ativo' ? 'bg-green-100 text-green-700 dark:bg-green-950/20 dark:text-green-400' : 'bg-red-100 text-red-700 dark:bg-red-950/20 dark:text-red-400'}">${c.status || 'Ativo'}</span>
                                </td>
                                <td class="py-3 px-6 text-center flex justify-center gap-2">
                                    <button onclick="editarRegistro('clientes', ${c.id})" class="w-8 h-8 bg-gold-500/10 text-gold-600 rounded-lg hover:bg-gold-500/20 transition-all flex items-center justify-center"><i class="bi bi-pencil-square"></i></button>
                                    <button onclick="excluirRegistroFisico('Clientes', ${c.id})" class="w-8 h-8 bg-red-500/10 text-red-500 rounded-lg hover:bg-red-500/20 transition-all flex items-center justify-center"><i class="bi bi-trash3"></i></button>
                                </td>
                            </tr>
                        `).join('');
                    })
                    .getClientesJSON();
            } else if (abaId === 'usuarios') {
                google.script.run
                    .withSuccessHandler(function(response) {
                        const usuarios = typeof response === 'string' ? JSON.parse(response) : response;
                        if (!usuarios || usuarios.length === 0) {
                            tableBody.innerHTML = `<tr><td colspan="4" class="py-8 text-center text-xs text-gray-400 font-bold">Nenhum usuário cadastrado.</td></tr>`;
                            return;
                        }
                        
                        tableBody.innerHTML = usuarios.map(u => {
                            const avatar = u.fotoUrl ? `<img src="${u.fotoUrl}" class="w-8 h-8 rounded-full object-cover border border-gold-500 shadow-md shrink-0 inline-block mr-2">` : `<div class="w-8 h-8 rounded-full bg-emerald-800 text-white text-xs font-bold border border-gold-500 shadow-inner shrink-0 flex items-center justify-center inline-flex mr-2">${(u.nome || u.email).substring(0,2).toUpperCase()}</div>`;
                            const statusBadge = u.ativo === 'SIM' ? `<span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-green-100 text-green-700 dark:bg-green-950/20 dark:text-green-400">Ativo</span>` : `<span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-red-100 text-red-700 dark:bg-red-950/20 dark:text-red-400">Inativo</span>`;
                            const roleBadge = `<span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-gold-100 text-gold-700 dark:bg-gold-950/20 dark:text-gold-400">${u.role.toUpperCase()}</span>`;
                            const expiraText = u.expira ? formatarData(u.expira) : 'Nunca';
                            
                            return `
                                <tr class="hover:bg-gray-50 dark:hover:bg-zinc-900/40 transition-colors">
                                    <td class="py-3 px-6 text-left font-semibold text-gray-800 dark:text-gray-200">
                                        <div class="flex items-center gap-2">
                                            ${avatar}
                                            <div>
                                                <div class="font-bold text-sm">${u.nome || 'Sem Nome'}</div>
                                                <div class="text-xs text-gray-400 font-medium">${u.email}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3 px-6">
                                        <div class="flex flex-col gap-1 items-center">
                                            ${roleBadge}
                                            ${statusBadge}
                                        </div>
                                    </td>
                                    <td class="py-3 px-6 text-xs text-gray-400 font-bold">
                                        <div>Criado: ${formatarData(u.criadoEm)}</div>
                                        <div>Expira: ${expiraText}</div>
                                    </td>
                                    <td class="py-3 px-6 text-center flex justify-center gap-2">
                                        <button onclick="editarRegistro('usuarios', '${u.email}')" class="w-8 h-8 bg-gold-500/10 text-gold-600 rounded-lg hover:bg-gold-500/20 transition-all flex items-center justify-center"><i class="bi bi-pencil-square"></i></button>
                                        <button onclick="excluirUsuarioRegistro('${u.email}')" class="w-8 h-8 bg-red-500/10 text-red-500 rounded-lg hover:bg-red-500/20 transition-all flex items-center justify-center"><i class="bi bi-trash3"></i></button>
                                    </td>
                                </tr>
                            `;
                        }).join('');
                    })
                    .getUsuarios();
            } else {
                // Outras tabelas são carregadas a partir do estado do Dashboard para evitar conexões repetidas
                const mes = document.getElementById('filtro-mes').value;
                const ano = document.getElementById('filtro-ano').value;
                
                google.script.run
                    .withSuccessHandler(function(responseRaw) {
                        const response = typeof responseRaw === 'string' ? JSON.parse(responseRaw) : responseRaw;
                        if (!response.success) return;
                        
                        const data = response.data;
                        dbState = data; // atualiza estado
                        
                        const mappedAba = {
                            atendimentos: 'Base de Atendimentos',
                            leads: 'Leads',
                            consultorias: 'Consultorias',
                            notas_fiscais: 'Notas Fiscais',
                            despesas: 'Despesas'
                        };
                        
                        const list = data[mappedAba[abaId]] ?? [];
                        if (list.length === 0) {
                            tableBody.innerHTML = `<tr><td colspan="10" class="py-8 text-center text-xs text-gray-400 font-bold">Nenhum registro encontrado neste período.</td></tr>`;
                            return;
                        }
                        
                        renderizarTabelaGenerica(abaId, list, tableBody);
                    })
                    .getDadosDashboardComFiltro(mes, ano);
            }
        }

        // Renderiza o corpo das tabelas dinamicamente
        function renderizarTabelaGenerica(abaId, list, tableBody) {
            if (abaId === 'atendimentos') {
                tableBody.innerHTML = list.map(a => `
                    <tr class="hover:bg-gray-50 dark:hover:bg-zinc-900/40 transition-colors">
                        <td class="py-3 px-6 text-center font-bold text-gray-800 dark:text-gray-200">#${a['ID do atendimento']}</td>
                        <td class="py-3 px-6 text-left font-semibold text-emerald-800 dark:text-gold-500">${a['Nome do paciente']}</td>
                        <td class="py-3 px-6">${formatarData(a['Data do atendimento'])}</td>
                        <td class="py-3 px-6 font-medium">${a['Tipo de atendimento'] || 'CONSULTA'}</td>
                        <td class="py-3 px-6 text-xs font-bold text-gray-500">${a['Plano'] || 'PARTICULAR'}</td>
                        <td class="py-3 px-6 font-bold text-emerald-800 dark:text-emerald-400">${formatarMoeda(a['Valor da consulta'])}</td>
                        <td class="py-3 px-6 text-center flex justify-center gap-2">
                            ${a['DocumentoURL'] ? `<a href="${a['DocumentoURL']}" target="_blank" class="w-8 h-8 bg-blue-500/10 text-blue-500 rounded-lg hover:bg-blue-500/20 transition-all flex items-center justify-center"><i class="bi bi-file-earmark-pdf"></i></a>` : ''}
                            <button onclick="editarRegistro('atendimentos', ${a['ID do atendimento']})" class="w-8 h-8 bg-gold-500/10 text-gold-600 rounded-lg hover:bg-gold-500/20 transition-all flex items-center justify-center"><i class="bi bi-pencil-square"></i></button>
                            <button onclick="excluirRegistroFisico('Base de Atendimentos', ${a['ID do atendimento']})" class="w-8 h-8 bg-red-500/10 text-red-500 rounded-lg hover:bg-red-500/20 transition-all flex items-center justify-center"><i class="bi bi-trash3"></i></button>
                        </td>
                    </tr>
                `).join('');
            } else if (abaId === 'leads') {
                tableBody.innerHTML = list.map(l => `
                    <tr class="hover:bg-gray-50 dark:hover:bg-zinc-900/40 transition-colors">
                        <td class="py-3 px-6 text-center font-bold text-gray-800 dark:text-gray-200">#${l['ID']}</td>
                        <td class="py-3 px-6">${formatarData(l['Data'])}</td>
                        <td class="py-3 px-6 font-semibold text-emerald-800 dark:text-gold-500">${l['Origem do lead'] || 'OUTRO'}</td>
                        <td class="py-3 px-6 text-xs max-w-xs truncate">${l['Interesse'] || ''}</td>
                        <td class="py-3 px-6 font-bold">${l['Quantidade de leads recebidos no dia'] || 0}</td>
                        <td class="py-3 px-6 text-green-500 font-bold">${l['Quantidade de leads que agendaram consulta'] || 0}</td>
                        <td class="py-3 px-6 text-amber-500 font-bold">${l['Quantidade de consultas remarcadas'] || 0}</td>
                        <td class="py-3 px-6 text-center flex justify-center gap-2">
                            <button onclick="editarRegistro('leads', ${l['ID']})" class="w-8 h-8 bg-gold-500/10 text-gold-600 rounded-lg hover:bg-gold-500/20 transition-all flex items-center justify-center"><i class="bi bi-pencil-square"></i></button>
                            <button onclick="excluirRegistroFisico('Leads', ${l['ID']})" class="w-8 h-8 bg-red-500/10 text-red-500 rounded-lg hover:bg-red-500/20 transition-all flex items-center justify-center"><i class="bi bi-trash3"></i></button>
                        </td>
                    </tr>
                `).join('');
            } else if (abaId === 'consultorias') {
                tableBody.innerHTML = list.map(c => `
                    <tr class="hover:bg-gray-50 dark:hover:bg-zinc-900/40 transition-colors">
                        <td class="py-3 px-6 text-center font-bold text-gray-800 dark:text-gray-200">#${c['ID Consultoria']}</td>
                        <td class="py-3 px-6 text-left font-semibold text-emerald-800 dark:text-gold-500">${c['Nome do paciente']}</td>
                        <td class="py-3 px-6 font-medium">${c['Tipo de consultoria']}</td>
                        <td class="py-3 px-6">${formatarData(c['Data de início'])}</td>
                        <td class="py-3 px-6">${c['Data de término'] ? formatarData(c['Data de término']) : '---'}</td>
                        <td class="py-3 px-6">
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold ${c['Status'] === 'Finalizado' ? 'bg-green-100 text-green-700 dark:bg-green-950/20 dark:text-green-400' : 'bg-amber-100 text-amber-700 dark:bg-amber-950/20 dark:text-amber-400'}">${c['Status'] || 'Em Andamento'}</span>
                        </td>
                        <td class="py-3 px-6 text-center flex justify-center gap-2">
                            <button onclick="editarRegistro('consultorias', ${c['ID Consultoria']})" class="w-8 h-8 bg-gold-500/10 text-gold-600 rounded-lg hover:bg-gold-500/20 transition-all flex items-center justify-center"><i class="bi bi-pencil-square"></i></button>
                            <button onclick="excluirRegistroFisico('Consultorias', ${c['ID Consultoria']})" class="w-8 h-8 bg-red-500/10 text-red-500 rounded-lg hover:bg-red-500/20 transition-all flex items-center justify-center"><i class="bi bi-trash3"></i></button>
                        </td>
                    </tr>
                `).join('');
            } else if (abaId === 'notas_fiscais') {
                tableBody.innerHTML = list.map(nf => `
                    <tr class="hover:bg-gray-50 dark:hover:bg-zinc-900/40 transition-colors">
                        <td class="py-3 px-6 text-center font-bold text-gray-800 dark:text-gray-200">#${nf['ID Nota']}</td>
                        <td class="py-3 px-6">${formatarData(nf['Data Registro'])}</td>
                        <td class="py-3 px-6 text-left font-semibold text-emerald-800 dark:text-gold-500">${nf['Nome do Paciente']}</td>
                        <td class="py-3 px-6 font-bold text-gray-600 dark:text-gray-300">${nf['Nº NF'] || '---'}</td>
                        <td class="py-3 px-6 font-bold text-emerald-800 dark:text-emerald-400">${formatarMoeda(nf['Valor NF'])}</td>
                        <td class="py-3 px-6">
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold ${nf['Status NF'] === 'Emitida' ? 'bg-green-100 text-green-700 dark:bg-green-950/20 dark:text-green-400' : 'bg-red-100 text-red-700 dark:bg-red-950/20 dark:text-red-400'}">${nf['Status NF'] || 'Pendente'}</span>
                        </td>
                        <td class="py-3 px-6 text-center flex justify-center gap-2">
                            <button onclick="editarRegistro('notas_fiscais', ${nf['ID Nota']})" class="w-8 h-8 bg-gold-500/10 text-gold-600 rounded-lg hover:bg-gold-500/20 transition-all flex items-center justify-center"><i class="bi bi-pencil-square"></i></button>
                            <button onclick="excluirRegistroFisico('Notas Fiscais', ${nf['ID Nota']})" class="w-8 h-8 bg-red-500/10 text-red-500 rounded-lg hover:bg-red-500/20 transition-all flex items-center justify-center"><i class="bi bi-trash3"></i></button>
                        </td>
                    </tr>
                `).join('');
            } else if (abaId === 'despesas') {
                tableBody.innerHTML = list.map(d => `
                    <tr class="hover:bg-gray-50 dark:hover:bg-zinc-900/40 transition-colors">
                        <td class="py-3 px-6 text-center font-bold text-gray-800 dark:text-gray-200">#${d['ID']}</td>
                        <td class="py-3 px-6">${formatarData(d['Data'])}</td>
                        <td class="py-3 px-6 font-semibold text-red-500">${d['Categoria']}</td>
                        <td class="py-3 px-6 font-bold text-red-600">${formatarMoeda(d['Valor'])}</td>
                        <td class="py-3 px-6 text-xs text-left">${d['Descrição'] || ''}</td>
                        <td class="py-3 px-6 text-center flex justify-center gap-2">
                            <button onclick="editarRegistro('despesas', ${d['ID']})" class="w-8 h-8 bg-gold-500/10 text-gold-600 rounded-lg hover:bg-gold-500/20 transition-all flex items-center justify-center"><i class="bi bi-pencil-square"></i></button>
                            <button onclick="excluirRegistroFisico('Despesas', ${d['ID']})" class="w-8 h-8 bg-red-500/10 text-red-500 rounded-lg hover:bg-red-500/20 transition-all flex items-center justify-center"><i class="bi bi-trash3"></i></button>
                        </td>
                    </tr>
                `).join('');
            }
        }

        // -------------------------------------------------------------
        // FILTRAGEM LOCAL DE TABELAS (SEARCH)
        // -------------------------------------------------------------
        function filtrarTabela(abaId) {
            const query = document.getElementById(`busca-${abaId}`).value.toLowerCase();
            const tableRows = document.querySelectorAll(`#tabela-${abaId}-corpo tr`);
            
            tableRows.forEach(row => {
                const text = row.innerText.toLowerCase();
                if (text.includes(query)) {
                    row.classList.remove('hidden');
                } else {
                    row.classList.add('hidden');
                }
            });
        }

        // -------------------------------------------------------------
        // SISTEMA DE FORMULÁRIO DINÂMICO E MODAIS DE CADASTRO
        // -------------------------------------------------------------
        function abrirModalCadastro(entidade, id = null) {
            activeEntity = entidade;
            const modal = document.getElementById('modal-cadastro');
            const titulo = document.getElementById('modal-titulo');
            const corpo = document.getElementById('modal-corpo');
            
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            
            // Define o título do modal
            const label = entidade.charAt(0).toUpperCase() + entidade.slice(1);
            titulo.innerText = id ? `Editar ${label}` : `Lançar Novo ${label}`;
            
            // Renderiza formulário específico baseado na aba
            corpo.innerHTML = renderizarCamposFormulario(entidade, id);
            
            // Preenche dados se for edição
            if (id) {
                preencherDadosFormularioEdicao(entidade, id);
            }
        }

        function fecharModalCadastro() {
            const modal = document.getElementById('modal-cadastro');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            activeEntity = null;
        }

        function renderizarCamposFormulario(entidade, id) {
            let html = `<input type="hidden" id="form-id" value="${id || ''}">`;
            
            if (entidade === 'clientes') {
                html += `
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Nome Completo</label>
                            <input type="text" id="form-nome" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">CPF / CNPJ</label>
                            <input type="text" id="form-cpf" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" placeholder="Apenas números">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Telefone Contato</label>
                            <input type="text" id="form-telefone" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" placeholder="Ex: 94981459500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">E-mail</label>
                            <input type="email" id="form-email" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Cidade</label>
                            <input type="text" id="form-cidade" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Status</label>
                            <select id="form-status" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm">
                                <option value="Ativo">Ativo</option>
                                <option value="Inativo">Inativo</option>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Endereço Residencial</label>
                            <textarea id="form-endereco" rows="2" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm"></textarea>
                        </div>
                    </div>
                `;
            } else if (entidade === 'atendimentos') {
                html += `
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Data do Atendimento</label>
                            <input type="date" id="form-data" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" value="${new Date().toISOString().slice(0,10)}">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Nome do Paciente</label>
                            <input type="text" id="form-paciente" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" placeholder="Nome ou CPF do cliente cadastrado">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Tipo de Atendimento</label>
                            <input type="text" id="form-tipo" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" placeholder="Ex: Consulta Presencial">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Convênio / Plano</label>
                            <input type="text" id="form-plano" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" placeholder="Ex: Particular ou Bradesco">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Forma de Pagamento 1</label>
                            <select id="form-pag-forma1" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm">
                                <option value="Dinheiro">Dinheiro</option>
                                <option value="PIX">PIX</option>
                                <option value="Cartão de Crédito">Cartão de Crédito</option>
                                <option value="Cartão de Débito">Cartão de Débito</option>
                                <option value="Boleto">Boleto</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Valor Pagamento 1 (R$)</label>
                            <input type="text" id="form-pag-val1" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" value="0,00">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Forma de Pagamento 2</label>
                            <select id="form-pag-forma2" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm">
                                <option value="Nenhuma">Nenhuma</option>
                                <option value="Dinheiro">Dinheiro</option>
                                <option value="PIX">PIX</option>
                                <option value="Cartão de Crédito">Cartão de Crédito</option>
                                <option value="Cartão de Débito">Cartão de Débito</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Valor Pagamento 2 (R$)</label>
                            <input type="text" id="form-pag-val2" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" value="0,00">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Valor Total Consulta (R$)</label>
                            <input type="text" id="form-valor" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" value="0,00">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Origem do Paciente</label>
                            <input type="text" id="form-origem" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" placeholder="Ex: Redes Sociais">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Indicação?</label>
                            <select id="form-indicacao" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" onchange="toggleIndicacaoField()">
                                <option value="NÃO">Não</option>
                                <option value="SIM">Sim</option>
                            </select>
                        </div>
                        <div id="wrapper-indicado-por" class="hidden">
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Indicado por quem?</label>
                            <input type="text" id="form-indicado-por" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" placeholder="Nome do paciente que indicou">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Observações da Consulta</label>
                            <textarea id="form-obs" rows="2" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm"></textarea>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Upload Documento Associado</label>
                            <input type="file" id="form-arquivo" class="block w-full text-xs text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-gold-500/10 file:text-gold-600 hover:file:bg-gold-500/20">
                        </div>
                    </div>
                `;
            } else if (entidade === 'leads') {
                html += `
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Data Lançamento</label>
                            <input type="date" id="form-data" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" value="${new Date().toISOString().slice(0,10)}">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Origem do Lead</label>
                            <input type="text" id="form-origem-lead" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" placeholder="Ex: Instagram Ads, Google Search">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Quantidade Recebida Diária</label>
                            <input type="number" id="form-qtd-recebidos" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" value="0">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Consultas Agendadas</label>
                            <input type="number" id="form-qtd-agendados" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" value="0">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Consultas Remarcadas</label>
                            <input type="number" id="form-qtd-remarcados" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" value="0">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Interesses dos Leads (Notas)</label>
                            <textarea id="form-interesse" rows="3" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" placeholder="Descreva os principais interesses manifestados."></textarea>
                        </div>
                    </div>
                `;
            } else if (entidade === 'despesas') {
                html += `
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Data Despesa</label>
                            <input type="date" id="form-data" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" value="${new Date().toISOString().slice(0,10)}">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Categoria</label>
                            <select id="form-categoria" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm">
                                <option value="Infraestrutura">Infraestrutura / Aluguel</option>
                                <option value="Salários">Salários / Pro-labore</option>
                                <option value="Impostos">Impostos e Tributos</option>
                                <option value="Marketing">Marketing / Tráfego Pago</option>
                                <option value="Suprimentos">Suprimentos / Escritório</option>
                                <option value="Outros">Outros</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Valor Despesa (R$)</label>
                            <input type="text" id="form-valor" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" value="0,00">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Descrição Detalhada</label>
                            <textarea id="form-descricao" rows="2" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm"></textarea>
                        </div>
                    </div>
                `;
            } else if (entidade === 'consultorias') {
                html += `
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Paciente / Cliente</label>
                            <input type="text" id="form-paciente" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" placeholder="Pesquise por nome do cliente cadastrado">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Tipo de Consultoria</label>
                            <select id="form-tipo-consultoria" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm">
                                <option value="CONSULTORIA NORMAL">Consultoria Comum</option>
                                <option value="CONSULTORIA PREMIUM">Consultoria Premium</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Data de Início</label>
                            <input type="date" id="form-data-inicio" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" value="${new Date().toISOString().slice(0,10)}">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Data de Término (Opcional)</label>
                            <input type="date" id="form-data-termino" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Status</label>
                            <select id="form-status-consultoria" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm">
                                <option value="Em Andamento">Em Andamento</option>
                                <option value="Finalizado">Finalizado</option>
                                <option value="Pausado">Pausado</option>
                            </select>
                        </div>
                    </div>
                `;
            } else if (entidade === 'notas_fiscais') {
                html += `
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Data Registro</label>
                            <input type="date" id="form-data" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" value="${new Date().toISOString().slice(0,10)}">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Paciente / Cliente</label>
                            <input type="text" id="form-paciente" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" placeholder="Nome do cliente cadastrado">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Número NF</label>
                            <input type="text" id="form-num-nf" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" placeholder="Auto-gerado se em branco">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Valor Nota Fiscal (R$)</label>
                            <input type="text" id="form-valor" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" value="0,00">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Data Emissão</label>
                            <input type="date" id="form-data-emissao" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" value="${new Date().toISOString().slice(0,10)}">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Status Nota</label>
                            <select id="form-status-nf" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm">
                                <option value="Pendente">Pendente</option>
                                <option value="Emitida">Emitida</option>
                                <option value="Cancelada">Cancelada</option>
                            </select>
                        </div>
                    </div>
                `;
            } else if (entidade === 'boletos') {
                html += `
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">ID do Cliente</label>
                            <input type="number" id="form-cliente-id" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" placeholder="ID numérico do cliente">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Número do Boleto</label>
                            <input type="text" id="form-num-boleto" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Valor Boleto (R$)</label>
                            <input type="text" id="form-valor" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" value="0,00">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Data Vencimento</label>
                            <input type="date" id="form-data-venc" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" value="${new Date().toISOString().slice(0,10)}">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Data Pagamento (Se pago)</label>
                            <input type="date" id="form-data-pag" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Status</label>
                            <select id="form-status-boleto" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm">
                                <option value="Pendente">Pendente</option>
                                <option value="Pago">Pago</option>
                                <option value="Atrasado">Atrasado</option>
                            </select>
                        </div>
                    </div>
                `;
            } else if (entidade === 'visitas') {
                html += `
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">ID do Cliente</label>
                            <input type="number" id="form-cliente-id" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Data e Hora da Visita</label>
                            <input type="datetime-local" id="form-data-visita" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" value="${new Date().toISOString().slice(0,16)}">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Tipo Visita</label>
                            <input type="text" id="form-tipo-visita" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" placeholder="Ex: Fechamento, Avaliação">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Local / Endereço</label>
                            <input type="text" id="form-local" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Latitude</label>
                            <input type="text" id="form-lat" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Longitude</label>
                            <input type="text" id="form-lng" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm">
                        </div>
                        <div class="md:col-span-2">
                            <button type="button" onclick="autoPreencherCoordenadas()" class="w-full py-2 bg-gold-500/10 hover:bg-gold-500/20 text-gold-600 font-bold rounded-xl text-xs uppercase tracking-wider transition-all border border-gold-500/20 flex items-center justify-center gap-2">
                                <i class="bi bi-geo"></i> Obter Localização via GPS (HTML5)
                            </button>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Observações da Visita</label>
                            <textarea id="form-obs" rows="2" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm"></textarea>
                        </div>
                    </div>
                `;
            } else if (entidade === 'usuarios') {
                html += `
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Nome Completo</label>
                            <input type="text" id="form-user-nome" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" placeholder="Ex: James Zampa">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">E-mail Corporativo</label>
                            <input type="email" id="form-user-email" required class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" placeholder="exemplo@nortevo.com.br" ${id ? 'disabled' : ''}>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">${id ? 'Nova Senha (Opcional)' : 'Senha de Acesso'}</label>
                            <input type="password" id="form-user-senha" ${id ? '' : 'required'} class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Nível de Acesso (Role)</label>
                            <select id="form-user-role" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm">
                                <option value="usuario">Usuário Comum</option>
                                <option value="admin">Administrador Geral</option>
                                <option value="desenvolvedor">Desenvolvedor</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Status</label>
                            <select id="form-user-ativo" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm">
                                <option value="SIM">Ativo</option>
                                <option value="NÃO">Inativo</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Expira em (Opcional)</label>
                            <input type="date" id="form-user-expira" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 mb-2 uppercase">Avatar URL / Foto</label>
                            <input type="text" id="form-user-foto" class="w-full px-4 py-2.5 rounded-xl border border-gray-300 dark:border-zinc-800 bg-white dark:bg-zinc-800 focus:ring-2 focus:ring-gold-500 text-sm" placeholder="Ex: https://dominio.com/foto.jpg">
                        </div>
                    </div>
                `;
            }
            
            return html;
        }

        // Recupera coordenadas usando Geolocation API nativa (resolvendo gap legador)
        function autoPreencherCoordenadas() {
            if (navigator.geolocation) {
                showToast('Solicitando acesso ao GPS...', 'info');
                navigator.geolocation.getCurrentPosition(function(position) {
                    document.getElementById('form-lat').value = position.coords.latitude.toFixed(8);
                    document.getElementById('form-lng').value = position.coords.longitude.toFixed(8);
                    showToast('Coordenadas capturadas com sucesso!', 'success');
                }, function(err) {
                    showToast('Não foi possível obter a localização. Permissão negada.', 'error');
                });
            } else {
                showToast('Geolocalização não suportada por este navegador.', 'error');
            }
        }

        // Preenche formulário ao clicar em editar
        function preencherDadosFormularioEdicao(entidade, id) {
            if (entidade === 'clientes') {
                google.script.run
                    .withSuccessHandler(function(response) {
                        const clientes = typeof response === 'string' ? JSON.parse(response) : response;
                        const c = clientes.find(item => item.id == id);
                        if (!c) return;
                        
                        document.getElementById('form-nome').value = c.nome;
                        document.getElementById('form-cpf').value = c.cpf;
                        document.getElementById('form-telefone').value = c.contato;
                        document.getElementById('form-email').value = c.Email || '';
                        document.getElementById('form-cidade').value = c.cidade;
                        document.getElementById('form-status').value = c.Status || 'Ativo';
                        document.getElementById('form-endereco').value = c.Endereço || '';
                    })
                    .getClientesJSON();
            } else if (entidade === 'usuarios') {
                google.script.run
                    .withSuccessHandler(function(response) {
                        const usuarios = typeof response === 'string' ? JSON.parse(response) : response;
                        const u = usuarios.find(item => item.email === id);
                        if (!u) return;
                        
                        document.getElementById('form-id').value = u.email;
                        document.getElementById('form-user-nome').value = u.nome || '';
                        document.getElementById('form-user-email').value = u.email;
                        document.getElementById('form-user-senha').value = '';
                        document.getElementById('form-user-role').value = u.role || 'usuario';
                        document.getElementById('form-user-ativo').value = u.ativo || 'SIM';
                        document.getElementById('form-user-expira').value = u.expira ? u.expira.slice(0, 10) : '';
                        document.getElementById('form-user-foto').value = u.fotoUrl || '';
                    })
                    .getUsuarios();
            } else {
                const mappedAba = {
                    atendimentos: 'Base de Atendimentos',
                    leads: 'Leads',
                    consultorias: 'Consultorias',
                    notas_fiscais: 'Notas Fiscais',
                    despesas: 'Despesas'
                };
                
                const list = dbState[mappedAba[entidade]] ?? [];
                
                if (entidade === 'atendimentos') {
                    const a = list.find(item => item['ID do atendimento'] == id);
                    if (!a) return;
                    document.getElementById('form-data').value = a['Data do atendimento'].slice(0, 10);
                    document.getElementById('form-paciente').value = a['Nome do paciente'];
                    document.getElementById('form-tipo').value = a['Tipo de atendimento'];
                    document.getElementById('form-plano').value = a['Plano'];
                    document.getElementById('form-pag-forma1').value = a['Forma de pagamento 1'] || 'Dinheiro';
                    document.getElementById('form-pag-val1').value = formatarMoedaInput(a['Valor pagamento 1']);
                    document.getElementById('form-pag-forma2').value = a['Forma de pagamento 2'] || 'Nenhuma';
                    document.getElementById('form-pag-val2').value = formatarMoedaInput(a['Valor pagamento 2']);
                    document.getElementById('form-valor').value = formatarMoedaInput(a['Valor da consulta']);
                    document.getElementById('form-origem').value = a['Origem do paciente'] || '';
                    document.getElementById('form-indicacao').value = a['Indicação'] || 'NÃO';
                    document.getElementById('form-indicado-por').value = a['Indicado por quem'] || '';
                    if (typeof toggleIndicacaoField === 'function') toggleIndicacaoField();
                    document.getElementById('form-obs').value = a['Observações'] || '';
                } else if (entidade === 'leads') {
                    const l = list.find(item => item['ID'] == id);
                    if (!l) return;
                    document.getElementById('form-data').value = l['Data'].slice(0, 10);
                    document.getElementById('form-origem-lead').value = l['Origem do lead'];
                    document.getElementById('form-qtd-recebidos').value = l['Quantidade de leads recebidos no dia'];
                    document.getElementById('form-qtd-agendados').value = l['Quantidade de leads que agendaram consulta'];
                    document.getElementById('form-qtd-remarcados').value = l['Quantidade de consultas remarcadas'];
                    document.getElementById('form-interesse').value = l['Interesse'] || '';
                } else if (entidade === 'despesas') {
                    const d = list.find(item => item['ID'] == id);
                    if (!d) return;
                    document.getElementById('form-data').value = d['Data'].slice(0, 10);
                    document.getElementById('form-categoria').value = d['Categoria'];
                    document.getElementById('form-valor').value = formatarMoedaInput(d['Valor']);
                    document.getElementById('form-descricao').value = d['Descrição'] || '';
                } else if (entidade === 'consultorias') {
                    const c = list.find(item => item['ID Consultoria'] == id);
                    if (!c) return;
                    document.getElementById('form-paciente').value = c['Nome do paciente'];
                    document.getElementById('form-tipo-consultoria').value = c['Tipo de consultoria'];
                    document.getElementById('form-data-inicio').value = c['Data de início'].slice(0, 10);
                    document.getElementById('form-data-termino').value = c['Data de término'] ? c['Data de término'].slice(0, 10) : '';
                    document.getElementById('form-status-consultoria').value = c['Status'];
                } else if (entidade === 'notas_fiscais') {
                    const nf = list.find(item => item['ID Nota'] == id);
                    if (!nf) return;
                    document.getElementById('form-data').value = nf['Data Registro'].slice(0, 10);
                    document.getElementById('form-paciente').value = nf['Nome do Paciente'];
                    document.getElementById('form-num-nf').value = nf['Nº NF'];
                    document.getElementById('form-valor').value = formatarMoedaInput(nf['Valor NF']);
                    document.getElementById('form-data-emissao').value = nf['Data Emissão da NF'].slice(0, 10);
                    document.getElementById('form-status-nf').value = nf['Status NF'];
                }
            }
        }

        // Submissão Reativa do Formulário do Modal
        function submitFormCadastro() {
            const id = document.getElementById('form-id').value;
            const btn = document.getElementById('modal-btn-salvar');
            btn.disabled = true;
            btn.innerHTML = `<i class="bi bi-arrow-clockwise animate-spin"></i> Gravando...`;
            
            if (activeEntity === 'clientes') {
                const cliente = {
                    id: id,
                    nome: document.getElementById('form-nome').value,
                    cpf: document.getElementById('form-cpf').value,
                    contato: document.getElementById('form-telefone').value,
                    email: document.getElementById('form-email').value,
                    cidade: document.getElementById('form-cidade').value,
                    status: document.getElementById('form-status').value,
                    endereco: document.getElementById('form-endereco').value
                };
                
                google.script.run
                    .withSuccessHandler(function(responseRaw) {
                        const res = typeof responseRaw === 'string' ? JSON.parse(responseRaw) : responseRaw;
                        if (res.success) {
                            showToast(res.message, 'success');
                            fecharModalCadastro();
                            carregarTabelaAba('clientes');
                        } else {
                            showToast(res.message, 'error');
                            redefinirBotaoModal();
                        }
                    })
                    .withFailureHandler(function(err) {
                        showToast(err.message, 'error');
                        redefinirBotaoModal();
                    })
                    .saveCliente(JSON.stringify(cliente));
            } else if (activeEntity === 'usuarios') {
                const nome = document.getElementById('form-user-nome').value;
                const email = document.getElementById('form-user-email').value;
                const role = document.getElementById('form-user-role').value;
                const senha = document.getElementById('form-user-senha').value;
                const ativo = document.getElementById('form-user-ativo').value;
                const expira = document.getElementById('form-user-expira').value;
                const foto = document.getElementById('form-user-foto').value;
                
                const actionFn = id ? 'editarUsuario' : 'adicionarUsuario';
                
                google.script.run
                    .withSuccessHandler(function(responseRaw) {
                        const res = typeof responseRaw === 'string' ? JSON.parse(responseRaw) : responseRaw;
                        if (res.success) {
                            showToast(res.message, 'success');
                            fecharModalCadastro();
                            carregarTabelaAba('usuarios');
                        } else {
                            showToast(res.message, 'error');
                            redefinirBotaoModal();
                        }
                    })
                    .withFailureHandler(function(err) {
                        showToast(err.message, 'error');
                        redefinirBotaoModal();
                    })
                    [actionFn](nome, email, role, senha, ativo, expira, foto);
            } else {
                // Outras entidades (CRUD genérico)
                const mappedAba = {
                    atendimentos: 'Base de Atendimentos',
                    leads: 'Leads',
                    consultorias: 'Consultorias',
                    notas_fiscais: 'Notas Fiscais',
                    despesas: 'Despesas',
                    boletos: 'Boletos',
                    visitas: 'Visitas'
                };
                
                const payload = {};
                
                if (activeEntity === 'atendimentos') {
                    payload['ID do atendimento'] = id;
                    payload['Data do atendimento'] = document.getElementById('form-data').value;
                    payload['Nome do paciente'] = document.getElementById('form-paciente').value;
                    payload['Tipo de atendimento'] = document.getElementById('form-tipo').value;
                    payload['Plano'] = document.getElementById('form-plano').value;
                    payload['Forma de pagamento 1'] = document.getElementById('form-pag-forma1').value;
                    payload['Valor pagamento 1'] = document.getElementById('form-pag-val1').value;
                    payload['Forma de pagamento 2'] = document.getElementById('form-pag-forma2').value;
                    payload['Valor pagamento 2'] = document.getElementById('form-pag-val2').value;
                    payload['Valor da consulta'] = document.getElementById('form-valor').value;
                    payload['Origem do paciente'] = document.getElementById('form-origem').value;
                    payload['Indicação'] = document.getElementById('form-indicacao').value;
                    payload['Indicado por quem'] = document.getElementById('form-indicado-por').value;
                    payload['Observações'] = document.getElementById('form-obs').value;
                } else if (activeEntity === 'leads') {
                    payload['ID'] = id;
                    payload['Data'] = document.getElementById('form-data').value;
                    payload['Origem do lead'] = document.getElementById('form-origem-lead').value;
                    payload['Quantidade de leads recebidos no dia'] = document.getElementById('form-qtd-recebidos').value;
                    payload['Quantidade de leads que agendaram consulta'] = document.getElementById('form-qtd-agendados').value;
                    payload['Quantidade de consultas remarcadas'] = document.getElementById('form-qtd-remarcados').value;
                    payload['Interesse'] = document.getElementById('form-interesse').value;
                } else if (activeEntity === 'despesas') {
                    payload['ID'] = id;
                    payload['Data'] = document.getElementById('form-data').value;
                    payload['Categoria'] = document.getElementById('form-categoria').value;
                    payload['Valor'] = document.getElementById('form-valor').value;
                    payload['Descrição'] = document.getElementById('form-descricao').value;
                } else if (activeEntity === 'consultorias') {
                    payload['ID Consultoria'] = id;
                    payload['Nome do paciente'] = document.getElementById('form-paciente').value;
                    payload['Tipo de consultoria'] = document.getElementById('form-tipo-consultoria').value;
                    payload['Data de início'] = document.getElementById('form-data-inicio').value;
                    payload['Data de término'] = document.getElementById('form-data-termino').value;
                    payload['Status'] = document.getElementById('form-status-consultoria').value;
                } else if (activeEntity === 'notas_fiscais') {
                    payload['ID Nota'] = id;
                    payload['Data Registro'] = document.getElementById('form-data').value;
                    payload['Nome do Paciente'] = document.getElementById('form-paciente').value;
                    payload['Nº NF'] = document.getElementById('form-num-nf').value;
                    payload['Valor NF'] = document.getElementById('form-valor').value;
                    payload['Data Emissão da NF'] = document.getElementById('form-data-emissao').value;
                    payload['Status NF'] = document.getElementById('form-status-nf').value;
                } else if (activeEntity === 'boletos') {
                    payload['ID'] = id;
                    payload['ID_Cliente'] = document.getElementById('form-cliente-id').value;
                    payload['Número Boleto'] = document.getElementById('form-num-boleto').value;
                    payload['Valor'] = document.getElementById('form-valor').value;
                    payload['Data Vencimento'] = document.getElementById('form-data-venc').value;
                    payload['Data Pagamento'] = document.getElementById('form-data-pag').value;
                    payload['Status'] = document.getElementById('form-status-boleto').value;
                } else if (activeEntity === 'visitas') {
                    payload['ID'] = id;
                    payload['ID_Cliente'] = document.getElementById('form-cliente-id').value;
                    payload['Data Visita'] = document.getElementById('form-data-visita').value;
                    payload['Tipo Visita'] = document.getElementById('form-tipo-visita').value;
                    payload['Local'] = document.getElementById('form-local').value;
                    payload['Latitude'] = document.getElementById('form-lat').value;
                    payload['Longitude'] = document.getElementById('form-lng').value;
                    payload['Observações'] = document.getElementById('form-obs').value;
                }

                // Processamento de upload de arquivo anexado localmente
                const fileInput = document.getElementById('form-arquivo');
                if (fileInput && fileInput.files.length > 0) {
                    const file = fileInput.files[0];
                    const reader = new FileReader();
                    
                    reader.onload = function(e) {
                        const base64Data = e.target.result.split(',')[1];
                        
                        google.script.run
                            .withSuccessHandler(function(fileUrl) {
                                if (fileUrl.startsWith('Erro:')) {
                                    showToast(fileUrl, 'error');
                                    redefinirBotaoModal();
                                    return;
                                }
                                payload['DocumentoURL'] = fileUrl; // URL salva em disco local
                                submeterDadosCompletos(mappedAba[activeEntity], payload);
                            })
                            .withFailureHandler(function(err) {
                                showToast(err.message, 'error');
                                redefinirBotaoModal();
                            })
                            .uploadArquivo(base64Data, file.name, id || 'NOVO', mappedAba[activeEntity]);
                    };
                    
                    reader.readAsDataURL(file);
                } else {
                    submeterDadosCompletos(mappedAba[activeEntity], payload);
                }
            }
        }

        function submeterDadosCompletos(aba, payload) {
            google.script.run
                .withSuccessHandler(function(responseRaw) {
                    const res = typeof responseRaw === 'string' ? JSON.parse(responseRaw) : responseRaw;
                    if (res.success) {
                        showToast(res.message, 'success');
                        fecharModalCadastro();
                        carregarTabelaAba(activeEntity || currentTab);
                    } else {
                        showToast(res.message, 'error');
                        redefinirBotaoModal();
                    }
                })
                .withFailureHandler(function(err) {
                    showToast(err.message, 'error');
                    redefinirBotaoModal();
                })
                .salvarRegistro(aba, JSON.stringify(payload));
        }

        function redefinirBotaoModal() {
            const btn = document.getElementById('modal-btn-salvar');
            btn.disabled = false;
            btn.innerHTML = `Salvar Registro`;
        }

        function editarRegistro(entidade, id) {
            abrirModalCadastro(entidade, id);
        }

        // Exclusão Reativa de Registro
        function excluirRegistroFisico(abaLegada, id) {
            if (confirm('Tem certeza absoluta de que deseja excluir permanentemente este registro?')) {
                google.script.run
                    .withSuccessHandler(function(responseRaw) {
                        const res = typeof responseRaw === 'string' ? JSON.parse(responseRaw) : responseRaw;
                        if (res.success) {
                            showToast(res.message, 'success');
                            carregarTabelaAba(currentTab);
                        } else {
                            showToast(res.message, 'error');
                        }
                    })
                    .withFailureHandler(function(err) {
                        showToast(err.message, 'error');
                    })
                    .excluirRegistro(abaLegada, id);
            }
        }

        function toggleIndicacaoField() {
            const select = document.getElementById('form-indicacao');
            const wrapper = document.getElementById('wrapper-indicado-por');
            if (select && wrapper) {
                if (select.value === 'SIM') {
                    wrapper.classList.remove('hidden');
                } else {
                    wrapper.classList.add('hidden');
                }
            }
        }

        function excluirUsuarioRegistro(email) {
            if (confirm('Tem certeza absoluta de que deseja excluir permanentemente este usuário?')) {
                google.script.run
                    .withSuccessHandler(function(responseRaw) {
                        const res = typeof responseRaw === 'string' ? JSON.parse(responseRaw) : responseRaw;
                        if (res.success) {
                            showToast(res.message, 'success');
                            carregarTabelaAba('usuarios');
                        } else {
                            showToast(res.message, 'error');
                        }
                    })
                    .withFailureHandler(function(err) {
                        showToast(err.message, 'error');
                    })
                    .excluirUsuario(email);
            }
        }

        // Reset geral das configurações e tabelas
        function resetarTabelaPlanilha() {
            if (confirm('ATENÇÃO CRÍTICA: Você está prestes a apagar TODOS os registros do banco de dados (Clientes, Atendimentos, Despesas, Leads...) e redefinir o sistema de fábrica. Esta ação NÃO pode ser desfeita. Deseja prosseguir?')) {
                google.script.run
                    .withSuccessHandler(function(msg) {
                        showToast(msg, 'info');
                        setTimeout(() => { window.location.reload(); }, 1500);
                    })
                    .withFailureHandler(function(err) {
                        showToast(err.message, 'error');
                    })
                    .resetPlanilha();
            }
        }

        // -------------------------------------------------------------
        // UTILIÁRIOS AUXILIARES E FORMATADORES
        // -------------------------------------------------------------
        function formatarMoeda(val) {
            return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(parseFloat(val) || 0);
        }

        function formatarMoedaInput(val) {
            return (parseFloat(val) || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function formatarData(dateStr) {
            if (!dateStr) return '---';
            const d = new Date(dateStr);
            return d.toLocaleDateString('pt-BR');
        }

        function formatarCPF(v) {
            if (!v) return '';
            v = v.replace(/\D/g, "");
            if (v.length <= 11) {
                return v.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/g, "$1.$2.$3-$4");
            } else {
                return v.replace(/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/g, "$1.$2.$3/$4-$5");
            }
        }

        function formatarTelefone(v) {
            if (!v) return '';
            v = v.replace(/\D/g, "");
            if (v.length === 11) {
                return v.replace(/(\d{2})(\d{5})(\d{4})/g, "($1) $2-$3");
            } else {
                return v.replace(/(\d{2})(\d{4})(\d{4})/g, "($1) $2-$3");
            }
        }

        // Executado ao carregar a página
        <?php if ($isLoggedIn): ?>
        // Switch para aba padrão ao inicializar se estiver logado
        switchTab('dashboard');
        <?php endif; ?>
    </script>
</body>
</html>
