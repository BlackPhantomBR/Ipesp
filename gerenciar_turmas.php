<?php
// arquivo: gerenciar_turmas.php
// Gerenciar turmas da Escola de Elétrica

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Verificar se está logado e tem permissão (admin ou coordenador)
if (!isset($_SESSION['user_id']) || ($_SESSION['user_tipo'] !== 'admin' && $_SESSION['user_tipo'] !== 'coordenador')) {
    header("Location: index.php?msg=acesso_negado");
    exit();
}

date_default_timezone_set('America/Sao_Paulo');
require_once 'db_config.php';

$conn = conectarDB();
$mensagem = '';
$erro = '';

// Processar ações
$acao = $_GET['acao'] ?? '';
$id = $_GET['id'] ?? 0;

// Excluir turma
if ($acao == 'excluir' && $id > 0) {
    // Verificar se existem matrículas vinculadas
    $check = $conn->prepare("SELECT COUNT(*) as total FROM matriculas WHERE turma_id = ?");
    $check->bind_param("i", $id);
    $check->execute();
    $result = $check->get_result();
    $matriculas = $result->fetch_assoc();
    
    if ($matriculas['total'] > 0) {
        $erro = "Não é possível excluir esta turma pois existem " . $matriculas['total'] . " matrícula(s) vinculada(s).";
    } else {
        $stmt = $conn->prepare("DELETE FROM turmas_escola WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $mensagem = "Turma excluída com sucesso!";
        } else {
            $erro = "Erro ao excluir turma: " . $conn->error;
        }
        $stmt->close();
    }
    $check->close();
}

// Ativar/Desativar turma
if ($acao == 'toggle' && $id > 0) {
    $stmt = $conn->prepare("UPDATE turmas_escola SET ativo = NOT ativo WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $mensagem = "Status da turma alterado com sucesso!";
    } else {
        $erro = "Erro ao alterar status: " . $conn->error;
    }
    $stmt->close();
}

// Mudar status da turma
if ($acao == 'status' && $id > 0) {
    $novo_status = $_GET['status'] ?? '';
    $status_validos = ['planejada', 'ativa', 'em_andamento', 'concluida', 'cancelada'];
    
    if (in_array($novo_status, $status_validos)) {
        $stmt = $conn->prepare("UPDATE turmas_escola SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $novo_status, $id);
        if ($stmt->execute()) {
            $mensagem = "Status da turma alterado para " . ucfirst($novo_status) . "!";
        } else {
            $erro = "Erro ao alterar status: " . $conn->error;
        }
        $stmt->close();
    } else {
        $erro = "Status inválido!";
    }
}

// Processar formulário de cadastro/edição
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_editar = $_POST['id'] ?? 0;
    $curso_id = $_POST['curso_id'] ?? 0;
    $empresa_id = $_POST['empresa_id'] ?? null;
    $professor_id = $_POST['professor_id'] ?? null;
    $nome = $_POST['nome'] ?? '';
    $codigo_turma = $_POST['codigo_turma'] ?? '';
    $data_inicio = $_POST['data_inicio'] ?? '';
    $data_fim = $_POST['data_fim'] ?? '';
    $horario = $_POST['horario'] ?? '';
    $local = $_POST['local'] ?? '';
    $vagas_totais = $_POST['vagas_totais'] ?? 0;
    $tipo_turma = $_POST['tipo_turma'] ?? 'aberta';
    $status = $_POST['status'] ?? 'planejada';
    $observacoes = $_POST['observacoes'] ?? '';
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    
    // Validar campos obrigatórios
    if (empty($curso_id) || empty($nome) || empty($codigo_turma) || empty($data_inicio) || empty($data_fim)) {
        $erro = "Preencha todos os campos obrigatórios!";
    } elseif (strtotime($data_fim) < strtotime($data_inicio)) {
        $erro = "A data de término deve ser maior que a data de início!";
    } else {
        if ($id_editar > 0) {
            // Editar turma existente
            $sql = "UPDATE turmas_escola SET 
                        curso_id = ?, empresa_id = ?, professor_id = ?, nome = ?, codigo_turma = ?,
                        data_inicio = ?, data_fim = ?, horario = ?, local = ?, vagas_totais = ?,
                        tipo_turma = ?, status = ?, observacoes = ?, ativo = ?
                    WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iiissssssisssi", 
                $curso_id, $empresa_id, $professor_id, $nome, $codigo_turma,
                $data_inicio, $data_fim, $horario, $local, $vagas_totais,
                $tipo_turma, $status, $observacoes, $ativo, $id_editar
            );
            
            if ($stmt->execute()) {
                $mensagem = "Turma atualizada com sucesso!";
            } else {
                $erro = "Erro ao atualizar: " . $conn->error;
            }
            $stmt->close();
        } else {
            // Verificar se código da turma já existe
            $check = $conn->prepare("SELECT id FROM turmas_escola WHERE codigo_turma = ?");
            $check->bind_param("s", $codigo_turma);
            $check->execute();
            $result = $check->get_result();
            
            if ($result->num_rows > 0) {
                $erro = "Este código de turma já está cadastrado!";
            } else {
                // Inserir nova turma
                $sql = "INSERT INTO turmas_escola (curso_id, empresa_id, professor_id, nome, codigo_turma, 
                        data_inicio, data_fim, horario, local, vagas_totais, vagas_ocupadas, tipo_turma, 
                        status, observacoes, ativo, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, 1, NOW())";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("iiissssssisss", 
                    $curso_id, $empresa_id, $professor_id, $nome, $codigo_turma,
                    $data_inicio, $data_fim, $horario, $local, $vagas_totais,
                    $tipo_turma, $status, $observacoes
                );
                
                if ($stmt->execute()) {
                    $mensagem = "Turma cadastrada com sucesso!";
                } else {
                    $erro = "Erro ao cadastrar: " . $conn->error;
                }
                $stmt->close();
            }
            $check->close();
        }
    }
}

// Buscar turma para edição
$turma_editar = null;
if ($acao == 'editar' && $id > 0) {
    $stmt = $conn->prepare("SELECT * FROM turmas_escola WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $turma_editar = $result->fetch_assoc();
    $stmt->close();
}

// Buscar cursos para o select
$cursos = [];
$result = $conn->query("SELECT id, nome, codigo FROM cursos WHERE ativo = 1 ORDER BY nome");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $cursos[] = $row;
    }
}

// Buscar empresas para o select
$empresas = [];
$result = $conn->query("SELECT id, nome_empresa FROM empresas_parceiras WHERE ativo = 1 ORDER BY nome_empresa");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $empresas[] = $row;
    }
}

// Buscar professores para o select
$professores = [];
$result = $conn->query("SELECT u.id, u.nome, p.especialidade 
                        FROM usuarios_escola u 
                        LEFT JOIN professores p ON u.id = p.usuario_id 
                        WHERE u.tipo_usuario = 'professor' AND u.ativo = 1 
                        ORDER BY u.nome");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $professores[] = $row;
    }
}

// Buscar todas as turmas
$turmas = [];
$busca = $_GET['busca'] ?? '';

if ($busca) {
    $stmt = $conn->prepare("SELECT t.*, c.nome as curso_nome, c.codigo as curso_codigo,
                            e.nome_empresa as empresa_nome,
                            u.nome as professor_nome,
                            (SELECT COUNT(*) FROM matriculas m WHERE m.turma_id = t.id AND m.status = 'ativa') as alunos_matriculados
                            FROM turmas_escola t
                            LEFT JOIN cursos c ON t.curso_id = c.id
                            LEFT JOIN empresas_parceiras e ON t.empresa_id = e.id
                            LEFT JOIN usuarios_escola u ON t.professor_id = u.id
                            WHERE t.nome LIKE ? OR t.codigo_turma LIKE ? OR c.nome LIKE ?
                            ORDER BY t.data_inicio DESC");
    $busca_param = "%$busca%";
    $stmt->bind_param("sss", $busca_param, $busca_param, $busca_param);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("SELECT t.*, c.nome as curso_nome, c.codigo as curso_codigo,
                            e.nome_empresa as empresa_nome,
                            u.nome as professor_nome,
                            (SELECT COUNT(*) FROM matriculas m WHERE m.turma_id = t.id AND m.status = 'ativa') as alunos_matriculados
                            FROM turmas_escola t
                            LEFT JOIN cursos c ON t.curso_id = c.id
                            LEFT JOIN empresas_parceiras e ON t.empresa_id = e.id
                            LEFT JOIN usuarios_escola u ON t.professor_id = u.id
                            ORDER BY t.data_inicio DESC");
}

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $turmas[] = $row;
    }
}
if (isset($stmt)) $stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Turmas - HOSTIPESP Escola de Elétrica</title>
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
        .btn-warning { background: #f59e0b; color: white; }
        .btn-warning:hover { background: #d97706; }
        .btn-danger { background: #ef4444; color: white; }
        .btn-danger:hover { background: #dc2626; }
        .btn-info { background: #3b82f6; color: white; }
        .btn-info:hover { background: #2563eb; }
        .btn-success { background: #10b981; color: white; }
        .btn-success:hover { background: #059669; }
        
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
        .badge-ativo { background: #d1fae5; color: #065f46; }
        .badge-inativo { background: #fee2e2; color: #dc2626; }
        .badge-planejada { background: #fef3c7; color: #d97706; }
        .badge-ativa { background: #dbeafe; color: #1e40af; }
        .badge-em_andamento { background: #e0e7ff; color: #4338ca; }
        .badge-concluida { background: #d1fae5; color: #065f46; }
        .badge-cancelada { background: #fee2e2; color: #dc2626; }
        .badge-aberta { background: #dbeafe; color: #1e40af; }
        .badge-fechada { background: #fef3c7; color: #d97706; }
        .badge-in_company { background: #e0e7ff; color: #4338ca; }
        
        .acoes { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn-icon { padding: 6px 12px; font-size: 12px; }
        
        .search-box { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .search-box input { flex: 1; max-width: 400px; }
        
        .empty-state { text-align: center; padding: 40px; color: #6b7280; }
        .empty-state i { font-size: 48px; margin-bottom: 15px; opacity: 0.5; }
        
        .info-card {
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
        }
        .info-card i { color: #f59e0b; margin-right: 10px; }
        
        .status-select {
            padding: 4px 8px;
            border-radius: 8px;
            border: 1px solid #d1d5db;
            font-size: 12px;
        }
        
        .vagas-info {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
        }
        .vagas-disponivel { background: #d1fae5; color: #065f46; }
        .vagas-lotada { background: #fee2e2; color: #dc2626; }
        .vagas-poucas { background: #fef3c7; color: #d97706; }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-chalkboard"></i> Gerenciar Turmas</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['user_nome'], 0, 2)); ?></div>
            <span><?php echo htmlspecialchars($_SESSION['user_nome']); ?></span>
            <a href="<?php echo $_SESSION['user_tipo'] == 'admin' ? 'dashboard_admin.php' : 'dashboard_coordenador.php'; ?>" class="btn-voltar"><i class="fas fa-arrow-left"></i> Voltar</a>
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
        
        <!-- Informação -->
        <div class="info-card">
            <i class="fas fa-info-circle"></i>
            <strong>Status das Turmas:</strong> Planejada → Ativa → Em Andamento → Concluída | Cancelada
        </div>
        
        <!-- Formulário de Cadastro/Edição -->
        <div class="card">
            <h2><i class="fas <?php echo $turma_editar ? 'fa-edit' : 'fa-plus-circle'; ?>"></i> <?php echo $turma_editar ? 'Editar Turma' : 'Nova Turma'; ?></h2>
            <form method="POST" action="">
                <?php if ($turma_editar): ?>
                    <input type="hidden" name="id" value="<?php echo $turma_editar['id']; ?>">
                <?php endif; ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-book"></i> Curso *</label>
                        <select name="curso_id" class="form-control" required>
                            <option value="">Selecione o curso</option>
                            <?php foreach ($cursos as $curso): ?>
                                <option value="<?php echo $curso['id']; ?>" <?php echo ($turma_editar && $turma_editar['curso_id'] == $curso['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($curso['codigo'] . ' - ' . $curso['nome']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Nome da Turma *</label>
                        <input type="text" name="nome" class="form-control" required value="<?php echo $turma_editar ? htmlspecialchars($turma_editar['nome']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-barcode"></i> Código da Turma *</label>
                        <input type="text" name="codigo_turma" class="form-control" required value="<?php echo $turma_editar ? htmlspecialchars($turma_editar['codigo_turma']) : ''; ?>" placeholder="Ex: NR10-2025-001">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-calendar-alt"></i> Data Início *</label>
                        <input type="date" name="data_inicio" class="form-control" required value="<?php echo $turma_editar ? $turma_editar['data_inicio'] : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-calendar-check"></i> Data Término *</label>
                        <input type="date" name="data_fim" class="form-control" required value="<?php echo $turma_editar ? $turma_editar['data_fim'] : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-clock"></i> Horário</label>
                        <input type="text" name="horario" class="form-control" value="<?php echo $turma_editar ? htmlspecialchars($turma_editar['horario']) : ''; ?>" placeholder="Ex: 19h às 22h">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-building"></i> Empresa</label>
                        <select name="empresa_id" class="form-control">
                            <option value="">Nenhuma (Turma Aberta)</option>
                            <?php foreach ($empresas as $empresa): ?>
                                <option value="<?php echo $empresa['id']; ?>" <?php echo ($turma_editar && $turma_editar['empresa_id'] == $empresa['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($empresa['nome_empresa']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-chalkboard-teacher"></i> Professor</label>
                        <select name="professor_id" class="form-control">
                            <option value="">Selecione o professor</option>
                            <?php foreach ($professores as $professor): ?>
                                <option value="<?php echo $professor['id']; ?>" <?php echo ($turma_editar && $turma_editar['professor_id'] == $professor['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($professor['nome']); ?>
                                    <?php if ($professor['especialidade']): ?>
                                        (<?php echo htmlspecialchars($professor['especialidade']); ?>)
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-users"></i> Vagas Totais</label>
                        <input type="number" name="vagas_totais" class="form-control" value="<?php echo $turma_editar ? $turma_editar['vagas_totais'] : 20; ?>">
                    </div>
                </div>
                
                <div class="form-row-2">
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> Local</label>
                        <input type="text" name="local" class="form-control" value="<?php echo $turma_editar ? htmlspecialchars($turma_editar['local']) : ''; ?>" placeholder="Ex: Auditório Principal">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Tipo de Turma</label>
                        <select name="tipo_turma" class="form-control">
                            <option value="aberta" <?php echo ($turma_editar && $turma_editar['tipo_turma'] == 'aberta') ? 'selected' : ''; ?>>🔓 Aberta</option>
                            <option value="fechada" <?php echo ($turma_editar && $turma_editar['tipo_turma'] == 'fechada') ? 'selected' : ''; ?>>🔒 Fechada</option>
                            <option value="in_company" <?php echo ($turma_editar && $turma_editar['tipo_turma'] == 'in_company') ? 'selected' : ''; ?>>🏭 In-Company</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row-2">
                    <div class="form-group">
                        <label><i class="fas fa-chart-line"></i> Status</label>
                        <select name="status" class="form-control">
                            <option value="planejada" <?php echo ($turma_editar && $turma_editar['status'] == 'planejada') ? 'selected' : ''; ?>>📋 Planejada</option>
                            <option value="ativa" <?php echo ($turma_editar && $turma_editar['status'] == 'ativa') ? 'selected' : ''; ?>>✅ Ativa</option>
                            <option value="em_andamento" <?php echo ($turma_editar && $turma_editar['status'] == 'em_andamento') ? 'selected' : ''; ?>>🔄 Em Andamento</option>
                            <option value="concluida" <?php echo ($turma_editar && $turma_editar['status'] == 'concluida') ? 'selected' : ''; ?>>🏆 Concluída</option>
                            <option value="cancelada" <?php echo ($turma_editar && $turma_editar['status'] == 'cancelada') ? 'selected' : ''; ?>>❌ Cancelada</option>
                        </select>
                    </div>
                    <?php if ($turma_editar): ?>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="ativo" value="1" <?php echo $turma_editar['ativo'] ? 'checked' : ''; ?>>
                            <i class="fas fa-check-circle"></i> Turma Ativa
                        </label>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-comment"></i> Observações</label>
                    <textarea name="observacoes" class="form-control" rows="2" placeholder="Observações sobre a turma..."><?php echo $turma_editar ? htmlspecialchars($turma_editar['observacoes']) : ''; ?></textarea>
                </div>
                
                <div style="margin-top: 20px;">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?php echo $turma_editar ? 'Atualizar' : 'Cadastrar'; ?></button>
                    <?php if ($turma_editar): ?>
                        <a href="gerenciar_turmas.php" class="btn btn-secondary"><i class="fas fa-times"></i> Cancelar</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Lista de Turmas -->
        <div class="card">
            <h2><i class="fas fa-list"></i> Lista de Turmas</h2>
            
            <div class="search-box">
                <form method="GET" action="" style="display: flex; gap: 10px; width: 100%;">
                    <input type="text" name="busca" class="form-control" placeholder="🔍 Buscar por nome, código ou curso..." value="<?php echo htmlspecialchars($busca); ?>">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Buscar</button>
                    <?php if ($busca): ?>
                        <a href="gerenciar_turmas.php" class="btn btn-secondary"><i class="fas fa-eraser"></i> Limpar</a>
                    <?php endif; ?>
                </form>
            </div>
            
            <div class="table-responsive">
                <?php if (!empty($turmas)): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Código</th>
                                <th>Turma</th>
                                <th>Curso</th>
                                <th>Professor</th>
                                <th>Data Início</th>
                                <th>Data Fim</th>
                                <th>Vagas</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($turmas as $turma): 
                                $vagas_restantes = $turma['vagas_totais'] - ($turma['alunos_matriculados'] ?? 0);
                                $vagas_class = $vagas_restantes == 0 ? 'vagas-lotada' : ($vagas_restantes <= 5 ? 'vagas-poucas' : 'vagas-disponivel');
                            ?>
                                <tr>
                                    <td><?php echo $turma['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($turma['codigo_turma']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($turma['nome']); ?></td>
                                    <td><?php echo htmlspecialchars($turma['curso_codigo'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($turma['professor_nome'] ?? 'Não atribuído'); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($turma['data_inicio'])); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($turma['data_fim'])); ?></td>
                                    <td>
                                        <span class="vagas-info <?php echo $vagas_class; ?>">
                                            <?php echo ($turma['alunos_matriculados'] ?? 0); ?>/<?php echo $turma['vagas_totais']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo $turma['status']; ?>">
                                            <?php 
                                                $status_icones = [
                                                    'planejada' => '📋 Planejada',
                                                    'ativa' => '✅ Ativa',
                                                    'em_andamento' => '🔄 Em Andamento',
                                                    'concluida' => '🏆 Concluída',
                                                    'cancelada' => '❌ Cancelada'
                                                ];
                                                echo $status_icones[$turma['status']] ?? $turma['status'];
                                            ?>
                                        </span>
                                    </td>
                                    <td class="acoes">
                                        <a href="?acao=editar&id=<?php echo $turma['id']; ?>" class="btn btn-warning btn-icon" title="Editar">
                                            <i class="fas fa-edit"></i> Editar
                                        </a>
                                        <div class="btn-group" style="display: inline-block;">
                                            <select onchange="if(this.value) window.location.href='?acao=status&id=<?php echo $turma['id']; ?>&status='+this.value" class="status-select">
                                                <option value="">Mudar Status</option>
                                                <option value="planejada" <?php echo $turma['status'] == 'planejada' ? 'disabled' : ''; ?>>📋 Planejada</option>
                                                <option value="ativa" <?php echo $turma['status'] == 'ativa' ? 'disabled' : ''; ?>>✅ Ativa</option>
                                                <option value="em_andamento" <?php echo $turma['status'] == 'em_andamento' ? 'disabled' : ''; ?>>🔄 Em Andamento</option>
                                                <option value="concluida" <?php echo $turma['status'] == 'concluida' ? 'disabled' : ''; ?>>🏆 Concluída</option>
                                                <option value="cancelada" <?php echo $turma['status'] == 'cancelada' ? 'disabled' : ''; ?>>❌ Cancelada</option>
                                            </select>
                                        </div>
                                        <a href="matriculas_turma.php?id=<?php echo $turma['id']; ?>" class="btn btn-info btn-icon" title="Matrículas">
                                            <i class="fas fa-users"></i> Alunos
                                        </a>
                                        <a href="?acao=toggle&id=<?php echo $turma['id']; ?>" class="btn btn-secondary btn-icon" title="<?php echo $turma['ativo'] ? 'Desativar' : 'Ativar'; ?>" onclick="return confirm('Tem certeza que deseja <?php echo $turma['ativo'] ? 'desativar' : 'ativar'; ?> esta turma?')">
                                            <i class="fas <?php echo $turma['ativo'] ? 'fa-ban' : 'fa-check-circle'; ?>"></i>
                                        </a>
                                        <a href="?acao=excluir&id=<?php echo $turma['id']; ?>" class="btn btn-danger btn-icon" title="Excluir" onclick="return confirm('Tem certeza que deseja excluir esta turma? Esta ação não pode ser desfeita!')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-chalkboard"></i>
                        <p>Nenhuma turma cadastrada ainda.</p>
                        <a href="#formulario" class="btn btn-primary" style="margin-top: 15px;" onclick="document.querySelector('.card:first-of-type').scrollIntoView({behavior: 'smooth'});"><i class="fas fa-plus-circle"></i> Cadastrar primeira turma</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // Validação de datas
        document.addEventListener('DOMContentLoaded', function() {
            const dataInicio = document.querySelector('input[name="data_inicio"]');
            const dataFim = document.querySelector('input[name="data_fim"]');
            
            if (dataInicio && dataFim) {
                dataFim.addEventListener('change', function() {
                    if (dataInicio.value && this.value && this.value < dataInicio.value) {
                        alert('A data de término não pode ser menor que a data de início!');
                        this.value = '';
                    }
                });
            }
        });
    </script>
</body>
</html>