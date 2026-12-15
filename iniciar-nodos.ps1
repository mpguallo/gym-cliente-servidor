<#
.SYNOPSIS
    Simula la arquitectura Cliente-Servidor con DOS NODOS en una sola PC.

.DESCRIPTION
    NODO 2 (SERVIDOR): aplicación PHP + PostgreSQL        -> http://localhost:8000
    NODO 1 (CLIENTE):  HTML/CSS/JS estáticos (sin PHP)    -> http://localhost:8081

    Cada nodo corre en su propia ventana, con su propio registro de peticiones.
    El navegador solo habla con el Nodo 1; el Nodo 1 pide los datos al Nodo 2 por HTTP.

.EXAMPLE
    .\iniciar-nodos.ps1
    .\iniciar-nodos.ps1 -ServerPort 9000 -ClientPort 9090
#>
param(
    [int]$ServerPort = 8000,
    [int]$ClientPort = 8081,
    [switch]$NoBrowser   # no abrir el navegador automáticamente
)

$root = Split-Path -Parent $MyInvocation.MyCommand.Path

# Localiza PHP (PATH o instalación de winget)
$php = (Get-Command php -ErrorAction SilentlyContinue).Source
if (-not $php) {
    $php = Get-ChildItem "$env:LOCALAPPDATA\Microsoft\WinGet\Packages" -Recurse -Filter php.exe -ErrorAction SilentlyContinue |
           Select-Object -First 1 -ExpandProperty FullName
}
if (-not $php) { Write-Error "No se encontró PHP. Instálalo con: winget install PHP.PHP.8.3"; exit 1 }

# Los puertos deben estar libres (p. ej. Docker Desktop suele ocupar el 8080)
foreach ($port in $ServerPort, $ClientPort) {
    if (Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue) {
        Write-Error "El puerto $port ya está en uso. Cierra el programa que lo usa o elige otro con -ServerPort / -ClientPort."
        exit 1
    }
}

# El Nodo 1 necesita saber dónde está el Nodo 2
$config = "// NODO 1 (CLIENTE): dirección del NODO 2 (SERVIDOR).`r`n" +
          "// Cambia `"serverUrl`" por la IP/puerto real del servidor (ej. http://192.168.1.20).`r`n" +
          "window.APP_CONFIG = {`r`n    serverUrl: 'http://localhost:$ServerPort'`r`n};`r`n"
[IO.File]::WriteAllText("$root\cliente\config.js", $config, (New-Object Text.UTF8Encoding($false)))

$clientOrigins = "http://localhost:$ClientPort,http://127.0.0.1:$ClientPort"

$serverCmd = "`$Host.UI.RawUI.WindowTitle = 'NODO 2 - SERVIDOR (puerto $ServerPort)'; " +
             "Write-Host '=== NODO 2 - SERVIDOR: PHP + PostgreSQL en http://localhost:$ServerPort ===' -ForegroundColor Green; " +
             "`$env:CLIENT_ORIGIN = '$clientOrigins'; " +
             "& '$php' -S localhost:$ServerPort -t '$root\public'"
$clientCmd = "`$Host.UI.RawUI.WindowTitle = 'NODO 1 - CLIENTE (puerto $ClientPort)'; " +
             "Write-Host '=== NODO 1 - CLIENTE: HTML/CSS/JS estaticos en http://localhost:$ClientPort ===' -ForegroundColor Cyan; " +
             "& '$php' -S localhost:$ClientPort -t '$root\cliente'"

Start-Process powershell -ArgumentList '-NoExit', '-Command', $serverCmd
Start-Sleep -Seconds 1
Start-Process powershell -ArgumentList '-NoExit', '-Command', $clientCmd
Start-Sleep -Seconds 2

Write-Host ""
Write-Host "Nodos iniciados:" -ForegroundColor Yellow
Write-Host "  NODO 2 (SERVIDOR) -> http://localhost:$ServerPort/index.php"
Write-Host "  NODO 1 (CLIENTE)  -> http://localhost:$ClientPort/   <-- abre ESTA en el navegador"
Write-Host ""
Write-Host "Para detenerlos, cierra las dos ventanas (o presiona Ctrl+C en cada una)."
if (-not $NoBrowser) { Start-Process "http://localhost:$ClientPort/" }
