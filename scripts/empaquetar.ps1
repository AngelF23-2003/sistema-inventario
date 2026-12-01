<#
.SYNOPSIS
    Prepara un .zip listo para subir a un hosting.

.DESCRIPTION
    Instala las librerías sin las de desarrollo y comprime el proyecto
    SIN .git, .env, ni los archivos generados en storage/.
    El .zip queda en la carpeta "dist" del proyecto.

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File scripts\empaquetar.ps1
#>
$ErrorActionPreference = 'Stop'
$raiz = Split-Path -Parent $PSScriptRoot
$dist = Join-Path $raiz 'dist'
$temporal = Join-Path $env:TEMP ('sistema-inventario-' + [guid]::NewGuid().ToString('N'))

Write-Host '==> Instalando librerías de producción' -ForegroundColor Cyan
Push-Location $raiz
try { composer install --no-dev --optimize-autoloader --no-interaction } finally { Pop-Location }
if ($LASTEXITCODE -ne 0) { throw 'Composer falló.' }

Write-Host '==> Copiando archivos' -ForegroundColor Cyan
$excluir = @('.git', '.github', '.vscode', 'dist', 'tests', '.env')
New-Item -ItemType Directory -Force $temporal | Out-Null
Get-ChildItem $raiz -Force | Where-Object { $excluir -notcontains $_.Name } |
    ForEach-Object { Copy-Item $_.FullName -Destination $temporal -Recurse -Force }

# storage vacío (solo las carpetas)
Get-ChildItem (Join-Path $temporal 'storage') -Recurse -File |
    Where-Object { $_.Name -ne '.gitkeep' } | Remove-Item -Force

Write-Host '==> Comprimiendo' -ForegroundColor Cyan
New-Item -ItemType Directory -Force $dist | Out-Null
$zip = Join-Path $dist ('sistema-inventario-' + (Get-Date -Format 'yyyyMMdd-HHmm') + '.zip')
Compress-Archive -Path (Join-Path $temporal '*') -DestinationPath $zip -Force
Remove-Item $temporal -Recurse -Force

Write-Host '==> Restaurando librerías de desarrollo' -ForegroundColor Cyan
Push-Location $raiz
try { composer install --no-interaction | Out-Null } finally { Pop-Location }

Write-Host "Listo: $zip" -ForegroundColor Green
Write-Host 'Recuerda crear el .env en el servidor a partir de .env.example (con APP_DEBUG=false).'
