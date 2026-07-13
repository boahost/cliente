# Template Windows Server 2016 — VPS BoaHost (Proxmox + cloudbase-init)

Kit para criar o template Windows que o módulo `boahostproxmox` clona. O módulo já
está pronto pra Windows (detecta o SO e pula o auto-fix de SSH; usa cloud-init/cloudbase-init
pra senha, RDP em vez de SSH).

## Arquivos
- `autounattend.xml` — instala o Windows sozinho (opcional; veja Opção B).
- `cloudbase-init.conf` / `cloudbase-init-unattend.conf` — configs do cloudbase-init.
- `Setup-CloudbaseInit.ps1` — instala o cloudbase-init + aplica as confs + roda sysprep.

> Esses arquivos estão em `modules/servers/boahostproxmox/windows-template/` no servidor
> WHMCS. Pra usá-los no Proxmox/Windows, transfira via gerenciador de arquivos do painel,
> `scp`, ou baixe pela URL `https://cliente.boahost.com.br/modules/servers/boahostproxmox/windows-template/<arquivo>`
> (se o acesso web estiver bloqueado, copie o conteúdo na mão).

## Pré-requisitos (✅ já feitos)
- ISO do Windows Server 2016 Datacenter EVAL no **VMS**.
- ISO **virtio-win** no **VMS** (`VMS:iso/virtio-win.iso`).

---

## 1. Criar a VM (no Proxmox)
- **Create VM** → General: um VMID livre (ex.: **9001**), nome `win2016-template`.
- **OS:** ISO = `Windows_Server_2016_Datacenter_EVAL...`; Type = Microsoft Windows, 10/2016.
- **System:** BIOS = **SeaBIOS** · Machine = i440fx · SCSI Controller = **VirtIO SCSI single** · Qemu Agent = **✔**.
- **Disks:** Bus = **SCSI** (`scsi0`), Storage = **VMS**, tamanho = **40 GB** (dá pra aumentar depois).
- **CPU:** 2 cores · **Memory:** 4096 MB (só pra instalar; o cliente recebe o do plano).
- **Network:** VirtIO, bridge **vmbr2**.
- Depois de criar, em **Hardware**:
  - Adicione um **2º CD/DVD** → ISO = `VMS:iso/virtio-win.iso`.
  - (Opção B) Adicione um **3º CD/DVD** com o `autounattend.iso` (veja abaixo).
  - Adicione o drive **CloudInit**: `Add → CloudInit Drive → storage VMS`.
- **Options → Boot Order:** deixe o CD do Windows em 1º.

---

## 2. Instalar o Windows

### Opção A — Manual (recomendado, mais confiável)
1. Dê **Start** e abra o **Console**.
2. No setup, ao chegar em "Where do you want to install?", o disco **não aparece** (falta driver).
   Clique **Load driver** → **Browse** → CD do virtio → `vioscsi\2k16\amd64` → OK. O disco aparece.
3. Continue a instalação (edição **Datacenter (Desktop Experience)**), defina uma senha temporária
   pro Administrator, e espere terminar até o desktop.

### Opção B — Desatendido (autounattend.xml)
No host Proxmox, gere a ISO do answer file e anexe como 3º CD:
```bash
cd /root
wget -O autounattend.xml https://cliente.boahost.com.br/modules/servers/boahostproxmox/windows-template/autounattend.xml
apt-get install -y genisoimage
genisoimage -o /var/lib/vz/template/iso/autounattend.iso -V AUTOUNATTEND -J -r autounattend.xml
```
Anexe `local:iso/autounattend.iso` (ou mova pra VMS) como 3º CD e dê boot — o Windows instala sozinho.
> Confira os pontos "AJUSTE" no `autounattend.xml` (índice da imagem, letra da ISO virtio).
> Se o disco não for detectado no automático, use a Opção A (Load driver manual).

---

## 3. Dentro do Windows (pós-instalação)
1. Instale o **virtio-win-guest-tools** (do CD virtio): rode `virtio-win-guest-tools.exe` → Next → Next.
   (Isso traz o **QEMU Guest Agent** — sem ele o módulo não pega IP nem detecta o SO.)
2. Copie pra dentro do Windows os 3 arquivos: `Setup-CloudbaseInit.ps1`, `cloudbase-init.conf`,
   `cloudbase-init-unattend.conf` (mesma pasta).
3. Abra o **PowerShell como Administrador** e rode:
   ```powershell
   Set-ExecutionPolicy Bypass -Scope Process -Force
   .\Setup-CloudbaseInit.ps1
   ```
   Ele baixa/instala o cloudbase-init, aplica as confs e roda **sysprep /generalize /shutdown**.
   A VM **desliga sozinha** no fim.

---

## 4. Transformar em template
Com a VM desligada, no host Proxmox:
```bash
qm template 9001
```

---

## 5. Adicionar no WHMCS
Duplique o produto "VPS Cloud KVM" (ou crie novo) e na aba **Configuração do Módulo**:
- **Template VMID** = `9001`
- **Usuário cloud-init (ciuser)** = `Administrator`
- **Storage do disco** = `VMS`
- **Bridge** = `vmbr2`
- cores/RAM/disco conforme o plano (⚠️ disco do plano **≥ 40 GB**, o do template — não dá pra encolher).

## 6. Testar
Criar o serviço → **Console** mostra o Windows → conectar por **RDP** na porta redirecionada
(3389) com `Administrator` + senha do painel. Adicione o redirecionamento de porta pra 3389
na aba "Gerenciar".

---

## Troubleshooting
- **Disco não aparece na instalação:** driver vioscsi não carregou → Load driver manual.
- **Sem rede no Windows:** driver NetKVM (virtio) não instalou → instale o virtio-win-guest-tools.
- **Senha do painel não entra por RDP:** veja o log do cloudbase-init em
  `C:\Program Files\Cloudbase Solutions\Cloudbase-Init\log\` — geralmente é ordem de plugin
  ou o ConfigDrive não sendo lido. Manda o log que a gente acerta.
- **Módulo não detecta Windows / não pega IP:** QEMU Guest Agent não instalado/rodando.
