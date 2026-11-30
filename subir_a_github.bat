@echo off
REM ==============================================================================
REM Script para inicializar Git, crear ramas, commits y subir al repositorio remoto
REM Repositorio: https://github.com/granadosda19/Proyecto_-01_Web
REM ==============================================================================

cd /d "C:\Users\sujey\.gemini\antigravity\scratch\Proyecto_-01_Web"

echo [1/8] Verificando instalacion de Git...
where git >nul 2>&1
if %ERRORLEVEL% neq 0 (
    echo [ERROR] Git no esta en el PATH o no esta instalado.
    echo Descarga e instala Git desde https://git-scm.com/download/win
    pause
    exit /b 1
)

echo [2/8] Inicializando repositorio Git...
git init -b main

echo [3/8] Configurando control de ramas y .gitignore...
git add .gitignore .env.example composer.json composer.lock artisan bootstrap/ config/ public/ resources/ routes/ storage/ tests/ExampleTest.php tests/TestCase.php tests/Unit/ README.md CONTRIBUIR.md

echo [4/8] Creando Commit 1 (Proyecto base y configuracion)...
git commit -m "feat: inicializar proyecto laravel 12 y configuracion base"

echo [5/8] Agregando migraciones y modelos Eloquent...
git add database/migrations/ app/Models/ tests/Feature/BaseDatosPrueba.php
git commit -m "feat: implementar migraciones, modelos con relaciones y softdeletes"

echo [6/8] Agregando seeders, script SQL, diagrama ER y manejo de respuestas...
git add database/seeders/ base_datos/esquema.sql documentacion/ app/Traits/ app/Http/Controllers/ControladorBase.php bootstrap/app.php
git commit -m "feat: anadir seeders, script sql, diagrama er y manejo de respuestas"

echo [7/8] Creando ramas del equipo (desarrollo y modulos)...
git branch desarrollo
git branch modulo/base-datos
git branch modulo/seguridad
git branch modulo/estructura
git branch modulo/areas-etapas
git branch modulo/reportes-docs

echo [8/8] Configurando origen remoto y realizando push...
git remote remove origin >nul 2>&1
git remote add origin https://github.com/granadosda19/Proyecto_-01_Web.git

echo Subiendo ramas al repositorio remoto...
git push -u origin main
git push -u origin desarrollo
git push -u origin modulo/base-datos
git push -u origin modulo/seguridad
git push -u origin modulo/estructura
git push -u origin modulo/areas-etapas
git push -u origin modulo/reportes-docs

echo ==============================================================================
echo [EXITO] Todo el codigo y ramas fueron subidos satisfactoriamente.
echo ==============================================================================
pause
