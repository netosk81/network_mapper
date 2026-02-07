<?php
/**
 * Teste de Configuração do Network Mapper
 */

header('Content-Type: text/html; charset=utf-8');

echo "<html><head><title>Teste de Configuração</title>";
echo "<style>
    body { font-family: Arial; padding: 20px; background: #f5f5f5; }
    .box { background: white; padding: 20px; margin: 10px 0; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
    .success { color: green; font-weight: bold; }
    .error { color: red; font-weight: bold; }
    .warning { color: orange; font-weight: bold; }
    h2 { color: #333; border-bottom: 2px solid #667eea; padding-bottom: 10px; }
    code { background: #f0f0f0; padding: 2px 6px; border-radius: 3px; }
</style></head><body>";

echo "<h1>🔍 Teste de Configuração - Network Mapper</h1>";

// Teste 1: Versão do PHP
echo "<div class='box'>";
echo "<h2>1. Versão do PHP</h2>";
$phpVersion = phpversion();
if (version_compare($phpVersion, '7.4.0', '>=')) {
    echo "<p class='success'>✓ PHP $phpVersion (OK)</p>";
} else {
    echo "<p class='error'>✗ PHP $phpVersion (Requer 7.4+)</p>";
}
echo "</div>";

// Teste 2: Funções habilitadas
echo "<div class='box'>";
echo "<h2>2. Funções Necessárias</h2>";
$disabled = explode(',', ini_get('disable_functions'));
$functions = ['exec', 'fsockopen', 'gethostbyaddr'];

foreach ($functions as $func) {
    if (in_array($func, $disabled) || !function_exists($func)) {
        echo "<p class='error'>✗ $func - DESABILITADA</p>";
    } else {
        echo "<p class='success'>✓ $func - OK</p>";
    }
}
echo "</div>";

// Teste 3: Teste de ping
echo "<div class='box'>";
echo "<h2>3. Teste de Ping</h2>";
$os = strtoupper(substr(PHP_OS, 0, 3));
echo "<p>Sistema Operacional: <strong>$os</strong></p>";

if (!in_array('exec', $disabled)) {
    $testIP = '8.8.8.8';
    if ($os === 'WIN') {
        $cmd = "ping -n 1 -w 1000 $testIP 2>&1";
    } else {
        $cmd = "ping -c 1 -W 1 $testIP 2>&1";
    }
    
    exec($cmd, $output, $returnCode);
    
    if ($returnCode === 0) {
        echo "<p class='success'>✓ Ping funcionando (testado em $testIP)</p>";
    } else {
        echo "<p class='error'>✗ Ping não está funcionando</p>";
        echo "<p><strong>Saída do comando:</strong></p>";
        echo "<pre>" . implode("\n", $output) . "</pre>";
    }
} else {
    echo "<p class='warning'>⚠ Função exec desabilitada - ping não disponível</p>";
}
echo "</div>";

// Teste 4: Teste de Socket
echo "<div class='box'>";
echo "<h2>4. Teste de Socket</h2>";
$testHost = 'www.google.com';
$testPort = 80;
$connection = @fsockopen($testHost, $testPort, $errno, $errstr, 2);

if (is_resource($connection)) {
    fclose($connection);
    echo "<p class='success'>✓ Conexão socket funcionando (testado em $testHost:$testPort)</p>";
} else {
    echo "<p class='error'>✗ Erro ao conectar via socket: $errstr ($errno)</p>";
}
echo "</div>";

// Teste 5: Teste de DNS
echo "<div class='box'>";
echo "<h2>5. Teste de Resolução DNS</h2>";
$hostname = gethostbyaddr('8.8.8.8');
if ($hostname !== '8.8.8.8') {
    echo "<p class='success'>✓ Resolução DNS funcionando (8.8.8.8 → $hostname)</p>";
} else {
    echo "<p class='warning'>⚠ Resolução DNS pode não estar funcionando corretamente</p>";
}
echo "</div>";

// Teste 6: Teste de ARP
echo "<div class='box'>";
echo "<h2>6. Teste de ARP/IP Neighbor</h2>";
if (!in_array('exec', $disabled)) {
    if ($os === 'WIN') {
        exec("arp -a 2>&1", $output, $returnCode);
    } else {
        exec("arp -n 2>&1", $output, $returnCode);
        if ($returnCode !== 0) {
            exec("ip neighbor 2>&1", $output, $returnCode);
        }
    }
    
    if ($returnCode === 0 && !empty($output)) {
        echo "<p class='success'>✓ Comando ARP funcionando</p>";
        echo "<p>Primeiras 5 linhas da tabela ARP:</p>";
        echo "<pre>" . implode("\n", array_slice($output, 0, 5)) . "</pre>";
    } else {
        echo "<p class='warning'>⚠ Comando ARP pode não estar disponível</p>";
    }
} else {
    echo "<p class='warning'>⚠ Função exec desabilitada - ARP não disponível</p>";
}
echo "</div>";

// Teste 7: Teste de Gateway
echo "<div class='box'>";
echo "<h2>7. Detecção de Gateway</h2>";
if (!in_array('exec', $disabled)) {
    if ($os === 'WIN') {
        exec("ipconfig | findstr /i \"Gateway\" 2>&1", $output);
    } else {
        exec("ip route | grep default 2>&1", $output);
    }
    
    if (!empty($output)) {
        echo "<p class='success'>✓ Gateway detectado</p>";
        echo "<pre>" . implode("\n", array_slice($output, 0, 3)) . "</pre>";
    } else {
        echo "<p class='warning'>⚠ Não foi possível detectar o gateway</p>";
    }
} else {
    echo "<p class='warning'>⚠ Função exec desabilitada</p>";
}
echo "</div>";

// Teste 8: Permissões de escrita
echo "<div class='box'>";
echo "<h2>8. Permissões</h2>";
$logFile = __DIR__ . '/test_write.log';
if (@file_put_contents($logFile, 'teste')) {
    echo "<p class='success'>✓ Permissão de escrita OK</p>";
    @unlink($logFile);
} else {
    echo "<p class='error'>✗ Sem permissão de escrita no diretório</p>";
}
echo "</div>";

// Resumo
echo "<div class='box'>";
echo "<h2>📊 Resumo</h2>";
echo "<p><strong>Recomendações:</strong></p>";
echo "<ul>";

if (version_compare($phpVersion, '7.4.0', '<')) {
    echo "<li class='error'>Atualize o PHP para versão 7.4 ou superior</li>";
}

if (in_array('exec', $disabled)) {
    echo "<li class='error'>Habilite a função 'exec' no php.ini removendo de 'disable_functions'</li>";
    echo "<li>Ou execute o servidor PHP com sudo (apenas desenvolvimento): <code>sudo php -S localhost:8080</code></li>";
} else {
    echo "<li class='success'>Todas as funções necessárias estão habilitadas!</li>";
}

echo "</ul>";
echo "</div>";

echo "<div class='box'>";
echo "<h2>🚀 Próximos Passos</h2>";
echo "<p>Se todos os testes passaram, você pode:</p>";
echo "<ol>";
echo "<li>Acessar <a href='index.php'>index.php</a> para usar o Network Mapper</li>";
echo "<li>Configurar a faixa de rede desejada (ex: 192.168.1.0/24)</li>";
echo "<li>Clicar em 'Iniciar Scan'</li>";
echo "</ol>";
echo "</div>";

echo "</body></html>";
?>
