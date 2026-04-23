<?php
// arquivo: gerenciar_alunos.php
// Gerenciar alunos da Escola de Elétrica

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

// Processar ações
$acao = $_GET['acao'] ?? '';
$id = $_GET['id'] ?? 0;

// Excluir aluno
if ($acao == 'excluir' && $id > 0) {
    $stmt = $conn->prepare("DELETE FROM alunos WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $mensagem = "Aluno excluído com sucesso!";
    } else {
        $erro = "Erro ao excluir aluno: " . $conn->error;
    }
    $stmt->close();
}

// Ativar/Desativar aluno
if ($acao == 'toggle' && $id > 0) {
    $stmt = $conn->prepare("UPDATE alunos SET ativo = NOT ativo WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $mensagem = "Status do aluno alterado com sucesso!";
    } else {
        $erro = "Erro ao alterar status: " . $conn->error;
    }
    $stmt->close();
}

// Processar formulário de cadastro/edição
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_editar = $_POST['id'] ?? 0;
    $nome = $_POST['nome'] ?? '';
    $cpf = $_POST['cpf'] ?? '';
    $rg = $_POST['rg'] ?? '';
    $data_nascimento = $_POST['data_nascimento'] ?? '';
    $email = $_POST['email'] ?? '';
    $telefone = $_POST['telefone'] ?? '';
    $celular = $_POST['celular'] ?? '';
    $empresa_id = $_POST['empresa_id'] ?? null;
    $cargo = $_POST['cargo'] ?? '';
    $endereco = $_POST['endereco'] ?? '';
    $cidade = $_POST['cidade'] ?? '';
    $estado = $_POST['estado'] ?? '';
    $cep = $_POST['cep'] ?? '';
    $status = $_POST['status'] ?? 'ativo';
    $data_matricula = $_POST['data_matricula'] ?? date('Y-m-d');
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    
    // Validar campos obrigatórios
    if (empty($nome) || empty($cpf) || empty($email)) {
        $erro = "Preencha todos os campos obrigatórios!";
    } else {
        // Gerar matrícula automática se for novo aluno
        $matricula = $_POST['matricula'] ?? '';
        if (empty($matricula) && $id_editar == 0) {
            $ano = date('Y');
            $ultimo = $conn->query("SELECT MAX(CAST(SUBSTRING(matricula, 5) AS UNSIGNED)) as ultimo FROM alunos WHERE matricula LIKE 'MAT$ano%'");
            $ultimo_num = $ultimo->fetch_assoc()['ultimo'] ?? 0;
            $novo_num = str_pad($ultimo_num + 1, 4, '0', STR_PAD_LEFT);
            $matricula = "MAT{$ano}{$novo_num}";
        }
        
        if ($id_editar > 0) {
            // Editar aluno existente
            $sql = "UPDATE alunos SET 
                        nome = ?, matricula = ?, cpf = ?, rg = ?, data_nascimento = ?, 
                        email = ?, telefone = ?, celular = ?, empresa_id = ?, cargo = ?, 
                        endereco = ?, cidade = ?, estado = ?, cep = ?, status = ?, 
                        data_matricula = ?, ativo = ? 
                    WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssssssisssssssi", 
                $nome, $matricula, $cpf, $rg, $data_nascimento,
                $email, $telefone, $celular, $empresa_id, $cargo,
                $endereco, $cidade, $estado, $cep, $status,
                $data_matricula, $ativo, $id_editar
            );
            
            if ($stmt->execute()) {
                $mensagem = "Aluno atualizado com sucesso!";
            } else {
                $erro = "Erro ao atualizar: " . $conn->error;
            }
            $stmt->close();
        } else {
            // Verificar se CPF já existe
            $check = $conn->prepare("SELECT id FROM alunos WHERE cpf = ?");
            $check->bind_param("s", $cpf);
            $check->execute();
            $result = $check->get_result();
            
            if ($result->num_rows > 0) {
                $erro = "Este CPF já está cadastrado!";
            } else {
                // Inserir novo aluno
                $sql = "INSERT INTO alunos (nome, matricula, cpf, rg, data_nascimento, email, telefone, celular, 
                        empresa_id, cargo, endereco, cidade, estado, cep, status, data_matricula, ativo, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssssssisssssss", 
                    $nome, $matricula, $cpf, $rg, $data_nascimento,
                    $email, $telefone, $celular, $empresa_id, $cargo,
                    $endereco, $cidade, $estado, $cep, $status, $data_matricula
                );
                
                if ($stmt->execute()) {
                    $mensagem = "Aluno cadastrado com sucesso! Matrícula: $matricula";
                } else {
                    $erro = "Erro ao cadastrar: " . $conn->error;
                }
                $stmt->close();
            }
            $check->close();
        }
    }
}

// Buscar aluno para edição
$aluno_editar = null;
if ($acao == 'editar' && $id > 0) {
    $stmt = $conn->prepare("SELECT * FROM alunos WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $aluno_editar = $result->fetch_assoc();
    $stmt->close();
}

// Buscar empresas para o select
$empresas = [];
$result = $conn->query("SELECT id, nome_empresa FROM empresas_parceiras WHERE ativo = 1 ORDER BY nome_empresa");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $empresas[] = $row;
    }
}

// Buscar todos os alunos
$alunos = [];
$busca = $_GET['busca'] ?? '';
if ($busca) {
    $stmt = $conn->prepare("SELECT a.*, e.nome_empresa 
                            FROM alunos a 
                            LEFT JOIN empresas_parceiras e ON a.empresa_id = e.id 
                            WHERE a.nome LIKE ? OR a.cpf LIKE ? OR a.matricula LIKE ? 
                            ORDER BY a.id DESC");
    $busca_param = "%$busca%";
    $stmt->bind_param("sss", $busca_param, $busca_param, $busca_param);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("SELECT a.*, e.nome_empresa 
                            FROM alunos a 
                            LEFT JOIN empresas_parceiras e ON a.empresa_id = e.id 
                            ORDER BY a.id DESC");
}

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $alunos[] = $row;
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
    <title>Gerenciar Alunos - HOSTIPESP Escola de Elétrica</title>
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
        select.form-control { cursor: pointer; }
        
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
        .btn-success { background: #10b981; color: white; }
        .btn-success:hover { background: #059669; }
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
        .badge-inativo { background: #fee2e2; color: #dc2626; }
        .badge-matriculado { background: #dbeafe; color: #1e40af; }
        .badge-trancado { background: #fef3c7; color: #d97706; }
        .badge-formado { background: #d1fae5; color: #065f46; }
        .badge-cancelado { background: #fee2e2; color: #dc2626; }
        
        .acoes { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn-icon { padding: 6px 12px; font-size: 12px; }
        
        .search-box { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .search-box input { flex: 1; max-width: 400px; }
        
        .empty-state { text-align: center; padding: 40px; color: #6b7280; }
        .empty-state i { font-size: 48px; margin-bottom: 15px; opacity: 0.5; }
        
        .status-select { min-width: 120px; }
        
        .empresa-badge {
            background: #e0e7ff;
            color: #4338ca;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            display: inline-block;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-user-graduate"></i> Gerenciar Alunos</h1>
        <div class="user-info">
            <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['user_nome'], 0, 2)); ?></div>
            <span><?php echo htmlspecialchars($_SESSION['user_nome']); ?></span>
            <a href="dashboard_admin.php" class="btn-voltar"><i class="fas fa-arrow-left"></i> Voltar</a>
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
        
        <!-- Formulário de Cadastro/Edição -->
        <div class="card">
            <h2><i class="fas <?php echo $aluno_editar ? 'fa-edit' : 'fa-user-plus'; ?>"></i> <?php echo $aluno_editar ? 'Editar Aluno' : 'Novo Aluno'; ?></h2>
            <form method="POST" action="">
                <?php if ($aluno_editar): ?>
                    <input type="hidden" name="id" value="<?php echo $aluno_editar['id']; ?>">
                    <input type="hidden" name="matricula" value="<?php echo $aluno_editar['matricula']; ?>">
                <?php endif; ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Nome Completo *</label>
                        <input type="text" name="nome" class="form-control" required value="<?php echo $aluno_editar ? htmlspecialchars($aluno_editar['nome']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-id-card"></i> CPF *</label>
                        <input type="text" name="cpf" class="form-control" required value="<?php echo $aluno_editar ? htmlspecialchars($aluno_editar['cpf']) : ''; ?>" placeholder="111.111.111-11">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-id-card"></i> RG</label>
                        <input type="text" name="rg" class="form-control" value="<?php echo $aluno_editar ? htmlspecialchars($aluno_editar['rg']) : ''; ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i> Data de Nascimento</label>
                        <input type="date" name="data_nascimento" class="form-control" value="<?php echo $aluno_editar ? $aluno_editar['data_nascimento'] : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> E-mail *</label>
                        <input type="email" name="email" class="form-control" required value="<?php echo $aluno_editar ? htmlspecialchars($aluno_editar['email']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Telefone</label>
                        <input type="text" name="telefone" class="form-control" value="<?php echo $aluno_editar ? htmlspecialchars($aluno_editar['telefone']) : ''; ?>" placeholder="(11) 9999-9999">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-mobile-alt"></i> Celular</label>
                        <input type="text" name="celular" class="form-control" value="<?php echo $aluno_editar ? htmlspecialchars($aluno_editar['celular']) : ''; ?>" placeholder="(11) 99999-9999">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-building"></i> Empresa</label>
                        <select name="empresa_id" class="form-control">
                            <option value="">Selecione uma empresa</option>
                            <?php foreach ($empresas as $empresa): ?>
                                <option value="<?php echo $empresa['id']; ?>" <?php echo ($aluno_editar && $aluno_editar['empresa_id'] == $empresa['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($empresa['nome_empresa']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-briefcase"></i> Cargo</label>
                        <input type="text" name="cargo" class="form-control" value="<?php echo $aluno_editar ? htmlspecialchars($aluno_editar['cargo']) : ''; ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-home"></i> Endereço</label>
                    <textarea name="endereco" class="form-control" rows="2" placeholder="Rua, número, bairro"><?php echo $aluno_editar ? htmlspecialchars($aluno_editar['endereco']) : ''; ?></textarea>
                </div>
                
                <div class="form-row-2">
                    <div class="form-group">
                        <label><i class="fas fa-city"></i> Cidade</label>
                        <input type="text" name="cidade" class="form-control" value="<?php echo $aluno_editar ? htmlspecialchars($aluno_editar['cidade']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> Estado</label>
                        <select name="estado" class="form-control">
                            <option value="">Selecione</option>
                            <option value="SP" <?php echo ($aluno_editar && $aluno_editar['estado'] == 'SP') ? 'selected' : ''; ?>>São Paulo</option>
                            <option value="RJ" <?php echo ($aluno_editar && $aluno_editar['estado'] == 'RJ') ? 'selected' : ''; ?>>Rio de Janeiro</option>
                            <option value="MG" <?php echo ($aluno_editar && $aluno_editar['estado'] == 'MG') ? 'selected' : ''; ?>>Minas Gerais</option>
                            <option value="ES" <?php echo ($aluno_editar && $aluno_editar['estado'] == 'ES') ? 'selected' : ''; ?>>Espírito Santo</option>
                            <option value="PR" <?php echo ($aluno_editar && $aluno_editar['estado'] == 'PR') ? 'selected' : ''; ?>>Paraná</option>
                            <option value="SC" <?php echo ($aluno_editar && $aluno_editar['estado'] == 'SC') ? 'selected' : ''; ?>>Santa Catarina</option>
                            <option value="RS" <?php echo ($aluno_editar && $aluno_editar['estado'] == 'RS') ? 'selected' : ''; ?>>Rio Grande do Sul</option>
                            <option value="DF" <?php echo ($aluno_editar && $aluno_editar['estado'] == 'DF') ? 'selected' : ''; ?>>Distrito Federal</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row-2">
                    <div class="form-group">
                        <label><i class="fas fa-mail-bulk"></i> CEP</label>
                        <input type="text" name="cep" class="form-control" value="<?php echo $aluno_editar ? htmlspecialchars($aluno_editar['cep']) : ''; ?>" placeholder="00000-000">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-calendar-alt"></i> Data da Matrícula</label>
                        <input type="date" name="data_matricula" class="form-control" value="<?php echo $aluno_editar ? $aluno_editar['data_matricula'] : date('Y-m-d'); ?>">
                    </div>
                </div>
                
                <div class="form-row-2">
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Status</label>
                        <select name="status" class="form-control">
                            <option value="ativo" <?php echo ($aluno_editar && $aluno_editar['status'] == 'ativo') ? 'selected' : ''; ?>>✅ Ativo</option>
                            <option value="matriculado" <?php echo ($aluno_editar && $aluno_editar['status'] == 'matriculado') ? 'selected' : ''; ?>>📚 Matriculado</option>
                            <option value="trancado" <?php echo ($aluno_editar && $aluno_editar['status'] == 'trancado') ? 'selected' : ''; ?>>⏸️ Trancado</option>
                            <option value="formado" <?php echo ($aluno_editar && $aluno_editar['status'] == 'formado') ? 'selected' : ''; ?>>🎓 Formado</option>
                            <option value="cancelado" <?php echo ($aluno_editar && $aluno_editar['status'] == 'cancelado') ? 'selected' : ''; ?>>❌ Cancelado</option>
                        </select>
                    </div>
                    <?php if ($aluno_editar): ?>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="ativo" value="1" <?php echo $aluno_editar['ativo'] ? 'checked' : ''; ?>>
                            <i class="fas fa-check-circle"></i> Aluno Ativo no Sistema
                        </label>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div style="margin-top: 20px;">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?php echo $aluno_editar ? 'Atualizar' : 'Cadastrar'; ?></button>
                    <?php if ($aluno_editar): ?>
                        <a href="gerenciar_alunos.php" class="btn btn-secondary"><i class="fas fa-times"></i> Cancelar</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Lista de Alunos -->
        <div class="card">
            <h2><i class="fas fa-list"></i> Lista de Alunos</h2>
            
            <div class="search-box">
                <form method="GET" action="" style="display: flex; gap: 10px; width: 100%;">
                    <input type="text" name="busca" class="form-control" placeholder="🔍 Buscar por nome, CPF ou matrícula..." value="<?php echo htmlspecialchars($busca); ?>">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Buscar</button>
                    <?php if ($busca): ?>
                        <a href="gerenciar_alunos.php" class="btn btn-secondary"><i class="fas fa-eraser"></i> Limpar</a>
                    <?php endif; ?>
                </form>
            </div>
            
            <div class="table-responsive">
                <?php if (!empty($alunos)): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Matrícula</th>
                                <th>Nome</th>
                                <th>CPF</th>
                                <th>E-mail</th>
                                <th>Empresa</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($alunos as $aluno): ?>
                                <tr>
                                    <td><?php echo $aluno['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($aluno['matricula']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($aluno['nome']); ?></td>
                                    <td><?php echo htmlspecialchars($aluno['cpf']); ?></td>
                                    <td><?php echo htmlspecialchars($aluno['email']); ?></td>
                                    <td>
                                        <?php if ($aluno['nome_empresa']): ?>
                                            <span class="empresa-badge"><?php echo htmlspecialchars($aluno['nome_empresa']); ?></span>
                                        <?php else: ?>
                                            <span style="color: #9ca3af;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo $aluno['status']; ?>">
                                            <?php 
                                                $status_icones = [
                                                    'ativo' => '✅ Ativo',
                                                    'matriculado' => '📚 Matriculado',
                                                    'trancado' => '⏸️ Trancado',
                                                    'formado' => '🎓 Formado',
                                                    'cancelado' => '❌ Cancelado'
                                                ];
                                                echo $status_icones[$aluno['status']] ?? $aluno['status'];
                                            ?>
                                        </span>
                                    </td>
                                    <td class="acoes">
                                        <a href="?acao=editar&id=<?php echo $aluno['id']; ?>" class="btn btn-warning btn-icon" title="Editar">
                                            <i class="fas fa-edit"></i> Editar
                                        </a>
                                        <a href="?acao=toggle&id=<?php echo $aluno['id']; ?>" class="btn btn-secondary btn-icon" title="<?php echo $aluno['ativo'] ? 'Desativar' : 'Ativar'; ?>" onclick="return confirm('Tem certeza que deseja <?php echo $aluno['ativo'] ? 'desativar' : 'ativar'; ?> este aluno?')">
                                            <i class="fas <?php echo $aluno['ativo'] ? 'fa-ban' : 'fa-check-circle'; ?>"></i> <?php echo $aluno['ativo'] ? 'Desativar' : 'Ativar'; ?>
                                        </a>
                                        <a href="detalhes_aluno.php?id=<?php echo $aluno['id']; ?>" class="btn btn-info btn-icon" title="Detalhes">
                                            <i class="fas fa-eye"></i> Ver
                                        </a>
                                        <a href="?acao=excluir&id=<?php echo $aluno['id']; ?>" class="btn btn-danger btn-icon" title="Excluir" onclick="return confirm('Tem certeza que deseja excluir este aluno? Esta ação não pode ser desfeita!')">
                                            <i class="fas fa-trash"></i> Excluir
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-user-graduate"></i>
                        <p>Nenhum aluno cadastrado ainda.</p>
                        <a href="#formulario" class="btn btn-primary" style="margin-top: 15px;" onclick="document.querySelector('.card:first-child').scrollIntoView({behavior: 'smooth'});"><i class="fas fa-user-plus"></i> Cadastrar primeiro aluno</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // Máscara para CPF
        function mascaraCPF(cpf) {
            cpf = cpf.replace(/\D/g, '');
            cpf = cpf.replace(/(\d{3})(\d)/, '$1.$2');
            cpf = cpf.replace(/(\d{3})(\d)/, '$1.$2');
            cpf = cpf.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
            return cpf;
        }
        
        // Máscara para telefone
        function mascaraTelefone(telefone) {
            telefone = telefone.replace(/\D/g, '');
            if (telefone.length <= 10) {
                telefone = telefone.replace(/(\d{2})(\d{4})(\d{4})/, '($1) $2-$3');
            } else {
                telefone = telefone.replace(/(\d{2})(\d{5})(\d{4})/, '($1) $2-$3');
            }
            return telefone;
        }
        
        // Aplicar máscaras aos campos
        document.addEventListener('DOMContentLoaded', function() {
            const cpfInput = document.querySelector('input[name="cpf"]');
            const telefoneInput = document.querySelector('input[name="telefone"]');
            const celularInput = document.querySelector('input[name="celular"]');
            
            if (cpfInput) {
                cpfInput.addEventListener('blur', function() {
                    this.value = mascaraCPF(this.value);
                });
            }
            
            if (telefoneInput) {
                telefoneInput.addEventListener('blur', function() {
                    this.value = mascaraTelefone(this.value);
                });
            }
            
            if (celularInput) {
                celularInput.addEventListener('blur', function() {
                    this.value = mascaraTelefone(this.value);
                });
            }
        });
    </script>
</body>
</html>