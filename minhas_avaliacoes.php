<?php
// arquivo: minhas_avaliacoes.php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_tipo'] !== 'professor') {
    header("Location: index.php?msg=acesso_negado");
    exit();
}

date_default_timezone_set('America/Sao_Paulo');
require_once 'db_config.php';

$conn = conectarDB();
$professor_id = $_SESSION['user_id'];
$mensagem = '';
$erro = '';

// Processar ações
if (isset($_GET['excluir'])) {
    $id = $_GET['excluir'];
    
    // Verificar se a avaliação pertence ao professor
    $check = $conn->prepare("SELECT id FROM avaliacoes_provas WHERE id = ? AND professor_id = ?");
    $check->bind_param("ii", $id, $professor_id);
    $check->execute();
    $result = $check->get_result();
    
    if ($result->num_rows > 0) {
        $stmt = $conn->prepare("DELETE FROM avaliacoes_provas WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $mensagem = "Avaliação excluída com sucesso!";
        } else {
            $erro = "Erro ao excluir avaliação!";
        }
        $stmt->close();
    } else {
        $erro = "Avaliação não encontrada!";
    }
    $check->close();
}

// Publicar avaliação
if (isset($_GET['publicar'])) {
    $id = $_GET['publicar'];
    $stmt = $conn->prepare("UPDATE avaliacoes_provas SET status = 'publicada' WHERE id = ? AND professor_id = ?");
    $stmt->bind_param("ii", $id, $professor_id);
    if ($stmt->execute()) {
        $mensagem = "Avaliação publicada com sucesso! Os alunos já podem visualizá-la.";
    } else {
        $erro = "Erro ao publicar avaliação!";
    }
    $stmt->close();
}

// Encerrar avaliação
if (isset($_GET['encerrar'])) {
    $id = $_GET['encerrar'];
    $stmt = $conn->prepare("UPDATE avaliacoes_provas SET status = 'encerrada' WHERE id = ? AND professor_id = ?");
    $stmt->bind_param("ii", $id, $professor_id);
    if ($stmt->execute()) {
        $mensagem = "Avaliação encerrada com sucesso!";
    } else {
        $erro = "Erro ao encerrar avaliação!";
    }
    $stmt->close();
}

// Duplicar avaliação
if (isset($_GET['duplicar'])) {
    $id = $_GET['duplicar'];
    
    // Buscar dados da avaliação original
    $stmt = $conn->prepare("SELECT * FROM avaliacoes_provas WHERE id = ? AND professor_id = ?");
    $stmt->bind_param("ii", $id, $professor_id);
    $stmt->execute();
    $original = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($original) {
        // Criar nova avaliação
        $novoTitulo = $original['titulo'] . " (Cópia)";
        $sql = "INSERT INTO avaliacoes_provas (titulo, descricao, turma_id, professor_id, tipo_avaliacao, 
                data_inicio, data_fim, duracao_minutos, instrucoes, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'rascunho')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssiisssis", $novoTitulo, $original['descricao'], $original['turma_id'], 
                          $professor_id, $original['tipo_avaliacao'], $original['data_inicio'], 
                          $original['data_fim'], $original['duracao_minutos'], $original['instrucoes']);
        
        if ($stmt->execute()) {
            $nova_id = $stmt->insert_id;
            
            // Duplicar questões
            $stmt2 = $conn->prepare("SELECT * FROM avaliacoes_questoes WHERE avaliacao_id = ?");
            $stmt2->bind_param("i", $id);
            $stmt2->execute();
            $questoes = $stmt2->get_result();
            
            $stmt3 = $conn->prepare("INSERT INTO avaliacoes_questoes (avaliacao_id, enunciado, tipo_questao, opcoes, resposta_correta, pontuacao, imagem, ordem) 
                                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            
            while ($questao = $questoes->fetch_assoc()) {
                $stmt3->bind_param("issssssi", $nova_id, $questao['enunciado'], $questao['tipo_questao'], 
                                  $questao['opcoes'], $questao['resposta_correta'], $questao['pontuacao'], 
                                  $questao['imagem'], $questao['ordem']);
                $stmt3->execute();
            }
            $stmt2->close();
            $stmt3->close();
            
            $mensagem = "Avaliação duplicada com sucesso!";
        } else {
            $erro = "Erro ao duplicar avaliação!";
        }
        $stmt->close();
    }
}

// Filtrar avaliações
$filtro_status = $_GET['status'] ?? 'todos';
$filtro_turma = $_GET['turma'] ?? 'todas';
$busca = $_GET['busca'] ?? '';

// Buscar turmas do professor para o filtro
$turmas = [];
$sql_turmas = "SELECT DISTINCT t.id, t.nome FROM turmas_escola t
               JOIN avaliacoes_provas a ON a.turma_id = t.id
               WHERE a.professor_id = ?
               ORDER BY t.nome";
$stmt = $conn->prepare($sql_turmas);
$stmt->bind_param("i", $professor_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $turmas[] = $row;
}
$stmt->close();

// Buscar avaliações
$sql = "SELECT a.*, t.nome as turma_nome, c.nome as curso_nome,
        (SELECT COUNT(*) FROM avaliacoes_questoes WHERE avaliacao_id = a.id) as total_questoes,
        (SELECT COUNT(*) FROM avaliacoes_respostas WHERE avaliacao_id = a.id) as total_respostas,
        (SELECT COUNT(*) FROM avaliacoes_respostas WHERE avaliacao_id = a.id AND corrigida = 0) as respostas_nao_corrigidas
        FROM avaliacoes_provas a
        JOIN turmas_escola t ON a.turma_id = t.id
        JOIN cursos c ON t.curso_id = c.id
        WHERE a.professor_id = ?";

$params = [$professor_id];
$types = "i";

if ($filtro_status != 'todos') {
    $sql .= " AND a.status = ?";
    $params[] = $filtro_status;
    $types .= "s";
}

if ($filtro_turma != 'todas') {
    $sql .= " AND a.turma_id = ?";
    $params[] = $filtro_turma;
    $types .= "i";
}

if (!empty($busca)) {
    $sql .= " AND (a.titulo LIKE ? OR a.descricao LIKE ?)";
    $busca_param = "%$busca%";
    $params[] = $busca_param;
    $params[] = $busca_param;
    $types .= "ss";
}

$sql .= " ORDER BY a.data_inicio DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$avaliacoes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Minhas Avaliações - IPESP</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { background: #f0f2f5; }
        
        .header {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            color: white;
            padding: 15px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .header h1 { font-size: 20px; }
        .header h1 i { margin-right: 10px; }
        
        .user-info { display: flex; align-items: center; gap: 15px; flex-wrap: wrap; }
        .user-avatar { width: 35px; height: 35px; background: #fbbf24; color: #047857; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 14px; }
        .btn-sair, .btn-voltar { background: rgba(255,255,255,0.2); color: white; border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer; text-decoration: none; font-size: 13px; display: inline-block; }
        
        .container { max-width: 1400px; margin: 20px auto; padding: 0 20px; }
        
        .card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e5e7eb;
        }
        
        .card-header h2 { font-size: 20px; color: #1f2937; }
        .card-header h2 i { margin-right: 10px; color: #059669; }
        
        .filter-bar {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 20px;
            align-items: center;
        }
        .filter-bar .form-control {
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 13px;
            min-width: 150px;
        }
        .filter-bar select { cursor: pointer; }
        .filter-bar button { padding: 8px 16px; background: #059669; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 13px; }
        .filter-bar button:hover { background: #047857; }
        .filter-bar a { padding: 8px 16px; background: #6b7280; color: white; text-decoration: none; border-radius: 8px; font-size: 13px; }
        .filter-bar a:hover { background: #4b5563; }
        
        .table-responsive { overflow-x: auto; }
        .table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        .table th, .table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        .table th { background: #f8fafc; font-weight: 600; color: #374151; }
        .table tr:hover { background: #f9fafb; }
        
        .badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 500;
            display: inline-block;
        }
        .badge-rascunho { background: #f3f4f6; color: #6b7280; }
        .badge-publicada { background: #d1fae5; color: #065f46; }
        .badge-encerrada { background: #fee2e2; color: #dc2626; }
        .badge-cancelada { background: #fef3c7; color: #d97706; }
        
        .btn-acao {
            padding: 5px 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 11px;
            text-decoration: none;
            display: inline-block;
            margin: 2px;
        }
        .btn-edit { background: #f59e0b; color: white; }
        .btn-edit:hover { background: #d97706; }
        .btn-view { background: #3b82f6; color: white; }
        .btn-view:hover { background: #2563eb; }
        .btn-publish { background: #10b981; color: white; }
        .btn-publish:hover { background: #059669; }
        .btn-close { background: #ef4444; color: white; }
        .btn-close:hover { background: #dc2626; }
        .btn-duplicate { background: #8b5cf6; color: white; }
        .btn-duplicate:hover { background: #7c3aed; }
        .btn-delete { background: #dc2626; color: white; }
        .btn-delete:hover { background: #b91c1c; }
        
        .alert { padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; }
        .alert-success { background: #d1fae5; color: #065f46; border-left: 4px solid #059669; }
        .alert-danger { background: #fee2e2; color: #dc2626; border-left: 4px solid #dc2626; }
        
        .empty-state {
            text-align: center;
            padding: 60px;
            color: #6b7280;
        }
        .empty-state i { font-size: 64px; margin-bottom: 15px; opacity: 0.5; }
        
        .stats-mini {
            display: flex;
            gap: 15px;
            margin-top: 5px;
            font-size: 11px;
            color: #6b7280;
        }
        
        @media (max-width: 768px) {
            .table th, .table td { padding: 8px; font-size: 11px; }
            .filter-bar .form-control { min-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-file-alt"></i> Minhas Avaliações</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['user_nome'], 0, 2)); ?></div>
            <span><?php echo htmlspecialchars($_SESSION['user_nome']); ?></span>
            <a href="dashboard_professor.php" class="btn-voltar"><i class="fas fa-arrow-left"></i> Voltar</a>
            <a href="logout.php" class="btn-sair"><i class="fas fa-sign-out-alt"></i> Sair</a>
        </div>
    </div>
    
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-list"></i> Lista de Avaliações</h2>
                <a href="criar_avaliacao.php" class="btn-acao" style="background: #059669; color: white; padding: 8px 16px;">
                    <i class="fas fa-plus"></i> Nova Avaliação
                </a>
            </div>
            
            <?php if ($mensagem): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $mensagem; ?></div>
            <?php endif; ?>
            
            <?php if ($erro): ?>
                <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $erro; ?></div>
            <?php endif; ?>
            
            <!-- Filtros -->
            <div class="filter-bar">
                <form method="GET" action="" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center; width: 100%;">
                    <input type="text" name="busca" class="form-control" placeholder="🔍 Buscar por título..." value="<?php echo htmlspecialchars($busca); ?>" style="flex: 1; min-width: 200px;">
                    
                    <select name="status" class="form-control">
                        <option value="todos" <?php echo $filtro_status == 'todos' ? 'selected' : ''; ?>>Todos os Status</option>
                        <option value="rascunho" <?php echo $filtro_status == 'rascunho' ? 'selected' : ''; ?>>📝 Rascunho</option>
                        <option value="publicada" <?php echo $filtro_status == 'publicada' ? 'selected' : ''; ?>>✅ Publicada</option>
                        <option value="encerrada" <?php echo $filtro_status == 'encerrada' ? 'selected' : ''; ?>>🔒 Encerrada</option>
                        <option value="cancelada" <?php echo $filtro_status == 'cancelada' ? 'selected' : ''; ?>>❌ Cancelada</option>
                    </select>
                    
                    <select name="turma" class="form-control">
                        <option value="todas" <?php echo $filtro_turma == 'todas' ? 'selected' : ''; ?>>Todas as Turmas</option>
                        <?php foreach ($turmas as $turma): ?>
                            <option value="<?php echo $turma['id']; ?>" <?php echo $filtro_turma == $turma['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($turma['nome']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <button type="submit"><i class="fas fa-search"></i> Filtrar</button>
                    
                    <?php if ($busca || $filtro_status != 'todos' || $filtro_turma != 'todas'): ?>
                        <a href="minhas_avaliacoes.php"><i class="fas fa-eraser"></i> Limpar</a>
                    <?php endif; ?>
                </form>
            </div>
            
            <!-- Tabela de Avaliações -->
            <div class="table-responsive">
                <?php if (!empty($avaliacoes)): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Título</th>
                                <th>Turma/Curso</th>
                                <th>Data/Hora</th>
                                <th>Tipo</th>
                                <th>Questões</th>
                                <th>Respostas</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($avaliacoes as $avaliacao): ?>
                                <?php
                                $data_inicio = new DateTime($avaliacao['data_inicio']);
                                $agora = new DateTime();
                                $status_class = '';
                                $status_texto = '';
                                
                                switch ($avaliacao['status']) {
                                    case 'rascunho':
                                        $status_class = 'badge-rascunho';
                                        $status_texto = '📝 Rascunho';
                                        break;
                                    case 'publicada':
                                        $status_class = 'badge-publicada';
                                        $status_texto = '✅ Publicada';
                                        break;
                                    case 'encerrada':
                                        $status_class = 'badge-encerrada';
                                        $status_texto = '🔒 Encerrada';
                                        break;
                                    case 'cancelada':
                                        $status_class = 'badge-cancelada';
                                        $status_texto = '❌ Cancelada';
                                        break;
                                }
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($avaliacao['titulo']); ?></strong>
                                        <?php if (!empty($avaliacao['descricao'])): ?>
                                            <div class="stats-mini"><?php echo htmlspecialchars(substr($avaliacao['descricao'], 0, 50)); ?>...</div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($avaliacao['turma_nome']); ?><br>
                                        <small><?php echo htmlspecialchars($avaliacao['curso_nome']); ?></small>
                                    </td>
                                    <td>
                                        <i class="fas fa-calendar-alt"></i> <?php echo date('d/m/Y', strtotime($avaliacao['data_inicio'])); ?><br>
                                        <i class="fas fa-clock"></i> <?php echo date('H:i', strtotime($avaliacao['data_inicio'])); ?>
                                        <?php if ($avaliacao['data_fim']): ?>
                                            <br><small>até <?php echo date('d/m/Y H:i', strtotime($avaliacao['data_fim'])); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $tipo_icone = [
                                            'prova' => '📝',
                                            'trabalho' => '📄',
                                            'quiz' => '❓',
                                            'recuperacao' => '🔄'
                                        ];
                                        echo $tipo_icone[$avaliacao['tipo_avaliacao']] ?? '📝';
                                        ?> <?php echo ucfirst($avaliacao['tipo_avaliacao']); ?>
                                        <div class="stats-mini"><?php echo $avaliacao['duracao_minutos']; ?> min</div>
                                    </td>
                                    <td><?php echo $avaliacao['total_questoes']; ?> questões<br>
                                        <small><?php echo $avaliacao['total_questoes'] > 0 ? 'Pronta' : 'Incompleta'; ?></small>
                                    </td>
                                    <td>
                                        <?php if ($avaliacao['total_respostas'] > 0): ?>
                                            <span title="Total de respostas">📊 <?php echo $avaliacao['total_respostas']; ?></span>
                                            <?php if ($avaliacao['respostas_nao_corrigidas'] > 0): ?>
                                                <br><span class="badge" style="background:#fef3c7; color:#d97706;">⚠️ <?php echo $avaliacao['respostas_nao_corrigidas']; ?> p/ corrigir</span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge <?php echo $status_class; ?>"><?php echo $status_texto; ?></span></td>
                                    <td>
                                        <div style="display: flex; flex-wrap: wrap; gap: 3px;">
                                            <a href="editar_avaliacao.php?id=<?php echo $avaliacao['id']; ?>" class="btn-acao btn-edit" title="Editar">
                                                <i class="fas fa-edit"></i> Editar
                                            </a>
                                            <a href="adicionar_questoes.php?id=<?php echo $avaliacao['id']; ?>" class="btn-acao btn-view" title="Gerenciar Questões">
                                                <i class="fas fa-question-circle"></i> Questões
                                            </a>
                                            <?php if ($avaliacao['status'] == 'rascunho' && $avaliacao['total_questoes'] > 0): ?>
                                                <a href="?publicar=<?php echo $avaliacao['id']; ?>" class="btn-acao btn-publish" onclick="return confirm('Publicar esta avaliação? Os alunos poderão visualizá-la e responder.')" title="Publicar">
                                                    <i class="fas fa-check"></i> Publicar
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($avaliacao['status'] == 'publicada'): ?>
                                                <a href="?encerrar=<?php echo $avaliacao['id']; ?>" class="btn-acao btn-close" onclick="return confirm('Encerrar esta avaliação? Os alunos não poderão mais responder.')" title="Encerrar">
                                                    <i class="fas fa-lock"></i> Encerrar
                                                </a>
                                            <?php endif; ?>
                                            <a href="?duplicar=<?php echo $avaliacao['id']; ?>" class="btn-acao btn-duplicate" onclick="return confirm('Duplicar esta avaliação?')" title="Duplicar">
                                                <i class="fas fa-copy"></i> Duplicar
                                            </a>
                                            <?php if ($avaliacao['status'] == 'rascunho'): ?>
                                                <a href="?excluir=<?php echo $avaliacao['id']; ?>" class="btn-acao btn-delete" onclick="return confirm('Excluir esta avaliação? Esta ação não pode ser desfeita!')" title="Excluir">
                                                    <i class="fas fa-trash"></i> Excluir
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($avaliacao['respostas_nao_corrigidas'] > 0): ?>
                                                <a href="corrigir_provas.php?id=<?php echo $avaliacao['id']; ?>" class="btn-acao btn-view" style="background: #f59e0b;" title="Corrigir">
                                                    <i class="fas fa-check-double"></i> Corrigir
                                                </a>
                                            <?php endif; ?>
                                            <a href="relatorio_avaliacao.php?id=<?php echo $avaliacao['id']; ?>" class="btn-acao btn-view" style="background: #6b7280;" title="Relatório">
                                                <i class="fas fa-chart-line"></i> Relatório
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-file-alt"></i>
                        <p>Nenhuma avaliação encontrada.</p>
                        <a href="criar_avaliacao.php" class="btn-acao" style="background: #059669; color: white; padding: 10px 20px; margin-top: 15px; display: inline-block;">
                            <i class="fas fa-plus"></i> Criar Primeira Avaliação
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Estatísticas Rápidas -->
        <?php if (!empty($avaliacoes)): ?>
        <div class="card">
            <h2 style="font-size: 18px; margin-bottom: 15px;"><i class="fas fa-chart-simple"></i> Resumo Rápido</h2>
            <?php
            $total_rascunho = 0;
            $total_publicada = 0;
            $total_encerrada = 0;
            $total_questoes_all = 0;
            $total_respostas_all = 0;
            
            foreach ($avaliacoes as $avaliacao) {
                switch ($avaliacao['status']) {
                    case 'rascunho': $total_rascunho++; break;
                    case 'publicada': $total_publicada++; break;
                    case 'encerrada': $total_encerrada++; break;
                }
                $total_questoes_all += $avaliacao['total_questoes'];
                $total_respostas_all += $avaliacao['total_respostas'];
            }
            ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px;">
                <div style="text-align: center; padding: 15px; background: #f3f4f6; border-radius: 10px;">
                    <div style="font-size: 24px; font-weight: bold; color: #6b7280;"><?php echo $total_rascunho; ?></div>
                    <div style="font-size: 12px;">Em Rascunho</div>
                </div>
                <div style="text-align: center; padding: 15px; background: #d1fae5; border-radius: 10px;">
                    <div style="font-size: 24px; font-weight: bold; color: #059669;"><?php echo $total_publicada; ?></div>
                    <div style="font-size: 12px;">Publicadas</div>
                </div>
                <div style="text-align: center; padding: 15px; background: #fee2e2; border-radius: 10px;">
                    <div style="font-size: 24px; font-weight: bold; color: #dc2626;"><?php echo $total_encerrada; ?></div>
                    <div style="font-size: 12px;">Encerradas</div>
                </div>
                <div style="text-align: center; padding: 15px; background: #dbeafe; border-radius: 10px;">
                    <div style="font-size: 24px; font-weight: bold; color: #2563eb;"><?php echo $total_questoes_all; ?></div>
                    <div style="font-size: 12px;">Total de Questões</div>
                </div>
                <div style="text-align: center; padding: 15px; background: #fef3c7; border-radius: 10px;">
                    <div style="font-size: 24px; font-weight: bold; color: #d97706;"><?php echo $total_respostas_all; ?></div>
                    <div style="font-size: 12px;">Respostas Recebidas</div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>