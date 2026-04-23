<?php
// ============================================
// CONFIGURAÇÃO AUTOMÁTICA DO NODE.JS
// ============================================

define('BASE_DIR', __DIR__);
define('NODE_DIR', BASE_DIR . '/node_portable');
define('BOT_DIR', BASE_DIR . '/node_bot');
define('NODE_EXE', NODE_DIR . '/node.exe');
define('API_URL', 'http://localhost:3000/api');

// Criar pastas necessárias
if (!file_exists(NODE_DIR)) mkdir(NODE_DIR, 0777, true);
if (!file_exists(BOT_DIR)) mkdir(BOT_DIR, 0777, true);

// ============================================
// FUNÇÃO: BAIXAR NODE.JS PORTÁTIL
// ============================================
function baixarNodePortatil() {
    echo "📦 Baixando Node.js portátil...\n";
    
    // URL do Node.js para Windows (64 bits)
    $nodeUrl = 'https://nodejs.org/dist/v20.11.0/node-v20.11.0-win-x64.zip';
    $zipFile = BASE_DIR . '/temp/node.zip';
    
    if (!file_exists(BASE_DIR . '/temp')) mkdir(BASE_DIR . '/temp', 0777, true);
    
    // Baixar arquivo
    $ch = curl_init($nodeUrl);
    $fp = fopen($zipFile, 'wb');
    curl_setopt($ch, CURLOPT_FILE, $fp);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 300);
    curl_exec($ch);
    curl_close($ch);
    fclose($fp);
    
    // Extrair zip
    $zip = new ZipArchive();
    if ($zip->open($zipFile) === TRUE) {
        $zip->extractTo(BASE_DIR . '/temp/');
        $zip->close();
        
        // Copiar node.exe para pasta node_portable
        $extractedFolder = BASE_DIR . '/temp/node-v20.11.0-win-x64';
        if (file_exists($extractedFolder . '/node.exe')) {
            copy($extractedFolder . '/node.exe', NODE_DIR . '/node.exe');
            copy($extractedFolder . '/npm.cmd', NODE_DIR . '/npm.cmd');
            
            // Copiar pasta node_modules se existir
            if (is_dir($extractedFolder . '/node_modules')) {
                copyDir($extractedFolder . '/node_modules', NODE_DIR . '/node_modules');
            }
        }
        
        // Limpar arquivos temporários
        unlink($zipFile);
        deleteDir($extractedFolder);
        
        return file_exists(NODE_EXE);
    }
    
    return false;
}

// ============================================
// FUNÇÃO: CONFIGURAR BOT DO WHATSAPP
// ============================================
function configurarBotWhatsApp() {
    // package.json
    $packageJson = BOT_DIR . '/package.json';
    if (!file_exists($packageJson)) {
        $package = [
            'name' => 'whatsapp-bot',
            'version' => '1.0.0',
            'dependencies' => [
                'whatsapp-web.js' => '^1.23.0',
                'qrcode-terminal' => '^0.12.0',
                'express' => '^4.18.0',
                'cors' => '^2.8.5'
            ]
        ];
        file_put_contents($packageJson, json_encode($package, JSON_PRETTY_PRINT));
    }
    
    // bot.js
    $botJs = BOT_DIR . '/bot.js';
    if (!file_exists($botJs)) {
        $botCode = <<<'BOT'
const { Client, LocalAuth } = require('whatsapp-web.js');
const qrcode = require('qrcode-terminal');
const express = require('express');
const cors = require('cors');
const fs = require('fs');

const app = express();
app.use(cors());
app.use(express.json());

const client = new Client({
    authStrategy: new LocalAuth({ dataPath: './session' }),
    puppeteer: {
        headless: true,
        args: ['--no-sandbox', '--disable-setuid-sandbox']
    }
});

let qrCodeAtual = '';
let statusConexao = 'desconectado';

client.on('qr', (qr) => {
    qrCodeAtual = qr;
    statusConexao = 'aguardando_qr';
    console.log('QR Code gerado');
});

client.on('ready', () => {
    statusConexao = 'conectado';
    console.log('✅ WhatsApp conectado!');
    fs.writeFileSync('status.json', JSON.stringify({
        status: 'conectado',
        numero: client.info.wid.user
    }));
});

client.on('disconnected', () => {
    statusConexao = 'desconectado';
    fs.writeFileSync('status.json', JSON.stringify({ status: 'desconectado' }));
});

async function enviarMensagem(numero, mensagem) {
    try {
        let numeroFormatado = numero.toString().replace(/\D/g, '');
        if (!numeroFormatado.startsWith('55')) {
            numeroFormatado = '55' + numeroFormatado;
        }
        const chatId = `${numeroFormatado}@c.us`;
        await client.sendMessage(chatId, mensagem);
        return { sucesso: true, numero: numeroFormatado };
    } catch (error) {
        return { sucesso: false, numero: numero, erro: error.message };
    }
}

app.get('/api/status', (req, res) => {
    res.json({ status: statusConexao, qrCode: qrCodeAtual });
});

app.post('/api/enviar', async (req, res) => {
    const { numero, mensagem } = req.body;
    if (statusConexao !== 'conectado') {
        return res.status(503).json({ erro: 'WhatsApp não conectado' });
    }
    const resultado = await enviarMensagem(numero, mensagem);
    res.json(resultado);
});

app.post('/api/enviar-lote', async (req, res) => {
    const { numeros, mensagem, delay = 3 } = req.body;
    if (statusConexao !== 'conectado') {
        return res.status(503).json({ erro: 'WhatsApp não conectado' });
    }
    
    const resultados = [];
    let enviados = 0, falhas = 0;
    
    for (let i = 0; i < numeros.length; i++) {
        const resultado = await enviarMensagem(numeros[i], mensagem);
        resultados.push(resultado);
        if (resultado.sucesso) enviados++;
        else falhas++;
        if (i < numeros.length - 1) await new Promise(r => setTimeout(r, delay * 1000));
    }
    
    res.json({ total: numeros.length, enviados, falhas, resultados });
});

app.post('/api/reiniciar', (req, res) => {
    client.destroy();
    setTimeout(() => client.initialize(), 2000);
    res.json({ status: 'reiniciando' });
});

const PORT = 3000;
app.listen(PORT, () => console.log(`API rodando na porta ${PORT}`));
client.initialize();
BOT;
        file_put_contents($botJs, $botCode);
    }
    
    // Instalar dependências
    if (!file_exists(BOT_DIR . '/node_modules')) {
        $cmd = NODE_DIR . '/npm.cmd install --prefix ' . escapeshellarg(BOT_DIR);
        exec($cmd . ' 2>&1', $output, $returnCode);
        return $returnCode === 0;
    }
    
    return true;
}

// ============================================
// FUNÇÃO: INICIAR BOT EM BACKGROUND
// ============================================
function iniciarBotBackground() {
    // Verificar se já está rodando
    $connection = @fsockopen('localhost', 3000);
    if ($connection) {
        fclose($connection);
        return true;
    }
    
    // Iniciar o bot em background
    $cmd = 'start /B ' . escapeshellarg(NODE_EXE) . ' ' . escapeshellarg(BOT_DIR . '/bot.js');
    pclose(popen($cmd, 'r'));
    
    // Aguardar iniciar
    sleep(5);
    return false;
}

// ============================================
// FUNÇÕES AUXILIARES
// ============================================
function copyDir($src, $dst) {
    $dir = opendir($src);
    @mkdir($dst);
    while(false !== ($file = readdir($dir))) {
        if (($file != '.') && ($file != '..')) {
            if (is_dir($src . '/' . $file)) {
                copyDir($src . '/' . $file, $dst . '/' . $file);
            } else {
                copy($src . '/' . $file, $dst . '/' . $file);
            }
        }
    }
    closedir($dir);
}

function deleteDir($dir) {
    if (!file_exists($dir)) return;
    $files = array_diff(scandir($dir), ['.', '..']);
    foreach ($files as $file) {
        (is_dir("$dir/$file")) ? deleteDir("$dir/$file") : unlink("$dir/$file");
    }
    return rmdir($dir);
}

function chamarAPI($endpoint, $metodo = 'GET', $dados = null) {
    $url = API_URL . $endpoint;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    
    if ($metodo === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($dados) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($dados));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        }
    }
    
    $resposta = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        return ['erro' => 'API não disponível'];
    }
    
    return json_decode($resposta, true);
}

// ============================================
// EXECUÇÃO PRINCIPAL
// ============================================

// Verificar/Instalar Node.js
if (!file_exists(NODE_EXE)) {
    echo "<script>console.log('📦 Baixando Node.js...');</script>";
    if (!baixarNodePortatil()) {
        die('<div style="color:red;padding:20px;">❌ Erro ao baixar Node.js. Verifique sua conexão com a internet.</div>');
    }
}

// Configurar Bot
if (!file_exists(BOT_DIR . '/bot.js')) {
    configurarBotWhatsApp();
}

// Iniciar Bot
iniciarBotBackground();

// Obter status
$status = chamarAPI('/status');

?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WhatsApp Sender - Sistema GCMSP</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        .container { max-width: 1200px; margin: 0 auto; }
        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { color: white; font-size: 28px; margin-bottom: 10px; }
        .header h1 i { color: #25D366; margin-right: 10px; }
        .header p { color: rgba(255,255,255,0.7); }
        
        .status-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
        }
        .status-indicator { display: flex; align-items: center; gap: 10px; }
        .status-dot {
            width: 12px; height: 12px; border-radius: 50%;
            animation: pulse 2s infinite;
        }
        .status-dot.conectado { background: #25D366; box-shadow: 0 0 10px #25D366; }
        .status-dot.aguardando_qr { background: #ff9800; box-shadow: 0 0 10px #ff9800; }
        .status-dot.desconectado { background: #f44336; box-shadow: 0 0 10px #f44336; }
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.5; } }
        
        .btn-reiniciar {
            background: #f44336; color: white; border: none;
            padding: 10px 20px; border-radius: 8px; cursor: pointer;
        }
        .qr-container {
            background: white; border-radius: 16px; padding: 20px;
            text-align: center; margin-bottom: 30px; display: none;
        }
        .qr-container img { max-width: 200px; margin: 15px 0; }
        
        .main-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
        @media (max-width: 768px) { .main-grid { grid-template-columns: 1fr; } }
        
        .card {
            background: white; border-radius: 16px; padding: 25px;
        }
        .card h2 { font-size: 18px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .card h2 i { color: #667eea; }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; }
        .form-group textarea, .form-group input {
            width: 100%; padding: 12px; border: 2px solid #e0e0e0;
            border-radius: 10px; font-family: inherit;
        }
        .form-group textarea:focus, .form-group input:focus {
            outline: none; border-color: #667eea;
        }
        .form-group textarea { resize: vertical; min-height: 120px; }
        
        .btn-enviar {
            width: 100%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white; border: none; padding: 14px; border-radius: 10px;
            font-weight: 600; cursor: pointer;
        }
        .results {
            background: #f5f5f5; border-radius: 10px; padding: 15px;
            margin-top: 20px; max-height: 300px; overflow-y: auto;
        }
        .result-item { padding: 10px; border-bottom: 1px solid #ddd; font-size: 13px; }
        .result-item.success { color: #2e7d32; background: #e8f5e9; margin: 5px 0; border-radius: 8px; }
        .result-item.error { color: #c62828; background: #ffebee; margin: 5px 0; border-radius: 8px; }
        .loading {
            display: inline-block; width: 20px; height: 20px;
            border: 2px solid #f3f3f3; border-top: 2px solid #667eea;
            border-radius: 50%; animation: spin 1s linear infinite;
            margin-right: 10px;
        }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        
        .setup-progress {
            background: white; border-radius: 16px; padding: 30px;
            text-align: center; margin-bottom: 30px;
        }
        .setup-progress .spinner {
            width: 40px; height: 40px; border: 4px solid #f3f3f3;
            border-top: 4px solid #25D366; border-radius: 50%;
            animation: spin 1s linear infinite; margin: 0 auto 15px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fab fa-whatsapp"></i> WhatsApp Sender</h1>
            <p>Sistema de envio de mensagens em lote via WhatsApp</p>
        </div>

        <div id="setupProgress" class="setup-progress" style="display: none;">
            <div class="spinner"></div>
            <h3>Configurando o sistema...</h3>
            <p>Aguarde enquanto preparamos o ambiente para envio de mensagens.</p>
            <small id="setupMessage">Iniciando configuração...</small>
        </div>

        <div id="mainContent" style="display: block;">
            <!-- Status Card -->
            <div class="status-card">
                <div class="status-indicator">
                    <div class="status-dot <?php echo isset($status['status']) ? $status['status'] : 'desconectado'; ?>"></div>
                    <div>
                        <strong>Status:</strong> 
                        <?php 
                        if(isset($status['status'])) {
                            switch($status['status']) {
                                case 'conectado': echo '✅ Conectado'; break;
                                case 'aguardando_qr': echo '📱 Aguardando QR Code'; break;
                                default: echo '❌ Desconectado';
                            }
                        } else {
                            echo '🔄 Iniciando bot...';
                        }
                        ?>
                    </div>
                </div>
                <button class="btn-reiniciar" onclick="reiniciarBot()">
                    <i class="fas fa-sync-alt"></i> Reiniciar Bot
                </button>
            </div>

            <!-- QR Code Container -->
            <div class="qr-container" id="qrContainer">
                <h3><i class="fas fa-qrcode"></i> Escaneie o QR Code</h3>
                <p>Abra o WhatsApp no celular > Configurações > Dispositivos Conectados</p>
                <div id="qrCodeImage"></div>
            </div>

            <!-- Main Grid -->
            <div class="main-grid">
                <div class="card">
                    <h2><i class="fas fa-envelope"></i> Envio Único</h2>
                    <form id="formUnico">
                        <div class="form-group">
                            <label>📞 Número (com DDD):</label>
                            <input type="text" id="numeroUnico" placeholder="Ex: 11999999999" required>
                            <small>Não precisa colocar 55, apenas DDD + número</small>
                        </div>
                        <div class="form-group">
                            <label>💬 Mensagem:</label>
                            <textarea id="mensagemUnica" placeholder="Digite sua mensagem..." required></textarea>
                        </div>
                        <button type="submit" class="btn-enviar">
                            <i class="fas fa-paper-plane"></i> Enviar Mensagem
                        </button>
                    </form>
                    <div id="resultadoUnico" class="results" style="display: none;"></div>
                </div>

                <div class="card">
                    <h2><i class="fas fa-layer-group"></i> Envio em Lote</h2>
                    <form id="formLote">
                        <div class="form-group">
                            <label>📞 Números (um por linha ou separados por vírgula):</label>
                            <textarea id="numerosLote" placeholder="11999999999&#10;11988888888&#10;11977777777" required></textarea>
                        </div>
                        <div class="form-group">
                            <label>💬 Mensagem:</label>
                            <textarea id="mensagemLote" placeholder="Digite sua mensagem..." required></textarea>
                        </div>
                        <div class="form-group">
                            <label>⏱️ Atraso entre mensagens (segundos):</label>
                            <input type="number" id="delayLote" value="3" min="1" max="10">
                        </div>
                        <button type="submit" class="btn-enviar">
                            <i class="fas fa-rocket"></i> Enviar para Todos
                        </button>
                    </form>
                    <div id="resultadoLote" class="results" style="display: none;"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let statusInterval;

        function verificarStatus() {
            fetch('http://localhost:3000/api/status')
                .then(response => response.json())
                .then(data => {
                    const qrContainer = document.getElementById('qrContainer');
                    
                    if (data.status === 'aguardando_qr' && data.qrCode) {
                        qrContainer.style.display = 'block';
                        const qrUrl = `https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${encodeURIComponent(data.qrCode)}`;
                        document.getElementById('qrCodeImage').innerHTML = `<img src="${qrUrl}" alt="QR Code">`;
                    } else {
                        qrContainer.style.display = 'none';
                    }
                    
                    // Atualizar status visual
                    const statusDot = document.querySelector('.status-dot');
                    const statusText = document.querySelector('.status-card div div');
                    
                    if (data.status === 'conectado') {
                        statusDot.className = 'status-dot conectado';
                        if (statusText) statusText.innerHTML = '<strong>Status:</strong> ✅ Conectado';
                    } else if (data.status === 'aguardando_qr') {
                        statusDot.className = 'status-dot aguardando_qr';
                        if (statusText) statusText.innerHTML = '<strong>Status:</strong> 📱 Aguardando QR Code';
                    } else {
                        statusDot.className = 'status-dot desconectado';
                        if (statusText) statusText.innerHTML = '<strong>Status:</strong> ❌ Desconectado';
                    }
                })
                .catch(() => {
                    // Bot ainda não respondeu, aguardar
                });
        }

        document.getElementById('formUnico').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const numero = document.getElementById('numeroUnico').value;
            const mensagem = document.getElementById('mensagemUnica').value;
            const resultadoDiv = document.getElementById('resultadoUnico');
            const btn = e.target.querySelector('button');
            
            btn.disabled = true;
            btn.innerHTML = '<span class="loading"></span> Enviando...';
            resultadoDiv.style.display = 'block';
            resultadoDiv.innerHTML = '<div class="result-item">📤 Enviando mensagem...</div>';
            
            try {
                const response = await fetch('http://localhost:3000/api/enviar', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ numero, mensagem })
                });
                
                const result = await response.json();
                
                if (result.sucesso) {
                    resultadoDiv.innerHTML = `
                        <div class="result-item success">
                            ✅ Mensagem enviada com sucesso para ${result.numero}
                        </div>
                    `;
                    document.getElementById('mensagemUnica').value = '';
                } else {
                    resultadoDiv.innerHTML = `
                        <div class="result-item error">
                            ❌ Erro ao enviar: ${result.erro || 'Erro desconhecido'}
                        </div>
                    `;
                }
            } catch (error) {
                resultadoDiv.innerHTML = `
                    <div class="result-item error">
                        ❌ Erro de conexão: Aguarde o bot iniciar completamente
                    </div>
                `;
            }
            
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-paper-plane"></i> Enviar Mensagem';
        });

        document.getElementById('formLote').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const numerosInput = document.getElementById('numerosLote').value;
            const mensagem = document.getElementById('mensagemLote').value;
            const delay = document.getElementById('delayLote').value;
            const resultadoDiv = document.getElementById('resultadoLote');
            const btn = e.target.querySelector('button');
            
            let numeros = numerosInput.split(/[,\n]+/).map(n => n.trim());
            
            btn.disabled = true;
            btn.innerHTML = '<span class="loading"></span> Enviando lote...';
            resultadoDiv.style.display = 'block';
            resultadoDiv.innerHTML = '<div class="result-item">📤 Iniciando envio em lote...</div>';
            
            try {
                const response = await fetch('http://localhost:3000/api/enviar-lote', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ numeros, mensagem, delay: parseInt(delay) })
                });
                
                const result = await response.json();
                
                if (result.enviados !== undefined) {
                    resultadoDiv.innerHTML = `
                        <div class="result-item success">
                            <strong>📊 RESUMO DO ENVIO</strong><br>
                            ✅ Enviados: ${result.enviados}<br>
                            ❌ Falhas: ${result.falhas}<br>
                            📊 Total: ${result.total}
                        </div>
                        <div style="margin-top: 10px;">
                            ${result.resultados.map(r => `
                                <div class="result-item ${r.sucesso ? 'success' : 'error'}">
                                    ${r.sucesso ? '✅' : '❌'} ${r.numero}
                                    ${r.erro ? `<br><small>Erro: ${r.erro}</small>` : ''}
                                </div>
                            `).join('')}
                        </div>
                    `;
                }
            } catch (error) {
                resultadoDiv.innerHTML = `
                    <div class="result-item error">
                        ❌ Erro de conexão: Aguarde o bot iniciar completamente
                    </div>
                `;
            }
            
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-rocket"></i> Enviar para Todos';
        });

        function reiniciarBot() {
            if (confirm('Tem certeza que deseja reiniciar o bot? Você precisará escanear o QR Code novamente.')) {
                fetch('http://localhost:3000/api/reiniciar', { method: 'POST' })
                    .then(() => {
                        alert('Bot reiniciado! Aguarde o QR Code aparecer.');
                        setTimeout(() => verificarStatus(), 3000);
                    });
            }
        }

        // Iniciar verificação
        statusInterval = setInterval(verificarStatus, 3000);
        verificarStatus();
    </script>
</body>
</html>