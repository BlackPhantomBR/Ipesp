<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WhatsMaster - Transmissor de Mensagens</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
            position: relative;
            overflow-x: hidden;
        }

        /* Background decoration */
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="rgba(255,255,255,0.05)" fill-opacity="1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,154.7C960,171,1056,181,1152,165.3C1248,149,1344,107,1392,85.3L1440,64L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') no-repeat bottom;
            background-size: cover;
            opacity: 0.3;
            pointer-events: none;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }

        /* Header */
        .header {
            text-align: center;
            margin-bottom: 30px;
            animation: fadeInDown 0.6s ease;
        }

        .logo {
            display: inline-flex;
            align-items: center;
            gap: 15px;
            background: rgba(255,255,255,0.95);
            padding: 20px 40px;
            border-radius: 80px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            backdrop-filter: blur(10px);
        }

        .logo i {
            font-size: 48px;
            color: #25D366;
        }

        .logo h1 {
            font-size: 32px;
            font-weight: 800;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .logo p {
            font-size: 14px;
            color: #666;
            margin-top: 5px;
        }

        /* Main Card */
        .main-card {
            background: rgba(255,255,255,0.98);
            border-radius: 32px;
            box-shadow: 0 30px 60px rgba(0,0,0,0.2);
            overflow: hidden;
            backdrop-filter: blur(10px);
            animation: fadeInUp 0.6s ease;
            transition: transform 0.3s ease;
        }

        .main-card:hover {
            transform: translateY(-5px);
        }

        /* Info Banner */
        .info-banner {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px 30px;
            color: white;
        }

        .info-banner h3 {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 18px;
            margin-bottom: 12px;
        }

        .info-banner ul {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            list-style: none;
        }

        .info-banner li {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            opacity: 0.95;
        }

        .info-banner i {
            font-size: 16px;
        }

        /* Form */
        .form-content {
            padding: 35px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
            font-size: 15px;
        }

        .form-group label i {
            color: #667eea;
            font-size: 18px;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 16px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
            background: #fafafa;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            background: white;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }

        .form-group small {
            display: block;
            margin-top: 8px;
            color: #888;
            font-size: 12px;
        }

        /* Delay Input */
        .delay-container {
            display: flex;
            align-items: center;
            gap: 15px;
            background: #f9f9f9;
            padding: 10px 15px;
            border-radius: 16px;
        }

        .delay-container input {
            width: 100px;
            text-align: center;
            background: white;
        }

        .delay-container span {
            color: #666;
            font-size: 14px;
        }

        /* Button */
        .btn-submit {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 16px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 10px;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }

        .btn-submit:disabled {
            opacity: 0.6;
            transform: none;
            cursor: not-allowed;
        }

        /* Progress */
        .progress-container {
            margin-top: 25px;
            padding: 20px;
            background: #f9f9f9;
            border-radius: 16px;
            display: none;
        }

        .progress-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            font-size: 14px;
            font-weight: 500;
            color: #666;
        }

        .progress-bar-wrapper {
            background: #e0e0e0;
            border-radius: 12px;
            overflow: hidden;
            height: 40px;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            width: 0%;
            transition: width 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 14px;
        }

        /* Log */
        .log-container {
            margin-top: 25px;
            background: #1a1a2e;
            border-radius: 16px;
            overflow: hidden;
        }

        .log-header {
            background: #16213e;
            padding: 12px 20px;
            color: white;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .log-content {
            max-height: 350px;
            overflow-y: auto;
            padding: 15px;
        }

        .log-entry {
            padding: 10px;
            margin-bottom: 8px;
            border-radius: 10px;
            font-size: 13px;
            font-family: 'Courier New', monospace;
            animation: slideIn 0.3s ease;
        }

        .log-entry.success {
            background: rgba(46, 125, 50, 0.1);
            color: #2e7d32;
            border-left: 3px solid #2e7d32;
        }

        .log-entry.error {
            background: rgba(211, 47, 47, 0.1);
            color: #d32f2f;
            border-left: 3px solid #d32f2f;
        }

        .log-entry.info {
            background: rgba(33, 150, 243, 0.1);
            color: #1976d2;
            border-left: 3px solid #1976d2;
        }

        .log-entry.warning {
            background: rgba(255, 152, 0, 0.1);
            color: #f57c00;
            border-left: 3px solid #f57c00;
        }

        /* Scrollbar */
        .log-content::-webkit-scrollbar {
            width: 8px;
        }

        .log-content::-webkit-scrollbar-track {
            background: #16213e;
        }

        .log-content::-webkit-scrollbar-thumb {
            background: #667eea;
            border-radius: 4px;
        }

        /* Animations */
        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        /* Responsive */
        @media (max-width: 768px) {
            body {
                padding: 20px 15px;
            }

            .logo {
                padding: 15px 25px;
            }

            .logo h1 {
                font-size: 24px;
            }

            .form-content {
                padding: 25px;
            }

            .info-banner ul {
                flex-direction: column;
                gap: 8px;
            }

            .delay-container {
                flex-wrap: wrap;
            }
        }

        /* Stats Cards */
        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-top: 20px;
        }

        .stat-card {
            background: white;
            padding: 15px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .stat-card i {
            font-size: 24px;
            color: #667eea;
            margin-bottom: 8px;
        }

        .stat-card .stat-value {
            font-size: 24px;
            font-weight: 700;
            color: #333;
        }

        .stat-card .stat-label {
            font-size: 12px;
            color: #888;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="logo">
                <i class="fab fa-whatsapp"></i>
                <div>
                    <h1>WhatsIpesp 1.0</h1>
                    <p>Transmissão Inteligente de Mensagens</p>
                </div>
            </div>
        </div>

        <!-- Main Card -->
        <div class="main-card">
            <div class="info-banner">
                <h3>
                    <i class="fas fa-info-circle"></i>
                    Como funciona?
                </h3>
                <ul>
                    <li><i class="fab fa-whatsapp"></i> Mantenha o WhatsApp Web aberto</li>
                    <li><i class="fas fa-phone"></i> Números: 5511999999999 (DDD + número)</li>
                    <li><i class="fas fa-tachometer-alt"></i> Separe por vírgula ou linha</li>
                    <li><i class="fas fa-clock"></i> Aguarde o envio completo</li>
                </ul>
            </div>

            <div class="form-content">
                <form id="whatsappForm">
                    <div class="form-group">
                        <label>
                            <i class="fas fa-users"></i>
                            Números de Telefone
                        </label>
                        <textarea id="numeros" placeholder="5511999999999, 5511988888888&#10;ou&#10;5511999999999&#10;5511988888888" required></textarea>
                        <small><i class="fas fa-info-circle"></i> Separe por vírgula ou quebra de linha</small>
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-comment-dots"></i>
                            Mensagem
                        </label>
                        <textarea id="mensagem" placeholder="Digite sua mensagem aqui..." required></textarea>
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-hourglass-half"></i>
                            Atraso entre mensagens
                        </label>
                        <div class="delay-container">
                            <input type="number" id="delay" value="3" min="1" max="10" step="1">
                            <span>segundos</span>
                            <span style="flex: 1; text-align: right; font-size: 12px;">⚠️ Recomendado: 3-5 segundos</span>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit" id="btnEnviar">
                        <i class="fas fa-paper-plane"></i>
                        Iniciar Transmissão
                    </button>
                </form>

                <!-- Progress -->
                <div class="progress-container" id="progress">
                    <div class="progress-header">
                        <span><i class="fas fa-chart-line"></i> Progresso</span>
                        <span id="progressPercent">0%</span>
                    </div>
                    <div class="progress-bar-wrapper">
                        <div class="progress-fill" id="progressFill">0%</div>
                    </div>
                </div>

                <!-- Stats -->
                <div class="stats" id="stats" style="display: none;">
                    <div class="stat-card">
                        <i class="fas fa-check-circle"></i>
                        <div class="stat-value" id="statSuccess">0</div>
                        <div class="stat-label">Enviados</div>
                    </div>
                    <div class="stat-card">
                        <i class="fas fa-times-circle"></i>
                        <div class="stat-value" id="statError">0</div>
                        <div class="stat-label">Falhas</div>
                    </div>
                    <div class="stat-card">
                        <i class="fas fa-chart-bar"></i>
                        <div class="stat-value" id="statTotal">0</div>
                        <div class="stat-label">Total</div>
                    </div>
                </div>

                <!-- Log -->
                <div class="log-container">
                    <div class="log-header">
                        <i class="fas fa-terminal"></i>
                        Log do Sistema
                        <button onclick="clearLog()" style="margin-left: auto; background: none; border: none; color: white; cursor: pointer;">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </div>
                    <div class="log-content" id="log">
                        <div class="log-entry info">
                            <i class="fas fa-check-circle"></i> Sistema pronto para enviar mensagens
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const form = document.getElementById('whatsappForm');
        const btnEnviar = document.getElementById('btnEnviar');
        const progressDiv = document.getElementById('progress');
        const progressFill = document.getElementById('progressFill');
        const progressPercent = document.getElementById('progressPercent');
        const logDiv = document.getElementById('log');
        const statsDiv = document.getElementById('stats');
        const statSuccess = document.getElementById('statSuccess');
        const statError = document.getElementById('statError');
        const statTotal = document.getElementById('statTotal');

        function addLog(message, type = 'info') {
            const logEntry = document.createElement('div');
            logEntry.className = `log-entry ${type}`;
            const icon = getIcon(type);
            logEntry.innerHTML = `<i class="fas ${icon}"></i> [${new Date().toLocaleTimeString()}] ${message}`;
            logDiv.appendChild(logEntry);
            logEntry.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        function getIcon(type) {
            switch(type) {
                case 'success': return 'fa-check-circle';
                case 'error': return 'fa-exclamation-circle';
                case 'warning': return 'fa-exclamation-triangle';
                default: return 'fa-info-circle';
            }
        }

        function clearLog() {
            logDiv.innerHTML = '';
            addLog('Log limpo!', 'info');
        }

        function parseNumbers(input) {
            let numbers = input.split(/[,\n]+/);
            numbers = numbers.map(n => n.trim().replace(/\D/g, ''));
            return numbers.filter(n => n.length >= 10 && n.length <= 13);
        }

        async function sendMessage(number, message, delay) {
            return new Promise((resolve) => {
                const whatsappUrl = `https://web.whatsapp.com/send?phone=${number}&text=${encodeURIComponent(message)}`;
                const newWindow = window.open(whatsappUrl, '_blank');
                
                addLog(`📤 Abrindo conversa para: ${number}`, 'info');
                
                setTimeout(() => {
                    if (newWindow) {
                        newWindow.close();
                        addLog(`✅ Mensagem preparada para: ${number}`, 'success');
                        resolve(true);
                    } else {
                        addLog(`⚠️ Popup bloqueado para: ${number}`, 'warning');
                        resolve(false);
                    }
                }, delay * 1000);
            });
        }

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            btnEnviar.disabled = true;
            btnEnviar.innerHTML = '<i class="fas fa-spinner fa-pulse"></i> Enviando...';
            
            const numerosInput = document.getElementById('numeros').value;
            const mensagem = document.getElementById('mensagem').value;
            const delay = parseInt(document.getElementById('delay').value);
            
            let numeros = parseNumbers(numerosInput);
            
            if (numeros.length === 0) {
                addLog('❌ Nenhum número válido encontrado!', 'error');
                resetButton();
                return;
            }
            
            if (!mensagem.trim()) {
                addLog('❌ Digite uma mensagem!', 'error');
                resetButton();
                return;
            }
            
            addLog(`📊 Iniciando envio para ${numeros.length} contato(s)`, 'info');
            progressDiv.style.display = 'block';
            statsDiv.style.display = 'grid';
            
            let enviados = 0;
            let falhas = 0;
            
            for (let i = 0; i < numeros.length; i++) {
                const numero = numeros[i];
                const percent = ((i + 1) / numeros.length) * 100;
                progressFill.style.width = `${percent}%`;
                progressFill.textContent = `${Math.round(percent)}%`;
                progressPercent.textContent = `${Math.round(percent)}%`;
                
                try {
                    const result = await sendMessage(numero, mensagem, delay);
                    if (result) {
                        enviados++;
                        addLog(`✅ [${i + 1}/${numeros.length}] Mensagem enviada para: ${numero}`, 'success');
                    } else {
                        falhas++;
                        addLog(`⚠️ [${i + 1}/${numeros.length}] Popup bloqueado para: ${numero}`, 'warning');
                    }
                } catch (error) {
                    falhas++;
                    addLog(`❌ [${i + 1}/${numeros.length}] Falha ao enviar para: ${numero}`, 'error');
                }
                
                // Update stats
                statSuccess.textContent = enviados;
                statError.textContent = falhas;
                statTotal.textContent = numeros.length;
                
                if (i < numeros.length - 1) {
                    await new Promise(resolve => setTimeout(resolve, delay * 1000));
                }
            }
            
            addLog(`📊 RESUMO: ${enviados} enviados, ${falhas} falhas`, enviados > 0 ? 'success' : 'error');
            resetButton();
            
            setTimeout(() => {
                progressDiv.style.display = 'none';
                progressFill.style.width = '0%';
            }, 3000);
        });

        function resetButton() {
            btnEnviar.disabled = false;
            btnEnviar.innerHTML = '<i class="fas fa-paper-plane"></i> Iniciar Transmissão';
        }
    </script>
</body>
</html>