<?php
// arquivo: testar_login.php
// Versão simples com debug

// Forçar exibição de todos os erros
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Teste de Login - HOSTIPESP</h1>";
echo "Iniciando teste...<br>";

// Teste 1: Conexão com o banco
echo "<h3>1. Testando conexão com o banco...</h3>";

$host = '179.188.16.43';
$user = 'hostipesp';
$password = 'Novasenha2026!';
$database = 'hostipesp';

echo "Host: $host<br>";
echo "User: $user<br>";
echo "Database: $database<br>";

$mysqli = new mysqli($host, $user, $password, $database);

if ($mysqli->connect_error) {
    echo "❌ ERRO de conexão: " . $mysqli->connect_error . "<br>";
    echo "Código do erro: " . $mysqli->connect_errno . "<br>";
    exit();
}

echo "✅ Conexão bem sucedida!<br>";

// Teste 2: Verificar se a tabela existe
echo "<h3>2. Verificando tabela usuarios_escola...</h3>";

$result = $mysqli->query("SHOW TABLES LIKE 'usuarios_escola'");
if ($result->num_rows == 0) {
    echo "❌ Tabela 'usuarios_escola' NÃO existe!<br>";
    
    // Criar tabela
    echo "Criando tabela...<br>";
    $sql = "CREATE TABLE IF NOT EXISTS usuarios_escola (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nome VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL UNIQUE,
        senha VARCHAR(255) NOT NULL,
        tipo_usuario VARCHAR(50) NOT NULL,
        cpf VARCHAR(14),
        telefone VARCHAR(20),
        endereco TEXT,
        ativo TINYINT(1) DEFAULT 1,
        ultimo_acesso DATETIME,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    if ($mysqli->query($sql)) {
        echo "✅ Tabela criada com sucesso!<br>";
    } else {
        echo "❌ Erro ao criar tabela: " . $mysqli->error . "<br>";
        exit();
    }
} else {
    echo "✅ Tabela existe!<br>";
}

// Teste 3: Verificar usuário admin
echo "<h3>3. Verificando usuário admin...</h3>";

$email = 'admin@hostipesp.com.br';
$stmt = $mysqli->prepare("SELECT id, nome, email, senha, tipo_usuario, ativo FROM usuarios_escola WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    echo "✅ Usuário encontrado!<br>";
    echo "ID: " . $user['id'] . "<br>";
    echo "Nome: " . $user['nome'] . "<br>";
    echo "Email: " . $user['email'] . "<br>";
    echo "Tipo: " . $user['tipo_usuario'] . "<br>";
    echo "Ativo: " . ($user['ativo'] ? 'Sim' : 'Não') . "<br>";
    echo "Hash senha: " . $user['senha'] . "<br>";
    
    // Testar senha 123456
    $senha_teste = '123456';
    if (password_verify($senha_teste, $user['senha'])) {
        echo "✅ Senha '123456' é válida!<br>";
        echo "<strong style='color: green;'>Login funcionaria corretamente!</strong><br>";
    } else {
        echo "❌ Senha '123456' NÃO é válida!<br>";
        echo "Atualizando senha...<br>";
        
        $novo_hash = password_hash('123456', PASSWORD_DEFAULT);
        $update = $mysqli->prepare("UPDATE usuarios_escola SET senha = ? WHERE email = ?");
        $update->bind_param("ss", $novo_hash, $email);
        if ($update->execute()) {
            echo "✅ Senha atualizada! Agora use '123456'<br>";
        } else {
            echo "❌ Erro ao atualizar: " . $update->error . "<br>";
        }
        $update->close();
    }
} else {
    echo "❌ Usuário admin NÃO encontrado!<br>";
    echo "Criando usuário admin...<br>";
    
    $senha_hash = password_hash('123456', PASSWORD_DEFAULT);
    $nome = 'Administrador Sistema';
    $tipo = 'admin';
    $cpf = '111.111.111-11';
    $telefone = '(11) 99999-9999';
    
    $insert = $mysqli->prepare("INSERT INTO usuarios_escola (nome, email, senha, tipo_usuario, cpf, telefone, ativo, created_at) VALUES (?, ?, ?, ?, ?, ?, 1, NOW())");
    $insert->bind_param("ssssss", $nome, $email, $senha_hash, $tipo, $cpf, $telefone);
    
    if ($insert->execute()) {
        echo "✅ Usuário admin criado com sucesso!<br>";
        echo "Email: admin@hostipesp.com.br<br>";
        echo "Senha: 123456<br>";
    } else {
        echo "❌ Erro ao criar: " . $insert->error . "<br>";
    }
    $insert->close();
}

$stmt->close();

// Teste 4: Listar todos os usuários
echo "<h3>4. Lista de usuários cadastrados:</h3>";

$result = $mysqli->query("SELECT id, nome, email, tipo_usuario, ativo FROM usuarios_escola ORDER BY id");
if ($result && $result->num_rows > 0) {
    echo "<table border='1' cellpadding='5' cellspacing='0'>";
    echo "<tr><th>ID</th><th>Nome</th><th>Email</th><th>Tipo</th><th>Status</th></tr>";
    while ($row = $result->fetch_assoc()) {
        $status = $row['ativo'] == 1 ? 'Ativo' : 'Inativo';
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['nome']) . "</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "<td>" . $row['tipo_usuario'] . "</td>";
        echo "<td>" . $status . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "Nenhum usuário cadastrado.<br>";
}

// Teste 5: Tentativa de login simulada
echo "<h3>5. Simulação de Login:</h3>";

echo "<form method='POST' action=''>";
echo "<label>Email:</label> <input type='email' name='email' value='admin@hostipesp.com.br' style='margin:5px'><br>";
echo "<label>Senha:</label> <input type='password' name='senha' value='123456' style='margin:5px'><br>";
echo "<button type='submit'>Testar Login</button>";
echo "</form>";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $test_email = $_POST['email'];
    $test_senha = $_POST['senha'];
    
    echo "<h4>Resultado do teste:</h4>";
    
    $stmt = $mysqli->prepare("SELECT id, nome, email, senha, tipo_usuario, ativo FROM usuarios_escola WHERE email = ?");
    $stmt->bind_param("s", $test_email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        if ($user['ativo'] != 1) {
            echo "❌ Conta desativada!<br>";
        } elseif (password_verify($test_senha, $user['senha'])) {
            echo "✅ LOGIN BEM SUCEDIDO!<br>";
            echo "Usuário: " . $user['nome'] . "<br>";
            echo "Tipo: " . $user['tipo_usuario'] . "<br>";
            echo "Redirecionaria para: dashboard_" . $user['tipo_usuario'] . ".php<br>";
            
            // Criar sessão de teste
            session_start();
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_nome'] = $user['nome'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_tipo'] = $user['tipo_usuario'];
            
            echo "<br><a href='dashboard_" . $user['tipo_usuario'] . ".php' style='display:inline-block;padding:10px 20px;background:#2563eb;color:white;text-decoration:none;border-radius:5px;'>Ir para o Dashboard</a>";
        } else {
            echo "❌ Senha incorreta!<br>";
        }
    } else {
        echo "❌ Usuário não encontrado!<br>";
    }
    $stmt->close();
}

$mysqli->close();

echo "<hr>";
echo "<a href='index.php'>Voltar para a tela de login</a>";
?>