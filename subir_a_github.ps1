# ==============================================================================
# Script PowerShell para inicializar Git, crear ramas, commits y subir a GitHub
# Repositorio: https://github.com/granadosda19/Proyecto_-01_Web
# ==============================================================================

Set-Location "C:\Users\sujey\.gemini\antigravity\scratch\Proyecto_-01_Web"

Write-Host "[1/8] Verificando instalacion de Git..." -ForegroundColor Cyan
if (-not (Get-Command git -ErrorAction SilentlyContinue)) {
    Write-Host "[ERROR] Git no esta disponible en el PATH." -ForegroundColor Red
    Write-Host "Por favor descarga e instala Git desde: https://git-scm.com/download/win" -ForegroundColor Yellow
    Exit 1
}

Write-Host "[2/8] Inicializando repositorio Git..." -ForegroundColor Cyan
git init -b main

Write-Host "[3/8] Preparando archivos para el Commit 1..." -ForegroundColor Cyan
git add .gitignore .env.example composer.json composer.lock artisan bootstrap/ config/ public/ resources/ routes/ storage/ tests/ExampleTest.php tests/TestCase.php tests/Unit/ README.md CONTRIBUIR.md

Write-Host "[4/8] Creando Commit 1: Proyecto base..." -ForegroundColor Green
git commit -m "feat: inicializar proyecto laravel 12 y configuracion base"

Write-Host "[5/8] Preparando y creando Commit 2: Migraciones y Modelos..." -ForegroundColor Green
git add database/migrations/ app/Models/ tests/Feature/BaseDatosPrueba.php
git commit -m "feat: implementar migraciones, modelos con relaciones y softdeletes"

Write-Host "[6/8] Preparando y creando Commit 3: Seeders, SQL, Diagrama ER y Respuestas..." -ForegroundColor Green
git add database/seeders/ base_datos/esquema.sql documentacion/ app/Traits/ app/Http/Controllers/ControladorBase.php bootstrap/app.php subir_a_github.bat subir_a_github.ps1
git commit -m "feat: anadir seeders, script sql, diagrama er y manejo de respuestas"

Write-Host "[7/8] Creando ramas de Git del equipo de 5 integrantes..." -ForegroundColor Cyan
git branch desarrollo
git branch modulo/base-datos
git branch modulo/seguridad
git branch modulo/estructura
git branch modulo/areas-etapas
git branch modulo/reportes-docs

Write-Host "[8/8] Vinculando remoto https://github.com/granadosda19/Proyecto_-01_Web.git..." -ForegroundColor Cyan
git remote remove origin 2>$null
git remote add origin https://github.com/granadosda19/Proyecto_-01_Web.git

Write-Host "Subiendo todas las ramas a GitHub..." -ForegroundColor Yellow
git push -u origin --all

Write-Host "¡Subida finalizada con exito!" -ForegroundColor Green
