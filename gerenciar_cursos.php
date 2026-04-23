<?php
// arquivo: gerenciar_cursos.php
// Gerenciar cursos da Escola de Elétrica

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

// Excluir curso
if ($acao == 'excluir' && $id > 0) {
    // Verificar se existem turmas vinculadas
    $check = $conn->prepare("SELECT COUNT(*) as total FROM turmas_escola WHERE curso_id = ?");
    $check->bind_param("i", $id);
    $check->execute();
    $result = $check->get_result();
    $turmas = $result->fetch_assoc();
    
    if ($turmas['total'] > 0) {
        $erro = "Não é possível excluir este curso pois existem " . $turmas['total'] . " turma(s) vinculada(s).";
    } else {
        $stmt = $conn->prepare("DELETE FROM cursos WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $mensagem = "Curso excluído com sucesso!";
        } else {
            $erro = "Erro ao excluir curso: " . $conn->error;
        }
        $stmt->close();
    }
    $check->close();
}

// Ativar/Desativar curso
if ($acao == 'toggle' && $id > 0) {
    $stmt = $conn->prepare("UPDATE cursos SET ativo = NOT ativo WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $mensagem = "Status do curso alterado com sucesso!";
    } else {
        $erro = "Erro ao alterar status: " . $conn->error;
    }
    $stmt->close();
}

// Processar formulário de cadastro/edição
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_editar = $_POST['id'] ?? 0;
    $nome = $_POST['nome'] ?? '';
    $codigo = $_POST['codigo'] ?? '';
    $tipo_curso = $_POST['tipo_curso'] ?? '';
    $carga_horaria = $_POST['carga_horaria'] ?? 0;
    $modalidade = $_POST['modalidade'] ?? 'presencial';
    $valor_curso = str_replace(['R$', '.', ','], ['', '', '.'], $_POST['valor_curso'] ?? '0');
    $valor_curso = floatval($valor_curso);
    $certificacao_validade = $_POST['certificacao_validade'] ?? '';
    $descricao = $_POST['descricao'] ?? '';
    $ementa = $_POST['ementa'] ?? '';
    $pre_requisitos = $_POST['pre_requisitos'] ?? '';
    $publico_alvo = $_POST['publico_alvo'] ?? '';
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    
    // Validar campos obrigatórios
    if (empty($nome) || empty($codigo) || empty($carga_horaria)) {
        $erro = "Preencha todos os campos obrigatórios!";
    } else {
        if ($id_editar > 0) {
            // Editar curso existente
            $sql = "UPDATE cursos SET 
                        nome = ?, codigo = ?, tipo_curso = ?, carga_horaria = ?, modalidade = ?, 
                        valor_curso = ?, certificacao_validade = ?, descricao = ?, ementa = ?, 
                        pre_requisitos = ?, publico_alvo = ?, ativo = ? 
                    WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssisssssssi", 
                $nome, $codigo, $tipo_curso, $carga_horaria, $modalidade,
                $valor_curso, $certificacao_validade, $descricao, $ementa,
                $pre_requisitos, $publico_alvo, $ativo, $id_editar
            );
            
            if ($stmt->execute()) {
                $mensagem = "Curso atualizado com sucesso!";
            } else {
                $erro = "Erro ao atualizar: " . $conn->error;
            }
            $stmt->close();
        } else {
            // Verificar se código já existe
            $check = $conn->prepare("SELECT id FROM cursos WHERE codigo = ?");
            $check->bind_param("s", $codigo);
            $check->execute();
            $result = $check->get_result();
            
            if ($result->num_rows > 0) {
                $erro = "Este código de curso já está cadastrado!";
            } else {
                // Inserir novo curso
                $sql = "INSERT INTO cursos (nome, codigo, tipo_curso, carga_horaria, modalidade, valor_curso, 
                        certificacao_validade, descricao, ementa, pre_requisitos, publico_alvo, ativo, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssisssssss", 
                    $nome, $codigo, $tipo_curso, $carga_horaria, $modalidade,
                    $valor_curso, $certificacao_validade, $descricao, $ementa,
                    $pre_requisitos, $publico_alvo
                );
                
                if ($stmt->execute()) {
                    $mensagem = "Curso cadastrado com sucesso!";
                } else {
                    $erro = "Erro ao cadastrar: " . $conn->error;
                }
                $stmt->close();
            }
            $check->close();
        }
    }
}

// Buscar curso para edição
$curso_editar = null;
if ($acao == 'editar' && $id > 0) {
    $stmt = $conn->prepare("SELECT * FROM cursos WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $curso_editar = $result->fetch_assoc();
    $stmt->close();
}

// Buscar todos os cursos
$cursos = [];
$busca = $_GET['busca'] ?? '';

if ($busca) {
    $stmt = $conn->prepare("SELECT c.*, 
                            (SELECT COUNT(*) FROM turmas_escola t WHERE t.curso_id = c.id) as total_turmas,
                            (SELECT COUNT(*) FROM matriculas m 
                             JOIN turmas_escola t ON m.turma_id = t.id 
                             WHERE t.curso_id = c.id AND m.status = 'ativa') as total_alunos
                            FROM cursos c 
                            WHERE c.nome LIKE ? OR c.codigo LIKE ? OR c.tipo_curso LIKE ?
                            ORDER BY c.nome ASC");
    $busca_param = "%$busca%";
    $stmt->bind_param("sss", $busca_param, $busca_param, $busca_param);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("SELECT c.*, 
                            (SELECT COUNT(*) FROM turmas_escola t WHERE t.curso_id = c.id) as total_turmas,
                            (SELECT COUNT(*) FROM matriculas m 
                             JOIN turmas_escola t ON m.turma_id = t.id 
                             WHERE t.curso_id = c.id AND m.status = 'ativa') as total_alunos
                            FROM cursos c 
                            ORDER BY c.nome ASC");
}

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $cursos[] = $row;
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
    <title>Gerenciar Cursos - HOSTIPESP Escola de Elétrica</title>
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
        .badge-presencial { background: #dbeafe; color: #1e40af; }
        .badge-online { background: #e0e7ff; color: #4338ca; }
        .badge-in_company { background: #fef3c7; color: #d97706; }
        
        .tipo-badge {
            background: #e0e7ff;
            color: #4338ca;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            display: inline-block;
        }
        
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
        
        .stats {
            display: flex;
            gap: 15px;
            margin-top: 10px;
        }
        .stat-item {
            background: #f8fafc;
            padding: 5px 10px;
            border-radius: 8px;
            font-size: 12px;
        }
        .valor-curso {
            font-weight: bold;
            color: #059669;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-book"></i> Gerenciar Cursos</h1>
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
            <strong>Tipos de Curso:</strong> NR-10, NR-35, Instalações Elétricas, Manutenção Industrial, Automação, CLP, Energia Fotovoltaica, Segurança do Trabalho
        </div>
        
        <!-- Formulário de Cadastro/Edição -->
        <div class="card">
            <h2><i class="fas <?php echo $curso_editar ? 'fa-edit' : 'fa-plus-circle'; ?>"></i> <?php echo $curso_editar ? 'Editar Curso' : 'Novo Curso'; ?></h2>
            <form method="POST" action="">
                <?php if ($curso_editar): ?>
                    <input type="hidden" name="id" value="<?php echo $curso_editar['id']; ?>">
                <?php endif; ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Nome do Curso *</label>
                        <input type="text" name="nome" class="form-control" required value="<?php echo $curso_editar ? htmlspecialchars($curso_editar['nome']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-barcode"></i> Código *</label>
                        <input type="text" name="codigo" class="form-control" required value="<?php echo $curso_editar ? htmlspecialchars($curso_editar['codigo']) : ''; ?>" placeholder="Ex: NR10, ELC001">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-clock"></i> Carga Horária (horas) *</label>
                        <input type="number" name="carga_horaria" class="form-control" required value="<?php echo $curso_editar ? $curso_editar['carga_horaria'] : ''; ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-certificate"></i> Tipo de Curso</label>
                        <select name="tipo_curso" class="form-control">
                            <option value="">Selecione o tipo</option>
                            <option value="NR-10" <?php echo ($curso_editar && $curso_editar['tipo_curso'] == 'NR-10') ? 'selected' : ''; ?>>⚡ NR-10 - Segurança em Eletricidade</option>
                            <option value="NR-35" <?php echo ($curso_editar && $curso_editar['tipo_curso'] == 'NR-35') ? 'selected' : ''; ?>>🧗 NR-35 - Trabalho em Altura</option>
                            <option value="Instalações Elétricas" <?php echo ($curso_editar && $curso_editar['tipo_curso'] == 'Instalações Elétricas') ? 'selected' : ''; ?>>🔌 Instalações Elétricas</option>
                            <option value="Manutenção Industrial" <?php echo ($curso_editar && $curso_editar['tipo_curso'] == 'Manutenção Industrial') ? 'selected' : ''; ?>>⚙️ Manutenção Industrial</option>
                            <option value="Automação e CLP" <?php echo ($curso_editar && $curso_editar['tipo_curso'] == 'Automação e CLP') ? 'selected' : ''; ?>>🤖 Automação e CLP</option>
                            <option value="Energia Fotovoltaica" <?php echo ($curso_editar && $curso_editar['tipo_curso'] == 'Energia Fotovoltaica') ? 'selected' : ''; ?>>☀️ Energia Fotovoltaica</option>
                            <option value="Segurança do Trabalho" <?php echo ($curso_editar && $curso_editar['tipo_curso'] == 'Segurança do Trabalho') ? 'selected' : ''; ?>>🛡️ Segurança do Trabalho</option>
                            <option value="Eletrônica" <?php echo ($curso_editar && $curso_editar['tipo_curso'] == 'Eletrônica') ? 'selected' : ''; ?>>📟 Eletrônica</option>
                            <option value="Eficiência Energética" <?php echo ($curso_editar && $curso_editar['tipo_curso'] == 'Eficiência Energética') ? 'selected' : ''; ?>>💡 Eficiência Energética</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-laptop"></i> Modalidade</label>
                        <select name="modalidade" class="form-control">
                            <option value="presencial" <?php echo ($curso_editar && $curso_editar['modalidade'] == 'presencial') ? 'selected' : ''; ?>>🏢 Presencial</option>
                            <option value="online" <?php echo ($curso_editar && $curso_editar['modalidade'] == 'online') ? 'selected' : ''; ?>>💻 Online</option>
                            <option value="in_company" <?php echo ($curso_editar && $curso_editar['modalidade'] == 'in_company') ? 'selected' : ''; ?>>🏭 In-Company</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-dollar-sign"></i> Valor do Curso</label>
                        <input type="text" name="valor_curso" class="form-control" value="<?php echo $curso_editar ? 'R$ ' . number_format($curso_editar['valor_curso'], 2, ',', '.') : ''; ?>" placeholder="R$ 0,00">
                    </div>
                </div>
                
                <div class="form-row-2">
                    <div class="form-group">
                        <label><i class="fas fa-calendar-alt"></i> Validade do Certificado (meses)</label>
                        <input type="number" name="certificacao_validade" class="form-control" value="<?php echo $curso_editar ? $curso_editar['certificacao_validade'] : ''; ?>" placeholder="Ex: 12">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-users"></i> Público Alvo</label>
                        <input type="text" name="publico_alvo" class="form-control" value="<?php echo $curso_editar ? htmlspecialchars($curso_editar['publico_alvo']) : ''; ?>" placeholder="Ex: Eletricistas, Engenheiros, Técnicos">
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Descrição do Curso</label>
                    <textarea name="descricao" class="form-control" rows="3" placeholder="Descreva o conteúdo do curso..."><?php echo $curso_editar ? htmlspecialchars($curso_editar['descricao']) : ''; ?></textarea>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-list-ul"></i> Ementa do Curso</label>
                    <textarea name="ementa" class="form-control" rows="5" placeholder="Liste os módulos e conteúdos do curso..."><?php echo $curso_editar ? htmlspecialchars($curso_editar['ementa']) : ''; ?></textarea>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-check-circle"></i> Pré-requisitos</label>
                    <textarea name="pre_requisitos" class="form-control" rows="2" placeholder="Liste os pré-requisitos para o curso..."><?php echo $curso_editar ? htmlspecialchars($curso_editar['pre_requisitos']) : ''; ?></textarea>
                </div>
                
                <?php if ($curso_editar): ?>
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="ativo" value="1" <?php echo $curso_editar['ativo'] ? 'checked' : ''; ?>>
                        <i class="fas fa-check-circle"></i> Curso Ativo
                    </label>
                </div>
                <?php endif; ?>
                
                <div style="margin-top: 20px;">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?php echo $curso_editar ? 'Atualizar' : 'Cadastrar'; ?></button>
                    <?php if ($curso_editar): ?>
                        <a href="gerenciar_cursos.php" class="btn btn-secondary"><i class="fas fa-times"></i> Cancelar</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Lista de Cursos -->
        <div class="card">
            <h2><i class="fas fa-list"></i> Lista de Cursos</h2>
            
            <div class="search-box">
                <form method="GET" action="" style="display: flex; gap: 10px; width: 100%;">
                    <input type="text" name="busca" class="form-control" placeholder="🔍 Buscar por nome, código ou tipo..." value="<?php echo htmlspecialchars($busca); ?>">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Buscar</button>
                    <?php if ($busca): ?>
                        <a href="gerenciar_cursos.php" class="btn btn-secondary"><i class="fas fa-eraser"></i> Limpar</a>
                    <?php endif; ?>
                </form>
            </div>
            
            <div class="table-responsive">
                <?php if (!empty($cursos)): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Código</th>
                                <th>Curso</th>
                                <th>Tipo</th>
                                <th>Carga Horária</th>
                                <th>Modalidade</th>
                                <th>Valor</th>
                                <th>Turmas</th>
                                <th>Alunos</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cursos as $curso): ?>
                                <tr>
                                    <td><?php echo $curso['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($curso['codigo']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($curso['nome']); ?></td>
                                    <td>
                                        <?php if ($curso['tipo_curso']): ?>
                                            <span class="tipo-badge">
                                                <?php 
                                                    $icones_tipo = [
                                                        'NR-10' => '⚡',
                                                        'NR-35' => '🧗',
                                                        'Instalações Elétricas' => '🔌',
                                                        'Manutenção Industrial' => '⚙️',
                                                        'Automação e CLP' => '🤖',
                                                        'Energia Fotovoltaica' => '☀️',
                                                        'Segurança do Trabalho' => '🛡️',
                                                        'Eletrônica' => '📟',
                                                        'Eficiência Energética' => '💡'
                                                    ];
                                                    $icone = $icones_tipo[$curso['tipo_curso']] ?? '📚';
                                                    echo $icone . ' ' . htmlspecialchars($curso['tipo_curso']);
                                                ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="color: #9ca3af;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $curso['carga_horaria']; ?>h</td>
                                    <td>
                                        <span class="badge badge-<?php echo $curso['modalidade']; ?>">
                                            <?php 
                                                $modalidades = [
                                                    'presencial' => '🏢 Presencial',
                                                    'online' => '💻 Online',
                                                    'in_company' => '🏭 In-Company'
                                                ];
                                                echo $modalidades[$curso['modalidade']] ?? $curso['modalidade'];
                                            ?>
                                        </span>
                                    </td>
                                    <td><span class="valor-curso">R$ <?php echo number_format($curso['valor_curso'], 2, ',', '.'); ?></span></td>
                                    <td><?php echo $curso['total_turmas']; ?></td>
                                    <td><?php echo $curso['total_alunos']; ?></td>
                                    <td>
                                        <span class="badge <?php echo $curso['ativo'] ? 'badge-ativo' : 'badge-inativo'; ?>">
                                            <?php echo $curso['ativo'] ? '✅ Ativo' : '❌ Inativo'; ?>
                                        </span>
                                    </td>
                                    <td class="acoes">
                                        <a href="?acao=editar&id=<?php echo $curso['id']; ?>" class="btn btn-warning btn-icon" title="Editar">
                                            <i class="fas fa-edit"></i> Editar
                                        </a>
                                        <a href="?acao=toggle&id=<?php echo $curso['id']; ?>" class="btn btn-secondary btn-icon" title="<?php echo $curso['ativo'] ? 'Desativar' : 'Ativar'; ?>" onclick="return confirm('Tem certeza que deseja <?php echo $curso['ativo'] ? 'desativar' : 'ativar'; ?> este curso?')">
                                            <i class="fas <?php echo $curso['ativo'] ? 'fa-ban' : 'fa-check-circle'; ?>"></i> <?php echo $curso['ativo'] ? 'Desativar' : 'Ativar'; ?>
                                        </a>
                                        <a href="?acao=excluir&id=<?php echo $curso['id']; ?>" class="btn btn-danger btn-icon" title="Excluir" onclick="return confirm('Tem certeza que deseja excluir este curso? Esta ação não pode ser desfeita!')">
                                            <i class="fas fa-trash"></i> Excluir
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-book"></i>
                        <p>Nenhum curso cadastrado ainda.</p>
                        <a href="#formulario" class="btn btn-primary" style="margin-top: 15px;" onclick="document.querySelector('.card:first-of-type').scrollIntoView({behavior: 'smooth'});"><i class="fas fa-plus-circle"></i> Cadastrar primeiro curso</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // Máscara para valor monetário
        function mascaraMoeda(input) {
            let valor = input.value.replace(/\D/g, '');
            valor = (parseFloat(valor) / 100).toFixed(2);
            input.value = 'R$ ' + valor.replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }
        
        // Aplicar máscara ao campo de valor
        document.addEventListener('DOMContentLoaded', function() {
            const valorInput = document.querySelector('input[name="valor_curso"]');
            if (valorInput && !valorInput.value) {
                valorInput.value = 'R$ 0,00';
            }
            if (valorInput) {
                valorInput.addEventListener('blur', function() {
                    if (this.value === '' || this.value === 'R$ 0,00') {
                        this.value = 'R$ 0,00';
                    } else {
                        mascaraMoeda(this);
                    }
                });
                valorInput.addEventListener('focus', function() {
                    if (this.value === 'R$ 0,00') {
                        this.value = '';
                    }
                });
            }
        });
    </script>
</body>
</html>