# Túnel SSH del asistente: deja el Ollama de este PC (10.20.0.1:11434) en
# 127.0.0.1:11434 del servidor. La clave ~/.ssh/tunel_ollama solo sirve para
# este reenvío (usuario tunel-ollama, sin terminal). Si se cae, reconecta.

$ErrorActionPreference = 'Continue'
$key = Join-Path $env:USERPROFILE '.ssh\tunel_ollama'
$log = Join-Path $env:LOCALAPPDATA 'tunel-ollama.log'
$ssh = Join-Path $env:WINDIR 'System32\OpenSSH\ssh.exe'

function Write-Log([string] $msg) {
    "$(Get-Date -Format 'yyyy-MM-dd HH:mm:ss')  $msg" | Out-File -FilePath $log -Append -Encoding utf8
}

Write-Log 'Arranque del túnel'
while ($true) {
    # Precarga el modelo para que la primera pregunta no espere la carga en frío.
    # Va en un proceso aparte (no Start-Job) para que no dependa de este script.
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
