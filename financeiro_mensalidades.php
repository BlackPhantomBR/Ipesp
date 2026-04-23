<?php
// arquivo: financeiro_mensalidades.php
// Gerenciamento financeiro da Escola de Elétrica

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Verificar se está logado e tem permissão (admin ou financeiro)
if (!isset($_SESSION['user_id']) || ($_SESSION['user_tipo'] !== 'admin' && $_SESSION['user_tipo'] !== 'financeiro')) {
    header("Location: index.php?msg=acesso_negado");
    exit();
}

date_default_timezone_set('America/Sao_Paulo');
require_once 'db_config.php';

$conn = conectarDB();
$mensagem = '';
$erro = '';
$aba = $_GET['aba'] ?? 'mensalidades';

// Função para formatar data com segurança
function formatarData($data, $formato = 'd/m/Y') {
    if (empty($data) || $data == '0000-00-00' || $data == 'NULL') {
        return '-';
    }
    $timestamp = strtotime($data);
    if ($timestamp === false || $timestamp <= 0) {
        return '-';
    }
    return date($formato, $timestamp);
}

// =============================================
// PROCESSAR AÇÕES
// =============================================

// Registrar pagamento
if (isset($_GET['pagar']) && $_GET['pagar'] > 0) {
    $id = $_GET['pagar'];
    $data_pagamento = date('Y-m-d');
    
    // Buscar o valor total da mensalidade
    $busca = $conn->prepare("SELECT valor_total FROM financeiro_mensalidades WHERE id = ?");
    $busca->bind_param("i", $id);
    $busca->execute();
    $result = $busca->get_result();
    $mensalidade = $result->fetch_assoc();
    
    if ($mensalidade) {
        $stmt = $conn->prepare("UPDATE financeiro_mensalidades SET status = 'pago', data_pagamento = ?, valor_pago = valor_total WHERE id = ?");
        $stmt->bind_param("si", $data_pagamento, $id);
        if ($stmt->execute()) {
            $mensagem = "Pagamento registrado com sucesso!";
        } else {
            $erro = "Erro ao registrar pagamento: " . $conn->error;
        }
        $stmt->close();
    }
    $busca->close();
}

// Cancelar mensalidade
if (isset($_GET['cancelar']) && $_GET['cancelar'] > 0) {
    $id = $_GET['cancelar'];
    $stmt = $conn->prepare("UPDATE financeiro_mensalidades SET status = 'cancelado' WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $mensagem = "Mensalidade cancelada com sucesso!";
    } else {
        $erro = "Erro ao cancelar: " . $conn->error;
    }
    $stmt->close();
}

// Processar formulário de nova mensalidade
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['acao']) && $_POST['acao'] == 'nova_mensalidade') {
    $aluno_id = $_POST['aluno_id'] ?? 0;
    $competencia = $_POST['competencia'] ?? '';
    $valor_total = str_replace(['R$', '.', ','], ['', '', '.'], $_POST['valor_total'] ?? '0');
    $valor_total = floatval($valor_total);
    $data_vencimento = $_POST['data_vencimento'] ?? '';
    $observacoes = $_POST['observacoes'] ?? '';
    
    if ($aluno_id == 0 || empty($competencia) || $valor_total <= 0) {
        $erro = "Preencha todos os campos obrigatórios!";
    } else {
        // Buscar matrícula ativa do aluno
        $stmt = $conn->prepare("SELECT id FROM matriculas WHERE aluno_id = ? AND status = 'ativa' LIMIT 1");
        $stmt->bind_param("i", $aluno_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $matricula = $result->fetch_assoc();
        
        if (!$matricula) {
            $erro = "Aluno não possui matrícula ativa!";
        } else {
            $sql = "INSERT INTO financeiro_mensalidades (aluno_id, matricula_id, competencia, valor_total, valor_pago, data_vencimento, observacoes, status) 
                    VALUES (?, ?, ?, ?, 0, ?, ?, 'pendente')";
            $stmt2 = $conn->prepare($sql);
            $stmt2->bind_param("iisds", $aluno_id, $matricula['id'], $competencia, $valor_total, $data_vencimento, $observacoes);
            
            if ($stmt2->execute()) {
                $mensagem = "Mensalidade lançada com sucesso!";
            } else {
                $erro = "Erro ao lançar mensalidade: " . $conn->error;
            }
            $stmt2->close();
        }
        $stmt->close();
    }
}

// Processar nova conta a receber
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['acao']) && $_POST['acao'] == 'nova_conta_receber') {
    $aluno_id = $_POST['aluno_id'] ?? 0;
    $descricao = $_POST['descricao'] ?? '';
    $valor = str_replace(['R$', '.', ','], ['', '', '.'], $_POST['valor'] ?? '0');
    $valor = floatval($valor);
    $data_vencimento = $_POST['data_vencimento'] ?? '';
    $categoria = $_POST['categoria'] ?? '';
    $observacoes = $_POST['observacoes'] ?? '';
    
    if ($aluno_id == 0 || empty($descricao) || $valor <= 0) {
        $erro = "Preencha todos os campos obrigatórios!";
    } else {
        $sql = "INSERT INTO financeiro_contas_receber (aluno_id, descricao, valor, data_vencimento, categoria, observacoes, status) 
                VALUES (?, ?, ?, ?, ?, ?, 'pendente')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isdsss", $aluno_id, $descricao, $valor, $data_vencimento, $categoria, $observacoes);
        
        if ($stmt->execute()) {
            $mensagem = "Conta a receber cadastrada com sucesso!";
        } else {
            $erro = "Erro ao cadastrar: " . $conn->error;
        }
        $stmt->close();
    }
}

// Processar nova conta a pagar
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['acao']) && $_POST['acao'] == 'nova_conta_pagar') {
    $fornecedor = $_POST['fornecedor'] ?? '';
    $descricao = $_POST['descricao'] ?? '';
    $valor = str_replace(['R$', '.', ','], ['', '', '.'], $_POST['valor'] ?? '0');
    $valor = floatval($valor);
    $data_vencimento = $_POST['data_vencimento'] ?? '';
    $categoria = $_POST['categoria'] ?? '';
    $observacoes = $_POST['observacoes'] ?? '';
    
    if (empty($fornecedor) || empty($descricao) || $valor <= 0) {
        $erro = "Preencha todos os campos obrigatórios!";
    } else {
        $sql = "INSERT INTO financeiro_contas_pagar (fornecedor, descricao, valor, data_vencimento, categoria, observacoes, status) 
                VALUES (?, ?, ?, ?, ?, ?, 'pendente')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssdsss", $fornecedor, $descricao, $valor, $data_vencimento, $categoria, $observacoes);
        
        if ($stmt->execute()) {
            $mensagem = "Conta a pagar cadastrada com sucesso!";
        } else {
            $erro = "Erro ao cadastrar: " . $conn->error;
        }
        $stmt->close();
    }
}

// Registrar pagamento de conta
if (isset($_GET['pagar_conta']) && $_GET['pagar_conta'] > 0 && $aba == 'contas_pagar') {
    $id = $_GET['pagar_conta'];
    $data_pagamento = date('Y-m-d');
    
    $stmt = $conn->prepare("UPDATE financeiro_contas_pagar SET status = 'pago', data_pagamento = ? WHERE id = ?");
    $stmt->bind_param("si", $data_pagamento, $id);
    if ($stmt->execute()) {
        $mensagem = "Pagamento registrado com sucesso!";
    } else {
        $erro = "Erro ao registrar pagamento: " . $conn->error;
    }
    $stmt->close();
}

// Registrar recebimento de conta
if (isset($_GET['receber_conta']) && $_GET['receber_conta'] > 0 && $aba == 'contas_receber') {
    $id = $_GET['receber_conta'];
    $data_pagamento = date('Y-m-d');
    
    $stmt = $conn->prepare("UPDATE financeiro_contas_receber SET status = 'pago', data_pagamento = ? WHERE id = ?");
    $stmt->bind_param("si", $data_pagamento, $id);
    if ($stmt->execute()) {
        $mensagem = "Recebimento registrado com sucesso!";
    } else {
        $erro = "Erro ao registrar recebimento: " . $conn->error;
    }
    $stmt->close();
}

// =============================================
// BUSCAR DADOS
// =============================================

// Buscar alunos para o select
$alunos = [];
$result = $conn->query("SELECT id, nome, matricula FROM alunos WHERE ativo = 1 ORDER BY nome");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $alunos[] = $row;
    }
}

// Buscar mensalidades
$mensalidades = [];
$filtro_status = $_GET['status'] ?? 'todos';
$sql_mensalidades = "SELECT m.*, a.nome as aluno_nome, a.matricula as aluno_matricula 
                     FROM financeiro_mensalidades m
                     JOIN alunos a ON m.aluno_id = a.id";
if ($filtro_status != 'todos') {
    $sql_mensalidades .= " WHERE m.status = '$filtro_status'";
}
$sql_mensalidades .= " ORDER BY m.data_vencimento ASC";
$result = $conn->query($sql_mensalidades);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $mensalidades[] = $row;
    }
}

// Buscar contas a receber
$contas_receber = [];
$result = $conn->query("SELECT * FROM financeiro_contas_receber ORDER BY data_vencimento ASC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $contas_receber[] = $row;
    }
}

// Buscar contas a pagar
$contas_pagar = [];
$result = $conn->query("SELECT * FROM financeiro_contas_pagar ORDER BY data_vencimento ASC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $contas_pagar[] = $row;
    }
}

// Estatísticas financeiras
$stats = [];
$stats['total_receber'] = 0;
$stats['total_pagar'] = 0;
$stats['mensalidades_pendentes'] = 0;
$stats['mensalidades_pagas_mes'] = 0;

$result = $conn->query("SELECT COALESCE(SUM(valor), 0) as total FROM financeiro_contas_receber WHERE status = 'pendente'");
if ($result) {
    $stats['total_receber'] = $result->fetch_assoc()['total'];
}

$result = $conn->query("SELECT COALESCE(SUM(valor), 0) as total FROM financeiro_contas_pagar WHERE status = 'pendente'");
if ($result) {
    $stats['total_pagar'] = $result->fetch_assoc()['total'];
}

$result = $conn->query("SELECT COALESCE(SUM(valor_total), 0) as total FROM financeiro_mensalidades WHERE status = 'pendente' OR status = 'atrasado'");
if ($result) {
    $stats['mensalidades_pendentes'] = $result->fetch_assoc()['total'];
}

$result = $conn->query("SELECT COALESCE(SUM(valor_total), 0) as total FROM financeiro_mensalidades WHERE status = 'pago' AND MONTH(data_pagamento) = MONTH(CURDATE()) AND YEAR(data_pagamento) = YEAR(CURDATE())");
if ($result) {
    $stats['mensalidades_pagas_mes'] = $result->fetch_assoc()['total'];
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Financeiro - IPESP Escola de Elétrica</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { background: #f3f4f6; }
        
        .header {
            background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%);
            color: white;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .header h1 { font-size: 24px; }
        .header h1 i { margin-right: 10px; }
        
        .user-info { display: flex; align-items: center; gap: 15px; flex-wrap: wrap; }
        .user-avatar { width: 40px; height: 40px; background: #fbbf24; color: #991b1b; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; }
        .btn-sair, .btn-voltar { background: rgba(255,255,255,0.2); color: white; border: none; padding: 8px 15px; border-radius: 8px; cursor: pointer; text-decoration: none; display: inline-block; }
        .btn-voltar { margin-right: 10px; }
        
        .container { max-width: 1400px; margin: 30px auto; padding: 0 20px; }
        
        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .card h2 { margin-bottom: 20px; color: #1f2937; font-size: 20px; }
        .card h2 i { margin-right: 10px; color: #dc2626; }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; color: #374151; }
        .form-control {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }
        .form-control:focus { outline: none; border-color: #dc2626; box-shadow: 0 0 0 3px rgba(220,38,38,0.1); }
        select.form-control, textarea.form-control { cursor: pointer; }
        
        .form-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        .form-row-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        @media (max-width: 992px) { .form-row { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 768px) { .form-row, .form-row-2 { grid-template-columns: 1fr; } }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s;
            display: inline-block;
            text-decoration: none;
        }
        .btn-primary { background: #dc2626; color: white; }
        .btn-primary:hover { background: #b91c1c; transform: translateY(-2px); }
        .btn-secondary { background: #6b7280; color: white; }
        .btn-secondary:hover { background: #4b5563; }
        .btn-success { background: #10b981; color: white; }
        .btn-success:hover { background: #059669; }
        .btn-warning { background: #f59e0b; color: white; }
        .btn-warning:hover { background: #d97706; }
        .btn-danger { background: #ef4444; color: white; }
        .btn-danger:hover { background: #dc2626; }
        .btn-info { background: #3b82f6; color: white; }
        .btn-info:hover { background: #2563eb; }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert-danger { background: #fee2e2; color: #dc2626; border: 1px solid #fecaca; }
        
        .table-responsive { overflow-x: auto; }
        .table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        .table th, .table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        .table th {
            background: #f8fafc;
            font-weight: 600;
            color: #374151;
        }
        .table tr:hover { background: #f9fafb; }
        
        .badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            display: inline-block;
        }
        .badge-pendente { background: #fef3c7; color: #d97706; }
        .badge-pago { background: #d1fae5; color: #065f46; }
        .badge-atrasado { background: #fee2e2; color: #dc2626; }
        .badge-parcial { background: #e0e7ff; color: #4338ca; }
        .badge-cancelado { background: #f3f4f6; color: #6b7280; }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .stat-card h3 { font-size: 14px; color: #6b7280; margin-bottom: 10px; }
        .stat-card .value { font-size: 28px; font-weight: bold; color: #1f2937; }
        .stat-card i { font-size: 48px; opacity: 0.3; }
        
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
            border-bottom: 2px solid #e5e7eb;
            flex-wrap: wrap;
        }
        .tab {
            padding: 10px 20px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 16px;
            font-weight: 500;
            color: #6b7280;
            transition: all 0.3s;
        }
        .tab.active {
            color: #dc2626;
            border-bottom: 2px solid #dc2626;
            margin-bottom: -2px;
        }
        .tab:hover { color: #dc2626; }
        
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        
        .valor { font-weight: bold; }
        .valor-receber { color: #059669; }
        .valor-pagar { color: #dc2626; }
        
        .filter-bar { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; align-items: center; }
        .filter-bar select { width: auto; min-width: 150px; }
        
        .acoes { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn-icon { padding: 6px 12px; font-size: 12px; }
        
        .empty-state { text-align: center; padding: 40px; color: #6b7280; }
        .empty-state i { font-size: 48px; margin-bottom: 15px; opacity: 0.5; }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-dollar-sign"></i> Financeiro</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['user_nome'], 0, 2)); ?></div>
            <span><?php echo htmlspecialchars($_SESSION['user_nome']); ?></span>
            <a href="<?php echo $_SESSION['user_tipo'] == 'admin' ? 'dashboard_admin.php' : 'dashboard_financeiro.php'; ?>" class="btn-voltar"><i class="fas fa-arrow-left"></i> Voltar</a>
            <a href="logout.php" class="btn-sair"><i class="fas fa-sign-out-alt"></i> Sair</a>
        </div>
    </div>
    
    <div class="container">
        <?php if ($mensagem): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $mensagem; ?></div>
        <?php endif; ?>
        
        <?php if ($erro): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $erro; ?></div>
        <?php endif; ?>
        
        <!-- Cards de Estatísticas -->
        <div class="stats-grid">
            <div class="stat-card">
                <div><h3>Mensalidades Pendentes</h3><div class="value">R$ <?php echo number_format($stats['mensalidades_pendentes'], 2, ',', '.'); ?></div></div>
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-card">
                <div><h3>Recebido no Mês</h3><div class="value">R$ <?php echo number_format($stats['mensalidades_pagas_mes'], 2, ',', '.'); ?></div></div>
                <i class="fas fa-arrow-up"></i>
            </div>
            <div class="stat-card">
                <div><h3>Contas a Receber</h3><div class="value">R$ <?php echo number_format($stats['total_receber'], 2, ',', '.'); ?></div></div>
                <i class="fas fa-hand-holding-usd"></i>
            </div>
            <div class="stat-card">
                <div><h3>Contas a Pagar</h3><div class="value">R$ <?php echo number_format($stats['total_pagar'], 2, ',', '.'); ?></div></div>
                <i class="fas fa-file-invoice-dollar"></i>
            </div>
        </div>
        
        <!-- Tabs -->
        <div class="card">
            <div class="tabs">
                <button class="tab <?php echo $aba == 'mensalidades' ? 'active' : ''; ?>" onclick="mudarAba('mensalidades')"><i class="fas fa-calendar-alt"></i> Mensalidades</button>
                <button class="tab <?php echo $aba == 'nova_mensalidade' ? 'active' : ''; ?>" onclick="mudarAba('nova_mensalidade')"><i class="fas fa-plus-circle"></i> Nova Mensalidade</button>
                <button class="tab <?php echo $aba == 'contas_receber' ? 'active' : ''; ?>" onclick="mudarAba('contas_receber')"><i class="fas fa-arrow-down"></i> Contas a Receber</button>
                <button class="tab <?php echo $aba == 'contas_pagar' ? 'active' : ''; ?>" onclick="mudarAba('contas_pagar')"><i class="fas fa-arrow-up"></i> Contas a Pagar</button>
                <button class="tab <?php echo $aba == 'nova_conta' ? 'active' : ''; ?>" onclick="mudarAba('nova_conta')"><i class="fas fa-plus-circle"></i> Nova Conta</button>
            </div>
            
            <!-- Aba: Lista de Mensalidades -->
            <div id="mensalidades" class="tab-content <?php echo $aba == 'mensalidades' ? 'active' : ''; ?>">
                <div class="filter-bar">
                    <form method="GET" action="" style="display: flex; gap: 10px; flex-wrap: wrap;">
                        <input type="hidden" name="aba" value="mensalidades">
                        <select name="status" onchange="this.form.submit()">
                            <option value="todos" <?php echo $filtro_status == 'todos' ? 'selected' : ''; ?>>Todos os Status</option>
                            <option value="pendente" <?php echo $filtro_status == 'pendente' ? 'selected' : ''; ?>>Pendente</option>
                            <option value="pago" <?php echo $filtro_status == 'pago' ? 'selected' : ''; ?>>Pago</option>
                            <option value="atrasado" <?php echo $filtro_status == 'atrasado' ? 'selected' : ''; ?>>Atrasado</option>
                            <option value="cancelado" <?php echo $filtro_status == 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                        </select>
                    </form>
                </div>
                
                <div class="table-responsive">
                    <?php if (!empty($mensalidades)): ?>
                        <table class="table">
                            <thead>
                                <tr><th>ID</th><th>Aluno</th><th>Matrícula</th><th>Competência</th><th>Valor</th><th>Vencimento</th><th>Status</th><th>Ações</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($mensalidades as $mensalidade): ?>
                                    <tr>
                                        <td><?php echo $mensalidade['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($mensalidade['aluno_nome']); ?></strong></td>
                                        <td><?php echo $mensalidade['aluno_matricula']; ?></td>
                                        <td><?php echo !empty($mensalidade['competencia']) ? date('m/Y', strtotime($mensalidade['competencia'])) : '-'; ?></td>
                                        <td>R$ <?php echo number_format($mensalidade['valor_total'], 2, ',', '.'); ?></td>
                                        <td>
                                            <?php 
                                            $vencimento = $mensalidade['data_vencimento'];
                                            if (!empty($vencimento) && $vencimento != '0000-00-00'): 
                                                $hoje = time();
                                                $data_venc = strtotime($vencimento);
                                                if ($data_venc < $hoje && ($mensalidade['status'] == 'pendente' || $mensalidade['status'] == 'atrasado')): ?>
                                                    <span style="color: #dc2626;">⚠️ Vencido</span><br>
                                                <?php endif; ?>
                                                <?php echo date('d/m/Y', $data_venc); ?>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?php echo $mensalidade['status']; ?>">
                                                <?php 
                                                    $status_texto = [
                                                        'pendente' => '⏳ Pendente',
                                                        'pago' => '✅ Pago',
                                                        'atrasado' => '⚠️ Atrasado',
                                                        'cancelado' => '❌ Cancelado',
                                                        'parcial' => '🔄 Parcial'
                                                    ];
                                                    echo $status_texto[$mensalidade['status']] ?? $mensalidade['status'];
                                                ?>
                                            </span>
                                        </td>
                                        <td class="acoes">
                                            <?php if ($mensalidade['status'] == 'pendente' || $mensalidade['status'] == 'atrasado'): ?>
                                                <a href="?pagar=<?php echo $mensalidade['id']; ?>&aba=mensalidades" class="btn btn-success btn-icon" onclick="return confirm('Confirmar pagamento desta mensalidade?')">
                                                    <i class="fas fa-check"></i> Pagar
                                                </a>
                                                <a href="?cancelar=<?php echo $mensalidade['id']; ?>&aba=mensalidades" class="btn btn-danger btn-icon" onclick="return confirm('Cancelar esta mensalidade?')">
                                                    <i class="fas fa-times"></i> Cancelar
                                                </a>
                                            <?php elseif ($mensalidade['status'] == 'pago' && !empty($mensalidade['data_pagamento']) && $mensalidade['data_pagamento'] != '0000-00-00'): ?>
                                                <span style="color: #10b981;"><i class="fas fa-check-circle"></i> Pago em <?php echo date('d/m/Y', strtotime($mensalidade['data_pagamento'])); ?></span>
                                            <?php elseif ($mensalidade['status'] == 'pago'): ?>
                                                <span style="color: #10b981;"><i class="fas fa-check-circle"></i> Pago</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="empty-state"><i class="fas fa-inbox"></i><br>Nenhuma mensalidade encontrada.</div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Aba: Nova Mensalidade -->
            <div id="nova_mensalidade" class="tab-content <?php echo $aba == 'nova_mensalidade' ? 'active' : ''; ?>">
                <form method="POST" action="">
                    <input type="hidden" name="acao" value="nova_mensalidade">
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Aluno *</label>
                            <select name="aluno_id" class="form-control" required>
                                <option value="">Selecione o aluno</option>
                                <?php foreach ($alunos as $aluno): ?>
                                    <option value="<?php echo $aluno['id']; ?>"><?php echo htmlspecialchars($aluno['nome'] . ' - ' . $aluno['matricula']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-calendar"></i> Competência *</label>
                            <input type="month" name="competencia" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-dollar-sign"></i> Valor *</label>
                            <input type="text" name="valor_total" class="form-control valor-mask" required placeholder="R$ 0,00">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-calendar-alt"></i> Data Vencimento *</label>
                            <input type="date" name="data_vencimento" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-comment"></i> Observações</label>
                            <textarea name="observacoes" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Lançar Mensalidade</button>
                </form>
            </div>
            
            <!-- Aba: Contas a Receber -->
            <div id="contas_receber" class="tab-content <?php echo $aba == 'contas_receber' ? 'active' : ''; ?>">
                <div class="table-responsive">
                    <?php if (!empty($contas_receber)): ?>
                        <table class="table">
                            <thead><tr><th>ID</th><th>Descrição</th><th>Valor</th><th>Vencimento</th><th>Categoria</th><th>Status</th><th>Ações</th></tr></thead>
                            <tbody>
                                <?php foreach ($contas_receber as $conta): ?>
                                    <tr>
                                        <td><?php echo $conta['id']; ?></td>
                                        <td><?php echo htmlspecialchars($conta['descricao']); ?></td>
                                        <td class="valor-receber">R$ <?php echo number_format($conta['valor'], 2, ',', '.'); ?></td>
                                        <td><?php echo formatarData($conta['data_vencimento']); ?></td>
                                        <td><?php echo htmlspecialchars($conta['categoria'] ?? '-'); ?></td>
                                        <td><span class="badge badge-<?php echo $conta['status']; ?>"><?php echo $conta['status'] == 'pendente' ? '⏳ Pendente' : '✅ Pago'; ?></span></td>
                                        <td>
                                            <?php if ($conta['status'] == 'pendente'): ?>
                                                <a href="?receber_conta=<?php echo $conta['id']; ?>&aba=contas_receber" class="btn btn-success btn-icon" onclick="return confirm('Confirmar recebimento?')"><i class="fas fa-check"></i> Receber</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="empty-state"><i class="fas fa-inbox"></i><br>Nenhuma conta a receber.</div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Aba: Contas a Pagar -->
            <div id="contas_pagar" class="tab-content <?php echo $aba == 'contas_pagar' ? 'active' : ''; ?>">
                <div class="table-responsive">
                    <?php if (!empty($contas_pagar)): ?>
                        <table class="table">
                            <thead><tr><th>ID</th><th>Fornecedor</th><th>Descrição</th><th>Valor</th><th>Vencimento</th><th>Categoria</th><th>Status</th><th>Ações</th></tr></thead>
                            <tbody>
                                <?php foreach ($contas_pagar as $conta): ?>
                                    <tr>
                                        <td><?php echo $conta['id']; ?></td>
                                        <td><?php echo htmlspecialchars($conta['fornecedor']); ?></td>
                                        <td><?php echo htmlspecialchars($conta['descricao']); ?></td>
                                        <td class="valor-pagar">R$ <?php echo number_format($conta['valor'], 2, ',', '.'); ?></td>
                                        <td><?php echo formatarData($conta['data_vencimento']); ?></td>
                                        <td><?php echo htmlspecialchars($conta['categoria'] ?? '-'); ?></td>
                                        <td><span class="badge badge-<?php echo $conta['status']; ?>"><?php echo $conta['status'] == 'pendente' ? '⏳ Pendente' : '✅ Pago'; ?></span></td>
                                        <td>
                                            <?php if ($conta['status'] == 'pendente'): ?>
                                                <a href="?pagar_conta=<?php echo $conta['id']; ?>&aba=contas_pagar" class="btn btn-success btn-icon" onclick="return confirm('Confirmar pagamento?')"><i class="fas fa-check"></i> Pagar</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="empty-state"><i class="fas fa-inbox"></i><br>Nenhuma conta a pagar.</div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Aba: Nova Conta -->
            <div id="nova_conta" class="tab-content <?php echo $aba == 'nova_conta' ? 'active' : ''; ?>">
                <div class="form-row-2">
                    <div class="card" style="margin: 0; padding: 20px;">
                        <h3><i class="fas fa-arrow-down"></i> Nova Conta a Receber</h3>
                        <form method="POST" action="">
                            <input type="hidden" name="acao" value="nova_conta_receber">
                            <div class="form-group">
                                <label>Aluno *</label>
                                <select name="aluno_id" class="form-control" required>
                                    <option value="">Selecione</option>
                                    <?php foreach ($alunos as $aluno): ?>
                                        <option value="<?php echo $aluno['id']; ?>"><?php echo htmlspecialchars($aluno['nome']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group"><label>Descrição *</label><input type="text" name="descricao" class="form-control" required></div>
                            <div class="form-group"><label>Valor *</label><input type="text" name="valor" class="form-control valor-mask" required></div>
                            <div class="form-group"><label>Vencimento *</label><input type="date" name="data_vencimento" class="form-control" required></div>
                            <div class="form-group"><label>Categoria</label><input type="text" name="categoria" class="form-control" placeholder="Ex: Mensalidade, Curso, Material"></div>
                            <div class="form-group"><label>Observações</label><textarea name="observacoes" class="form-control" rows="2"></textarea></div>
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Cadastrar</button>
                        </form>
                    </div>
                    
                    <div class="card" style="margin: 0; padding: 20px;">
                        <h3><i class="fas fa-arrow-up"></i> Nova Conta a Pagar</h3>
                        <form method="POST" action="">
                            <input type="hidden" name="acao" value="nova_conta_pagar">
                            <div class="form-group"><label>Fornecedor *</label><input type="text" name="fornecedor" class="form-control" required></div>
                            <div class="form-group"><label>Descrição *</label><input type="text" name="descricao" class="form-control" required></div>
                            <div class="form-group"><label>Valor *</label><input type="text" name="valor" class="form-control valor-mask" required></div>
                            <div class="form-group"><label>Vencimento *</label><input type="date" name="data_vencimento" class="form-control" required></div>
                            <div class="form-group"><label>Categoria</label><input type="text" name="categoria" class="form-control" placeholder="Ex: Água, Luz, Aluguel, Salário"></div>
                            <div class="form-group"><label>Observações</label><textarea name="observacoes" class="form-control" rows="2"></textarea></div>
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Cadastrar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function mudarAba(aba) {
            // Atualizar URL sem recarregar a página
            const url = new URL(window.location.href);
            url.searchParams.set('aba', aba);
            window.history.pushState({}, '', url);
            
            // Atualizar abas
            document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.tab').forEach(el => el.classList.remove('active'));
            
            document.getElementById(aba).classList.add('active');
            
            // Encontrar o botão clicado e marcar como ativo
            const buttons = document.querySelectorAll('.tab');
            for (let btn of buttons) {
                if (btn.textContent.includes(aba.replace('_', ' ')) || 
                    (aba === 'nova_mensalidade' && btn.textContent.includes('Nova Mensalidade')) ||
                    (aba === 'nova_conta' && btn.textContent.includes('Nova Conta'))) {
                    btn.classList.add('active');
                    break;
                }
            }
        }
        
        // Máscara para valor monetário
        function mascaraMoeda(input) {
            let valor = input.value.replace(/\D/g, '');
            if (valor === '') valor = '0';
            valor = (parseFloat(valor) / 100).toFixed(2);
            input.value = 'R$ ' + valor.replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.valor-mask').forEach(input => {
                input.addEventListener('blur', function() { 
                    if (this.value === '') this.value = 'R$ 0,00';
                    else mascaraMoeda(this); 
                });
                input.addEventListener('focus', function() { 
                    if (this.value === 'R$ 0,00') this.value = ''; 
                });
            });
        });
    </script>
</body>
</html>