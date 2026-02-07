<?php
/**
 * Network Scanner - Descoberta com Progresso em Tempo Real
 * Versão: 2.0 - Com SSE (Server-Sent Events)
 */

// Verifica modo stream ANTES de qualquer output
$stream = isset($_GET['stream']) && $_GET['stream'] === 'true';

if ($stream) {
    // Modo SSE - Headers especiais
    header('Content-Type: text/event-stream');
    header('Cache-Control: no-cache');
    header('Connection: keep-alive');
    header('X-Accel-Buffering: no');
    
    // Desabilita todos os buffers
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    ob_implicit_flush(true);
} else {
    // Modo JSON normal
    header('Content-Type: application/json');
}

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
set_time_limit(300); // 5 minutos

class NetworkScanner {
    private $timeout = 1;
    private $useExec = true;
    private $streamMode = false;
    
    public function __construct($streamMode = false) {
        $disabled = explode(',', ini_get('disable_functions'));
        $this->useExec = !in_array('exec', $disabled);
        $this->streamMode = $streamMode;
    }
    
    /**
     * Escaneia a rede com progresso
     */
    public function scanNetwork($range) {
        try {
            $devices = [];
            $ips = $this->getIPsFromRange($range);
            $total = count($ips);
            
            $gateway = $this->getGateway();
            
            if ($this->streamMode) {
                $this->sendEvent('start', ['total' => $total]);
            }
            
            $current = 0;
            $found = 0;
            
            foreach ($ips as $ip) {
                $current++;
                
                $device = $this->scanHost($ip);
                if ($device) {
                    $device['gateway'] = $gateway;
                    $devices[] = $device;
                    
                    if ($device['status'] === 'online') {
                        $found++;
                    }
                }
                
                if ($this->streamMode) {
                    $this->sendEvent('progress', [
                        'current' => $current,
                        'total' => $total,
                        'found' => $found,
                        'percentage' => round(($current / $total) * 100, 1),
                        'latest_device' => $device
                    ]);
                }
                
                // Pequeno delay para não sobrecarregar
                usleep(10000); // 10ms
            }
            
            if ($this->streamMode) {
                $this->sendEvent('complete', [
                    'devices' => $devices,
                    'total' => $total,
                    'found' => $found
                ]);
                $this->sendEvent('close', []);
            }
            
            return $devices;
            
        } catch (Exception $e) {
            error_log("Erro no scanNetwork: " . $e->getMessage());
            
            if ($this->streamMode) {
                $this->sendEvent('error', ['message' => $e->getMessage()]);
            }
            
            throw $e;
        }
    }
    
    /**
     * Envia evento SSE
     */
    private function sendEvent($type, $data) {
        echo "event: $type\n";
        echo "data: " . json_encode($data) . "\n\n";
        
        // Força envio imediato
        if (ob_get_level() > 0) {
            ob_flush();
        }
        flush();
        
        // Pequeno delay para garantir envio
        usleep(1000);
    }
    
    /**
     * Converte CIDR em lista de IPs
     */
    private function getIPsFromRange($range) {
        $ips = [];
        
        try {
            if (strpos($range, '/') !== false) {
                list($ip, $mask) = explode('/', $range);
                
                $ipLong = ip2long($ip);
                if ($ipLong === false) {
                    throw new Exception("IP inválido: $ip");
                }
                
                $maskLong = -1 << (32 - (int)$mask);
                $networkLong = $ipLong & $maskLong;
                $broadcastLong = $networkLong | ~$maskLong;
                
                // Limita a 100 hosts
                $maxHosts = min($broadcastLong - $networkLong - 1, 100);
                
                for ($i = 1; $i <= $maxHosts; $i++) {
                    $ips[] = long2ip($networkLong + $i);
                }
            } else {
                if (filter_var($range, FILTER_VALIDATE_IP)) {
                    $ips[] = $range;
                } else {
                    throw new Exception("IP ou range inválido");
                }
            }
        } catch (Exception $e) {
            error_log("Erro no getIPsFromRange: " . $e->getMessage());
            throw $e;
        }
        
        return $ips;
    }
    
    /**
     * Escaneia host
     */
    private function scanHost($ip) {
        try {
            $startTime = microtime(true);
            $isOnline = $this->ping($ip);
            
            if (!$isOnline) {
                $commonPorts = [80, 443, 22, 3389];
                foreach ($commonPorts as $port) {
                    if ($this->checkPort($ip, $port, 0.2)) {
                        $isOnline = true;
                        break;
                    }
                }
            }
            
            $responseTime = round((microtime(true) - $startTime) * 1000, 2);
            
            $device = [
                'ip' => $ip,
                'status' => $isOnline ? 'online' : 'offline',
                'response_time' => $responseTime . 'ms',
                'hostname' => null,
                'mac' => null,
                'device_type' => 'unknown',
                'timestamp' => date('Y-m-d H:i:s')
            ];
            
            if ($isOnline) {
                $device['hostname'] = $this->getHostname($ip);
                $device['mac'] = $this->getMacAddress($ip);
                $device['device_type'] = $this->detectDeviceType($ip);
            }
            
            return $device;
        } catch (Exception $e) {
            error_log("Erro ao escanear $ip: " . $e->getMessage());
            return null;
        }
    }
    
    private function ping($ip) {
        if ($this->useExec) {
            try {
                $os = strtoupper(substr(PHP_OS, 0, 3));
                
                if ($os === 'WIN') {
                    $cmd = "ping -n 1 -w 500 " . escapeshellarg($ip) . " 2>&1";
                } else {
                    $cmd = "ping -c 1 -W 1 " . escapeshellarg($ip) . " 2>&1";
                }
                
                $output = [];
                $returnCode = 0;
                @exec($cmd, $output, $returnCode);
                
                return $returnCode === 0;
            } catch (Exception $e) {
                error_log("Erro no ping: " . $e->getMessage());
            }
        }
        
        return $this->checkPort($ip, 80, 0.3) || $this->checkPort($ip, 443, 0.3);
    }
    
    private function checkPort($ip, $port, $timeout) {
        try {
            $connection = @fsockopen($ip, $port, $errno, $errstr, $timeout);
            
            if (is_resource($connection)) {
                fclose($connection);
                return true;
            }
            
            return false;
        } catch (Exception $e) {
            return false;
        }
    }
    
    private function getHostname($ip) {
        try {
            $hostname = @gethostbyaddr($ip);
            return ($hostname !== $ip) ? $hostname : null;
        } catch (Exception $e) {
            return null;
        }
    }
    
    private function getMacAddress($ip) {
        if (!$this->useExec) {
            return null;
        }
        
        try {
            $os = strtoupper(substr(PHP_OS, 0, 3));
            
            if ($os === 'WIN') {
                $output = [];
                @exec("arp -a " . escapeshellarg($ip), $output);
                foreach ($output as $line) {
                    if (stripos($line, $ip) !== false) {
                        if (preg_match('/([0-9A-Fa-f]{2}[:-]){5}([0-9A-Fa-f]{2})/', $line, $matches)) {
                            return strtoupper($matches[0]);
                        }
                    }
                }
            } else {
                $output = [];
                @exec("arp -n " . escapeshellarg($ip) . " 2>/dev/null", $output);
                
                if (empty($output)) {
                    @exec("ip neighbor show " . escapeshellarg($ip) . " 2>/dev/null", $output);
                }
                
                foreach ($output as $line) {
                    if (preg_match('/([0-9A-Fa-f]{2}:){5}[0-9A-Fa-f]{2}/', $line, $matches)) {
                        return strtoupper($matches[0]);
                    }
                }
            }
        } catch (Exception $e) {
            error_log("Erro ao obter MAC: " . $e->getMessage());
        }
        
        return null;
    }
    
    private function detectDeviceType($ip) {
        $portChecks = [
            80 => 'Web Server',
            443 => 'HTTPS Server',
            22 => 'SSH Server',
            3389 => 'Windows RDP',
            445 => 'Windows SMB',
            21 => 'FTP Server',
            3306 => 'MySQL Server',
        ];
        
        foreach ($portChecks as $port => $type) {
            if ($this->checkPort($ip, $port, 0.15)) {
                return $type;
            }
        }
        
        return 'Computer';
    }
    
    private function getGateway() {
        if (!$this->useExec) {
            return '192.168.1.1';
        }
        
        try {
            $os = strtoupper(substr(PHP_OS, 0, 3));
            
            if ($os === 'WIN') {
                $output = [];
                @exec("ipconfig | findstr /i \"Gateway\"", $output);
                foreach ($output as $line) {
                    if (preg_match('/(\d+\.\d+\.\d+\.\d+)/', $line, $matches)) {
                        return $matches[1];
                    }
                }
            } else {
                $output = [];
                @exec("ip route | grep default 2>/dev/null", $output);
                if (isset($output[0])) {
                    if (preg_match('/default via (\d+\.\d+\.\d+\.\d+)/', $output[0], $matches)) {
                        return $matches[1];
                    }
                }
            }
        } catch (Exception $e) {
            error_log("Erro ao obter gateway: " . $e->getMessage());
        }
        
        return '192.168.1.1';
    }
}

// Processa requisição
try {
    $action = $_GET['action'] ?? 'scan';
    $range = $_GET['range'] ?? '192.168.1.0/24';
    
    if (empty($range)) {
        throw new Exception('Range de rede não informado');
    }
    
    if ($action === 'scan') {
        $scanner = new NetworkScanner($stream);
        
        if ($stream) {
            // Modo streaming (SSE) - o scanner já envia os eventos
            $scanner->scanNetwork($range);
        } else {
            // Modo normal (JSON)
            $devices = $scanner->scanNetwork($range);
            
            echo json_encode([
                'success' => true,
                'devices' => $devices,
                'count' => count($devices),
                'timestamp' => date('Y-m-d H:i:s')
            ], JSON_PRETTY_PRINT);
        }
    } else {
        throw new Exception('Ação inválida');
    }
    
} catch (Exception $e) {
    error_log("Erro no scanner.php: " . $e->getMessage());
    
    if ($stream) {
        // Em modo SSE, envia evento de erro
        echo "event: error\n";
        echo "data: " . json_encode(['message' => $e->getMessage()]) . "\n\n";
        flush();
    } else {
        // Em modo JSON, retorna erro
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage(),
            'timestamp' => date('Y-m-d H:i:s')
        ], JSON_PRETTY_PRINT);
    }
}
?>
