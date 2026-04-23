<?php
// arquivo: visualizar_certificado.php
// Visualizar certificado emitido

session_start();
require_once 'db_config.php';

$id = $_GET['id'] ?? 0;

if ($id == 0) {
    die("Certificado não encontrado!");
}

$conn = conectarDB();

$sql = "SELECT c.*, a.nome as aluno_nome, a.cpf as aluno_cpf, a.data_nascimento,
        cur.nome as curso_nome, cur.codigo as curso_codigo, cur.carga_horaria,
        t.nome as turma_nome, t.data_inicio, t.data_fim
        FROM certificados c
        JOIN alunos a ON c.aluno_id = a.id
        JOIN cursos cur ON c.curso_id = cur.id
        JOIN turmas_escola t ON c.turma_id = t.id
        WHERE c.id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$certificado = $stmt->get_result()->fetch_assoc();

if (!$certificado) {
    die("Certificado não encontrado!");
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificado - <?php echo $certificado['aluno_nome']; ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: #e5e7eb;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
            font-family: 'Times New Roman', serif;
        }
        .certificado {
            max-width: 900px;
            width: 100%;
            background: white;
            border: 15px double #dc2626;
            padding: 40px;
            position: relative;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .certificado::before {
            content: "⚡";
            position: absolute;
            top: 20px;
            left: 20px;
            font-size: 40px;
            opacity: 0.1;
        }
        .certificado::after {
            content: "⚡";
            position: absolute;
            bottom: 20px;
            right: 20px;
            font-size: 40px;
            opacity: 0.1;
        }
        .titulo {
            text-align: center;
            font-size: 32px;
            font-weight: bold;
            color: #dc2626;
            margin-bottom: 20px;
            text-transform: uppercase;
        }
        .subtitulo {
            text-align: center;
            font-size: 18px;
            margin-bottom: 30px;
            border-bottom: 1px solid #dc2626;
            padding-bottom: 10px;
        }
        .texto {
            text-align: center;
            font-size: 18px;
            line-height: 2;
            margin: 30px 0;
        }
        .aluno {
            font-size: 28px;
            font-weight: bold;
            text-transform: uppercase;
            margin: 20px 0;
        }
        .curso {
            font-size: 24px;
            font-weight: bold;
            color: #dc2626;
            margin: 15px 0;
        }
        .detalhes {
            display: flex;
            justify-content: space-between;
            margin: 30px 0;
            padding: 20px 0;
            border-top: 1px solid #ddd;
            border-bottom: 1px solid #ddd;
        }
        .info {
            text-align: center;
        }
        .info-label {
            font-weight: bold;
            font-size: 12px;
            text-transform: uppercase;
            color: #6b7280;
        }
        .info-value {
            font-size: 16px;
            margin-top: 5px;
        }
        .assinaturas {
            display: flex;
            justify-content: space-between;
            margin: 40px 0 20px;
        }
        .assinatura {
            text-align: center;
            width: 200px;
        }
        .linha {
            border-top: 1px solid #000;
            margin: 10px 0;
            width: 100%;
        }
        .rodape {
            text-align: center;
            font-size: 10px;
            color: #6b7280;
            margin-top: 30px;
        }
        .codigo {
            font-family: monospace;
            background: #f3f4f6;
            padding: 10px;
            text-align: center;
            border-radius: 5px;
            margin-top: 20px;
        }
        .btn-imprimir {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #dc2626;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        .btn-imprimir:hover { background: #b91c1c; }
        @media print {
            body { background: white; padding: 0; }
            .btn-imprimir { display: none; }
            .certificado { box-shadow: none; border: 15px double #dc2626; }
        }
    </style>
</head>
<body>
    <div class="certificado">
        <div class="titulo">CERTIFICADO</div>
        <div class="subtitulo">IPESP - Escola de Elétrica</div>
        
        <div class="texto">
            Certificamos que
            <div class="aluno"><?php echo strtoupper($certificado['aluno_nome']); ?></div>
            concluiu com aproveitamento o curso de
            <div class="curso"><?php echo strtoupper($certificado['curso_nome']); ?></div>
            com carga horária de <strong><?php echo $certificado['carga_horaria']; ?> horas</strong>,
            realizado no período de <?php echo date('d/m/Y', strtotime($certificado['data_inicio'])); ?> a <?php echo date('d/m/Y', strtotime($certificado['data_fim'])); ?>.
        </div>
        
        <div class="detalhes">
            <div class="info">
                <div class="info-label">NÚMERO DO CERTIFICADO</div>
                <div class="info-value"><?php echo $certificado['numero_certificado']; ?></div>
            </div>
            <div class="info">
                <div class="info-label">DATA DE EMISSÃO</div>
                <div class="info-value"><?php echo date('d/m/Y', strtotime($certificado['data_emissao'])); ?></div>
            </div>
            <div class="info">
                <div class="info-label">VALIDADE</div>
                <div class="info-value"><?php echo $certificado['data_validade'] ? date('d/m/Y', strtotime($certificado['data_validade'])) : 'Vitalício'; ?></div>
            </div>
            <div class="info">
                <div class="info-label">NOTA FINAL</div>
                <div class="info-value"><?php echo $certificado['nota_final'] ? number_format($certificado['nota_final'], 1) . ' pontos' : '-'; ?></div>
            </div>
        </div>
        
        <div class="assinaturas">
            <div class="assinatura">
                <div class="linha"></div>
                <div>Coordenador Pedagógico</div>
            </div>
            <div class="assinatura">
                <div class="linha"></div>
                <div>Diretor Geral</div>
            </div>
        </div>
        
        <div class="codigo">
            <strong>Código de Validação:</strong> <?php echo $certificado['codigo_validacao']; ?>
        </div>
        
        <div class="rodape">
            Este certificado pode ser verificado no site oficial da IPESP utilizando o código de validação acima.<br>
            IPESP - Escola de Elétrica | CNPJ: 00.000.000/0001-00
        </div>
    </div>
    
    <button class="btn-imprimir" onclick="window.print()">
        <i class="fas fa-print"></i> Imprimir Certificado
    </button>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</body>
</html>