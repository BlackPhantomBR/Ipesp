<?php
// arquivo: gerenciar_empresas.php
// Gerenciar empresas parceiras da Escola de Elétrica

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Verificar se está logado e tem permissão (admin)
if (!isset($_SESSION['user_id']) || $_SESSION['user_tipo'] !== 'admin') {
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

// Excluir empresa
if ($acao == 'excluir' && $id > 0) {
    // Verificar se existem alunos vinculados
    $check_alunos = $conn->prepare("SELECT COUNT(*) as total FROM alunos WHERE empresa_id = ?");
    $check_alunos->bind_param("i", $id);
    $check_alunos->execute();
    $result_alunos = $check_alunos->get_result();
    $alunos = $result_alunos->fetch_assoc();
    
    // Verificar se existem turmas vinculadas
    $check_turmas = $conn->prepare("SELECT COUNT(*) as total FROM turmas_escola WHERE empresa_id = ?");
    $check_turmas->bind_param("i", $id);
    $check_turmas->execute();
    $result_turmas = $check_turmas->get_result();
    $turmas = $result_turmas->fetch_assoc();
    
    if ($alunos['total'] > 0 || $turmas['total'] > 0) {
        $erro = "Não é possível excluir esta empresa pois existem " . $alunos['total'] . " aluno(s) e " . $turmas['total'] . " turma(s) vinculada(s).";
    } else {
        $stmt = $conn->prepare("DELETE FROM empresas_parceiras WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $mensagem = "Empresa excluída com sucesso!";
        } else {
            $erro = "Erro ao excluir empresa: " . $conn->error;
        }
        $stmt->close();
    }
    $check_alunos->close();
    $check_turmas->close();
}

// Ativar/Desativar empresa
if ($acao == 'toggle' && $id > 0) {
    $stmt = $conn->prepare("UPDATE empresas_parceiras SET ativo = NOT ativo WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $mensagem = "Status da empresa alterado com sucesso!";
    } else {
        $erro = "Erro ao alterar status: " . $conn->error;
    }
    $stmt->close();
}

// Processar formulário de cadastro/edição
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_editar = $_POST['id'] ?? 0;
    $nome_empresa = $_POST['nome_empresa'] ?? '';
    $cnpj = $_POST['cnpj'] ?? '';
    $email = $_POST['email'] ?? '';
    $telefone = $_POST['telefone'] ?? '';
    $contato_nome = $_POST['contato_nome'] ?? '';
    $contato_cargo = $_POST['contato_cargo'] ?? '';
    $endereco = $_POST['endereco'] ?? '';
    $cidade = $_POST['cidade'] ?? '';
    $estado = $_POST['estado'] ?? '';
    $cep = $_POST['cep'] ?? '';
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    
    // Validar campos obrigatórios
    if (empty($nome_empresa) || empty($cnpj)) {
        $erro = "Preencha todos os campos obrigatórios!";
    } else {
        // Limpar CNPJ
        $cnpj_limpo = preg_replace('/[^0-9]/', '', $cnpj);
        
        if ($id_editar > 0) {
            // Editar empresa existente
            $sql = "UPDATE empresas_parceiras SET 
                        nome_empresa = ?, cnpj = ?, email = ?, telefone = ?,
                        contato_nome = ?, contato_cargo = ?, endereco = ?, 
                        cidade = ?, estado = ?, cep = ?, ativo = ?
                    WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssssssssssi", 
                $nome_empresa, $cnpj_limpo, $email, $telefone,
                $contato_nome, $contato_cargo, $endereco,
                $cidade, $estado, $cep, $ativo, $id_editar
            );
            
            if ($stmt->execute()) {
                $mensagem = "Empresa atualizada com sucesso!";
            } else {
                $erro = "Erro ao atualizar: " . $conn->error;
            }
            $stmt->close();
        } else {
            // Verificar se CNPJ já existe
            $check = $conn->prepare("SELECT id FROM empresas_parceiras WHERE cnpj = ?");
            $check->bind_param("s", $cnpj_limpo);
            $check->execute();
            $result = $check->get_result();
            
            if ($result->num_rows > 0) {
                $erro = "Este CNPJ já está cadastrado!";
            } else {
                // Inserir nova empresa
                $sql = "INSERT INTO empresas_parceiras (nome_empresa, cnpj, email, telefone,
                        contato_nome, contato_cargo, endereco, cidade, estado, cep, ativo, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssssssss", 
                    $nome_empresa, $cnpj_limpo, $email, $telefone,
                    $contato_nome, $contato_cargo, $endereco,
                    $cidade, $estado, $cep
                );
                
                if ($stmt->execute()) {
                    $mensagem = "Empresa cadastrada com sucesso!";
                } else {
                    $erro = "Erro ao cadastrar: " . $conn->error;
                }
                $stmt->close();
            }
            $check->close();
        }
    }
}

// Buscar empresa para edição
$empresa_editar = null;
if ($acao == 'editar' && $id > 0) {
    $stmt = $conn->prepare("SELECT * FROM empresas_parceiras WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $empresa_editar = $result->fetch_assoc();
    $stmt->close();
}

// Buscar todas as empresas
$empresas = [];
$busca = $_GET['busca'] ?? '';

if ($busca) {
    $stmt = $conn->prepare("SELECT e.*,
                            (SELECT COUNT(*) FROM alunos WHERE empresa_id = e.id) as total_alunos,
                            (SELECT COUNT(*) FROM turmas_escola WHERE empresa_id = e.id) as total_turmas
                            FROM empresas_parceiras e
                            WHERE e.nome_empresa LIKE ? OR e.cnpj LIKE ? OR e.contato_nome LIKE ?
                            ORDER BY e.nome_empresa ASC");
    $busca_param = "%$busca%";
    $stmt->bind_param("sss", $busca_param, $busca_param, $busca_param);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("SELECT e.*,
                            (SELECT COUNT(*) FROM alunos WHERE empresa_id = e.id) as total_alunos,
                            (SELECT COUNT(*) FROM turmas_escola WHERE empresa_id = e.id) as total_turmas
                            FROM empresas_parceiras e
                            ORDER BY e.nome_empresa ASC");
}

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $empresas[] = $row;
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
    <title>Gerenciar Empresas - HOSTIPESP Escola de Elétrica</title>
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
        
        .stats-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            margin: 2px;
        }
        .stats-alunos { background: #dbeafe; color: #1e40af; }
        .stats-turmas { background: #e0e7ff; color: #4338ca; }
        
        .cnpj-text { font-family: monospace; font-size: 13px; }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-building"></i> Gerenciar Empresas Parceiras</h1>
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
        
        <!-- Informação -->
        <div class="info-card">
            <i class="fas fa-info-circle"></i>
            <strong>Empresas Parceiras:</strong> Gerencie as empresas que enviam colaboradores para treinamentos e cursos.
        </div>
        
        <!-- Formulário de Cadastro/Edição -->
        <div class="card">
            <h2><i class="fas <?php echo $empresa_editar ? 'fa-edit' : 'fa-plus-circle'; ?>"></i> <?php echo $empresa_editar ? 'Editar Empresa' : 'Nova Empresa'; ?></h2>
            <form method="POST" action="">
                <?php if ($empresa_editar): ?>
                    <input type="hidden" name="id" value="<?php echo $empresa_editar['id']; ?>">
                <?php endif; ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-building"></i> Nome da Empresa *</label>
                        <input type="text" name="nome_empresa" class="form-control" required value="<?php echo $empresa_editar ? htmlspecialchars($empresa_editar['nome_empresa']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-id-card"></i> CNPJ *</label>
                        <input type="text" name="cnpj" class="form-control cnpj-mask" required value="<?php echo $empresa_editar ? htmlspecialchars($empresa_editar['cnpj']) : ''; ?>" placeholder="00.000.000/0000-00">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> E-mail</label>
                        <input type="email" name="email" class="form-control" value="<?php echo $empresa_editar ? htmlspecialchars($empresa_editar['email']) : ''; ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Telefone</label>
                        <input type="text" name="telefone" class="form-control telefone-mask" value="<?php echo $empresa_editar ? htmlspecialchars($empresa_editar['telefone']) : ''; ?>" placeholder="(11) 9999-9999">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Nome do Contato</label>
                        <input type="text" name="contato_nome" class="form-control" value="<?php echo $empresa_editar ? htmlspecialchars($empresa_editar['contato_nome']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-briefcase"></i> Cargo do Contato</label>
                        <input type="text" name="contato_cargo" class="form-control" value="<?php echo $empresa_editar ? htmlspecialchars($empresa_editar['contato_cargo']) : ''; ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-map-marker-alt"></i> Endereço</label>
                    <input type="text" name="endereco" class="form-control" value="<?php echo $empresa_editar ? htmlspecialchars($empresa_editar['endereco']) : ''; ?>" placeholder="Rua, número, bairro">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-city"></i> Cidade</label>
                        <input type="text" name="cidade" class="form-control" value="<?php echo $empresa_editar ? htmlspecialchars($empresa_editar['cidade']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> Estado</label>
                        <select name="estado" class="form-control">
                            <option value="">Selecione</option>
                            <option value="SP" <?php echo ($empresa_editar && $empresa_editar['estado'] == 'SP') ? 'selected' : ''; ?>>São Paulo</option>
                            <option value="RJ" <?php echo ($empresa_editar && $empresa_editar['estado'] == 'RJ') ? 'selected' : ''; ?>>Rio de Janeiro</option>
                            <option value="MG" <?php echo ($empresa_editar && $empresa_editar['estado'] == 'MG') ? 'selected' : ''; ?>>Minas Gerais</option>
                            <option value="ES" <?php echo ($empresa_editar && $empresa_editar['estado'] == 'ES') ? 'selected' : ''; ?>>Espírito Santo</option>
                            <option value="PR" <?php echo ($empresa_editar && $empresa_editar['estado'] == 'PR') ? 'selected' : ''; ?>>Paraná</option>
                            <option value="SC" <?php echo ($empresa_editar && $empresa_editar['estado'] == 'SC') ? 'selected' : ''; ?>>Santa Catarina</option>
                            <option value="RS" <?php echo ($empresa_editar && $empresa_editar['estado'] == 'RS') ? 'selected' : ''; ?>>Rio Grande do Sul</option>
                            <option value="DF" <?php echo ($empresa_editar && $empresa_editar['estado'] == 'DF') ? 'selected' : ''; ?>>Distrito Federal</option>
                            <option value="BA" <?php echo ($empresa_editar && $empresa_editar['estado'] == 'BA') ? 'selected' : ''; ?>>Bahia</option>
                            <option value="PE" <?php echo ($empresa_editar && $empresa_editar['estado'] == 'PE') ? 'selected' : ''; ?>>Pernambuco</option>
                            <option value="CE" <?php echo ($empresa_editar && $empresa_editar['estado'] == 'CE') ? 'selected' : ''; ?>>Ceará</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-mail-bulk"></i> CEP</label>
                        <input type="text" name="cep" class="form-control cep-mask" value="<?php echo $empresa_editar ? htmlspecialchars($empresa_editar['cep']) : ''; ?>" placeholder="00000-000">
                    </div>
                </div>
                
                <?php if ($empresa_editar): ?>
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="ativo" value="1" <?php echo $empresa_editar['ativo'] ? 'checked' : ''; ?>>
                        <i class="fas fa-check-circle"></i> Empresa Ativa
                    </label>
                </div>
                <?php endif; ?>
                
                <div style="margin-top: 20px;">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?php echo $empresa_editar ? 'Atualizar' : 'Cadastrar'; ?></button>
                    <?php if ($empresa_editar): ?>
                        <a href="gerenciar_empresas.php" class="btn btn-secondary"><i class="fas fa-times"></i> Cancelar</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Lista de Empresas -->
        <div class="card">
            <h2><i class="fas fa-list"></i> Lista de Empresas Parceiras</h2>
            
            <div class="search-box">
                <form method="GET" action="" style="display: flex; gap: 10px; width: 100%;">
                    <input type="text" name="busca" class="form-control" placeholder="🔍 Buscar por nome da empresa, CNPJ ou contato..." value="<?php echo htmlspecialchars($busca); ?>">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Buscar</button>
                    <?php if ($busca): ?>
                        <a href="gerenciar_empresas.php" class="btn btn-secondary"><i class="fas fa-eraser"></i> Limpar</a>
                    <?php endif; ?>
                </form>
            </div>
            
            <div class="table-responsive">
                <?php if (!empty($empresas)): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Empresa</th>
                                <th>CNPJ</th>
                                <th>Contato</th>
                                <th>Telefone</th>
                                <th>Cidade/UF</th>
                                <th>Alunos</th>
                                <th>Turmas</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($empresas as $empresa): ?>
                                <tr>
                                    <td><?php echo $empresa['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($empresa['nome_empresa']); ?></strong><br>
                                        <small><?php echo htmlspecialchars($empresa['email'] ?? ''); ?></small>
                                    </td>
                                    <td><span class="cnpj-text"><?php echo htmlspecialchars($empresa['cnpj']); ?></span></td>
                                    <td>
                                        <?php if ($empresa['contato_nome']): ?>
                                            <strong><?php echo htmlspecialchars($empresa['contato_nome']); ?></strong><br>
                                            <small><?php echo htmlspecialchars($empresa['contato_cargo'] ?? ''); ?></small>
                                        <?php else: ?>
                                            <span style="color: #9ca3af;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($empresa['telefone']): ?>
                                            <i class="fas fa-phone"></i> <?php echo htmlspecialchars($empresa['telefone']); ?>
                                        <?php else: ?>
                                            <span style="color: #9ca3af;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($empresa['cidade'] ?? ''); ?>
                                        <?php if ($empresa['estado']): ?> - <?php echo $empresa['estado']; ?><?php endif; ?>
                                    </td>
                                    <td><span class="stats-badge stats-alunos"><i class="fas fa-user-graduate"></i> <?php echo $empresa['total_alunos']; ?></span></td>
                                    <td><span class="stats-badge stats-turmas"><i class="fas fa-chalkboard"></i> <?php echo $empresa['total_turmas']; ?></span></td>
                                    <td>
                                        <span class="badge <?php echo $empresa['ativo'] ? 'badge-ativo' : 'badge-inativo'; ?>">
                                            <?php echo $empresa['ativo'] ? '✅ Ativo' : '❌ Inativo'; ?>
                                        </span>
                                    </td>
                                    <td class="acoes">
                                        <a href="?acao=editar&id=<?php echo $empresa['id']; ?>" class="btn btn-warning btn-icon" title="Editar">
                                            <i class="fas fa-edit"></i> Editar
                                        </a>
                                        <a href="?acao=toggle&id=<?php echo $empresa['id']; ?>" class="btn btn-secondary btn-icon" title="<?php echo $empresa['ativo'] ? 'Desativar' : 'Ativar'; ?>" onclick="return confirm('Tem certeza que deseja <?php echo $empresa['ativo'] ? 'desativar' : 'ativar'; ?> esta empresa?')">
                                            <i class="fas <?php echo $empresa['ativo'] ? 'fa-ban' : 'fa-check-circle'; ?>"></i>
                                        </a>
                                        <a href="?acao=excluir&id=<?php echo $empresa['id']; ?>" class="btn btn-danger btn-icon" title="Excluir" onclick="return confirm('Tem certeza que deseja excluir esta empresa? Esta ação não pode ser desfeita!')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-building"></i>
                        <p>Nenhuma empresa cadastrada ainda.</p>
                        <a href="#formulario" class="btn btn-primary" style="margin-top: 15px;" onclick="document.querySelector('.card:first-of-type').scrollIntoView({behavior: 'smooth'});"><i class="fas fa-plus-circle"></i> Cadastrar primeira empresa</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // Máscaras para os campos
        function mascaraCNPJ(cnpj) {
            cnpj = cnpj.replace(/\D/g, '');
            cnpj = cnpj.replace(/^(\d{2})(\d)/, '$1.$2');
            cnpj = cnpj.replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3');
            cnpj = cnpj.replace(/\.(\d{3})(\d)/, '.$1/$2');
            cnpj = cnpj.replace(/(\d{4})(\d)/, '$1-$2');
            return cnpj;
        }
        
        function mascaraTelefone(telefone) {
            telefone = telefone.replace(/\D/g, '');
            if (telefone.length <= 10) {
                telefone = telefone.replace(/(\d{2})(\d{4})(\d{4})/, '($1) $2-$3');
            } else {
                telefone = telefone.replace(/(\d{2})(\d{5})(\d{4})/, '($1) $2-$3');
            }
            return telefone;
        }
        
        function mascaraCEP(cep) {
            cep = cep.replace(/\D/g, '');
            cep = cep.replace(/^(\d{5})(\d)/, '$1-$2');
            return cep;
        }
        
        // Aplicar máscaras
        document.addEventListener('DOMContentLoaded', function() {
            const cnpjInput = document.querySelector('input[name="cnpj"]');
            const telefoneInput = document.querySelector('input[name="telefone"]');
            const cepInput = document.querySelector('input[name="cep"]');
            
            if (cnpjInput) {
                cnpjInput.addEventListener('blur', function() {
                    this.value = mascaraCNPJ(this.value);
                });
            }
            
            if (telefoneInput) {
                telefoneInput.addEventListener('blur', function() {
                    this.value = mascaraTelefone(this.value);
                });
            }
            
            if (cepInput) {
                cepInput.addEventListener('blur', function() {
                    this.value = mascaraCEP(this.value);
                });
            }
        });
    </script>
</body>
</html>