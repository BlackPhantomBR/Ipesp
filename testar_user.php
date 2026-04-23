<?php
// arquivo: testar_senha.php
// Testar se a senha 123456 funciona

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Teste de Senha</h1>";

$host = 'hostipesp.mysql.dbaas.com.br';
$user = 'hostipesp';
$password = 'NovaSenha2026!';
$database = 'hostipesp';

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Erro de conexão: " . $conn->connect_error);
}

$email = 'professor@hostipesp.com.br';
$senha_teste = '123456';

$stmt = $conn->prepare("SELECT id, nome, email, senha FROM usuarios_escola WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    
    echo "<strong>Usuário:</strong> " . $user['Professor Carlos Silva'] . "<br>";
    echo "<strong>Email:</strong> " . $user['professor@hostipesp.com.br@hostipesp.com.br'] . "<br>";
    echo "<strong>Hash no banco:</strong> " . $user['$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'] . "<br>";
    echo "<strong>Testando senha:</strong> " . $senha_teste . "<br>";
    
    if (password_verify($senha_teste, $user['senha'])) {
        echo "<strong style='color: green;'>✅ Senha correta! Login funcionará.</strong><br>";
    } else {
        echo "<strong style='color: red;'>❌ Senha incorreta! Será corrigida agora.</strong><br>";
        
        // Corrigir a senha
        $novo_hash = password_hash('123456', PASSWORD_DEFAULT);
        $update = $conn->prepare("UPDATE usuarios_escola SET senha = ? WHERE email = ?");
        $update->bind_param("ss", $novo_hash, $email);
        
        if ($update->execute()) {
            echo "✅ Senha corrigida para: 123456<br>";
            echo "Novo hash: " . $novo_hash . "<br>";
        } else {
            echo "❌ Erro ao corrigir: " . $update->error . "<br>";
        }
        $update->close();
    }
} else {
    echo "❌ Usuário não encontrado!<br>";
}

$stmt->close();
$conn->close();

echo "<hr>";
echo "<a href='index.php'>Voltar para o login</a>";
?>