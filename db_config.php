<?php
// arquivo: db_config.php
// Configurações do banco de dados - Versão corrigida

// Ativar debug temporariamente
error_reporting(E_ALL);
ini_set('display_errors', 1);

define('DB_HOST', 'hostipesp.mysql.dbaas.com.br');
define('DB_USER', 'hostipesp');
define('DB_PASS', 'NovaSenha2026!');
define('DB_NAME', 'hostipesp');

function conectarDB() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        die("Erro de conexão: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8mb4");
    
    // Remover a linha que causa erro - MySQL não tem suporte a este fuso horário
    // $conn->query("SET time_zone = 'America/Sao_Paulo'");
    
    // Alternativa: usar o fuso horário do PHP ou UTC
    // $conn->query("SET time_zone = '-03:00'"); // UTC-3 para Brasília
    
    return $conn;
}

function fecharDB($conn) {
    if ($conn) {
        $conn->close();
    }
}

// Testar conexão
function testarConexao() {
    try {
        $conn = conectarDB();
        echo "✅ Conexão bem sucedida!<br>";
        
        $result = $conn->query("SELECT NOW() as agora, DATABASE() as banco, VERSION() as versao");
        $row = $result->fetch_assoc();
        echo "Banco: " . $row['banco'] . "<br>";
        echo "Versão MySQL: " . $row['versao'] . "<br>";
        echo "Data/Hora servidor: " . $row['agora'] . "<br>";
        
        fecharDB($conn);
        return true;
    } catch (Exception $e) {
        echo "❌ Erro: " . $e->getMessage() . "<br>";
        return false;
    }
}

// Se o arquivo for chamado diretamente, testar conexão
if (basename($_SERVER['PHP_SELF']) == 'db_config.php') {
    testarConexao();
}
?>