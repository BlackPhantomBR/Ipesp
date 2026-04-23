<?php
// arquivo: adicionar_questoes.php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_tipo'] !== 'professor') {
    header("Location: index.php?msg=acesso_negado");
    exit();
}

require_once 'db_config.php';
$conn = conectarDB();
$avaliacao_id = $_GET['id'] ?? 0;
$mensagem = '';
$erro = '';

// Buscar dados da avaliação
$avaliacao = null;
$sql = "SELECT a.*, t.nome as turma_nome FROM avaliacoes_provas a 
        JOIN turmas_escola t ON a.turma_id = t.id 
        WHERE a.id = ? AND a.professor_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $avaliacao_id, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$avaliacao = $result->fetch_assoc();
$stmt->close();

if (!$avaliacao) {
    header("Location: dashboard_professor.php");
    exit();
}

// Buscar questões já adicionadas
$questoes = [];
$sql = "SELECT * FROM avaliacoes_questoes WHERE avaliacao_id = ? ORDER BY ordem ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $avaliacao_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $questoes[] = $row;
}
$stmt->close();

// Função para upload de imagem
function uploadImagem($arquivo) {
    $target_dir = "imagens_ava/";
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $extensao = strtolower(pathinfo($arquivo["name"], PATHINFO_EXTENSION));
    $nome_arquivo = uniqid() . '.' . $extensao;
    $target_file = $target_dir . $nome_arquivo;
    
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($extensao, $allowed)) {
        return false;
    }
    
    if (move_uploaded_file($arquivo["tmp_name"], $target_file)) {
        return $target_file;
    }
    return false;
}

// Adicionar questão
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['acao']) && $_POST['acao'] == 'adicionar') {
    $tipo_questao = $_POST['tipo_questao'] ?? 'multipla_escolha';
    $enunciado = $_POST['enunciado'] ?? '';
    $pontuacao = floatval($_POST['pontuacao'] ?? 1);
    $imagem = '';
    
    if ($_FILES['imagem']['size'] > 0) {
        $imagem = uploadImagem($_FILES['imagem']);
        if (!$imagem) {
            $erro = "Erro ao fazer upload da imagem. Formatos permitidos: JPG, PNG, GIF, WEBP";
        }
    }
    
    $resposta_correta = '';
    $opcoes = null;
    
    if ($tipo_questao == 'multipla_escolha') {
        $opcoes = json_encode([
            'A' => $_POST['opcao_a'] ?? '',
            'B' => $_POST['opcao_b'] ?? '',
            'C' => $_POST['opcao_c'] ?? '',
            'D' => $_POST['opcao_d'] ?? ''
        ]);
        $resposta_correta = $_POST['resposta_correta'] ?? '';
    } else {
        $resposta_correta = $_POST['resposta_correta_dissertativa'] ?? '';
    }
    
    $ordem = count($questoes) + 1;
    
    if (empty($enunciado)) {
        $erro = "O enunciado da questão é obrigatório!";
    } elseif ($tipo_questao == 'multipla_escolha' && empty($resposta_correta)) {
        $erro = "Selecione a resposta correta!";
    } else {
        $sql = "INSERT INTO avaliacoes_questoes (avaliacao_id, enunciado, tipo_questao, opcoes, resposta_correta, pontuacao, imagem, ordem) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("issssssi", $avaliacao_id, $enunciado, $tipo_questao, $opcoes, $resposta_correta, $pontuacao, $imagem, $ordem);
        
        if ($stmt->execute()) {
            $mensagem = "Questão adicionada com sucesso!";
            header("Location: adicionar_questoes.php?id=$avaliacao_id&success=1");
            exit();
        } else {
            $erro = "Erro ao adicionar questão: " . $conn->error;
        }
        $stmt->close();
    }
}

// Remover questão
if (isset($_GET['remover'])) {
    $questao_id = $_GET['remover'];
    $stmt = $conn->prepare("DELETE FROM avaliacoes_questoes WHERE id = ? AND avaliacao_id = ?");
    $stmt->bind_param("ii", $questao_id, $avaliacao_id);
    $stmt->execute();
    $stmt->close();
    header("Location: adicionar_questoes.php?id=$avaliacao_id");
    exit();
}

// Publicar avaliação
if (isset($_GET['publicar'])) {
    $stmt = $conn->prepare("UPDATE avaliacoes_provas SET status = 'publicada' WHERE id = ?");
    $stmt->bind_param("i", $avaliacao_id);
    $stmt->execute();
    $stmt->close();
    header("Location: dashboard_professor.php?msg=avaliacao_publicada");
    exit();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adicionar Questões - <?php echo htmlspecialchars($avaliacao['titulo']); ?></title>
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
        
        .container { max-width: 1000px; margin: 20px auto; padding: 0 20px; }
        .card { background: white; border-radius: 10px; padding: 25px; margin-bottom: 20px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
        .card h2 { font-size: 18px; margin-bottom: 15px; color: #1f2937; border-bottom: 2px solid #e5e7eb; padding-bottom: 10px; }
        .card h3 { font-size: 16px; margin-bottom: 15px; color: #1f2937; }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; color: #374151; font-size: 14px; }
        .form-control {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 14px;
        }
        textarea.form-control { resize: vertical; min-height: 100px; }
        
        .form-row { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        .opcoes-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; }
        
        .btn { padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 500; transition: all 0.3s; }
        .btn-primary { background: #059669; color: white; }
        .btn-primary:hover { background: #047857; }
        .btn-success { background: #10b981; color: white; }
        .btn-success:hover { background: #059669; }
        .btn-danger { background: #ef4444; color: white; }
        .btn-danger:hover { background: #dc2626; }
        .btn-warning { background: #f59e0b; color: white; }
        .btn-warning:hover { background: #d97706; }
        
        .questao-item {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            position: relative;
        }
        .questao-numero { font-weight: bold; color: #059669; margin-bottom: 10px; font-size: 16px; }
        .questao-enunciado { margin-bottom: 10px; line-height: 1.5; }
        .questao-imagem { max-width: 200px; margin: 10px 0; border-radius: 8px; }
        .opcao { margin: 8px 0; padding: 5px; background: white; border-radius: 5px; }
        .opcao-correta { background: #d1fae5; border-left: 3px solid #059669; padding-left: 10px; }
        .badge-questao { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 11px; margin-bottom: 10px; }
        .badge-multipla { background: #dbeafe; color: #1e40af; }
        .badge-dissertativa { background: #fef3c7; color: #d97706; }
        
        .alert { padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; }
        .alert-success { background: #d1fae5; color: #065f46; border-left: 4px solid #059669; }
        .alert-danger { background: #fee2e2; color: #dc2626; border-left: 4px solid #dc2626; }
        
        .tipo-selector {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
        }
        .tipo-btn {
            padding: 10px 20px;
            background: #f3f4f6;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }
        .tipo-btn.active {
            background: #059669;
            color: white;
            border-color: #059669;
        }
        
        .info-avaliacao {
            background: #e0f2fe;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        @media (max-width: 768px) {
            .form-row, .opcoes-grid { grid-template-columns: 1fr; }
            .info-avaliacao { flex-direction: column; text-align: center; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-question-circle"></i> Adicionar Questões</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['user_nome'], 0, 2)); ?></div>
            <span><?php echo htmlspecialchars($_SESSION['user_nome']); ?></span>
            <a href="dashboard_professor.php" class="btn-voltar"><i class="fas fa-arrow-left"></i> Voltar</a>
            <a href="logout.php" class="btn-sair"><i class="fas fa-sign-out-alt"></i> Sair</a>
        </div>
    </div>
    
    <div class="container">
        <!-- Info da Avaliação -->
        <div class="info-avaliacao">
            <div>
                <strong><i class="fas fa-file-alt"></i> <?php echo htmlspecialchars($avaliacao['titulo']); ?></strong><br>
                <small>Turma: <?php echo $avaliacao['turma_nome']; ?> | Tipo: <?php echo $avaliacao['tipo_avaliacao']; ?></small>
            </div>
            <div>
                <span class="badge-questao" style="background:#f3f4f6;">Status: <?php echo ucfirst($avaliacao['status']); ?></span>
                <?php if ($avaliacao['status'] == 'rascunho' && count($questoes) > 0): ?>
                    <a href="?id=<?php echo $avaliacao_id; ?>&publicar=1" class="btn btn-success" onclick="return confirm('Publicar esta avaliação? Os alunos poderão visualizá-la.')" style="padding: 5px 15px; font-size: 13px;">
                        <i class="fas fa-check"></i> Publicar Avaliação
                    </a>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> Questão adicionada com sucesso!</div>
        <?php endif; ?>
        
        <?php if ($erro): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $erro; ?></div>
        <?php endif; ?>
        
        <!-- Formulário para adicionar questão -->
        <div class="card">
            <h2><i class="fas fa-plus-circle"></i> Nova Questão</h2>
            
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="acao" value="adicionar">
                
                <div class="form-group">
                    <label>Tipo de Questão</label>
                    <div class="tipo-selector">
                        <button type="button" class="tipo-btn active" data-tipo="multipla_escolha">📝 Múltipla Escolha</button>
                        <button type="button" class="tipo-btn" data-tipo="dissertativa">✍️ Dissertativa</button>
                    </div>
                    <input type="hidden" name="tipo_questao" id="tipo_questao" value="multipla_escolha">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-font"></i> Enunciado da Questão *</label>
                    <textarea name="enunciado" class="form-control" rows="3" required placeholder="Digite o enunciado da questão..."></textarea>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-image"></i> Imagem (opcional)</label>
                    <input type="file" name="imagem" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp">
                    <small>Formatos permitidos: JPG, PNG, GIF, WEBP. Tamanho máximo: 5MB</small>
                </div>
                
                <div id="multipla_escolha_fields">
                    <div class="opcoes-grid">
                        <div class="form-group"><label>Opção A</label><input type="text" name="opcao_a" class="form-control" placeholder="Texto da opção A"></div>
                        <div class="form-group"><label>Opção B</label><input type="text" name="opcao_b" class="form-control" placeholder="Texto da opção B"></div>
                        <div class="form-group"><label>Opção C</label><input type="text" name="opcao_c" class="form-control" placeholder="Texto da opção C"></div>
                        <div class="form-group"><label>Opção D</label><input type="text" name="opcao_d" class="form-control" placeholder="Texto da opção D"></div>
                    </div>
                    <div class="form-group">
                        <label>Resposta Correta *</label>
                        <select name="resposta_correta" class="form-control">
                            <option value="A">Opção A</option>
                            <option value="B">Opção B</option>
                            <option value="C">Opção C</option>
                            <option value="D">Opção D</option>
                        </select>
                    </div>
                </div>
                
                <div id="dissertativa_fields" style="display: none;">
                    <div class="form-group">
                        <label>Resposta Esperada (opcional)</label>
                        <textarea name="resposta_correta_dissertativa" class="form-control" rows="3" placeholder="Descreva a resposta esperada para orientar a correção..."></textarea>
                        <small>Esta resposta servirá como guia para a correção da questão dissertativa.</small>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-star"></i> Pontuação</label>
                        <input type="number" step="0.5" name="pontuacao" class="form-control" value="1.0" required min="0.5" max="10">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Adicionar Questão</button>
            </form>
        </div>
        
        <!-- Lista de questões adicionadas -->
        <div class="card">
            <h2><i class="fas fa-list"></i> Questões da Avaliação (<?php echo count($questoes); ?>)</h2>
            
            <?php if (empty($questoes)): ?>
                <p style="color: #6b7280; text-align: center; padding: 40px;">
                    <i class="fas fa-question-circle" style="font-size: 48px; margin-bottom: 15px; opacity: 0.5; display: block;"></i>
                    Nenhuma questão adicionada ainda.<br>Use o formulário acima para adicionar questões.
                </p>
            <?php else: ?>
                <?php 
                $total_pontos = 0;
                foreach ($questoes as $q) { $total_pontos += $q['pontuacao']; }
                ?>
                <div style="background: #f3f4f6; padding: 10px; border-radius: 8px; margin-bottom: 15px;">
                    <strong>Total de pontos da avaliação: <?php echo $total_pontos; ?></strong> pontos
                </div>
                
                <?php foreach ($questoes as $index => $q): ?>
                <div class="questao-item">
                    <div class="questao-numero">
                        Questão <?php echo $index + 1; ?> (<?php echo $q['pontuacao']; ?> ponto(s))
                        <span class="badge-questao <?php echo $q['tipo_questao'] == 'multipla_escolha' ? 'badge-multipla' : 'badge-dissertativa'; ?>" style="margin-left: 10px;">
                            <?php echo $q['tipo_questao'] == 'multipla_escolha' ? '📝 Múltipla Escolha' : '✍️ Dissertativa'; ?>
                        </span>
                        <a href="?id=<?php echo $avaliacao_id; ?>&remover=<?php echo $q['id']; ?>" class="btn btn-danger" style="float: right; padding: 3px 10px; font-size: 12px;" onclick="return confirm('Remover esta questão?')">
                            <i class="fas fa-trash"></i> Remover
                        </a>
                    </div>
                    <div class="questao-enunciado"><?php echo nl2br(htmlspecialchars($q['enunciado'])); ?></div>
                    <?php if ($q['imagem']): ?>
                        <img src="<?php echo $q['imagem']; ?>" class="questao-imagem" alt="Imagem da questão">
                    <?php endif; ?>
                    
                    <?php if ($q['tipo_questao'] == 'multipla_escolha'): ?>
                        <?php $opcoes = json_decode($q['opcoes'], true); ?>
                        <?php foreach ($opcoes as $letra => $texto): ?>
                            <div class="opcao <?php echo $q['resposta_correta'] == $letra ? 'opcao-correta' : ''; ?>">
                                <strong><?php echo $letra; ?>.</strong> <?php echo htmlspecialchars($texto); ?>
                                <?php if ($q['resposta_correta'] == $letra): ?>
                                    <span style="color: #059669; font-size: 11px;">✓ Resposta Correta</span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="margin-top: 10px; padding: 10px; background: #fef3c7; border-radius: 5px;">
                            <strong><i class="fas fa-info-circle"></i> Resposta esperada:</strong><br>
                            <?php echo nl2br(htmlspecialchars($q['resposta_correta'] ?: 'Não definida')); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
                
                <div style="text-align: center; margin-top: 20px;">
                    <a href="dashboard_professor.php" class="btn btn-success">✓ Concluir e Voltar ao Dashboard</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Alternar entre tipos de questão
        const tipoBtns = document.querySelectorAll('.tipo-btn');
        const multiplaFields = document.getElementById('multipla_escolha_fields');
        const dissertativaFields = document.getElementById('dissertativa_fields');
        const tipoInput = document.getElementById('tipo_questao');
        
        tipoBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                tipoBtns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                const tipo = this.dataset.tipo;
                tipoInput.value = tipo;
                
                if (tipo === 'multipla_escolha') {
                    multiplaFields.style.display = 'block';
                    dissertativaFields.style.display = 'none';
                } else {
                    multiplaFields.style.display = 'none';
                    dissertativaFields.style.display = 'block';
                }
            });
        });
    </script>
</body>
</html>