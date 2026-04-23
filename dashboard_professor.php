<?php
// arquivo: dashboard_professor.php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_tipo'] !== 'professor') {
    header("Location: index.php?msg=acesso_negado");
    exit();
}

date_default_timezone_set('America/Sao_Paulo');
require_once 'db_config.php';

$conn = conectarDB();
$professor_id = $_SESSION['user_id'];

// Buscar turmas do professor
$turmas = [];
$sql = "SELECT t.*, c.nome as curso_nome, c.carga_horaria,
        (SELECT COUNT(*) FROM matriculas m WHERE m.turma_id = t.id AND m.status = 'ativa') as total_alunos
        FROM turmas_escola t
        JOIN cursos c ON t.curso_id = c.id
        WHERE t.professor_id = ? AND t.status IN ('ativa', 'em_andamento')
        ORDER BY t.data_inicio DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $professor_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $turmas[] = $row;
}
$stmt->close();

// Buscar próximas avaliações
$proximas_avaliacoes = [];
$sql = "SELECT a.*, t.nome as turma_nome, 
        (SELECT COUNT(*) FROM avaliacoes_questoes WHERE avaliacao_id = a.id) as total_questoes
        FROM avaliacoes_provas a
        JOIN turmas_escola t ON a.turma_id = t.id
        WHERE a.professor_id = ? AND a.status = 'publicada' AND a.data_inicio >= NOW()
        ORDER BY a.data_inicio ASC LIMIT 5";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $professor_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $proximas_avaliacoes[] = $row;
}
$stmt->close();

// Buscar avaliações pendentes de correção
$avaliacoes_pendentes = [];
$sql = "SELECT a.id, a.titulo, t.nome as turma_nome, 
        (SELECT COUNT(*) FROM avaliacoes_respostas WHERE avaliacao_id = a.id AND corrigida = 0) as total_para_corrigir
        FROM avaliacoes_provas a
        JOIN turmas_escola t ON a.turma_id = t.id
        WHERE a.professor_id = ? AND a.status = 'encerrada'
        HAVING total_para_corrigir > 0
        ORDER BY a.data_inicio DESC LIMIT 5";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $professor_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $avaliacoes_pendentes[] = $row;
}
$stmt->close();

// Buscar todas as turmas do professor
$todas_turmas = [];
$sql = "SELECT t.*, c.nome as curso_nome, c.carga_horaria,
        (SELECT COUNT(*) FROM matriculas m WHERE m.turma_id = t.id AND m.status = 'ativa') as total_alunos
        FROM turmas_escola t
        JOIN cursos c ON t.curso_id = c.id
        WHERE t.professor_id = ? AND t.status IN ('ativa', 'em_andamento')
        ORDER BY t.nome";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $professor_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $todas_turmas[] = $row;
}
$stmt->close();

// Estatísticas
$total_turmas = count($turmas);
$total_provas = 0;
$result = $conn->query("SELECT COUNT(*) as total FROM avaliacoes_provas WHERE professor_id = $professor_id");
if ($result) {
    $total_provas = $result->fetch_assoc()['total'];
}

$total_questoes = 0;
$result = $conn->query("SELECT COUNT(*) as total FROM avaliacoes_questoes q 
                        JOIN avaliacoes_provas a ON q.avaliacao_id = a.id 
                        WHERE a.professor_id = $professor_id");
if ($result) {
    $total_questoes = $result->fetch_assoc()['total'];
}

$total_alunos = 0;
foreach ($turmas as $t) {
    $total_alunos += $t['total_alunos'];
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Professor - IPESP Escola de Elétrica</title>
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
        .btn-sair { background: rgba(255,255,255,0.2); color: white; border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer; text-decoration: none; font-size: 13px; }
        
        .container { max-width: 1400px; margin: 20px auto; padding: 0 20px; }
        
        .welcome-card {
            background: white;
            border-radius: 10px;
            padding: 15px 20px;
            margin-bottom: 25px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
            border-left: 4px solid #059669;
        }
        
        .welcome-card h2 { font-size: 18px; margin-bottom: 5px; color: #1f2937; }
        .welcome-card p { font-size: 13px; color: #6b7280; }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 25px;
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
        }
        
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        
        .stat-info h3 { font-size: 11px; color: #6b7280; margin-bottom: 5px; text-transform: uppercase; }
        .stat-info .value { font-size: 22px; font-weight: bold; color: #1f2937; }
        .stat-icon { width: 45px; height: 45px; background: #d1fae5; border-radius: 10px; display: flex; align-items: center; justify-content: center; }
        .stat-icon i { font-size: 24px; color: #059669; }
        
        .section-title {
            font-size: 18px;
            margin-bottom: 15px;
            color: #1f2937;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .section-title i { color: #059669; font-size: 20px; }
        
        .grid-2cols {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        }
        
        .card h3 {
            font-size: 16px;
            margin-bottom: 15px;
            color: #1f2937;
            border-bottom: 2px solid #e5e7eb;
            padding-bottom: 10px;
        }
        
        .table-responsive { overflow-x: auto; }
        .table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        .table th, .table td {
            padding: 10px;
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
        .badge-ativa { background: #d1fae5; color: #065f46; }
        .badge-pendente { background: #fef3c7; color: #d97706; }
        
        .btn-pequeno {
            padding: 5px 10px;
            background: #059669;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 11px;
            text-decoration: none;
            display: inline-block;
            margin: 2px;
        }
        .btn-pequeno:hover { background: #047857; }
        
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-top: 20px;
        }
        
        .card-modulo {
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
        
        .card-modulo:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.1); }
        .card-modulo i { font-size: 32px; color: #059669; margin-bottom: 10px; display: block; }
        .card-modulo h3 { font-size: 14px; margin-bottom: 5px; font-weight: 600; }
        .card-modulo p { font-size: 11px; color: #6b7280; }
        
        .btn-criar {
            background: #059669;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        .btn-criar:hover { background: #047857; }
        
        @media (max-width: 1024px) {
            .stats-grid, .cards-grid, .grid-2cols { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 768px) {
            .stats-grid, .cards-grid, .grid-2cols { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-chalkboard-teacher"></i> IPESP - Professor</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['user_nome'], 0, 2)); ?></div>
            <span><?php echo htmlspecialchars($_SESSION['user_nome']); ?></span>
            <a href="logout.php" class="btn-sair"><i class="fas fa-sign-out-alt"></i> Sair</a>
        </div>
    </div>
    
    <div class="container">
        <div class="welcome-card">
            <h2><i class="fas fa-greeting"></i> Bem-vindo, Professor <?php echo htmlspecialchars($_SESSION['user_nome']); ?>!</h2>
            <p>Hoje é <?php echo date('d/m/Y H:i'); ?> - Gerencie suas turmas, crie avaliações e acompanhe o desempenho dos alunos.</p>
        </div>
        
        <!-- Estatísticas -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-info"><h3>Minhas Turmas</h3><div class="value"><?php echo $total_turmas; ?></div></div>
                <div class="stat-icon"><i class="fas fa-chalkboard"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info"><h3>Total Alunos</h3><div class="value"><?php echo $total_alunos; ?></div></div>
                <div class="stat-icon"><i class="fas fa-users"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info"><h3>Avaliações</h3><div class="value"><?php echo $total_provas; ?></div></div>
                <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info"><h3>Questões</h3><div class="value"><?php echo $total_questoes; ?></div></div>
                <div class="stat-icon"><i class="fas fa-question-circle"></i></div>
            </div>
        </div>
        
        <!-- Grid 2 colunas: Próximas Avaliações e Pendentes -->
        <div class="grid-2cols">
            <!-- Próximas Avaliações -->
            <div class="card">
                <h3><i class="fas fa-calendar-alt"></i> Próximas Avaliações</h3>
                <?php if (!empty($proximas_avaliacoes)): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead><tr><th>Avaliação</th><th>Turma</th><th>Data</th><th>Questões</th><th>Ações</th></tr></thead>
                            <tbody>
                                <?php foreach ($proximas_avaliacoes as $avaliacao): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($avaliacao['titulo']); ?></strong></td>
                                        <td><?php echo $avaliacao['turma_nome']; ?></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($avaliacao['data_inicio'])); ?></td>
                                        <td><?php echo $avaliacao['total_questoes']; ?></td>
                                        <td><a href="editar_avaliacao.php?id=<?php echo $avaliacao['id']; ?>" class="btn-pequeno"><i class="fas fa-edit"></i> Editar</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="color: #6b7280; text-align: center; padding: 20px;">Nenhuma avaliação programada.</p>
                <?php endif; ?>
            </div>
            
            <!-- Avaliações Pendentes de Correção -->
            <div class="card">
                <h3><i class="fas fa-clock"></i> Pendentes de Correção</h3>
                <?php if (!empty($avaliacoes_pendentes)): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead><td>Avaliação</th><th>Turma</th><th>Para Corrigir</th><th>Ações</th></tr></thead>
                            <tbody>
                                <?php foreach ($avaliacoes_pendentes as $avaliacao): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($avaliacao['titulo']); ?></strong></td>
                                        <td><?php echo $avaliacao['turma_nome']; ?></td>
                                        <td><span class="badge" style="background:#fef3c7;color:#d97706;"><?php echo $avaliacao['total_para_corrigir']; ?> respostas</span></td>
                                        <td><a href="corrigir_prova.php?id=<?php echo $avaliacao['id']; ?>" class="btn-pequeno"><i class="fas fa-check-double"></i> Corrigir</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="color: #6b7280; text-align: center; padding: 20px;">Nenhuma avaliação pendente de correção.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Minhas Turmas -->
        <div class="section-title">
            <i class="fas fa-chalkboard"></i>
            <span>Minhas Turmas</span>
            <a href="criar_avaliacao.php" class="btn-criar" style="margin-left: auto;"><i class="fas fa-plus"></i> Nova Avaliação</a>
        </div>
        
        <div class="table-responsive" style="margin-bottom: 25px;">
            <?php if (!empty($todas_turmas)): ?>
                <table class="table">
                    <thead>
                        <tr><th>Turma</th><th>Curso</th><th>Carga Horária</th><th>Alunos</th><th>Status</th><th>Ações</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($todas_turmas as $turma): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($turma['nome']); ?></strong><br><small><?php echo $turma['codigo_turma']; ?></small></td>
                            <td><?php echo htmlspecialchars($turma['curso_nome']); ?></td>
                            <td><?php echo $turma['carga_horaria']; ?>h</td>
                            <td><?php echo $turma['total_alunos']; ?> alunos</div></td>
                            <td><span class="badge badge-ativa">Ativa</span></td>
                            <td>
                                <a href="turma_detalhes.php?id=<?php echo $turma['id']; ?>" class="btn-pequeno"><i class="fas fa-eye"></i> Ver</a>
                                <a href="lancar_frequencia.php?turma=<?php echo $turma['id']; ?>" class="btn-pequeno"><i class="fas fa-calendar-check"></i> Frequência</a>
                                <a href="lancar_notas.php?turma=<?php echo $turma['id']; ?>" class="btn-pequeno"><i class="fas fa-edit"></i> Notas</a>
                                <a href="criar_avaliacao.php?turma=<?php echo $turma['id']; ?>" class="btn-pequeno"><i class="fas fa-plus"></i> Prova</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div style="background: white; padding: 40px; text-align: center; border-radius: 10px; color: #6b7280;">
                    <i class="fas fa-chalkboard" style="font-size: 48px; margin-bottom: 15px; opacity: 0.5;"></i>
                    <p>Você não possui turmas atribuídas.</p>
                    <p style="font-size: 12px; margin-top: 10px;">Entre em contato com o coordenador para ser atribuído a uma turma.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Módulos Rápidos -->
        <div class="section-title">
            <i class="fas fa-th-large"></i>
            <span>Ações Rápidas</span>
        </div>
        
        <div class="cards-grid">
            <a href="criar_avaliacao.php" class="card-modulo">
                <i class="fas fa-plus-circle"></i>
                <h3>Criar Avaliação</h3>
                <p>Nova prova, trabalho ou quiz</p>
            </a>
            <a href="minhas_avaliacoes.php" class="card-modulo">
                <i class="fas fa-file-alt"></i>
                <h3>Minhas Avaliações</h3>
                <p>Gerenciar provas criadas</p>
            </a>
            <a href="banco_questoes.php" class="card-modulo">
                <i class="fas fa-database"></i>
                <h3>Banco de Questões</h3>
                <p>Gerenciar questões</p>
            </a>
            <a href="relatorios_professor.php" class="card-modulo">
                <i class="fas fa-chart-line"></i>
                <h3>Relatórios</h3>
                <p>Desempenho das turmas</p>
            </a>
        </div>
    </div>
</body>
</html>