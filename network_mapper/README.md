# 🌐 Network Mapper - Mapeador de Rede Web

Sistema web para mapeamento e visualização de redes em tempo real, similar ao Cisco Packet Tracer.

## 📋 Características

- ✅ Descoberta automática de dispositivos na rede
- ✅ Visualização gráfica interativa da topologia
- ✅ Detecção de status (online/offline)
- ✅ Identificação de hostname e MAC address
- ✅ Detecção automática de tipo de dispositivo
- ✅ Atualização automática em tempo real
- ✅ Interface responsiva e moderna
- ✅ Compatível com Windows e Linux

## 🚀 Instalação

### Requisitos

- PHP 7.4 ou superior
- Servidor web (Apache, Nginx ou PHP built-in server)
- Comandos de sistema habilitados (`exec`, `ping`, `arp`)

### Passo a Passo

1. **Clone ou baixe os arquivos:**
```bash
mkdir network_mapper
cd network_mapper
```

2. **Coloque os arquivos:**
   - `index.php` - Interface principal
   - `scanner.php` - Backend de escaneamento

3. **Configure permissões (Linux):**
```bash
chmod 755 scanner.php
chmod 644 index.php
```

4. **Inicie o servidor:**

**Opção 1 - PHP Built-in Server (mais simples):**
```bash
php -S localhost:8080
```

**Opção 2 - Apache/Nginx:**
Configure o DocumentRoot para a pasta network_mapper

5. **Acesse no navegador:**
```
http://localhost:8080
```

## 📖 Como Usar

### 1. Configurar a Faixa de Rede

No campo "Faixa de rede", digite a rede que deseja escanear no formato CIDR:
- `192.168.1.0/24` - Escaneia de 192.168.1.1 até 192.168.1.254
- `10.0.0.0/24` - Escaneia de 10.0.0.1 até 10.0.0.254
- Ou um IP específico: `192.168.1.100`

### 2. Iniciar Scan

Clique em **"Iniciar Scan"** para começar a descoberta de dispositivos.

### 3. Visualizar Resultados

- **Mapa visual**: Os dispositivos aparecem conectados ao gateway
- **Cores**: 
  - 🟢 Verde = Gateway
  - 🔵 Azul = Dispositivo online
  - ⚫ Cinza = Dispositivo offline
- **Clique em um dispositivo** para ver detalhes completos

### 4. Auto-atualização

Marque a opção "Auto-atualizar" para que o sistema atualize automaticamente a cada 30 segundos.

## 🔧 Configurações Avançadas

### Ajustar Timeout (scanner.php)

```php
private $timeout = 1; // Tempo de espera em segundos
```

### Limitar Número de Hosts

```php
$maxHosts = min($broadcastLong - $networkLong - 1, 254);
// Altere 254 para o número máximo desejado
```

### Adicionar Portas para Detecção

Edite o método `detectDeviceType()` no scanner.php:

```php
$portChecks = [
    80 => 'Web Server',
    443 => 'HTTPS Server',
    8080 => 'Proxy/Web Alt', // Adicione aqui
    // ... mais portas
];
```

## ⚠️ Requisitos de Permissões

### Linux
O usuário do servidor web (www-data, apache, nginx) precisa de permissões para executar:
- `ping`
- `arp` ou `ip neighbor`

**Solução se não funcionar:**
```bash
# Dar permissão ao ping
sudo chmod u+s /bin/ping

# Ou executar PHP como root (não recomendado em produção)
sudo php -S localhost:8080
```

### Windows
- Execute o servidor com privilégios de administrador
- Certifique-se de que o Firewall permite ICMP (ping)

## 🎨 Personalização

### Cores dos Dispositivos

Edite no JavaScript (index.php):

```javascript
color: {
    background: '#2196F3', // Cor do dispositivo online
    border: '#1565C0'
}
```

### Intervalo de Atualização

```javascript
autoRefreshInterval = setInterval(() => {
    // ...
}, 30000); // 30 segundos - altere aqui
```

## 📊 Estatísticas Exibidas

- **Status**: Estado do scanner (Aguardando/Escaneando/Online/Erro)
- **Dispositivos Online**: Número de dispositivos respondendo
- **Total Descobertos**: Total de dispositivos encontrados
- **Última Atualização**: Horário do último scan

## 🐛 Solução de Problemas

### "Erro ao escanear"
- Verifique se o PHP tem permissão para executar comandos (`exec`)
- No php.ini, remova `exec` da lista `disable_functions`

### "Nenhum dispositivo encontrado"
- Verifique se a faixa de rede está correta
- Certifique-se de estar na mesma rede
- Em Linux, execute com `sudo` para melhor detecção

### "MAC address não aparece"
- Comandos `arp` precisam de privilégios elevados
- Execute primeiro um ping manual para popular a tabela ARP

### Performance lenta
- Reduza a faixa de rede (ex: /26 ao invés de /24)
- Ajuste o timeout no scanner.php

## 🔮 Próximas Evoluções

Funcionalidades planejadas para versões futuras:

- [ ] Salvar topologias em banco de dados
- [ ] Histórico de disponibilidade
- [ ] Alertas por email/telegram
- [ ] Scan de portas detalhado
- [ ] Integração com SNMP
- [ ] Detecção de fabricante por OUI do MAC
- [ ] Exportar mapa para PDF/PNG
- [ ] Dashboard com gráficos
- [ ] Múltiplas redes simultâneas
- [ ] Detecção de anomalias

## 📝 Licença

Livre para uso pessoal e comercial.

## 👨‍💻 Autor

Desenvolvido com ❤️ para facilitar o gerenciamento de redes.

---

**Versão:** 1.0  
**Data:** 2025
