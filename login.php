<?php
// arquivo: index.php
// Tela de login do sistema HOSTIPESP

session_start();

date_default_timezone_set('America/Sao_Paulo');

// Configurações do banco de dados
define('DB_HOST', 'hostipesp.mysql.dbaas.com.br');
define('DB_USER', 'hostipesp');
define('DB_PASS', 'NovaSenha2026!');
define('DB_NAME', 'hostipesp');

// Se já estiver logado, redireciona
if (isset($_SESSION['user_id'])) {
    switch ($_SESSION['user_tipo']) {
        case 'admin': header("Location: dashboard_admin.php"); break;
        case 'professor': header("Location: dashboard_professor.php"); break;
        case 'coordenador': header("Location: dashboard_coordenador.php"); break;
        case 'financeiro': header("Location: dashboard_financeiro.php"); break;
        case 'secretaria': header("Location: dashboard_secretaria.php"); break;
        default: header("Location: dashboard.php");
    }
    exit();
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'] ?? '';
    $senha = $_POST['senha'] ?? '';
    
    if (empty($email) || empty($senha)) {
        $erro = "Preencha todos os campos!";
    } else {
        // Conectar ao banco
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($conn->connect_error) {
            $erro = "Erro de conexão: " . $conn->connect_error;
        } else {
            $stmt = $conn->prepare("SELECT id, nome, email, senha, tipo_usuario, ativo FROM usuarios_escola WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();
                
                if ($user['ativo'] != 1) {
                    $erro = "Conta desativada. Contate o administrador.";
                } elseif (password_verify($senha, $user['senha'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_nome'] = $user['nome'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_tipo'] = $user['tipo_usuario'];
                    $_SESSION['login_time'] = time();
                    
                    // Atualizar último acesso
                    $conn->query("UPDATE usuarios_escola SET ultimo_acesso = NOW() WHERE id = " . $user['id']);
                    
                    $conn->close();
                    
                    // Redirecionar baseado no tipo
                    switch ($user['tipo_usuario']) {
                        case 'admin': header("Location: dashboard_admin.php"); break;
                        case 'professor': header("Location: dashboard_professor.php"); break;
                        case 'coordenador': header("Location: dashboard_coordenador.php"); break;
                        case 'financeiro': header("Location: dashboard_financeiro.php"); break;
                        case 'secretaria': header("Location: dashboard_secretaria.php"); break;
                        default: header("Location: dashboard.php");
                    }
                    exit();
                } else {
                    $erro = "Senha incorreta!";
                }
            } else {
                $erro = "Usuário não encontrado!";
            }
            $stmt->close();
            $conn->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IPESP - Sistema de Gestão Escolar</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .login-wrapper {
            width: 100%;
            max-width: 450px;
        }
        
        /* Logo acima de tudo */
        .logo-top {
            text-align: center;
            margin-bottom: 20px;
            background: rgba(255, 255, 255, 0.95);
            padding: 20px;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        
        .logo-img-top {
            max-width: 120px;
            height: auto;
            transition: transform 0.3s ease;
        }
        
        .logo-img-top:hover {
            transform: scale(1.05);
        }
        
        .login-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.15);
            width: 100%;
            overflow: hidden;
        }
        
        .login-header {
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            color: white;
            padding: 30px 30px 25px;
            text-align: center;
        }
        
        .login-header h1 {
            font-size: 28px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
        }
        
        .login-header p {
            font-size: 14px;
            opacity: 0.9;
        }
        
        .login-body {
            padding: 50px 40px 40px;
        }
        
        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 25px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-danger {
            background-color: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            font-size: 14px;
            color: #1f2937;
        }
        
        .form-control {
            width: 100%;
            padding: 14px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        
        .btn-login {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(37, 99, 235, 0.3);
        }
        
        .info-box {
            background: #e8f0fe;
            border-left: 4px solid #2563eb;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
            color: #1e40af;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .hostipesp-brand {
            text-align: center;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #e2e8f0;
            font-size: 11px;
            color: #94a3b8;
        }
        
        @media (max-width: 480px) {
            .login-body {
                padding: 30px 20px 30px;
            }
            
            .logo-img-top {
                max-width: 130px;
            }
            
            .login-header {
                padding: 25px 20px 20px;
            }
            
            .logo-top {
                padding: 15px;
                margin-bottom: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <!-- Logo acima de tudo, fora do container principal -->
        <div class="logo-top">
            <img src="/imagens_ava/ipesp_logo.png" 
                 alt="Logo IPESP" 
                 class="logo-img-top"
                 onerror="this.onerror=null; this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'150\' height=\'150\' viewBox=\'0 0 24 24\' fill=\'%232563eb\'%3E%3Cpath d=\'M12 3L1 9l4 2.18v6L12 22l7-3.82v-6l2-1.09V17h2V9L12 3zm6.82 6L12 12.72 5.18 9 12 5.28 18.82 9zM17 15.99l-5 2.73-5-2.73v-3.72L12 15l5-2.73v3.72z\'/%3E%3C/svg%3E';">
        </div>
        
        <div class="login-container">
            <div class="login-header">
                
                <p>Sistema de Gestão Escolar</p>
            </div>
            
            <div class="login-body">
                <?php if (!empty($erro)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i>
                        <div><?php echo htmlspecialchars($erro); ?></div>
                    </div>
                <?php endif; ?>
                
                <div class="info-box">
                    <i class="fas fa-info-circle"></i>
                    <div>
                        <strong>Bem-vindo ao IPESP</strong><br>
                        Sistema integrado de gestão acadêmica, financeira e administrativa.
                    </div>
                </div>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label class="form-label" for="email">E-mail</label>
                        <input type="email" id="email" name="email" class="form-control" required placeholder="seu@email.com">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="senha">Senha</label>
                        <input type="password" id="senha" name="senha" class="form-control" required placeholder="Digite sua senha">
                    </div>
                    
                    <button type="submit" class="btn-login">
                        <i class="fas fa-sign-in-alt"></i> Entrar no Sistema
                    </button>
                </form>
                
                <div class="hostipesp-brand">
                    <i class="fas fa-copyright"></i> 2026 IPESP - Todos os direitos reservados
                </div>
            </div>
        </div>
    </div>
</body>
</html>