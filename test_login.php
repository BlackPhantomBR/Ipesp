<?php
// arquivo: test_login.php
// Script para debug do login

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Debug do Sistema de Login - HOSTIPESP</h1>";

// Teste 1: Conexão com o banco de dados
echo "<h3>Teste 1: Conexão com o Banco de Dados</h3>";
$host = '179.188.16.43';
$user = 'hostipesp';
$password = 'Novasenha2026!';
$database = 'hostipesp';

$mysqli = new mysqli($host, $user, $password, $database);

if ($mysqli->connect_error) {
    echo "❌ Erro de conexão: " . $mysqli->connect_error . "<br>";
    exit();
} else {
    echo "✅ Conexão bem sucedida!<br>";
}

// Teste 2: Verificar se o banco de dados existe
echo "<h3>Teste 2: Verificar Banco de Dados</h3>";
$result = $mysqli->query("SELECT DATABASE()");
$row = $result->fetch_row();
echo "Banco de dados atual: " . $row[0] . "<br>";

// Teste 3: Verificar se a tabela usuarios_escola existe
echo "<h3>Teste 3: Verificar Tabela usuarios_escola</h3>";
$result = $mysqli->query("SHOW TABLES LIKE 'usuarios_escola'");
if ($result->num_rows > 0) {
    echo "✅ Tabela 'usuarios_escola' existe!<br>";
} else {
    echo "❌ Tabela 'usuarios_escola' NÃO existe!<br>";
    
    // Criar a tabela
    echo "<h3>Criando tabela usuarios_escola...</h3>";
    $sql_create = "CREATE TABLE IF NOT EXISTS usuarios_escola (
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
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    if ($mysqli->query($sql_create)) {
        echo "✅ Tabela criada com sucesso!<br>";
    } else {
        echo "❌ Erro ao criar tabela: " . $mysqli->error . "<br>";
    }
}

// Teste 4: Verificar se o usuário admin existe
echo "<h3>Teste 4: Verificar Usuário Admin</h3>";
$email = 'admin@hostipesp.com.br';
$stmt = $mysqli->prepare("SELECT id, nome, email, senha, tipo_usuario, ativo FROM usuarios_escola WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $usuario = $result->fetch_assoc();
    echo "✅ Usuário encontrado!<br>";
    echo "ID: " . $usuario['id'] . "<br>";
    echo "Nome: " . $usuario['nome'] . "<br>";
    echo "Email: " . $usuario['email'] . "<br>";
    echo "Tipo: " . $usuario['tipo_usuario'] . "<br>";
    echo "Ativo: " . ($usuario['ativo'] == 1 ? 'Sim' : 'Não') . "<br>";
    echo "Hash da senha: " . $usuario['senha'] . "<br>";
    
    // Testar a senha 123456
    $senha_teste = '123456';
    if (password_verify($senha_teste, $usuario['senha'])) {
        echo "✅ Senha '123456' é válida!<br>";
    } else {
        echo "❌ Senha '123456' NÃO é válida!<br>";
        
        // Atualizar a senha
        echo "<h3>Atualizando senha do admin...</h3>";
        $nova_senha_hash = password_hash('123456', PASSWORD_DEFAULT);
        $update = $mysqli->prepare("UPDATE usuarios_escola SET senha = ? WHERE email = ?");
        $update->bind_param("ss", $nova_senha_hash, $email);
        
        if ($update->execute()) {
            echo "✅ Senha atualizada com sucesso!<br>";
            echo "Novo hash: " . $nova_senha_hash . "<br>";
        } else {
            echo "❌ Erro ao atualizar senha: " . $update->error . "<br>";
        }
        $update->close();
    }
} else {
    echo "❌ Usuário admin NÃO encontrado!<br>";
    
    // Criar usuário admin
    echo "<h3>Criando usuário admin...</h3>";
    $nome = 'Administrador Sistema';
    $email = 'admin@hostipesp.com.br';
    $senha_hash = password_hash('123456', PASSWORD_DEFAULT);
    $tipo = 'admin';
    $cpf = '111.111.111-11';
    $telefone = '(11) 99999-9999';
    
    $insert = $mysqli->prepare("INSERT INTO usuarios_escola (nome, email, senha, tipo_usuario, cpf, telefone, ativo) VALUES (?, ?, ?, ?, ?, ?, 1)");
    $insert->bind_param("ssssss", $nome, $email, $senha_hash, $tipo, $cpf, $telefone);
    
    if ($insert->execute()) {
        echo "✅ Usuário admin criado com sucesso!<br>";
        echo "Email: admin@hostipesp.com.br<br>";
        echo "Senha: 123456<br>";
    } else {
        echo "❌ Erro ao criar usuário: " . $insert->error . "<br>";
    }
    $insert->close();
}

$stmt->close();

// Teste 5: Testar o processo de login completo
echo "<h3>Teste 5: Simulação de Login</h3>";
echo "<form method='POST' action=''>";
echo "<input type='email' name='email' value='admin@hostipesp.com.br' placeholder='Email'><br><br>";
echo "<input type='password' name='senha' value='123456' placeholder='Senha'><br><br>";
echo "<button type='submit'>Testar Login</button>";
echo "</form>";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $test_email = $_POST['email'];
    $test_senha = $_POST['senha'];
    
    echo "<h4>Testando login com: $test_email</h4>";
    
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
            
            // Simular criação de sessão
            session_start();
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_nome'] = $user['nome'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_tipo'] = $user['tipo_usuario'];
            echo "✅ Sessão criada com sucesso!<br>";
            
            echo "<a href='dashboard_" . $user['tipo_usuario'] . ".php'>Clique aqui para ir ao dashboard</a>";
        } else {
            echo "❌ Senha incorreta!<br>";
        }
    } else {
        echo "❌ Usuário não encontrado!<br>";
    }
    $stmt->close();
}

$mysqli->close();
?>