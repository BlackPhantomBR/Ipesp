// C:\xampp\htdocs\Sistema GCMSP\node_bot\bot.js

const { Client, LocalAuth } = require('whatsapp-web.js');
const qrcode = require('qrcode-terminal');
const express = require('express');
const cors = require('cors');
const fs = require('fs');

const app = express();
app.use(cors());
app.use(express.json());

// ============================================
// CONFIGURAÇÃO DO WHATSAPP CLIENT
// ============================================
const client = new Client({
    authStrategy: new LocalAuth({
        dataPath: './session'  // Salva a sessão na pasta do bot
    }),
    puppeteer: {
        headless: false,  // False para mostrar o navegador (pode ser true depois)
        args: ['--no-sandbox', '--disable-setuid-sandbox']
    }
});

let qrCodeAtual = '';
let statusConexao = 'desconectado';
let infoContato = null;

// ============================================
// QR CODE PARA LOGIN
// ============================================
client.on('qr', (qr) => {
    console.log('📱 Escaneie o QR Code:');
    qrcode.generate(qr, { small: true });
    qrCodeAtual = qr;
    statusConexao = 'aguardando_qr';
});

// ============================================
// CONEXÃO SUCEDIDA
// ============================================
client.on('ready', () => {
    console.log('✅ WhatsApp conectado com sucesso!');
    statusConexao = 'conectado';
    infoContato = client.info;
    
    // Salva o status em arquivo para o PHP ler
    fs.writeFileSync('status.json', JSON.stringify({
        status: 'conectado',
        numero: client.info.wid.user,
        nome: client.info.pushname
    }));
});

// ============================================
// DESCONECTADO
// ============================================
client.on('disconnected', (reason) => {
    console.log('❌ Desconectado:', reason);
    statusConexao = 'desconectado';
    fs.writeFileSync('status.json', JSON.stringify({
        status: 'desconectado',
        motivo: reason
    }));
});

// ============================================
// FUNÇÃO: ENVIAR MENSAGEM
// ============================================
async function enviarMensagem(numero, mensagem) {
    try {
        // Remove caracteres especiais do número
        let numeroFormatado = numero.toString().replace(/\D/g, '');
        
        // Adiciona 55 se não tiver
        if (!numeroFormatado.startsWith('55')) {
            numeroFormatado = '55' + numeroFormatado;
        }
        
        const chatId = `${numeroFormatado}@c.us`;
        
        console.log(`📤 Enviando para: ${numeroFormatado}`);
        
        const resultado = await client.sendMessage(chatId, mensagem);
        
        console.log(`✅ Enviado: ${numeroFormatado}`);
        
        return {
            sucesso: true,
            numero: numeroFormatado,
            timestamp: new Date().toISOString()
        };
        
    } catch (error) {
        console.log(`❌ Erro ao enviar para ${numero}: ${error.message}`);
        
        return {
            sucesso: false,
            numero: numero,
            erro: error.message,
            timestamp: new Date().toISOString()
        };
    }
}

// ============================================
// FUNÇÃO: ENVIAR EM LOTE
// ============================================
async function enviarEmLote(numeros, mensagem, delayMs = 3000) {
    const resultados = [];
    let enviados = 0;
    let falhas = 0;
    
    for (let i = 0; i < numeros.length; i++) {
        const numero = numeros[i].trim();
        
        if (!numero) continue;
        
        console.log(`[${i+1}/${numeros.length}] Processando: ${numero}`);
        
        const resultado = await enviarMensagem(numero, mensagem);
        resultados.push(resultado);
        
        if (resultado.sucesso) {
            enviados++;
        } else {
            falhas++;
        }
        
        // Delay entre mensagens
        if (i < numeros.length - 1) {
            await delay(delayMs);
        }
    }
    
    return {
        total: numeros.length,
        enviados: enviados,
        falhas: falhas,
        resultados: resultados,
        timestamp: new Date().toISOString()
    };
}

function delay(ms) {
    return new Promise(resolve => setTimeout(resolve, ms));
}

// ============================================
// API: VERIFICAR STATUS
// ============================================
app.get('/api/status', (req, res) => {
    res.json({
        status: statusConexao,
        conectado: statusConexao === 'conectado',
        info: infoContato,
        qrCode: qrCodeAtual
    });
});

// ============================================
// API: ENVIAR MENSAGEM ÚNICA
// ============================================
app.post('/api/enviar', async (req, res) => {
    const { numero, mensagem } = req.body;
    
    if (!numero || !mensagem) {
        return res.status(400).json({ erro: 'Número e mensagem são obrigatórios' });
    }
    
    if (statusConexao !== 'conectado') {
        return res.status(503).json({ erro: 'WhatsApp não conectado. Escaneie o QR Code primeiro.' });
    }
    
    const resultado = await enviarMensagem(numero, mensagem);
    res.json(resultado);
});

// ============================================
// API: ENVIAR EM LOTE
// ============================================
app.post('/api/enviar-lote', async (req, res) => {
    const { numeros, mensagem, delay = 3 } = req.body;
    
    if (!numeros || !mensagem) {
        return res.status(400).json({ erro: 'Números e mensagem são obrigatórios' });
    }
    
    if (statusConexao !== 'conectado') {
        return res.status(503).json({ erro: 'WhatsApp não conectado. Escaneie o QR Code primeiro.' });
    }
    
    // Converte string para array se necessário
    let listaNumeros = Array.isArray(numeros) ? numeros : numeros.split(',').map(n => n.trim());
    
    const resultado = await enviarEmLote(listaNumeros, mensagem, delay * 1000);
    res.json(resultado);
});

// ============================================
// API: GERAR QR CODE NOVO
// ============================================
app.post('/api/reiniciar', (req, res) => {
    console.log('🔄 Reiniciando cliente...');
    client.destroy();
    setTimeout(() => {
        client.initialize();
    }, 2000);
    res.json({ status: 'reiniciando', mensagem: 'Cliente será reiniciado em alguns segundos' });
});

// ============================================
// INICIAR O SERVIDOR
// ============================================
const PORT = 3000;
app.listen(PORT, () => {
    console.log(`🚀 API rodando em http://localhost:${PORT}`);
    console.log('📱 Iniciando WhatsApp Client...');
});

client.initialize();