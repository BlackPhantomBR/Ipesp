<?php
// dashboard_aluno.php - Painel do aluno para realizar avaliações
session_start();

// Verificar se aluno está logado
if (!isset($_SESSION['aluno_id']) || $_SESSION['user_tipo'] != 'aluno') {
    header("Location: dashboardaluno.php");
    exit();
}

$mysqli = new mysqli("104.131.124.46", "aguiar", "Henrry@0703", "sistema_gcmsp");
if ($mysqli->connect_error) {
    die("Erro de conexão: " . $mysqli->connect_error);
}
$mysqli->set_charset("utf8mb4");

$aluno_id = (int)$_SESSION['aluno_id'];
$aluno_turma = $_SESSION['aluno_turma'];

// Buscar turma_id pelo nome da turma
$sql_turma = "SELECT id FROM turmas_escola WHERE nome = ?";
$stmt_turma = $mysqli->prepare($sql_turma);
$stmt_turma->bind_param("s", $aluno_turma);
$stmt_turma->execute();
$res_turma = $stmt_turma->get_result();
$turma = $res_turma->fetch_assoc();
$turma_id = $turma ? $turma['id'] : 0;
$stmt_turma->close();

// Buscar avaliações disponíveis para a turma do aluno
$sql_avaliacoes = "SELECT p.*, 
                   (SELECT COUNT(*) FROM avaliacao_questoes WHERE prova_id = p.id) as total_questoes,
                   (SELECT COUNT(*) FROM avaliacao_respostas WHERE prova_id = p.id AND aluno_id = ?) as ja_respondeu,
                   (SELECT nota FROM avaliacao_respostas WHERE prova_id = p.id AND aluno_id = ? AND finalizada = 1) as nota_obtida
                   FROM avaliacao_provas p
                   WHERE p.turma_id = ? AND p.ativa = 1
                   AND (p.data_inicio IS NULL OR p.data_inicio <= NOW())
                   AND (p.data_fim IS NULL OR p.data_fim >= NOW())
                   ORDER BY p.data_criacao DESC";
$stmt_avaliacoes = $mysqli->prepare($sql_avaliacoes);
$stmt_avaliacoes->bind_param("iii", $aluno_id, $aluno_id, $turma_id);
$stmt_avaliacoes->execute();
$res_avaliacoes = $stmt_avaliacoes->get_result();
$avaliacoes = [];
while ($row = $res_avaliacoes->fetch_assoc()) {
    $avaliacoes[] = $row;
}
$stmt_avaliacoes->close();

// Buscar avaliações já finalizadas pelo aluno
$sql_finalizadas = "SELECT p.*, r.nota, r.data_finalizacao,
                    (SELECT COUNT(*) FROM avaliacao_questoes WHERE prova_id = p.id) as total_questoes
                    FROM avaliacao_respostas r
                    JOIN avaliacao_provas p ON r.prova_id = p.id
                    WHERE r.aluno_id = ? AND r.finalizada = 1
                    ORDER BY r.data_finalizacao DESC";
$stmt_finalizadas = $mysqli->prepare($sql_finalizadas);
$stmt_finalizadas->bind_param("i", $aluno_id);
$stmt_finalizadas->execute();
$res_finalizadas = $stmt_finalizadas->get_result();
$avaliacoes_realizadas = [];
while ($row = $res_finalizadas->fetch_assoc()) {
    $avaliacoes_realizadas[] = $row;
}
$stmt_finalizadas->close();

$mysqli->close();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel do Aluno - Enel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        :root {
            --enel-red: #e30613;
            --enel-orange: #ff6b00;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --dark-color: #212529;
            --gray-color: #6c757d;
        }

        body {
            background-color: #f5f7fa;
            min-height: 100vh;
        }

        /* Header */
        .header {
            background: linear-gradient(135deg, var(--enel-red) 0%, var(--enel-orange) 100%);
            color: white;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .logo h2 {
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
            background: rgba(255,255,255,0.2);
            padding: 10px 20px;
            border-radius: 10px;
        }

        .user-info i {
            font-size: 24px;
        }

        .logout-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .logout-btn:hover {
            background: rgba(255,255,255,0.3);
        }

        /* Container */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        /* Cards */
        .section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .section-title {
            font-size: 22px;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f1f5f9;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title i {
            color: var(--enel-red);
        }

        .avaliacao-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }

        .avaliacao-card {
            background: #f8fafc;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #e2e8f0;
            transition: all 0.3s;
        }

        .avaliacao-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .avaliacao-titulo {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--dark-color);
        }

        .avaliacao-descricao {
            color: var(--gray-color);
            font-size: 14px;
            margin-bottom: 15px;
            line-height: 1.5;
        }

        .avaliacao-meta {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            font-size: 13px;
            color: var(--gray-color);
        }

        .btn-iniciar {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, var(--enel-red), var(--enel-orange));
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-iniciar:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .nota {
            text-align: center;
            padding: 12px;
            background: #e2e8f0;
            border-radius: 8px;
            font-weight: bold;
            font-size: 18px;
        }

        .nota-aprovado {
            background: #d1fae5;
            color: #065f46;
        }

        .nota-reprovado {
            background: #fee2e2;
            color: #991b1b;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--gray-color);
        }

        .empty-state i {
            font-size: 60px;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                text-align: center;
            }
            .avaliacao-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">
            <h2><i class="fas fa-bolt"></i> Enel - Curso de Eletricistas</h2>
        </div>
        <div style="display: flex; gap: 15px; align-items: center;">
            <div class="user-info">
                <i class="fas fa-user-graduate"></i>
                <div>
                    <strong><?php echo htmlspecialchars($_SESSION['aluno_nome']); ?></strong><br>
                    <small>Matrícula: <?php echo $_SESSION['aluno_matricula']; ?> | Turma: <?php echo $_SESSION['aluno_turma']; ?></small>
                </div>
            </div>
            <form action="logout_aluno.php" method="POST">
                <button type="submit" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Sair
                </button>
            </form>
        </div>
    </div>

    <div class="container">
        <!-- Avaliações Disponíveis -->
        <div class="section">
            <div class="section-title">
                <i class="fas fa-file-alt"></i>
                Avaliações Disponíveis
            </div>
            
            <?php if (!empty($avaliacoes)): ?>
            <div class="avaliacao-grid">
                <?php foreach ($avaliacoes as $avaliacao): ?>
                <div class="avaliacao-card">
                    <h3 class="avaliacao-titulo"><?php echo htmlspecialchars($avaliacao['titulo']); ?></h3>
                    <p class="avaliacao-descricao">
                        <?php echo htmlspecialchars(substr($avaliacao['descricao'] ?? '', 0, 100)) . (strlen($avaliacao['descricao'] ?? '') > 100 ? '...' : ''); ?>
                    </p>
                    <div class="avaliacao-meta">
                        <span><i class="fas fa-question-circle"></i> <?php echo $avaliacao['total_questoes']; ?> questões</span>
                        <?php if ($avaliacao['tempo_limite']): ?>
                        <span><i class="fas fa-clock"></i> <?php echo $avaliacao['tempo_limite']; ?> min</span>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($avaliacao['ja_respondeu'] > 0): ?>
                        <?php if ($avaliacao['nota_obtida'] !== null): ?>
                            <div class="nota <?php echo $avaliacao['nota_obtida'] >= 7 ? 'nota-aprovado' : 'nota-reprovado'; ?>">
                                <i class="fas fa-star"></i> Nota: <?php echo number_format($avaliacao['nota_obtida'], 1); ?>
                            </div>
                        <?php else: ?>
                            <div class="nota" style="background: #fef3c7;">
                                <i class="fas fa-hourglass-half"></i> Em andamento
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <button class="btn-iniciar" onclick="iniciarAvaliacao(<?php echo $avaliacao['id']; ?>)">
                            <i class="fas fa-play"></i> Iniciar Avaliação
                        </button>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-check-circle"></i>
                <h3>Nenhuma avaliação disponível no momento</h3>
                <p>Verifique com seu professor quando novas avaliações serão liberadas.</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Avaliações Realizadas -->
        <?php if (!empty($avaliacoes_realizadas)): ?>
        <div class="section">
            <div class="section-title">
                <i class="fas fa-history"></i>
                Minhas Avaliações Realizadas
            </div>
            <div class="avaliacao-grid">
                <?php foreach ($avaliacoes_realizadas as $avaliacao): ?>
                <div class="avaliacao-card">
                    <h3 class="avaliacao-titulo"><?php echo htmlspecialchars($avaliacao['titulo']); ?></h3>
                    <div class="avaliacao-meta">
                        <span><i class="fas fa-question-circle"></i> <?php echo $avaliacao['total_questoes']; ?> questões</span>
                        <span><i class="fas fa-calendar"></i> <?php echo date('d/m/Y', strtotime($avaliacao['data_finalizacao'])); ?></span>
                    </div>
                    <div class="nota <?php echo $avaliacao['nota'] >= 7 ? 'nota-aprovado' : 'nota-reprovado'; ?>">
                        <i class="fas fa-star"></i> Nota: <?php echo number_format($avaliacao['nota'], 1); ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
        function iniciarAvaliacao(id) {
            window.location.href = 'realizar_avaliacao.php?id=' + id;
        }
    </script>
</body>
</html>