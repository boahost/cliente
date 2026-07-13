<#
  BoaHost — Setup-CloudbaseInit.ps1
  Rode DENTRO do Windows do template (PowerShell como Administrador), depois que
  o Windows instalou e você já instalou o virtio-win-guest-tools.

  Mantenha na MESMA pasta deste script:
    - cloudbase-init.conf
    - cloudbase-init-unattend.conf

  O que faz: baixa e instala o cloudbase-init (silencioso), aplica as confs da
  BoaHost e roda sysprep /generalize /shutdown. Ao final a VM DESLIGA sozinha —
  aí no Proxmox você faz: qm template <vmid>.
#>

$ErrorActionPreference = 'Stop'
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12

Write-Host '==> Habilitando RDP (acesso do cliente) + firewall...' -ForegroundColor Cyan
Set-ItemProperty 'HKLM:\System\CurrentControlSet\Control\Terminal Server' -Name fDenyTSConnections -Value 0
try { Enable-NetFirewallRule -DisplayGroup 'Remote Desktop' } catch { netsh advfirewall firewall set rule group="remote desktop" new enable=Yes }

$msiUrl = 'https://cloudbase.it/downloads/CloudbaseInitSetup_Stable_x64.msi'
$msi    = Join-Path $env:TEMP 'CloudbaseInitSetup.msi'
$cbConf = 'C:\Program Files\Cloudbase Solutions\Cloudbase-Init\conf'

Write-Host '==> Baixando cloudbase-init...' -ForegroundColor Cyan
Invoke-WebRequest -Uri $msiUrl -OutFile $msi

Write-Host '==> Instalando (silencioso, sem sysprep automático)...' -ForegroundColor Cyan
Start-Process msiexec.exe -Wait -ArgumentList @(
    '/i', "`"$msi`"", '/qn', '/norestart', 'RUN_SERVICE_AS_LOCAL_SYSTEM=1'
)

if (-not (Test-Path $cbConf)) { throw "Pasta de conf do cloudbase-init nao encontrada: $cbConf" }

Write-Host '==> Aplicando as confs da BoaHost...' -ForegroundColor Cyan
Copy-Item -Force (Join-Path $PSScriptRoot 'cloudbase-init.conf')          (Join-Path $cbConf 'cloudbase-init.conf')
Copy-Item -Force (Join-Path $PSScriptRoot 'cloudbase-init-unattend.conf') (Join-Path $cbConf 'cloudbase-init-unattend.conf')

$unattend = Join-Path $cbConf 'Unattend.xml'
if (-not (Test-Path $unattend)) { throw "Unattend.xml do cloudbase-init nao encontrado (a instalacao falhou?)." }
# Copia pra um caminho SEM espaços (evita o bug de aspas que mostra o USAGE do sysprep).
$unattendLocal = 'C:\boahost\Unattend.xml'
Copy-Item $unattend $unattendLocal -Force

Write-Host '==> Rodando sysprep /generalize /oobe /shutdown ... (a VM vai DESLIGAR)' -ForegroundColor Yellow
Start-Sleep -Seconds 2
$sysprep = Join-Path $env:SystemRoot 'System32\Sysprep\sysprep.exe'
& $sysprep /generalize /oobe /shutdown "/unattend:$unattendLocal"

Write-Host '==> Sysprep iniciado. Quando a VM desligar, no Proxmox: qm template <vmid>' -ForegroundColor Green
