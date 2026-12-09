# Túnel del asistente de motos.exileware.com
#
# Publica el Ollama de este PC (10.20.0.1:11434, red del laboratorio IAOS) en
# 127.0.0.1:11434 del servidor, a través de SSH. Ollama nunca queda expuesto a
# internet y no se abre ningún puerto en el firewall.
#
# La clave ~/.ssh/tunel_ollama solo puede hacer este reenvío (usuario
# "tunel-ollama" del servidor, sin terminal ni comandos).
#
# Se queda en bucle: si el túnel se cae (PC suspendido, corte de red, reinicio
# del servidor), vuelve a conectar a los pocos segundos.

$ErrorActionPreference = 'Continue'
$key = Join-Path $env:USERPROFILE '.ssh\tunel_ollama'
$log = Join-Path $env:LOCALAPPDATA 'tunel-ollama.log'
$ssh = Join-Path $env:WINDIR 'System32\OpenSSH\ssh.exe'

function Write-Log([string] $msg) {
    "$(Get-Date -Format 'yyyy-MM-dd HH:mm:ss')  $msg" | Out-File -FilePath $log -Append -Encoding utf8
}

Write-Log 'Arranque del túnel'
while ($true) {
    # Precarga del modelo en la GPU (en segundo plano): así el primer visitante
    # no espera la carga en frío, que desde disco puede pasar del minuto.
    # Proceso independiente (no Start-Job): si este script se cierra, no arrastra nada.
    $warm = "try { Invoke-RestMethod -Uri 'http://10.20.0.1:11434/api/generate' -Method Post -ContentType 'application/json' -TimeoutSec 180 " +
            "-Body '{""model"":""qwen3.5:9b"",""prompt"":""hola"",""think"":false,""stream"":false,""keep_alive"":""2h"",""options"":{""num_predict"":1}}' | Out-Null } catch {}"
    Start-Process -FilePath 'powershell.exe' -WindowStyle Hidden -ArgumentList '-NoProfile', '-Command', $warm


    & $ssh -i $key -N -T `
        -o BatchMode=yes `
        -o ExitOnForwardFailure=yes `
        -o ServerAliveInterval=30 -o ServerAliveCountMax=3 `
        -o StrictHostKeyChecking=yes `
        -R 127.0.0.1:11434:10.20.0.1:11434 `
        tunel-ollama@82.223.70.173 2>&1 | ForEach-Object { Write-Log "ssh: $_" }
    Write-Log "Túnel cerrado (código $LASTEXITCODE). Reintento en 15 s."
    Start-Sleep -Seconds 15
}
