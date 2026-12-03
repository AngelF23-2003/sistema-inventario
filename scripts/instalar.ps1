<#
.SYNOPSIS
    Instala el Sistema de Inventario en una computadora con XAMPP.

.DESCRIPTION
    1. Instala las librerías con Composer.
    2. Crea el archivo .env a partir de .env.example (si no existe).
    3. Crea la base de datos e importa schema.sql y seed.sql.
       Con -ConDemo agrega demo.sql y registra movimientos de ejemplo (scripts\movimientos-demo.php).

    Si la base de datos ya tiene tablas, no la toca, a menos que uses -Reinstalar.

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File scripts\instalar.ps1 -ConDemo
#>
param(
    [switch] $ConDemo,
    [switch] $Reinstalar,
    [string] $Xampp = 'C:\xampp',
    [string] $BaseDatos = 'sistema_inventario'
)

$ErrorActionPreference = 'Stop'
# PowerShell 5.1 manda el texto a los programas externos en ASCII y los acentos llegarían como "?".
$OutputEncoding = New-Object System.Text.UTF8Encoding $false
$raiz  = Split-Path -Parent $PSScriptRoot
$php   = Join-Path $Xampp 'php\php.exe'
$mysql = Join-Path $Xampp 'mysql\bin\mysql.exe'

function Write-Paso([string] $texto) { Write-Host "`n==> $texto" -ForegroundColor Cyan }

foreach ($archivo in $php, $mysql) {
    if (-not (Test-Path $archivo)) { throw "No se encontró $archivo. ¿Está instalado XAMPP en $Xampp?" }
}

Write-Paso 'Instalando librerías con Composer'
Push-Location $raiz
try { composer install --no-interaction } finally { Pop-Location }
if ($LASTEXITCODE -ne 0) { throw 'Composer falló.' }

Write-Paso 'Archivo .env'
$envFile = Join-Path $raiz '.env'
if (Test-Path $envFile) {
    Write-Host '.env ya existe; no se modifica.'
} else {
    Copy-Item (Join-Path $raiz '.env.example') $envFile
    Write-Host '.env creado. Llena los datos de correo y FTP antes de usar esas funciones.'
}

Write-Paso "Base de datos $BaseDatos"
& $mysql -h 127.0.0.1 -u root -e "SELECT 1" | Out-Null
if ($LASTEXITCODE -ne 0) { throw 'No hay conexión con MySQL. Enciéndelo en el XAMPP Control Panel.' }

& $mysql -h 127.0.0.1 -u root -e "CREATE DATABASE IF NOT EXISTS $BaseDatos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
$tablas = & $mysql -h 127.0.0.1 -u root -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$BaseDatos'"

if ([int] $tablas -gt 0 -and -not $Reinstalar) {
    Write-Host "La base de datos ya tiene $tablas tablas; no se modifica. Usa -Reinstalar para borrarla y crearla de nuevo." -ForegroundColor Yellow
} else {
    $scripts = @('schema.sql', 'seed.sql')
    if ($ConDemo) { $scripts += 'demo.sql' }
    foreach ($sql in $scripts) {
        Write-Host "Importando $sql"
        Get-Content (Join-Path $raiz "database\$sql") -Raw -Encoding UTF8 |
            & $mysql -h 127.0.0.1 -u root --default-character-set=utf8mb4 $BaseDatos
        if ($LASTEXITCODE -ne 0) { throw "Falló la importación de $sql." }
    }
    if ($ConDemo) {
        Write-Host 'Registrando movimientos de ejemplo'
        & $php (Join-Path $raiz 'scripts\movimientos-demo.php') "--base=$BaseDatos"
        if ($LASTEXITCODE -ne 0) { throw 'Fallaron los movimientos de ejemplo.' }
    }
}

Write-Paso 'Listo'
Write-Host 'Abre http://localhost/sistema-inventario'
Write-Host 'Usuario inicial: admin@inventario.local  /  Admin123*  (cámbiala al entrar)'
