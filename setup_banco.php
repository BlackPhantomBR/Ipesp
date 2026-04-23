<?php
// arquivo: setup_banco.php
// Executar este script para criar as tabelas e usuários

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Configuração do Banco de Dados - HOSTIPESP</h1>";

// Configurações do banco
$host = 'hostipesp.mysql.dbaas.com.br';
$user = 'hostipesp';
$password = 'NovaSenha2026!';
$database = 'hostipesp';

// Conectar ao banco
$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("❌ Erro de conexão: " . $conn->connect_error);
}

echo "✅ Conectado ao banco de dados com sucesso!<br><br>";

// 1. Criar tabela usuarios_escola
echo "<h3>1. Criando tabela usuarios_escola...</h3>";

$sql_table = "CREATE TABLE IF NOT EXISTS usuarios_escola (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    tipo_usuario ENUM('admin', 'professor', 'coordenador', 'financeiro', 'secretaria') NOT NULL,
    cpf VARCHAR(14),
    telefone VARCHAR(20),
    endereco TEXT,
    ativo TINYINT(1) DEFAULT 1,
    ultimo_acesso DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_tipo (tipo_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

if ($conn->query($sql_table)) {
    echo "✅ Tabela 'usuarios_escola' criada/verificada com sucesso!<br>";
} else {
    echo "❌ Erro ao criar tabela: " . $conn->error . "<br>";
}

// 2. Criar usuário admin
echo "<h3>2. Verificando usuário administrador...</h3>";

$email_admin = 'admin@hostipesp.com.br';
$check = $conn->query("SELECT id FROM usuarios_escola WHERE email = '$email_admin'");

if ($check && $check->num_rows == 0) {
    // Hash da senha 123456
    $senha_hash = password_hash('123456', PASSWORD_DEFAULT);
    $nome = 'Administrador Sistema';
    $tipo = 'admin';
    $cpf = '111.111.111-11';
    $telefone = '(11) 99999-9999';
    
    $sql_insert = "INSERT INTO usuarios_escola (nome, email, senha, tipo_usuario, cpf, telefone, ativo, created_at) 
                   VALUES (?, ?, ?, ?, ?, ?, 1, NOW())";
    
    $stmt = $conn->prepare($sql_insert);
    $stmt->bind_param("ssssss", $nome, $email_admin, $senha_hash, $tipo, $cpf, $telefone);
    
    if ($stmt->execute()) {
        echo "✅ Usuário administrador criado com sucesso!<br>";
        echo "📧 Email: admin@hostipesp.com.br<br>";
        echo "🔑 Senha: 123456<br>";
    } else {
        echo "❌ Erro ao criar admin: " . $stmt->error . "<br>";
    }
    $stmt->close();
} else {
    echo "✅ Usuário administrador já existe!<br>";
}

// 3. Criar outros usuários de teste
echo "<h3>3. Criando usuários de teste...</h3>";

$senha_hash = password_hash('123456', PASSWORD_DEFAULT);

$usuarios_teste = [
    ['Professor Teste', 'professor@hostipesp.com.br', 'professor', '222.222.222-22', '(11) 98888-8888'],
    ['Coordenador Teste', 'coordenador@hostipesp.com.br', 'coordenador', '333.333.333-33', '(11) 97777-7777'],
    ['Financeiro Teste', 'financeiro@hostipesp.com.br', 'financeiro', '444.444.444-44', '(11) 96666-6666'],
    ['Secretaria Teste', 'secretaria@hostipesp.com.br', 'secretaria', '555.555.555-55', '(11) 95555-5555'],
];

foreach ($usuarios_teste as $usuario) {
    $check = $conn->query("SELECT id FROM usuarios_escola WHERE email = '{$usuario[1]}'");
    
    if ($check && $check->num_rows == 0) {
        $stmt = $conn->prepare("INSERT INTO usuarios_escola (nome, email, senha, tipo_usuario, cpf, telefone, ativo, created_at) VALUES (?, ?, ?, ?, ?, ?, 1, NOW())");
        $stmt->bind_param("ssssss", $usuario[0], $usuario[1], $senha_hash, $usuario[2], $usuario[3], $usuario[4]);
        
        if ($stmt->execute()) {
            echo "✅ Usuário {$usuario[0]} criado!<br>";
        } else {
            echo "❌ Erro ao criar {$usuario[0]}: " . $stmt->error . "<br>";
        }
        $stmt->close();
    } else {
        echo "⚠️ Usuário {$usuario[0]} já existe!<br>";
    }
}

// 4. Listar todos os usuários
echo "<h3>4. Usuários cadastrados no sistema:</h3>";

$result = $conn->query("SELECT id, nome, email, tipo_usuario, ativo, created_at FROM usuarios_escola ORDER BY id");
if ($result && $result->num_rows > 0) {
    echo "<table border='1' cellpadding='8' cellspacing='0' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #2563eb; color: white;'>";
    echo "<th>ID</th><th>Nome</th><th>Email</th><th>Tipo</th><th>Status</th><th>Criado em</th>";
    echo "<tr>";
    
    while ($row = $result->fetch_assoc()) {
        $status = $row['ativo'] == 1 ? '✅ Ativo' : '❌ Inativo';
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['nome']) . "</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "<td>" . $row['tipo_usuario'] . "</td>";
        echo "<td>" . $status . "</td>";
        echo "<td>" . $row['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "Nenhum usuário cadastrado.<br>";
}

$conn->close();

echo "<hr>";
echo "<h3>✅ Configuração concluída!</h3>";
echo "<p>Agora você pode fazer login:</p>";
echo "<ul>";
echo "<li><strong>Email:</strong> admin@hostipesp.com.br</li>";
echo "<li><strong>Senha:</strong> 123456</li>";
echo "</ul>";
echo "<a href='login_simples.php' style='display: inline-block; padding: 10px 20px; background: #2563eb; color: white; text-decoration: none; border-radius: 5px;'>Ir para a tela de login</a>";
?>