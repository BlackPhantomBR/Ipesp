<?php
// arquivo: gerenciar_usuarios.php
// Gerenciar todos os usuários do sistema

// Ativar debug apenas para identificar erros
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Verificar se está logado e é admin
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

// Excluir usuário
if ($acao == 'excluir' && $id > 0) {
    // Não permitir excluir o próprio usuário
    if ($id == $_SESSION['user_id']) {
        $erro = "Você não pode excluir seu próprio usuário!";
    } else {
        $stmt = $conn->prepare("DELETE FROM usuarios_escola WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $mensagem = "Usuário excluído com sucesso!";
        } else {
            $erro = "Erro ao excluir usuário: " . $conn->error;
        }
        $stmt->close();
    }
}

// Ativar/Desativar usuário
if ($acao == 'toggle' && $id > 0) {
    $stmt = $conn->prepare("UPDATE usuarios_escola SET ativo = NOT ativo WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $mensagem = "Status do usuário alterado com sucesso!";
    } else {
        $erro = "Erro ao alterar status: " . $conn->error;
    }
    $stmt->close();
}

// Processar formulário de cadastro/edição
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_editar = $_POST['id'] ?? 0;
    $nome = $_POST['nome'] ?? '';
    $email = $_POST['email'] ?? '';
    $tipo_usuario = $_POST['tipo_usuario'] ?? '';
    $cpf = $_POST['cpf'] ?? '';
    $telefone = $_POST['telefone'] ?? '';
    $endereco = $_POST['endereco'] ?? '';
    $senha = $_POST['senha'] ?? '';
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    
    if (empty($nome) || empty($email) || empty($tipo_usuario)) {
        $erro = "Preencha todos os campos obrigatórios!";
    } else {
        if ($id_editar > 0) {
            // Editar usuário existente
            if (!empty($senha)) {
                $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
                $sql = "UPDATE usuarios_escola SET nome = ?, email = ?, tipo_usuario = ?, cpf = ?, telefone = ?, endereco = ?, senha = ?, ativo = ? WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssssssii", $nome, $email, $tipo_usuario, $cpf, $telefone, $endereco, $senha_hash, $ativo, $id_editar);
            } else {
                $sql = "UPDATE usuarios_escola SET nome = ?, email = ?, tipo_usuario = ?, cpf = ?, telefone = ?, endereco = ?, ativo = ? WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssssii", $nome, $email, $tipo_usuario, $cpf, $telefone, $endereco, $ativo, $id_editar);
            }
            
            if ($stmt->execute()) {
                $mensagem = "Usuário atualizado com sucesso!";
            } else {
                $erro = "Erro ao atualizar: " . $conn->error;
            }
            $stmt->close();
        } else {
            // Verificar se email já existe
            $check = $conn->prepare("SELECT id FROM usuarios_escola WHERE email = ?");
            $check->bind_param("s", $email);
            $check->execute();
            $result = $check->get_result();
            
            if ($result->num_rows > 0) {
                $erro = "Este e-mail já está cadastrado!";
            } else {
                // Inserir novo usuário
                if (empty($senha)) {
                    $erro = "A senha é obrigatória para novo usuário!";
                } else {
                    $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
                    $sql = "INSERT INTO usuarios_escola (nome, email, senha, tipo_usuario, cpf, telefone, endereco, ativo, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW())";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("sssssss", $nome, $email, $senha_hash, $tipo_usuario, $cpf, $telefone, $endereco);
                    
                    if ($stmt->execute()) {
                        $mensagem = "Usuário cadastrado com sucesso!";
                    } else {
                        $erro = "Erro ao cadastrar: " . $conn->error;
                    }
                    $stmt->close();
                }
            }
            $check->close();
        }
    }
}

// Buscar usuário para edição
$usuario_editar = null;
if ($acao == 'editar' && $id > 0) {
    $stmt = $conn->prepare("SELECT * FROM usuarios_escola WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $usuario_editar = $result->fetch_assoc();
    $stmt->close();
}

// Buscar todos os usuários
$usuarios = [];
$result = $conn->query("SELECT * FROM usuarios_escola ORDER BY id DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $usuarios[] = $row;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Usuários - IPESP</title>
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
        .btn-sair:hover, .btn-voltar:hover { background: rgba(255,255,255,0.3); }
        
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
        
        .form-row { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        @media (max-width: 768px) { .form-row { grid-template-columns: 1fr; } }
        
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
        .badge-admin { background: #dbeafe; color: #1e40af; }
        .badge-professor { background: #fef3c7; color: #d97706; }
        .badge-coordenador { background: #e0e7ff; color: #4338ca; }
        .badge-financeiro { background: #d1fae5; color: #065f46; }
        .badge-secretaria { background: #fce7f3; color: #be185d; }
        .badge-ativo { background: #d1fae5; color: #065f46; }
        .badge-inativo { background: #fee2e2; color: #dc2626; }
        
        .acoes { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn-icon { padding: 6px 12px; font-size: 12px; }
        
        .search-box { margin-bottom: 20px; }
        .search-box input { width: 100%; max-width: 350px; }
        
        .empty-state { text-align: center; padding: 40px; color: #6b7280; }
        .empty-state i { font-size: 48px; margin-bottom: 15px; opacity: 0.5; }
        
        @media (max-width: 768px) {
            .header { flex-direction: column; text-align: center; }
            .table th, .table td { padding: 8px; font-size: 12px; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-users"></i> Gerenciar Usuários</h1>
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
            <h2><i class="fas <?php echo $usuario_editar ? 'fa-edit' : 'fa-user-plus'; ?>"></i> <?php echo $usuario_editar ? 'Editar Usuário' : 'Novo Usuário'; ?></h2>
            <form method="POST" action="">
                <?php if ($usuario_editar): ?>
                    <input type="hidden" name="id" value="<?php echo $usuario_editar['id']; ?>">
                <?php endif; ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Nome Completo *</label>
                        <input type="text" name="nome" class="form-control" required value="<?php echo $usuario_editar ? htmlspecialchars($usuario_editar['nome']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> E-mail *</label>
                        <input type="email" name="email" class="form-control" required value="<?php echo $usuario_editar ? htmlspecialchars($usuario_editar['email']) : ''; ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Tipo de Usuário *</label>
                        <select name="tipo_usuario" class="form-control" required>
                            <option value="">Selecione...</option>
                            <option value="admin" <?php echo ($usuario_editar && $usuario_editar['tipo_usuario'] == 'admin') ? 'selected' : ''; ?>>👑 Administrador</option>
                            <option value="professor" <?php echo ($usuario_editar && $usuario_editar['tipo_usuario'] == 'professor') ? 'selected' : ''; ?>>👨‍🏫 Professor</option>
                            <option value="coordenador" <?php echo ($usuario_editar && $usuario_editar['tipo_usuario'] == 'coordenador') ? 'selected' : ''; ?>>📋 Coordenador</option>
                            <option value="financeiro" <?php echo ($usuario_editar && $usuario_editar['tipo_usuario'] == 'financeiro') ? 'selected' : ''; ?>>💰 Financeiro</option>
                            <option value="secretaria" <?php echo ($usuario_editar && $usuario_editar['tipo_usuario'] == 'secretaria') ? 'selected' : ''; ?>>📄 Secretaria</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Telefone</label>
                        <input type="text" name="telefone" class="form-control" value="<?php echo $usuario_editar ? htmlspecialchars($usuario_editar['telefone']) : ''; ?>" placeholder="(11) 99999-9999">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-id-card"></i> CPF</label>
                        <input type="text" name="cpf" class="form-control" value="<?php echo $usuario_editar ? htmlspecialchars($usuario_editar['cpf']) : ''; ?>" placeholder="111.111.111-11">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Senha <?php echo $usuario_editar ? '(deixe em branco para manter)' : '*'; ?></label>
                        <input type="password" name="senha" class="form-control" <?php echo !$usuario_editar ? 'required' : ''; ?> placeholder="********">
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-address-card"></i> Endereço</label>
                    <textarea name="endereco" class="form-control" rows="2" placeholder="Rua, número, bairro, cidade - UF"><?php echo $usuario_editar ? htmlspecialchars($usuario_editar['endereco']) : ''; ?></textarea>
                </div>
                
                <?php if ($usuario_editar): ?>
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="ativo" value="1" <?php echo $usuario_editar['ativo'] ? 'checked' : ''; ?>>
                        <i class="fas fa-check-circle"></i> Usuário Ativo
                    </label>
                </div>
                <?php endif; ?>
                
                <div style="margin-top: 20px;">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?php echo $usuario_editar ? 'Atualizar' : 'Cadastrar'; ?></button>
                    <?php if ($usuario_editar): ?>
                        <a href="gerenciar_usuarios.php" class="btn btn-secondary"><i class="fas fa-times"></i> Cancelar</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Lista de Usuários -->
        <div class="card">
            <h2><i class="fas fa-list"></i> Lista de Usuários</h2>
            
            <div class="search-box">
                <input type="text" id="searchInput" class="form-control" placeholder="🔍 Buscar usuário por nome ou e-mail...">
            </div>
            
            <div class="table-responsive">
                <?php if (!empty($usuarios)): ?>
                    <table class="table" id="usersTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nome</th>
                                <th>E-mail</th>
                                <th>Tipo</th>
                                <th>Telefone</th>
                                <th>Status</th>
                                <th>Cadastro</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($usuarios as $usuario): ?>
                                <tr>
                                    <td><?php echo $usuario['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($usuario['nome']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $usuario['tipo_usuario']; ?>">
                                            <?php 
                                                $icones = [
                                                    'admin' => '👑',
                                                    'professor' => '👨‍🏫',
                                                    'coordenador' => '📋',
                                                    'financeiro' => '💰',
                                                    'secretaria' => '📄'
                                                ];
                                                $nomes = [
                                                    'admin' => 'Administrador',
                                                    'professor' => 'Professor',
                                                    'coordenador' => 'Coordenador',
                                                    'financeiro' => 'Financeiro',
                                                    'secretaria' => 'Secretaria'
                                                ];
                                                echo ($icones[$usuario['tipo_usuario']] ?? '') . ' ' . ($nomes[$usuario['tipo_usuario']] ?? $usuario['tipo_usuario']);
                                            ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($usuario['telefone']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $usuario['ativo'] ? 'badge-ativo' : 'badge-inativo'; ?>">
                                            <?php echo $usuario['ativo'] ? '✅ Ativo' : '❌ Inativo'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($usuario['created_at'])); ?></td>
                                    <td class="acoes">
                                        <a href="?acao=editar&id=<?php echo $usuario['id']; ?>" class="btn btn-warning btn-icon" title="Editar">
                                            <i class="fas fa-edit"></i> Editar
                                        </a>
                                        <a href="?acao=toggle&id=<?php echo $usuario['id']; ?>" class="btn btn-secondary btn-icon" title="<?php echo $usuario['ativo'] ? 'Desativar' : 'Ativar'; ?>" onclick="return confirm('Tem certeza que deseja <?php echo $usuario['ativo'] ? 'desativar' : 'ativar'; ?> este usuário?')">
                                            <i class="fas <?php echo $usuario['ativo'] ? 'fa-ban' : 'fa-check-circle'; ?>"></i> <?php echo $usuario['ativo'] ? 'Desativar' : 'Ativar'; ?>
                                        </a>
                                        <?php if ($usuario['id'] != $_SESSION['user_id']): ?>
                                            <a href="?acao=excluir&id=<?php echo $usuario['id']; ?>" class="btn btn-danger btn-icon" title="Excluir" onclick="return confirm('Tem certeza que deseja excluir este usuário? Esta ação não pode ser desfeita!')">
                                                <i class="fas fa-trash"></i> Excluir
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-users"></i>
                        <p>Nenhum usuário cadastrado ainda.</p>
                        <a href="?acao=nova" class="btn btn-primary" style="margin-top: 15px;"><i class="fas fa-user-plus"></i> Cadastrar primeiro usuário</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // Busca em tempo real
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.addEventListener('keyup', function() {
                let searchValue = this.value.toLowerCase();
                let table = document.getElementById('usersTable');
                if (table) {
                    let rows = table.getElementsByTagName('tr');
                    for (let i = 1; i < rows.length; i++) {
                        let row = rows[i];
                        let nome = row.cells[1]?.textContent.toLowerCase() || '';
                        let email = row.cells[2]?.textContent.toLowerCase() || '';
                        if (nome.includes(searchValue) || email.includes(searchValue)) {
                            row.style.display = '';
                        } else {
                            row.style.display = 'none';
                        }
                    }
                }
            });
        }
    </script>
</body>
</html>