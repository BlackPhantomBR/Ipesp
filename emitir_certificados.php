<?php
// arquivo: emitir_certificados.php
// Sistema de emissão de certificados da Escola de Elétrica

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Verificar se está logado e tem permissão (admin ou secretaria)
if (!isset($_SESSION['user_id']) || ($_SESSION['user_tipo'] !== 'admin' && $_SESSION['user_tipo'] !== 'secretaria')) {
    header("Location: index.php?msg=acesso_negado");
    exit();
}

date_default_timezone_set('America/Sao_Paulo');
require_once 'db_config.php';

$conn = conectarDB();
$mensagem = '';
$erro = '';
$aba = $_GET['aba'] ?? 'emitir';

// Função para gerar número de certificado único
function gerarNumeroCertificado() {
    $ano = date('Y');
    $mes = date('m');
    $random = strtoupper(substr(uniqid(), -4));
    $sequencial = rand(1000, 9999);
    return "CERT{$ano}{$mes}-{$sequencial}{$random}";
}

// Função para gerar código de validação único
function gerarCodigoValidacao() {
    $caracteres = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $codigo = '';
    for ($i = 0; $i < 12; $i++) {
        $codigo .= $caracteres[rand(0, strlen($caracteres) - 1)];
    }
    return $codigo;
}

// =============================================
// PROCESSAR AÇÕES
// =============================================

// Emitir certificado
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['acao']) && $_POST['acao'] == 'emitir') {
    $aluno_id = $_POST['aluno_id'] ?? 0;
    $curso_id = $_POST['curso_id'] ?? 0;
    $turma_id = $_POST['turma_id'] ?? 0;
    $nota_final = !empty($_POST['nota_final']) ? floatval($_POST['nota_final']) : null;
    $observacoes = $_POST['observacoes'] ?? '';
    
    if ($aluno_id == 0 || $curso_id == 0 || $turma_id == 0) {
        $erro = "Selecione o aluno, curso e turma!";
    } else {
        // Verificar se já existe certificado para este aluno/turma
        $check = $conn->prepare("SELECT id FROM certificados WHERE aluno_id = ? AND turma_id = ?");
        $check->bind_param("ii", $aluno_id, $turma_id);
        $check->execute();
        $result = $check->get_result();
        
        if ($result->num_rows > 0) {
            $erro = "Este aluno já possui certificado para esta turma!";
        } else {
            // Buscar carga horária do curso
            $busca_curso = $conn->prepare("SELECT carga_horaria, certificacao_validade FROM cursos WHERE id = ?");
            $busca_curso->bind_param("i", $curso_id);
            $busca_curso->execute();
            $curso = $busca_curso->get_result()->fetch_assoc();
            
            $carga_horaria = $curso['carga_horaria'] ?? 0;
            $validade_meses = $curso['certificacao_validade'] ?? 0;
            $data_emissao = date('Y-m-d');
            $data_validade = $validade_meses > 0 ? date('Y-m-d', strtotime("+$validade_meses months")) : null;
            $numero_certificado = gerarNumeroCertificado();
            $codigo_validacao = gerarCodigoValidacao();
            
            $stmt = $conn->prepare("INSERT INTO certificados (aluno_id, curso_id, turma_id, numero_certificado, codigo_validacao, 
                                    data_emissao, data_validade, carga_horaria, nota_final, observacoes, status) 
                                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'ativo')");
            $stmt->bind_param("iiissssids", $aluno_id, $curso_id, $turma_id, $numero_certificado, $codigo_validacao,
                             $data_emissao, $data_validade, $carga_horaria, $nota_final, $observacoes);
            
            if ($stmt->execute()) {
                $mensagem = "Certificado emitido com sucesso!<br>
                            Número: <strong>$numero_certificado</strong><br>
                            Código de validação: <strong>$codigo_validacao</strong>";
            } else {
                $erro = "Erro ao emitir certificado: " . $conn->error;
            }
            $stmt->close();
        }
        $check->close();
    }
}

// Cancelar certificado
if (isset($_GET['cancelar']) && $_GET['cancelar'] > 0) {
    $id = $_GET['cancelar'];
    $stmt = $conn->prepare("UPDATE certificados SET status = 'cancelado' WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $mensagem = "Certificado cancelado com sucesso!";
    } else {
        $erro = "Erro ao cancelar certificado: " . $conn->error;
    }
    $stmt->close();
}

// Reativar certificado
if (isset($_GET['reativar']) && $_GET['reativar'] > 0) {
    $id = $_GET['reativar'];
    $stmt = $conn->prepare("UPDATE certificados SET status = 'ativo' WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $mensagem = "Certificado reativado com sucesso!";
    } else {
        $erro = "Erro ao reativar certificado: " . $conn->error;
    }
    $stmt->close();
}

// =============================================
// BUSCAR DADOS
// =============================================

// Buscar alunos para o select
$alunos = [];
$result = $conn->query("SELECT id, nome, matricula, cpf FROM alunos WHERE ativo = 1 ORDER BY nome");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $alunos[] = $row;
    }
}

// Buscar cursos para o select
$cursos = [];
$result = $conn->query("SELECT id, nome, codigo, carga_horaria FROM cursos WHERE ativo = 1 ORDER BY nome");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $cursos[] = $row;
    }
}

// Buscar turmas para o select (apenas concluídas ou em andamento)
$turmas = [];
$result = $conn->query("SELECT t.id, t.nome, t.codigo_turma, c.nome as curso_nome 
                        FROM turmas_escola t 
                        JOIN cursos c ON t.curso_id = c.id 
                        WHERE t.status IN ('concluida', 'em_andamento', 'ativa') AND t.ativo = 1
                        ORDER BY t.data_inicio DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $turmas[] = $row;
    }
}

// Buscar todos os certificados
$certificados = [];
$busca = $_GET['busca'] ?? '';
$filtro_status = $_GET['status'] ?? 'todos';

$sql_certificados = "SELECT c.*, a.nome as aluno_nome, a.matricula as aluno_matricula, a.cpf as aluno_cpf,
                     cur.nome as curso_nome, cur.codigo as curso_codigo,
                     t.nome as turma_nome, t.codigo_turma
                     FROM certificados c
                     JOIN alunos a ON c.aluno_id = a.id
                     JOIN cursos cur ON c.curso_id = cur.id
                     JOIN turmas_escola t ON c.turma_id = t.id";

$where = [];
$params = [];
$types = "";

if ($busca) {
    $where[] = "(a.nome LIKE ? OR a.matricula LIKE ? OR a.cpf LIKE ? OR c.numero_certificado LIKE ? OR c.codigo_validacao LIKE ?)";
    $busca_param = "%$busca%";
    $params = array_fill(0, 5, $busca_param);
    $types = "sssss";
}

if ($filtro_status != 'todos') {
    $where[] = "c.status = ?";
    $params[] = $filtro_status;
    $types .= "s";
}

if (!empty($where)) {
    $sql_certificados .= " WHERE " . implode(" AND ", $where);
}

$sql_certificados .= " ORDER BY c.data_emissao DESC";

if (!empty($params)) {
    $stmt = $conn->prepare($sql_certificados);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($sql_certificados);
}

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $certificados[] = $row;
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
    <title>Certificados - IPESP Escola de Elétrica</title>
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
        .badge-ativo { background: #d1fae5; color: #065f46; }
        .badge-cancelado { background: #fee2e2; color: #dc2626; }
        .badge-pendente { background: #fef3c7; color: #d97706; }
        
        .acoes { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn-icon { padding: 6px 12px; font-size: 12px; }
        
        .search-box { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; align-items: center; }
        .search-box input { flex: 1; max-width: 300px; }
        .search-box select { width: auto; min-width: 150px; }
        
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
        
        .certificado-numero { font-family: monospace; font-size: 14px; font-weight: bold; color: #dc2626; }
        .certificado-codigo { font-family: monospace; font-size: 11px; color: #6b7280; }
        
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
        
        .mensagem-sucesso {
            background: #d1fae5;
            border: 1px solid #a7f3d0;
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-certificate"></i> Certificados</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['user_nome'], 0, 2)); ?></div>
            <span><?php echo htmlspecialchars($_SESSION['user_nome']); ?></span>
            <a href="<?php echo $_SESSION['user_tipo'] == 'admin' ? 'dashboard_admin.php' : 'dashboard_secretaria.php'; ?>" class="btn-voltar"><i class="fas fa-arrow-left"></i> Voltar</a>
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
            <strong>Certificados:</strong> Emita certificados para alunos que concluíram os cursos. Cada certificado possui um número único e código de validação.
        </div>
        
        <!-- Tabs -->
        <div class="card">
            <div class="tabs">
                <button class="tab <?php echo $aba == 'emitir' ? 'active' : ''; ?>" onclick="mudarAba('emitir')"><i class="fas fa-plus-circle"></i> Emitir Certificado</button>
                <button class="tab <?php echo $aba == 'listar' ? 'active' : ''; ?>" onclick="mudarAba('listar')"><i class="fas fa-list"></i> Listar Certificados</button>
                <button class="tab <?php echo $aba == 'validar' ? 'active' : ''; ?>" onclick="mudarAba('validar')"><i class="fas fa-search"></i> Validar Certificado</button>
            </div>
            
            <!-- Aba: Emitir Certificado -->
            <div id="emitir" class="tab-content <?php echo $aba == 'emitir' ? 'active' : ''; ?>">
                <form method="POST" action="">
                    <input type="hidden" name="acao" value="emitir">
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
                            <label><i class="fas fa-book"></i> Curso *</label>
                            <select name="curso_id" class="form-control" required>
                                <option value="">Selecione o curso</option>
                                <?php foreach ($cursos as $curso): ?>
                                    <option value="<?php echo $curso['id']; ?>"><?php echo htmlspecialchars($curso['nome'] . ' (' . $curso['carga_horaria'] . 'h)'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-chalkboard"></i> Turma *</label>
                            <select name="turma_id" class="form-control" required>
                                <option value="">Selecione a turma</option>
                                <?php foreach ($turmas as $turma): ?>
                                    <option value="<?php echo $turma['id']; ?>"><?php echo htmlspecialchars($turma['codigo_turma'] . ' - ' . $turma['nome']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-star"></i> Nota Final (opcional)</label>
                            <input type="number" step="0.01" name="nota_final" class="form-control" placeholder="0 a 10" min="0" max="10">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-comment"></i> Observações</label>
                            <textarea name="observacoes" class="form-control" rows="2" placeholder="Informações adicionais..."></textarea>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary"><i class="fas fa-certificate"></i> Emitir Certificado</button>
                </form>
            </div>
            
            <!-- Aba: Listar Certificados -->
            <div id="listar" class="tab-content <?php echo $aba == 'listar' ? 'active' : ''; ?>">
                <div class="search-box">
                    <form method="GET" action="" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                        <input type="hidden" name="aba" value="listar">
                        <input type="text" name="busca" class="form-control" placeholder="🔍 Buscar por aluno, número ou código..." value="<?php echo htmlspecialchars($busca); ?>">
                        <select name="status">
                            <option value="todos" <?php echo $filtro_status == 'todos' ? 'selected' : ''; ?>>Todos os Status</option>
                            <option value="ativo" <?php echo $filtro_status == 'ativo' ? 'selected' : ''; ?>>Ativos</option>
                            <option value="cancelado" <?php echo $filtro_status == 'cancelado' ? 'selected' : ''; ?>>Cancelados</option>
                            <option value="pendente" <?php echo $filtro_status == 'pendente' ? 'selected' : ''; ?>>Pendentes</option>
                        </select>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Buscar</button>
                        <?php if ($busca || $filtro_status != 'todos'): ?>
                            <a href="?aba=listar" class="btn btn-secondary"><i class="fas fa-eraser"></i> Limpar</a>
                        <?php endif; ?>
                    </form>
                </div>
                
                <div class="table-responsive">
                    <?php if (!empty($certificados)): ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Nº Certificado</th>
                                    <th>Aluno</th>
                                    <th>Curso</th>
                                    <th>Turma</th>
                                    <th>Data Emissão</th>
                                    <th>Validade</th>
                                    <th>Status</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($certificados as $cert): ?>
                                    <tr>
                                        <td>
                                            <div class="certificado-numero"><?php echo $cert['numero_certificado']; ?></div>
                                            <div class="certificado-codigo">Código: <?php echo $cert['codigo_validacao']; ?></div>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($cert['aluno_nome']); ?></strong><br>
                                            <small><?php echo $cert['aluno_matricula']; ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($cert['curso_nome']); ?></td>
                                        <td><?php echo $cert['codigo_turma']; ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($cert['data_emissao'])); ?></td>
                                        <td><?php echo $cert['data_validade'] ? date('d/m/Y', strtotime($cert['data_validade'])) : 'Vitalício'; ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo $cert['status']; ?>">
                                                <?php echo $cert['status'] == 'ativo' ? '✅ Ativo' : ($cert['status'] == 'cancelado' ? '❌ Cancelado' : '⏳ Pendente'); ?>
                                            </span>
                                        </td>
                                        <td class="acoes">
                                            <a href="visualizar_certificado.php?id=<?php echo $cert['id']; ?>" target="_blank" class="btn btn-info btn-icon" title="Visualizar">
                                                <i class="fas fa-eye"></i> Ver
                                            </a>
                                            <a href="visualizar_certificado.php?id=<?php echo $cert['id']; ?>&print=1" target="_blank" class="btn btn-primary btn-icon" title="Imprimir">
                                                <i class="fas fa-print"></i> Imprimir
                                            </a>
                                            <?php if ($cert['status'] == 'ativo'): ?>
                                                <a href="?cancelar=<?php echo $cert['id']; ?>&aba=listar" class="btn btn-danger btn-icon" onclick="return confirm('Cancelar este certificado?')">
                                                    <i class="fas fa-times"></i> Cancelar
                                                </a>
                                            <?php elseif ($cert['status'] == 'cancelado'): ?>
                                                <a href="?reativar=<?php echo $cert['id']; ?>&aba=listar" class="btn btn-success btn-icon" onclick="return confirm('Reativar este certificado?')">
                                                    <i class="fas fa-check"></i> Reativar
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-certificate"></i>
                            <p>Nenhum certificado encontrado.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Aba: Validar Certificado -->
            <div id="validar" class="tab-content <?php echo $aba == 'validar' ? 'active' : ''; ?>">
                <div class="form-row-2">
                    <div class="card" style="margin: 0; padding: 20px;">
                        <h3><i class="fas fa-qrcode"></i> Validar por Código</h3>
                        <form method="GET" action="validar_certificado.php" target="_blank">
                            <div class="form-group">
                                <label>Digite o código de validação</label>
                                <input type="text" name="codigo" class="form-control" placeholder="Ex: ABC123DEF456" required>
                            </div>
                            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Validar Certificado</button>
                        </form>
                    </div>
                    
                    <div class="card" style="margin: 0; padding: 20px;">
                        <h3><i class="fas fa-file-alt"></i> Validar por Número</h3>
                        <form method="GET" action="validar_certificado.php" target="_blank">
                            <div class="form-group">
                                <label>Digite o número do certificado</label>
                                <input type="text" name="numero" class="form-control" placeholder="Ex: CERT2024-ABCD1234" required>
                            </div>
                            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Validar Certificado</button>
                        </form>
                    </div>
                </div>
                
                <div class="info-card" style="margin-top: 20px;">
                    <i class="fas fa-shield-alt"></i>
                    <strong>Segurança:</strong> Todos os certificados possuem um código único de validação. Você pode verificar a autenticidade do certificado digitando o código acima.
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function mudarAba(aba) {
            const url = new URL(window.location.href);
            url.searchParams.set('aba', aba);
            window.history.pushState({}, '', url);
            
            document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.tab').forEach(el => el.classList.remove('active'));
            
            document.getElementById(aba).classList.add('active');
            
            const buttons = document.querySelectorAll('.tab');
            for (let btn of buttons) {
                if (btn.textContent.includes(aba === 'emitir' ? 'Emitir' : (aba === 'listar' ? 'Listar' : 'Validar'))) {
                    btn.classList.add('active');
                    break;
                }
            }
        }
    </script>
</body>
</html>