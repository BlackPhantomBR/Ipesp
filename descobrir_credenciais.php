<?php
// arquivo: encontrar_db_config.php
// Script para encontrar as configurações do banco de dados

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Procurando Configurações do Banco de Dados</h1>";

// Lista de possíveis arquivos de configuração
$arquivos_config = [
    '../classe/Config.class.php',
    '../classe/Database.class.php',
    '../config/database.php',
    '../db_config.php',
    '../settings.php',
    '../classe/Conexao.class.php',
    '../includes/config.php',
    '../config.php',
    '../.env',
];

echo "<h2>Verificando arquivos de configuração:</h2>";

foreach ($arquivos_config as $arquivo) {
    $caminho = dirname(__FILE__) . '/' . $arquivo;
    if (file_exists($caminho)) {
        echo "<strong>✅ Arquivo encontrado:</strong> " . $arquivo . "<br>";
        echo "<pre style='background: #f0f0f0; padding: 10px; overflow: auto; max-height: 300px;'>";
        echo htmlspecialchars(file_get_contents($caminho));
        echo "</pre><hr>";
    } else {
        echo "❌ Não encontrado: " . $arquivo . "<br>";
    }
}

// Procurar por arquivos com extensão .php que contenham palavras-chave
echo "<h2>Procurando em arquivos PHP por configurações de banco:</h2>";

$pastas_para_buscar = [
    '../classe/',
    '../includes/',
    '../config/',
    '../',
];

$palavras_chave = [
    'mysql',
    'mysqli',
    'PDO',
    'DB_HOST',
    'DB_USER',
    'DB_PASSWORD',
    'DB_NAME',
    'database',
    'conexao',
    'connect'
];

foreach ($pastas_para_buscar as $pasta) {
    $caminho_pasta = dirname(__FILE__) . '/' . $pasta;
    if (is_dir($caminho_pasta)) {
        $arquivos = glob($caminho_pasta . "*.php");
        foreach ($arquivos as $arquivo) {
            $conteudo = file_get_contents($arquivo);
            foreach ($palavras_chave as $palavra) {
                if (stripos($conteudo, $palavra) !== false) {
                    echo "🔍 Arquivo com possível configuração: " . str_replace(dirname(__FILE__), '', $arquivo) . "<br>";
                    break;
                }
            }
        }
    }
}

// Verificar se há alguma conexão ativa via phpMyAdmin
echo "<h2>Informações para acesso ao phpMyAdmin:</h2>";
echo "<p>Com base na estrutura, seu sistema está em: <strong>/home/ipesp4/htdocs/</strong></p>";
echo "<p>Para acessar o phpMyAdmin, tente:</p>";
echo "<ul>";
echo "<li><a href='https://ipesp.edu.br/phpmyadmin' target='_blank'>https://ipesp.edu.br/phpmyadmin</a></li>";
echo "<li><a href='https://ipesp.edu.br:2083/phpmyadmin' target='_blank'>https://ipesp.edu.br:2083/phpmyadmin</a></li>";
echo "<li><a href='https://ipesp.edu.br/cpanel' target='_blank'>https://ipesp.edu.br/cpanel</a> (depois procure por phpMyAdmin)</li>";
echo "</ul>";

echo "<h2>Credenciais típicas de hospedagem:</h2>";
echo "<ul>";
echo "<li><strong>Host:</strong> localhost ou mysql.ipesp.edu.br</li>";
echo "<li><strong>Usuário:</strong> ipesp4_ + nomedousuario (ex: ipesp4_admin, ipesp4_hostipesp)</li>";
echo "<li><strong>Banco de dados:</strong> ipesp4_ + nomedobanco (ex: ipesp4_sistema, ipesp4_hostipesp)</li>";
echo "<li><strong>Senha:</strong> A senha que você definiu ao criar o banco no cPanel</li>";
echo "</ul>";
?>