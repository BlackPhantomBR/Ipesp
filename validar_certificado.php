<?php
// arquivo: validar_certificado.php
// Validar autenticidade do certificado

require_once 'db_config.php';

$codigo = $_GET['codigo'] ?? '';
$numero = $_GET['numero'] ?? '';

$conn = conectarDB();
$certificado = null;

if ($codigo) {
    $stmt = $conn->prepare("SELECT c.*, a.nome as aluno_nome, a.cpf as aluno_cpf,
                            cur.nome as curso_nome, cur.carga_horaria,
                            t.nome as turma_nome, t.data_inicio, t.data_fim
                            FROM certificados c
                            JOIN alunos a ON c.aluno_id = a.id
                            JOIN cursos cur ON c.curso_id = cur.id
                            JOIN turmas_escola t ON c.turma_id = t.id
                            WHERE c.codigo_validacao = ? AND c.status = 'ativo'");
    $stmt->bind_param("s", $codigo);
    $stmt->execute();
    $certificado = $stmt->get_result()->fetch_assoc();
    $stmt->close();
} elseif ($numero) {
    $stmt = $conn->prepare("SELECT c.*, a.nome as aluno_nome, a.cpf as aluno_cpf,
                            cur.nome as curso_nome, cur.carga_horaria,
                            t.nome as turma_nome, t.data_inicio, t.data_fim
                            FROM certificados c
                            JOIN alunos a ON c.aluno_id = a.id
                            JOIN cursos cur ON c.curso_id = cur.id
                            JOIN turmas_escola t ON c.turma_id = t.id
                            WHERE c.numero_certificado = ? AND c.status = 'ativo'");
    $stmt->bind_param("s", $numero);
    $stmt->execute();
    $certificado = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validar Certificado - HOSTIPESP</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        .container {
            max-width: 600px;
            width: 100%;
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.15);
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .header h1 { color: #dc2626; font-size: 28px; }
        .header i { font-size: 48px; color: #dc2626; margin-bottom: 15px; }
        .valid {
            text-align: center;
            padding: 30px;
            background: #d1fae5;
            border-radius: 15px;
            margin-bottom: 20px;
        }
        .valid i { font-size: 64px; color: #059669; margin-bottom: 15px; }
        .valid h2 { color: #065f46; margin-bottom: 10px; }
        .invalid {
            text-align: center;
            padding: 30px;
            background: #fee2e2;
            border-radius: 15px;
            margin-bottom: 20px;
        }
        .invalid i { font-size: 64px; color: #dc2626; margin-bottom: 15px; }
        .invalid h2 { color: #991b1b; margin-bottom: 10px; }
        .info {
            background: #f3f4f6;
            padding: 20px;
            border-radius: 15px;
            margin-top: 20px;
        }
        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e5e7eb;
        }
        .info-item:last-child { border-bottom: none; }
        .info-label { font-weight: bold; color: #374151; }
        .info-value { color: #1f2937; }
        .btn-voltar {
            display: block;
            text-align: center;
            margin-top: 20px;
            padding: 12px;
            background: #dc2626;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            transition: background 0.3s;
        }
        .btn-voltar:hover { background: #b91c1c; }
        .form {
            text-align: center;
        }
        .form input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 16px;
            margin-bottom: 15px;
        }
        .form button {
            padding: 12px 30px;
            background: #dc2626;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <i class="fas fa-certificate"></i>
            <h1>Validar Certificado</h1>
            <p>Verifique a autenticidade do certificado</p>
        </div>
        
        <?php if ($certificado): ?>
            <div class="valid">
                <i class="fas fa-check-circle"></i>
                <h2>✅ Certificado Válido</h2>
                <p>Este certificado é autêntico e foi emitido pela HOSTIPESP.</p>
            </div>
            
            <div class="info">
                <div class="info-item">
                    <span class="info-label">Nº do Certificado:</span>
                    <span class="info-value"><?php echo $certificado['numero_certificado']; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Código de Validação:</span>
                    <span class="info-value"><?php echo $certificado['codigo_validacao']; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Aluno:</span>
                    <span class="info-value"><?php echo htmlspecialchars($certificado['aluno_nome']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">CPF:</span>
                    <span class="info-value"><?php echo $certificado['aluno_cpf']; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Curso:</span>
                    <span class="info-value"><?php echo htmlspecialchars($certificado['curso_nome']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Carga Horária:</span>
                    <span class="info-value"><?php echo $certificado['carga_horaria']; ?> horas</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Data de Emissão:</span>
                    <span class="info-value"><?php echo date('d/m/Y', strtotime($certificado['data_emissao'])); ?></span>
                </div>
                <?php if ($certificado['data_validade']): ?>
                <div class="info-item">
                    <span class="info-label">Validade:</span>
                    <span class="info-value"><?php echo date('d/m/Y', strtotime($certificado['data_validade'])); ?></span>
                </div>
                <?php endif; ?>
            </div>
            
            <a href="validar_certificado.php" class="btn-voltar">Nova Validação</a>
            
        <?php elseif ($codigo || $numero): ?>
            <div class="invalid">
                <i class="fas fa-times-circle"></i>
                <h2>❌ Certificado Inválido</h2>
                <p>Não foi encontrado nenhum certificado com os dados informados ou o certificado foi cancelado.</p>
            </div>
            <a href="validar_certificado.php" class="btn-voltar">Tentar Novamente</a>
            
        <?php else: ?>
            <div class="form">
                <form method="GET" action="">
                    <input type="text" name="codigo" placeholder="Digite o código de validação" style="width: 100%;">
                    <p style="margin: 10px 0;">ou</p>
                    <input type="text" name="numero" placeholder="Digite o número do certificado" style="width: 100%;">
                    <button type="submit"><i class="fas fa-search"></i> Validar</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>