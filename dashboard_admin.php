<?php
// arquivo: dashboard_admin.php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_tipo'] !== 'admin') {
    header("Location: index.php?msg=acesso_negado");
    exit();
}

date_default_timezone_set('America/Sao_Paulo');
require_once 'db_config.php';

// Conectar ao banco e buscar estatísticas
$conn = conectarDB();

// Total de Usuários
$total_usuarios = 0;
$result = $conn->query("SELECT COUNT(*) as total FROM usuarios_escola WHERE ativo = 1");
if ($result) {
    $total_usuarios = $result->fetch_assoc()['total'];
}

// Total de Alunos Matriculados
$total_alunos = 0;
$result = $conn->query("SELECT COUNT(*) as total FROM alunos WHERE ativo = 1 AND status IN ('ativo', 'matriculado')");
if ($result) {
    $total_alunos = $result->fetch_assoc()['total'];
}

// Total de Cursos Ativos
$total_cursos = 0;
$result = $conn->query("SELECT COUNT(*) as total FROM cursos WHERE ativo = 1");
if ($result) {
    $total_cursos = $result->fetch_assoc()['total'];
}

// Total de Empresas Parceiras
$total_empresas = 0;
$result = $conn->query("SELECT COUNT(*) as total FROM empresas_parceiras WHERE ativo = 1");
if ($result) {
    $total_empresas = $result->fetch_assoc()['total'];
}

// Total de Professores
$total_professores = 0;
$result = $conn->query("SELECT COUNT(*) as total FROM usuarios_escola WHERE tipo_usuario = 'professor' AND ativo = 1");
if ($result) {
    $total_professores = $result->fetch_assoc()['total'];
}

// Total de Turmas Ativas
$total_turmas = 0;
$result = $conn->query("SELECT COUNT(*) as total FROM turmas_escola WHERE ativo = 1 AND status IN ('ativa', 'em_andamento')");
if ($result) {
    $total_turmas = $result->fetch_assoc()['total'];
}

// Total de Certificados Emitidos
$total_certificados = 0;
$result = $conn->query("SELECT COUNT(*) as total FROM certificados WHERE status = 'ativo'");
if ($result) {
    $total_certificados = $result->fetch_assoc()['total'];
}

// Faturamento do Mês
$faturamento_mes = 0;
$result = $conn->query("SELECT COALESCE(SUM(valor_total), 0) as total FROM financeiro_mensalidades 
                        WHERE status = 'pago' 
                        AND MONTH(data_pagamento) = MONTH(CURDATE()) 
                        AND YEAR(data_pagamento) = YEAR(CURDATE())");
if ($result) {
    $faturamento_mes = $result->fetch_assoc()['total'];
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - IPESP Escola de Elétrica</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { background: #f0f2f5; }
        
        /* Header */
        .header {
            background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%);
            color: white;
            padding: 15px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .header h1 { font-size: 20px; }
        .header h1 i { margin-right: 10px; }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .user-avatar {
            width: 35px;
            height: 35px;
            background: #fbbf24;
            color: #991b1b;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 14px;
        }
        
        .btn-sair {
            background: rgba(255,255,255,0.2);
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 13px;
            transition: all 0.3s;
        }
        
        .btn-sair:hover {
            background: rgba(255,255,255,0.3);
        }
        
        /* Container */
        .container { max-width: 1300px; margin: 20px auto; padding: 0 20px; }
        
        /* Welcome */
        .welcome-text {
            background: white;
            border-radius: 10px;
            padding: 15px 20px;
            margin-bottom: 25px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
            border-left: 4px solid #dc2626;
        }
        
        .welcome-text h2 {
            font-size: 18px;
            color: #1f2937;
            margin-bottom: 5px;
        }
        
        .welcome-text p {
            font-size: 13px;
            color: #6b7280;
        }
        
        /* Stats Grid - Cards menores */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
            transition: all 0.3s;
            cursor: pointer;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .stat-info h3 {
            font-size: 11px;
            color: #6b7280;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .stat-info .value {
            font-size: 22px;
            font-weight: bold;
            color: #1f2937;
        }
        
        .stat-info small {
            font-size: 10px;
            color: #9ca3af;
            display: block;
            margin-top: 4px;
        }
        
        .stat-icon {
            width: 45px;
            height: 45px;
            background: #fee2e2;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .stat-icon i {
            font-size: 24px;
            color: #dc2626;
        }
        
        /* Cores diferentes para cada card */
        .stat-card:nth-child(1) .stat-icon { background: #dbeafe; }
        .stat-card:nth-child(1) .stat-icon i { color: #2563eb; }
        
        .stat-card:nth-child(2) .stat-icon { background: #d1fae5; }
        .stat-card:nth-child(2) .stat-icon i { color: #059669; }
        
        .stat-card:nth-child(3) .stat-icon { background: #fef3c7; }
        .stat-card:nth-child(3) .stat-icon i { color: #d97706; }
        
        .stat-card:nth-child(4) .stat-icon { background: #e0e7ff; }
        .stat-card:nth-child(4) .stat-icon i { color: #4338ca; }
        
        .stat-card:nth-child(5) .stat-icon { background: #fce7f3; }
        .stat-card:nth-child(5) .stat-icon i { color: #db2777; }
        
        .stat-card:nth-child(6) .stat-icon { background: #e0f2fe; }
        .stat-card:nth-child(6) .stat-icon i { color: #0284c7; }
        
        .stat-card:nth-child(7) .stat-icon { background: #fef3c7; }
        .stat-card:nth-child(7) .stat-icon i { color: #f59e0b; }
        
        .stat-card:nth-child(8) .stat-icon { background: #d1fae5; }
        .stat-card:nth-child(8) .stat-icon i { color: #10b981; }
        
        /* Menu Grid */
        .section-title {
            font-size: 18px;
            margin-bottom: 15px;
            color: #1f2937;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .section-title i {
            color: #dc2626;
            font-size: 20px;
        }
        
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-top: 20px;
        }
        
        .menu-card {
            background: white;
            border-radius: 10px;
            padding: 20px 15px;
            text-align: center;
            text-decoration: none;
            color: #1f2937;
            transition: all 0.3s;
            display: block;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        }
        
        .menu-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }
        
        .menu-card i {
            font-size: 32px;
            color: #dc2626;
            margin-bottom: 10px;
            display: block;
        }
        
        .menu-card h3 {
            font-size: 14px;
            margin-bottom: 5px;
            font-weight: 600;
        }
        
        .menu-card p {
            font-size: 11px;
            color: #6b7280;
        }
        
        /* Responsivo */
        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(4, 1fr);
            }
            .menu-grid {
                grid-template-columns: repeat(4, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .menu-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .container {
                padding: 0 15px;
            }
        }
        
        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .menu-grid {
                grid-template-columns: 1fr;
            }
            .header {
                flex-direction: column;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-bolt"></i> IPESP - Administrador</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['user_nome'], 0, 2)); ?></div>
            <span><?php echo htmlspecialchars($_SESSION['user_nome']); ?></span>
            <a href="logout.php" class="btn-sair"><i class="fas fa-sign-out-alt"></i> Sair</a>
        </div>
    </div>
    
    <div class="container">
        <!-- Mensagem de boas-vindas -->
        <div class="welcome-text">
            <h2><i class="fas fa-chart-line"></i> Visão Geral</h2>
            <p>Bem-vindo ao painel administrativo. Acompanhe os indicadores da sua escola.</p>
        </div>
        
        <!-- Cards de Estatísticas -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Usuários</h3>
                    <div class="value"><?php echo $total_usuarios; ?></div>
                    <small>Ativos no sistema</small>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Alunos</h3>
                    <div class="value"><?php echo $total_alunos; ?></div>
                    <small>Matriculados</small>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-user-graduate"></i>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Professores</h3>
                    <div class="value"><?php echo $total_professores; ?></div>
                    <small>Ativos</small>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-chalkboard-teacher"></i>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Cursos</h3>
                    <div class="value"><?php echo $total_cursos; ?></div>
                    <small>Ativos</small>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-book"></i>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Turmas</h3>
                    <div class="value"><?php echo $total_turmas; ?></div>
                    <small>Em andamento</small>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-chalkboard"></i>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Empresas</h3>
                    <div class="value"><?php echo $total_empresas; ?></div>
                    <small>Parceiras</small>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-building"></i>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Certificados</h3>
                    <div class="value"><?php echo $total_certificados; ?></div>
                    <small>Emitidos</small>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-certificate"></i>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Faturamento</h3>
                    <div class="value">R$ <?php echo number_format($faturamento_mes, 2, ',', '.'); ?></div>
                    <small>Este mês</small>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-dollar-sign"></i>
                </div>
            </div>
        </div>
        
        <!-- Módulos do Sistema -->
        <div class="section-title">
            <i class="fas fa-th-large"></i>
            <span>Módulos do Sistema</span>
        </div>
        
        <div class="menu-grid">
            <a href="gerenciar_usuarios.php" class="menu-card">
                <i class="fas fa-users"></i>
                <h3>Usuários</h3>
                <p>Gerenciar acessos</p>
            </a>
            
            <a href="gerenciar_alunos.php" class="menu-card">
                <i class="fas fa-user-graduate"></i>
                <h3>Alunos</h3>
                <p>Cadastrar alunos</p>
            </a>
            
            <a href="gerenciar_professores.php" class="menu-card">
                <i class="fas fa-chalkboard-teacher"></i>
                <h3>Professores</h3>
                <p>Gerenciar docentes</p>
            </a>
            
            <a href="gerenciar_cursos.php" class="menu-card">
                <i class="fas fa-book"></i>
                <h3>Cursos</h3>
                <p>Cadastrar cursos</p>
            </a>
            
            <a href="gerenciar_turmas.php" class="menu-card">
                <i class="fas fa-chalkboard"></i>
                <h3>Turmas</h3>
                <p>Gerenciar turmas</p>
            </a>
            
            <a href="gerenciar_empresas.php" class="menu-card">
                <i class="fas fa-building"></i>
                <h3>Empresas</h3>
                <p>Parceiras</p>
            </a>
            
            <a href="financeiro_mensalidades.php" class="menu-card">
                <i class="fas fa-dollar-sign"></i>
                <h3>Financeiro</h3>
                <p>Mensalidades</p>
            </a>
            
            <a href="emitir_certificados.php" class="menu-card">
                <i class="fas fa-certificate"></i>
                <h3>Certificados</h3>
                <p>Emissão</p>
            </a>
        </div>
    </div>
</body>
</html>