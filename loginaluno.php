<?php
// login_aluno.php - Login para alunos
session_start();
session_destroy();
session_start();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Aluno - Sistema de Avaliações</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #e30613 0%, #ff6b00 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 450px;
            overflow: hidden;
        }

        .login-header {
            background: linear-gradient(135deg, #e30613 0%, #ff6b00 100%);
            padding: 40px;
            text-align: center;
            color: white;
        }

        .login-header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }

        .login-header i {
            font-size: 60px;
            margin-bottom: 15px;
        }

        .login-body {
            padding: 40px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #e30613;
        }

        .btn-login {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #e30613 0%, #ff6b00 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s;
        }

        .btn-login:hover {
            transform: translateY(-2px);
        }

        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }

        .alert-danger {
            background: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .back-link {
            text-align: center;
            margin-top: 20px;
        }

        .back-link a {
            color: #e30613;
            text-decoration: none;
        }

        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <i class="fas fa-bolt"></i>
            <h1>Ipesp</h1>
            <p>Cursos</p>
        </div>
        <div class="login-body">
            <?php if (isset($_GET['erro'])): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> 
                    <?php 
                        if ($_GET['erro'] == 'nao_encontrado') {
                            echo 'Aluno não encontrado. Verifique sua matrícula.';
                        } elseif ($_GET['erro'] == 'inativo') {
                            echo 'Aluno inativo. Entre em contato com a coordenação.';
                        } elseif ($_GET['erro'] == 'login') {
                            echo 'Erro ao realizar login. Tente novamente.';
                        }
                    ?>
                </div>
            <?php endif; ?>
            
            <form action="autenticar_aluno.php" method="POST">
                <div class="form-group">
                    <label><i class="fas fa-id-card"></i> Número de Matrícula</label>
                    <input type="text" name="matricula" required placeholder="Digite sua matrícula">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-calendar-alt"></i> Data de Nascimento</label>
                    <input type="date" name="data_nascimento" required>
                </div>
                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Acessar Avaliações
                </button>
            </form>
            <div class="back-link">
                <a href="login.php">← Voltar para o portal</a>
            </div>
        </div>
    </div>
</body>
</html>