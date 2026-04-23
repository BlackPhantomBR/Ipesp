<?php
// arquivo: criar_avaliacao.php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_tipo'] !== 'professor') {
    header("Location: index.php?msg=acesso_negado");
    exit();
}

require_once 'db_config.php';
$conn = conectarDB();
$professor_id = $_SESSION['user_id'];
$mensagem = '';
$erro = '';

// Buscar turmas do professor
$turmas = [];
$sql = "SELECT t.*, c.nome as curso_nome 
        FROM turmas_escola t
        JOIN cursos c ON t.curso_id = c.id
        WHERE t.professor_id = ? AND t.status IN ('ativa', 'em_andamento')
        ORDER BY t.nome";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $professor_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $turmas[] = $row;
}
$stmt->close();

// Processar criação da avaliação
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['acao']) && $_POST['acao'] == 'criar') {
    $titulo = $_POST['titulo'] ?? '';
    $descricao = $_POST['descricao'] ?? '';
    $turma_id = $_POST['turma_id'] ?? 0;
    $tipo_avaliacao = $_POST['tipo_avaliacao'] ?? 'prova';
    $data_inicio = $_POST['data_inicio'] ?? '';
    $data_fim = $_POST['data_fim'] ?? '';
    $duracao_minutos = $_POST['duracao_minutos'] ?? 60;
    $instrucoes = $_POST['instrucoes'] ?? '';
    
    if (empty($titulo) || $turma_id == 0 || empty($data_inicio)) {
        $erro = "Preencha todos os campos obrigatórios!";
    } else {
        $sql = "INSERT INTO avaliacoes_provas (titulo, descricao, turma_id, professor_id, tipo_avaliacao, 
                data_inicio, data_fim, duracao_minutos, instrucoes, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'rascunho')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssiisssis", $titulo, $descricao, $turma_id, $professor_id, $tipo_avaliacao, 
                          $data_inicio, $data_fim, $duracao_minutos, $instrucoes);
        
        if ($stmt->execute()) {
            $avaliacao_id = $stmt->insert_id;
            header("Location: adicionar_questoes.php?id=$avaliacao_id");
            exit();
        } else {
            $erro = "Erro ao criar avaliação: " . $conn->error;
        }
        $stmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar Avaliação - IPESP</title>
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
        .user-info { display: flex; align-items: center; gap: 15px; }
        .user-avatar { width: 35px; height: 35px; background: #fbbf24; color: #047857; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; }
        .btn-sair, .btn-voltar { background: rgba(255,255,255,0.2); color: white; border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer; text-decoration: none; font-size: 13px; display: inline-block; }
        
        .container { max-width: 800px; margin: 30px auto; padding: 0 20px; }
        .card { background: white; border-radius: 10px; padding: 25px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
        .card h2 { font-size: 20px; margin-bottom: 20px; color: #1f2937; border-bottom: 2px solid #e5e7eb; padding-bottom: 10px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; color: #374151; font-size: 14px; }
        .form-control {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }
        .form-control:focus { outline: none; border-color: #059669; box-shadow: 0 0 0 3px rgba(5,150,105,0.1); }
        textarea.form-control { resize: vertical; min-height: 80px; }
        select.form-control { cursor: pointer; }
        
        .form-row { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        .btn { padding: 12px 24px; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 600; transition: all 0.3s; }
        .btn-primary { background: #059669; color: white; }
        .btn-primary:hover { background: #047857; transform: translateY(-2px); }
        .alert { padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; }
        .alert-danger { background: #fee2e2; color: #dc2626; border-left: 4px solid #dc2626; }
        .info-box {
            background: #e0f2fe;
            border-left: 4px solid #0284c7;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
            color: #0369a1;
        }
        
        @media (max-width: 640px) { .form-row { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-plus-circle"></i> Criar Nova Avaliação</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['user_nome'], 0, 2)); ?></div>
            <span><?php echo htmlspecialchars($_SESSION['user_nome']); ?></span>
            <a href="dashboard_professor.php" class="btn-voltar"><i class="fas fa-arrow-left"></i> Voltar</a>
            <a href="logout.php" class="btn-sair"><i class="fas fa-sign-out-alt"></i> Sair</a>
        </div>
    </div>
    
    <div class="container">
        <div class="card">
            <h2><i class="fas fa-file-alt"></i> Dados da Avaliação</h2>
            
            <?php if ($erro): ?>
                <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $erro; ?></div>
            <?php endif; ?>
            
            <div class="info-box">
                <i class="fas fa-info-circle"></i> 
                Após criar a avaliação, você poderá adicionar questões (múltipla escolha ou dissertativas) com imagens.
            </div>
            
            <form method="POST" action="">
                <input type="hidden" name="acao" value="criar">
                
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Título da Avaliação *</label>
                    <input type="text" name="titulo" class="form-control" required placeholder="Ex: Prova NR-10 - Módulo 1">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Descrição</label>
                    <textarea name="descricao" class="form-control" rows="2" placeholder="Descreva o conteúdo da avaliação..."></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-chalkboard"></i> Turma *</label>
                        <select name="turma_id" class="form-control" required>
                            <option value="">Selecione a turma</option>
                            <?php foreach ($turmas as $turma): ?>
                                <option value="<?php echo $turma['id']; ?>" <?php echo isset($_GET['turma']) && $_GET['turma'] == $turma['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($turma['nome'] . ' - ' . $turma['curso_nome']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Tipo de Avaliação</label>
                        <select name="tipo_avaliacao" class="form-control">
                            <option value="prova">📝 Prova</option>
                            <option value="trabalho">📄 Trabalho</option>
                            <option value="quiz">❓ Quiz</option>
                            <option value="recuperacao">🔄 Recuperação</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-calendar-alt"></i> Data/Hora Início *</label>
                        <input type="datetime-local" name="data_inicio" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-calendar-check"></i> Data/Hora Fim</label>
                        <input type="datetime-local" name="data_fim" class="form-control">
                        <small>Deixe em branco para não ter data de término</small>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-hourglass-half"></i> Duração (minutos)</label>
                        <input type="number" name="duracao_minutos" class="form-control" value="60" min="1" max="300">
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-info-circle"></i> Instruções para os Alunos</label>
                    <textarea name="instrucoes" class="form-control" rows="3" placeholder="Instruções importantes para os alunos..."></textarea>
                </div>
                
                <div style="display: flex; gap: 15px; justify-content: flex-end;">
                    <a href="dashboard_professor.php" class="btn" style="background: #6b7280; color: white; text-decoration: none;">Cancelar</a>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Criar e Adicionar Questões</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>