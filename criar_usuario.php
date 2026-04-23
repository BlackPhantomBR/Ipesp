<?php
// arquivo: setup_admin.php
// Execute este arquivo uma vez para criar o admin

$mysqli = new mysqli("179.188.16.43", "hostipesp", "Novasenha2026!", "hostipesp");

if ($mysqli->connect_error) {
    die("Erro de conexão: " . $mysqli->connect_error);
}

// Verificar se já existe admin
$check = $mysqli->query("SELECT id FROM usuarios_escola WHERE tipo_usuario = 'admin' LIMIT 1");

if ($check->num_rows == 0) {
    // Criar admin com senha 123456
    $nome = "Deni";
    $email = "deni@hostipesp.com.br";
    $senha_hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'; // senha: 123456
    
    $sql = "INSERT INTO usuarios_escola (nome, email, senha, tipo_usuario, ativo) VALUES (?, ?, ?, 'admin', 1)";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("sss", $nome, $email, $senha_hash);
    
    if ($stmt->execute()) {
        echo "✅ Administrador criado com sucesso!<br>";
        echo "Email: deni@hostipesp.com.br<br>";
        echo "Senha: 123456<br>";
    } else {
        echo "❌ Erro: " . $stmt->error . "<br>";
    }
    $stmt->close();
} else {
    echo "✅ Administrador já existe!<br>";
}

$mysqli->close();
?>