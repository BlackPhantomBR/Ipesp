<?php
// arquivo: gerenciar_professores.php
// Gerenciar professores da Escola de Elétrica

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

// Excluir professor
if ($acao == 'excluir' && $id > 0) {
    $stmt = $conn->prepare("DELETE FROM usuarios_escola WHERE id = ? AND tipo_usuario = 'professor'");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $mensagem = "Professor excluído com sucesso!";
    } else {
        $erro = "Erro ao excluir professor: " . $conn->error;
    }
    $stmt->close();
}

// Ativar/Desativar professor
if ($acao == 'toggle' && $id > 0) {
    $stmt = $conn->prepare("UPDATE usuarios_escola SET ativo = NOT ativo WHERE id = ? AND tipo_usuario = 'professor'");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $mensagem = "Status do professor alterado com sucesso!";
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
    $cpf = $_POST['cpf'] ?? '';
    $telefone = $_POST['telefone'] ?? '';
    $celular = $_POST['celular'] ?? '';
    $endereco = $_POST['endereco'] ?? '';
    $cidade = $_POST['cidade'] ?? '';
    $estado = $_POST['estado'] ?? '';
    $cep = $_POST['cep'] ?? '';
    $especialidade = $_POST['especialidade'] ?? '';
    $formacao = $_POST['formacao'] ?? '';
    $experiencia = $_POST['experiencia'] ?? '';
    $disponibilidade = $_POST['disponibilidade'] ?? '';
    $senha = $_POST['senha'] ?? '';
    $ativo = isset($_POST['ativo']) ? 1 : 0;
    
    // Validar campos obrigatórios
    if (empty($nome) || empty($email) || empty($cpf)) {
        $erro = "Preencha todos os campos obrigatórios!";
    } else {
        if ($id_editar > 0) {
            // Editar professor existente
            if (!empty($senha)) {
                $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
                $sql = "UPDATE usuarios_escola SET 
                            nome = ?, email = ?, cpf = ?, telefone = ?, endereco = ?, 
                            cidade = ?, estado = ?, cep = ?, senha = ?, ativo = ? 
                        WHERE id = ? AND tipo_usuario = 'professor'";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssssssssii", 
                    $nome, $email, $cpf, $telefone, $endereco,
                    $cidade, $estado, $cep, $senha_hash, $ativo, $id_editar
                );
            } else {
                $sql = "UPDATE usuarios_escola SET 
                            nome = ?, email = ?, cpf = ?, telefone = ?, endereco = ?, 
                            cidade = ?, estado = ?, cep = ?, ativo = ? 
                        WHERE id = ? AND tipo_usuario = 'professor'";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssssssii", 
                    $nome, $email, $cpf, $telefone, $endereco,
                    $cidade, $estado, $cep, $ativo, $id_editar
                );
            }
            
            if ($stmt->execute()) {
                // Verificar se existe registro na tabela professores
                $check_prof = $conn->prepare("SELECT id FROM professores WHERE usuario_id = ?");
                $check_prof->bind_param("i", $id_editar);
                $check_prof->execute();
                $result_prof = $check_prof->get_result();
                
                if ($result_prof->num_rows > 0) {
                    // Atualizar dados complementares
                    $sql_prof = "UPDATE professores SET 
                                    especialidade = ?, formacao = ?, experiencia = ?, disponibilidade = ? 
                                WHERE usuario_id = ?";
                    $stmt_prof = $conn->prepare($sql_prof);
                    $stmt_prof->bind_param("ssssi", $especialidade, $formacao, $experiencia, $disponibilidade, $id_editar);
                    $stmt_prof->execute();
                    $stmt_prof->close();
                } else {
                    // Inserir dados complementares
                    $sql_prof = "INSERT INTO professores (usuario_id, especialidade, formacao, experiencia, disponibilidade) 
                                 VALUES (?, ?, ?, ?, ?)";
                    $stmt_prof = $conn->prepare($sql_prof);
                    $stmt_prof->bind_param("issss", $id_editar, $especialidade, $formacao, $experiencia, $disponibilidade);
                    $stmt_prof->execute();
                    $stmt_prof->close();
                }
                $check_prof->close();
                
                $mensagem = "Professor atualizado com sucesso!";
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
                // Verificar se CPF já existe
                $check_cpf = $conn->prepare("SELECT id FROM usuarios_escola WHERE cpf = ?");
                $check_cpf->bind_param("s", $cpf);
                $check_cpf->execute();
                $result_cpf = $check_cpf->get_result();
                
                if ($result_cpf->num_rows > 0) {
                    $erro = "Este CPF já está cadastrado!";
                } else {
                    // Inserir novo professor
                    if (empty($senha)) {
                        $erro = "A senha é obrigatória para novo professor!";
                    } else {
                        $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
                        $tipo_usuario = 'professor';
                        
                        $sql = "INSERT INTO usuarios_escola (nome, email, senha, tipo_usuario, cpf, telefone, endereco, cidade, estado, cep, ativo, created_at) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("ssssssssss", 
                            $nome, $email, $senha_hash, $tipo_usuario, $cpf, $telefone, $endereco, $cidade, $estado, $cep
                        );
                        
                        if ($stmt->execute()) {
                            $usuario_id = $stmt->insert_id;
                            
                            // Inserir dados complementares na tabela professores
                            $sql_prof = "INSERT INTO professores (usuario_id, especialidade, formacao, experiencia, disponibilidade, created_at) 
                                         VALUES (?, ?, ?, ?, ?, NOW())";
                            $stmt_prof = $conn->prepare($sql_prof);
                            $stmt_prof->bind_param("issss", $usuario_id, $especialidade, $formacao, $experiencia, $disponibilidade);
                            $stmt_prof->execute();
                            $stmt_prof->close();
                            
                            $mensagem = "Professor cadastrado com sucesso!";
                        } else {
                            $erro = "Erro ao cadastrar: " . $conn->error;
                        }
                        $stmt->close();
                    }
                }
                $check_cpf->close();
            }
            $check->close();
        }
    }
}

// Buscar professor para edição
$professor_editar = null;
if ($acao == 'editar' && $id > 0) {
    $stmt = $conn->prepare("SELECT u.*, p.especialidade, p.formacao, p.experiencia, p.disponibilidade 
                            FROM usuarios_escola u 
                            LEFT JOIN professores p ON u.id = p.usuario_id 
                            WHERE u.id = ? AND u.tipo_usuario = 'professor'");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $professor_editar = $result->fetch_assoc();
    $stmt->close();
}

// Buscar todos os professores - CORRIGIDO (removido t.professor_id)
$professores = [];
$busca = $_GET['busca'] ?? '';

if ($busca) {
    $stmt = $conn->prepare("SELECT u.*, p.especialidade, p.formacao, p.disponibilidade,
                            (SELECT COUNT(*) FROM turmas_escola t WHERE t.professor_id = u.id) as total_turmas
                            FROM usuarios_escola u 
                            LEFT JOIN professores p ON u.id = p.usuario_id 
                            WHERE u.tipo_usuario = 'professor' 
                            AND (u.nome LIKE ? OR u.email LIKE ? OR u.cpf LIKE ? OR p.especialidade LIKE ?)
                            ORDER BY u.nome ASC");
    $busca_param = "%$busca%";
    $stmt->bind_param("ssss", $busca_param, $busca_param, $busca_param, $busca_param);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("SELECT u.*, p.especialidade, p.formacao, p.disponibilidade,
                            (SELECT COUNT(*) FROM turmas_escola t WHERE t.professor_id = u.id) as total_turmas
                            FROM usuarios_escola u 
                            LEFT JOIN professores p ON u.id = p.usuario_id 
                            WHERE u.tipo_usuario = 'professor' 
                            ORDER BY u.nome ASC");
}

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $professores[] = $row;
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
    <title>Gerenciar Professores - HOSTIPESP Escola de Elétrica</title>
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
        .badge-especialidade {
            background: #e0e7ff;
            color: #4338ca;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            display: inline-block;
            margin: 2px;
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
        
        .turmas-count {
            background: #3b82f6;
            color: white;
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 11px;
            display: inline-block;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-chalkboard-teacher"></i> Gerenciar Professores</h1>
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
            <strong>Áreas de Especialização:</strong> NR-10, NR-35, Instalações Elétricas, Manutenção Industrial, Automação, CLP, Energia Fotovoltaica, Segurança do Trabalho
        </div>
        
        <!-- Formulário de Cadastro/Edição -->
        <div class="card">
            <h2><i class="fas <?php echo $professor_editar ? 'fa-edit' : 'fa-user-plus'; ?>"></i> <?php echo $professor_editar ? 'Editar Professor' : 'Novo Professor'; ?></h2>
            <form method="POST" action="">
                <?php if ($professor_editar): ?>
                    <input type="hidden" name="id" value="<?php echo $professor_editar['id']; ?>">
                <?php endif; ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Nome Completo *</label>
                        <input type="text" name="nome" class="form-control" required value="<?php echo $professor_editar ? htmlspecialchars($professor_editar['nome']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> E-mail *</label>
                        <input type="email" name="email" class="form-control" required value="<?php echo $professor_editar ? htmlspecialchars($professor_editar['email']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-id-card"></i> CPF *</label>
                        <input type="text" name="cpf" class="form-control" required value="<?php echo $professor_editar ? htmlspecialchars($professor_editar['cpf']) : ''; ?>" placeholder="111.111.111-11">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Telefone</label>
                        <input type="text" name="telefone" class="form-control" value="<?php echo $professor_editar ? htmlspecialchars($professor_editar['telefone']) : ''; ?>" placeholder="(11) 9999-9999">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-mobile-alt"></i> Celular</label>
                        <input type="text" name="celular" class="form-control" value="<?php echo $professor_editar ? htmlspecialchars($professor_editar['celular'] ?? '') : ''; ?>" placeholder="(11) 99999-9999">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Senha <?php echo $professor_editar ? '(deixe em branco para manter)' : '*'; ?></label>
                        <input type="password" name="senha" class="form-control" <?php echo !$professor_editar ? 'required' : ''; ?> placeholder="********">
                    </div>
                </div>
                
                <div class="form-row-2">
                    <div class="form-group">
                        <label><i class="fas fa-graduation-cap"></i> Formação Acadêmica</label>
                        <input type="text" name="formacao" class="form-control" value="<?php echo $professor_editar ? htmlspecialchars($professor_editar['formacao'] ?? '') : ''; ?>" placeholder="Ex: Engenharia Elétrica - USP">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-certificate"></i> Especialidade *</label>
                        <select name="especialidade" class="form-control" required>
                            <option value="">Selecione a especialidade</option>
                            <option value="NR-10" <?php echo ($professor_editar && $professor_editar['especialidade'] == 'NR-10') ? 'selected' : ''; ?>>⚡ NR-10 - Segurança em Eletricidade</option>
                            <option value="NR-35" <?php echo ($professor_editar && $professor_editar['especialidade'] == 'NR-35') ? 'selected' : ''; ?>>🧗 NR-35 - Trabalho em Altura</option>
                            <option value="Instalações Elétricas" <?php echo ($professor_editar && $professor_editar['especialidade'] == 'Instalações Elétricas') ? 'selected' : ''; ?>>🔌 Instalações Elétricas</option>
                            <option value="Manutenção Industrial" <?php echo ($professor_editar && $professor_editar['especialidade'] == 'Manutenção Industrial') ? 'selected' : ''; ?>>⚙️ Manutenção Industrial</option>
                            <option value="Automação e CLP" <?php echo ($professor_editar && $professor_editar['especialidade'] == 'Automação e CLP') ? 'selected' : ''; ?>>🤖 Automação e CLP</option>
                            <option value="Energia Fotovoltaica" <?php echo ($professor_editar && $professor_editar['especialidade'] == 'Energia Fotovoltaica') ? 'selected' : ''; ?>>☀️ Energia Fotovoltaica</option>
                            <option value="Segurança do Trabalho" <?php echo ($professor_editar && $professor_editar['especialidade'] == 'Segurança do Trabalho') ? 'selected' : ''; ?>>🛡️ Segurança do Trabalho</option>
                            <option value="Eletrônica" <?php echo ($professor_editar && $professor_editar['especialidade'] == 'Eletrônica') ? 'selected' : ''; ?>>📟 Eletrônica</option>
                            <option value="Eficiência Energética" <?php echo ($professor_editar && $professor_editar['especialidade'] == 'Eficiência Energética') ? 'selected' : ''; ?>>💡 Eficiência Energética</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-briefcase"></i> Experiência Profissional</label>
                    <textarea name="experiencia" class="form-control" rows="2" placeholder="Descreva a experiência profissional do professor..."><?php echo $professor_editar ? htmlspecialchars($professor_editar['experiencia'] ?? '') : ''; ?></textarea>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-calendar-alt"></i> Disponibilidade</label>
                    <select name="disponibilidade" class="form-control">
                        <option value="">Selecione a disponibilidade</option>
                        <option value="Manhã" <?php echo ($professor_editar && $professor_editar['disponibilidade'] == 'Manhã') ? 'selected' : ''; ?>>🌅 Manhã (08h - 12h)</option>
                        <option value="Tarde" <?php echo ($professor_editar && $professor_editar['disponibilidade'] == 'Tarde') ? 'selected' : ''; ?>>🌤️ Tarde (13h - 18h)</option>
                        <option value="Noite" <?php echo ($professor_editar && $professor_editar['disponibilidade'] == 'Noite') ? 'selected' : ''; ?>>🌙 Noite (19h - 22h)</option>
                        <option value="Integral" <?php echo ($professor_editar && $professor_editar['disponibilidade'] == 'Integral') ? 'selected' : ''; ?>>📅 Integral</option>
                        <option value="Fim de Semana" <?php echo ($professor_editar && $professor_editar['disponibilidade'] == 'Fim de Semana') ? 'selected' : ''; ?>>🎯 Fim de Semana</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-home"></i> Endereço</label>
                    <textarea name="endereco" class="form-control" rows="2" placeholder="Rua, número, bairro"><?php echo $professor_editar ? htmlspecialchars($professor_editar['endereco']) : ''; ?></textarea>
                </div>
                
                <div class="form-row-2">
                    <div class="form-group">
                        <label><i class="fas fa-city"></i> Cidade</label>
                        <input type="text" name="cidade" class="form-control" value="<?php echo $professor_editar ? htmlspecialchars($professor_editar['cidade']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> Estado</label>
                        <select name="estado" class="form-control">
                            <option value="">Selecione</option>
                            <option value="SP" <?php echo ($professor_editar && $professor_editar['estado'] == 'SP') ? 'selected' : ''; ?>>São Paulo</option>
                            <option value="RJ" <?php echo ($professor_editar && $professor_editar['estado'] == 'RJ') ? 'selected' : ''; ?>>Rio de Janeiro</option>
                            <option value="MG" <?php echo ($professor_editar && $professor_editar['estado'] == 'MG') ? 'selected' : ''; ?>>Minas Gerais</option>
                            <option value="ES" <?php echo ($professor_editar && $professor_editar['estado'] == 'ES') ? 'selected' : ''; ?>>Espírito Santo</option>
                            <option value="PR" <?php echo ($professor_editar && $professor_editar['estado'] == 'PR') ? 'selected' : ''; ?>>Paraná</option>
                            <option value="SC" <?php echo ($professor_editar && $professor_editar['estado'] == 'SC') ? 'selected' : ''; ?>>Santa Catarina</option>
                            <option value="RS" <?php echo ($professor_editar && $professor_editar['estado'] == 'RS') ? 'selected' : ''; ?>>Rio Grande do Sul</option>
                            <option value="DF" <?php echo ($professor_editar && $professor_editar['estado'] == 'DF') ? 'selected' : ''; ?>>Distrito Federal</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row-2">
                    <div class="form-group">
                        <label><i class="fas fa-mail-bulk"></i> CEP</label>
                        <input type="text" name="cep" class="form-control" value="<?php echo $professor_editar ? htmlspecialchars($professor_editar['cep']) : ''; ?>" placeholder="00000-000">
                    </div>
                    <?php if ($professor_editar): ?>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="ativo" value="1" <?php echo $professor_editar['ativo'] ? 'checked' : ''; ?>>
                            <i class="fas fa-check-circle"></i> Professor Ativo
                        </label>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div style="margin-top: 20px;">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?php echo $professor_editar ? 'Atualizar' : 'Cadastrar'; ?></button>
                    <?php if ($professor_editar): ?>
                        <a href="gerenciar_professores.php" class="btn btn-secondary"><i class="fas fa-times"></i> Cancelar</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Lista de Professores -->
        <div class="card">
            <h2><i class="fas fa-list"></i> Lista de Professores</h2>
            
            <div class="search-box">
                <form method="GET" action="" style="display: flex; gap: 10px; width: 100%;">
                    <input type="text" name="busca" class="form-control" placeholder="🔍 Buscar por nome, e-mail, CPF ou especialidade..." value="<?php echo htmlspecialchars($busca); ?>">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Buscar</button>
                    <?php if ($busca): ?>
                        <a href="gerenciar_professores.php" class="btn btn-secondary"><i class="fas fa-eraser"></i> Limpar</a>
                    <?php endif; ?>
                </form>
            </div>
            
            <div class="table-responsive">
                <?php if (!empty($professores)): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>E-mail</th>
                                <th>CPF</th>
                                <th>Especialidade</th>
                                <th>Disponibilidade</th>
                                <th>Turmas</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($professores as $professor): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($professor['nome']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($professor['email']); ?></td>
                                    <td><?php echo htmlspecialchars($professor['cpf']); ?></td>
                                    <td>
                                        <?php if ($professor['especialidade']): ?>
                                            <span class="badge-especialidade">⚡ <?php echo htmlspecialchars($professor['especialidade']); ?></span>
                                        <?php else: ?>
                                            <span style="color: #9ca3af;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php 
                                            $disp_icones = [
                                                'Manhã' => '🌅',
                                                'Tarde' => '🌤️',
                                                'Noite' => '🌙',
                                                'Integral' => '📅',
                                                'Fim de Semana' => '🎯'
                                            ];
                                            $icone = $disp_icones[$professor['disponibilidade']] ?? '';
                                            echo $icone . ' ' . ($professor['disponibilidade'] ?? '-');
                                        ?>
                                    </td>
                                    <td>
                                        <?php if ($professor['total_turmas'] > 0): ?>
                                            <span class="turmas-count"><?php echo $professor['total_turmas']; ?> turma(s)</span>
                                        <?php else: ?>
                                            <span style="color: #9ca3af;">0</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $professor['ativo'] ? 'badge-ativo' : 'badge-inativo'; ?>">
                                            <?php echo $professor['ativo'] ? '✅ Ativo' : '❌ Inativo'; ?>
                                        </span>
                                    </td>
                                    <td class="acoes">
                                        <a href="?acao=editar&id=<?php echo $professor['id']; ?>" class="btn btn-warning btn-icon" title="Editar">
                                            <i class="fas fa-edit"></i> Editar
                                        </a>
                                        <a href="?acao=toggle&id=<?php echo $professor['id']; ?>" class="btn btn-secondary btn-icon" title="<?php echo $professor['ativo'] ? 'Desativar' : 'Ativar'; ?>" onclick="return confirm('Tem certeza que deseja <?php echo $professor['ativo'] ? 'desativar' : 'ativar'; ?> este professor?')">
                                            <i class="fas <?php echo $professor['ativo'] ? 'fa-ban' : 'fa-check-circle'; ?>"></i> <?php echo $professor['ativo'] ? 'Desativar' : 'Ativar'; ?>
                                        </a>
                                        <a href="?acao=excluir&id=<?php echo $professor['id']; ?>" class="btn btn-danger btn-icon" title="Excluir" onclick="return confirm('Tem certeza que deseja excluir este professor? Esta ação não pode ser desfeita!')">
                                            <i class="fas fa-trash"></i> Excluir
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-chalkboard-teacher"></i>
                        <p>Nenhum professor cadastrado ainda.</p>
                        <a href="#formulario" class="btn btn-primary" style="margin-top: 15px;" onclick="document.querySelector('.card:first-of-type').scrollIntoView({behavior: 'smooth'});"><i class="fas fa-user-plus"></i> Cadastrar primeiro professor</a>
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