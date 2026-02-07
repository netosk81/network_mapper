<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mapeador de Rede - Network Mapper</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/vis-network/9.1.2/dist/vis-network.min.js"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/vis-network/9.1.2/dist/vis-network.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background: white;
            padding: 20px 30px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            margin-bottom: 20px;
        }

        .header h1 {
            color: #333;
            font-size: 28px;
            margin-bottom: 10px;
        }

        .header p {
            color: #666;
            font-size: 14px;
        }

        .controls {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }

        .controls input {
            padding: 10px 15px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            flex: 1;
            min-width: 200px;
        }

        .controls button {
            padding: 10px 25px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 14px;
            cursor: pointer;
            font-weight: bold;
            transition: transform 0.2s;
        }

        .controls button:hover {
            transform: translateY(-2px);
        }

        .controls button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .progress-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            margin-bottom: 20px;
            display: none;
        }

        .progress-container.active {
            display: block;
        }

        .progress-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .progress-label {
            color: #666;
            font-size: 14px;
            font-weight: 500;
        }

        .progress-percentage {
            color: #667eea;
            font-size: 14px;
            font-weight: bold;
        }

        .progress-bar-bg {
            background: #e0e0e0;
            border-radius: 10px;
            height: 25px;
            overflow: hidden;
            position: relative;
        }

        .progress-bar-fill {
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            height: 100%;
            width: 0%;
            transition: width 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 12px;
            font-weight: bold;
        }

        .progress-info {
            margin-top: 10px;
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            color: #666;
        }

        .stats {
            background: white;
            padding: 15px 20px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            margin-bottom: 20px;
            display: flex;
            gap: 30px;
            flex-wrap: wrap;
        }

        .stat-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .stat-label {
            color: #666;
            font-size: 13px;
        }

        .stat-value {
            color: #667eea;
            font-size: 20px;
            font-weight: bold;
        }

        .status-indicator {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
        }

        .status-online {
            background: #4CAF50;
            box-shadow: 0 0 8px #4CAF50;
        }

        .status-offline {
            background: #f44336;
        }

        .status-scanning {
            background: #ff9800;
            animation: pulse 1s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        #network {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            height: 600px;
            position: relative;
        }

        .loading {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
            color: #666;
        }

        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #667eea;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 10px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .device-info {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            margin-top: 20px;
            display: none;
        }

        .device-info.active {
            display: block;
        }

        .device-info h3 {
            color: #333;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }

        .info-item {
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
        }

        .info-item label {
            color: #666;
            font-size: 12px;
            display: block;
            margin-bottom: 5px;
        }

        .info-item value {
            color: #333;
            font-size: 14px;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🌐 Network Mapper - Mapeador de Rede</h1>
            <p>Visualize e monitore sua rede em tempo real</p>
        </div>

        <div class="controls">
            <input type="text" id="networkRange" placeholder="Faixa de rede (ex: 192.168.1.0/24)" value="192.168.1.0/24">
            <button id="scanBtn" onclick="startScan()">🔍 Iniciar Scan</button>
            <button id="stopBtn" onclick="stopScan()" disabled>⏹ Parar</button>
            <button onclick="clearNetwork()">🗑️ Limpar</button>
            <label style="display: flex; align-items: center; gap: 8px;">
                <input type="checkbox" id="autoRefresh" checked>
                <span style="font-size: 14px; color: #666;">Auto-atualizar (30s)</span>
            </label>
        </div>

        <div class="progress-container" id="progressContainer">
            <div class="progress-header">
                <span class="progress-label">🔍 Escaneando a rede...</span>
                <span class="progress-percentage" id="progressPercentage">0%</span>
            </div>
            <div class="progress-bar-bg">
                <div class="progress-bar-fill" id="progressBarFill">0%</div>
            </div>
            <div class="progress-info">
                <span id="progressCurrent">Escaneados: 0</span>
                <span id="progressTotal">Total: 0</span>
                <span id="progressFound">Encontrados: 0</span>
            </div>
        </div>

        <div class="stats">
            <div class="stat-item">
                <span class="stat-label">Status:</span>
                <span class="status-indicator" id="statusIndicator"></span>
                <span class="stat-value" id="statusText">Aguardando</span>
            </div>
            <div class="stat-item">
                <span class="stat-label">Dispositivos Online:</span>
                <span class="stat-value" id="devicesOnline">0</span>
            </div>
            <div class="stat-item">
                <span class="stat-label">Total Descobertos:</span>
                <span class="stat-value" id="devicesTotal">0</span>
            </div>
            <div class="stat-item">
                <span class="stat-label">Última Atualização:</span>
                <span class="stat-value" id="lastUpdate">-</span>
            </div>
        </div>

        <div id="network">
            <div class="loading">
                <div class="spinner"></div>
                <p>Aguardando scan da rede...</p>
            </div>
        </div>

        <div class="device-info" id="deviceInfo">
            <h3>📱 Informações do Dispositivo</h3>
            <div class="info-grid" id="deviceDetails"></div>
        </div>
    </div>

    <script>
        let network = null;
        let nodes = new vis.DataSet();
        let edges = new vis.DataSet();
        let scanInterval = null;
        let autoRefreshInterval = null;

        // Inicializa a rede
        function initNetwork() {
            const container = document.getElementById('network');
            if (!container) {
                console.error('Container não encontrado');
                return;
            }
            
            const data = { nodes: nodes, edges: edges };
            
            const options = {
                nodes: {
                    shape: 'dot',
                    size: 20,
                    font: {
                        size: 14,
                        color: '#333'
                    },
                    borderWidth: 2,
                    shadow: true
                },
                edges: {
                    width: 2,
                    color: { color: '#848484', highlight: '#667eea' },
                    smooth: {
                        type: 'continuous'
                    }
                },
                physics: {
                    stabilization: { iterations: 100 },
                    barnesHut: {
                        gravitationalConstant: -2000,
                        springConstant: 0.04,
                        springLength: 150
                    }
                },
                interaction: {
                    hover: true,
                    tooltipDelay: 200
                }
            };

            network = new vis.Network(container, data, options);

            network.on('click', function(params) {
                if (params.nodes.length > 0) {
                    showDeviceInfo(params.nodes[0]);
                }
            });

            const loadingElement = document.querySelector('.loading');
            if (loadingElement) {
                loadingElement.style.display = 'none';
            }
        }

        let currentEventSource = null;

        function startScan() {
            const range = document.getElementById('networkRange').value;
            
            document.getElementById('scanBtn').disabled = true;
            document.getElementById('stopBtn').disabled = false;
            updateStatus('scanning', 'Escaneando...');
            
            // Mostra barra de progresso
            document.getElementById('progressContainer').classList.add('active');
            
            // Calcula total de IPs
            const totalIPs = calculateIPCount(range);
            updateProgress(0, totalIPs, 0);

            // Inicia scan com progresso
            scanWithProgress(range, totalIPs);
        }

        function calculateIPCount(range) {
            if (range.indexOf('/') === -1) {
                return 1;
            }
            
            const parts = range.split('/');
            const mask = parseInt(parts[1]);
            const maxHosts = Math.pow(2, 32 - mask) - 2;
            
            // Limita a 100 como no backend
            return Math.min(maxHosts, 100);
        }

        function scanWithProgress(range, totalIPs) {
            // Fecha conexão anterior se existir
            if (currentEventSource) {
                currentEventSource.close();
            }
            
            // Usa Server-Sent Events para progresso em tempo real
            currentEventSource = new EventSource('scanner.php?action=scan&range=' + encodeURIComponent(range) + '&stream=true');
            
            let devices = [];
            let scanStarted = false;
            
            currentEventSource.addEventListener('start', function(e) {
                const data = JSON.parse(e.data);
                scanStarted = true;
                updateProgress(0, data.total, 0);
                console.log('Scan iniciado - Total de IPs:', data.total);
            });
            
            currentEventSource.addEventListener('progress', function(e) {
                const data = JSON.parse(e.data);
                updateProgress(data.current, data.total, data.found);
                
                console.log(`Progresso: ${data.current}/${data.total} - Encontrados: ${data.found}`);
                
                // Atualiza mapa em tempo real quando encontra dispositivos online
                if (data.latest_device && data.latest_device.status === 'online') {
                    // Adiciona à lista de dispositivos
                    const existingIndex = devices.findIndex(d => d.ip === data.latest_device.ip);
                    if (existingIndex === -1) {
                        devices.push(data.latest_device);
                    } else {
                        devices[existingIndex] = data.latest_device;
                    }
                    
                    // Atualiza o mapa com os dispositivos encontrados até agora
                    updateNetwork([...devices]);
                }
            });
            
            currentEventSource.addEventListener('complete', function(e) {
                const data = JSON.parse(e.data);
                devices = data.devices;
                
                console.log('Scan completo! Total de dispositivos:', devices.length);
                
                updateNetwork(devices);
                updateStatus('online', 'Concluído');
                updateProgress(data.total, data.total, data.found);
                
                setTimeout(() => {
                    document.getElementById('progressContainer').classList.remove('active');
                }, 2000);
                
                if (document.getElementById('autoRefresh').checked) {
                    startAutoRefresh();
                }
                
                currentEventSource.close();
                currentEventSource = null;
                document.getElementById('scanBtn').disabled = false;
                document.getElementById('stopBtn').disabled = true;
            });
            
            currentEventSource.addEventListener('error', function(e) {
                console.error('Erro SSE:', e);
                
                let errorMsg = 'Erro na conexão com o servidor';
                
                // Tenta extrair mensagem de erro se houver
                if (e.data) {
                    try {
                        const data = JSON.parse(e.data);
                        errorMsg = data.message || errorMsg;
                    } catch(err) {
                        console.error('Erro ao parsear mensagem:', err);
                    }
                }
                
                alert('Erro ao escanear: ' + errorMsg);
                updateStatus('offline', 'Erro');
                document.getElementById('progressContainer').classList.remove('active');
                
                currentEventSource.close();
                currentEventSource = null;
                document.getElementById('scanBtn').disabled = false;
                document.getElementById('stopBtn').disabled = true;
            });
            
            currentEventSource.addEventListener('close', function(e) {
                console.log('Conexão SSE fechada');
                currentEventSource.close();
                currentEventSource = null;
            });
            
            // Timeout de segurança (5 minutos)
            setTimeout(() => {
                if (scanStarted && currentEventSource && currentEventSource.readyState !== EventSource.CLOSED) {
                    console.log('Timeout do scan - fechando conexão');
                    currentEventSource.close();
                    currentEventSource = null;
                    updateStatus('offline', 'Timeout');
                    document.getElementById('progressContainer').classList.remove('active');
                    document.getElementById('scanBtn').disabled = false;
                    document.getElementById('stopBtn').disabled = true;
                }
            }, 300000);
        }

        function updateProgress(current, total, found) {
            const percentage = Math.round((current / total) * 100);
            
            document.getElementById('progressPercentage').textContent = percentage + '%';
            document.getElementById('progressBarFill').style.width = percentage + '%';
            document.getElementById('progressBarFill').textContent = percentage + '%';
            document.getElementById('progressCurrent').textContent = 'Escaneados: ' + current;
            document.getElementById('progressTotal').textContent = 'Total: ' + total;
            document.getElementById('progressFound').textContent = 'Encontrados: ' + found;
        }

        function stopScan() {
            if (scanInterval) {
                clearInterval(scanInterval);
                scanInterval = null;
            }
            
            // Fecha conexão SSE se estiver aberta
            if (currentEventSource) {
                currentEventSource.close();
                currentEventSource = null;
            }
            
            stopAutoRefresh();
            document.getElementById('progressContainer').classList.remove('active');
            updateStatus('offline', 'Parado');
            document.getElementById('scanBtn').disabled = false;
            document.getElementById('stopBtn').disabled = true;
        }

        function startAutoRefresh() {
            stopAutoRefresh();
            autoRefreshInterval = setInterval(() => {
                if (document.getElementById('autoRefresh').checked) {
                    refreshNetwork();
                }
            }, 30000);
        }

        function stopAutoRefresh() {
            if (autoRefreshInterval) {
                clearInterval(autoRefreshInterval);
                autoRefreshInterval = null;
            }
        }

        function refreshNetwork() {
            const range = document.getElementById('networkRange').value;
            fetch('scanner.php?action=scan&range=' + encodeURIComponent(range))
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        updateNetwork(data.devices);
                        updateLastUpdate();
                    }
                });
        }

        function updateNetwork(devices) {
            // Adiciona gateway como nó central
            if (!nodes.get('gateway')) {
                nodes.add({
                    id: 'gateway',
                    label: 'Gateway\n' + (devices[0]?.gateway || 'Router'),
                    color: { background: '#4CAF50', border: '#2e7d32' },
                    size: 30,
                    title: 'Gateway Principal'
                });
            }

            // Atualiza estatísticas
            let onlineCount = 0;
            
            devices.forEach(device => {
                const nodeId = device.ip;
                const isOnline = device.status === 'online';
                
                if (isOnline) onlineCount++;

                const nodeData = {
                    id: nodeId,
                    label: device.hostname || device.ip,
                    color: {
                        background: isOnline ? '#2196F3' : '#9E9E9E',
                        border: isOnline ? '#1565C0' : '#616161'
                    },
                    title: `IP: ${device.ip}\nMAC: ${device.mac || 'N/A'}\nStatus: ${device.status}`,
                    deviceData: device
                };

                if (nodes.get(nodeId)) {
                    nodes.update(nodeData);
                } else {
                    nodes.add(nodeData);
                    
                    // Adiciona conexão com gateway
                    edges.add({
                        from: 'gateway',
                        to: nodeId
                    });
                }
            });

            document.getElementById('devicesOnline').textContent = onlineCount;
            document.getElementById('devicesTotal').textContent = devices.length;
            updateLastUpdate();
        }

        function showDeviceInfo(nodeId) {
            const node = nodes.get(nodeId);
            if (!node || !node.deviceData) return;

            const device = node.deviceData;
            const infoDiv = document.getElementById('deviceInfo');
            const detailsDiv = document.getElementById('deviceDetails');

            detailsDiv.innerHTML = `
                <div class="info-item">
                    <label>Endereço IP</label>
                    <value>${device.ip}</value>
                </div>
                <div class="info-item">
                    <label>Hostname</label>
                    <value>${device.hostname || 'Não identificado'}</value>
                </div>
                <div class="info-item">
                    <label>Endereço MAC</label>
                    <value>${device.mac || 'N/A'}</value>
                </div>
                <div class="info-item">
                    <label>Status</label>
                    <value>${device.status === 'online' ? '🟢 Online' : '🔴 Offline'}</value>
                </div>
                <div class="info-item">
                    <label>Tempo de Resposta</label>
                    <value>${device.response_time || 'N/A'}</value>
                </div>
                <div class="info-item">
                    <label>Tipo de Dispositivo</label>
                    <value>${device.device_type || 'Desconhecido'}</value>
                </div>
            `;

            infoDiv.classList.add('active');
        }

        function clearNetwork() {
            if (confirm('Deseja limpar todos os dispositivos mapeados?')) {
                nodes.clear();
                edges.clear();
                document.getElementById('deviceInfo').classList.remove('active');
                document.getElementById('devicesOnline').textContent = '0';
                document.getElementById('devicesTotal').textContent = '0';
                updateStatus('offline', 'Aguardando');
            }
        }

        function updateStatus(status, text) {
            const indicator = document.getElementById('statusIndicator');
            const statusText = document.getElementById('statusText');
            
            indicator.className = 'status-indicator status-' + status;
            statusText.textContent = text;
        }

        function updateLastUpdate() {
            const now = new Date();
            const time = now.toLocaleTimeString('pt-BR');
            document.getElementById('lastUpdate').textContent = time;
        }

        // Inicializa ao carregar
        window.addEventListener('load', function() {
            initNetwork();
        });

        // Limpa intervalos ao sair
        window.addEventListener('beforeunload', function() {
            stopScan();
        });
    </script>
</body>
</html>
