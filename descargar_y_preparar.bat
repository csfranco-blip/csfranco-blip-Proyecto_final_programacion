@echo off
setlocal EnableExtensions
chcp 65001 >nul
title Descargar y preparar - Sistema de Incapacidades

rem Este repositorio y sus dependencias son publicos. No usar credenciales
rem antiguas evita el error "Respuesta de autenticacion invalida".
set "COMPOSER_AUTH={}"

rem ---------------------------------------------------------------------------
rem  Configuracion
rem ---------------------------------------------------------------------------
set "REPO_URL=https://github.com/csfranco-blip/csfranco-blip-Proyecto_final_programacion.git"
set "REPO_BRANCH=main"
set "CLONE_FOLDER=Proyecto_final_programacion"
set "SERVICES=Proyecto_final_programci-n_ms-auth Proyecto_final_programci-n_ms-empleados Proyecto_final_programci-n_ms-incapacidades Proyecto_final_programci-n_ms-seguimiento"

set "SCRIPT_DIR=%~dp0"
set "PROJECT_DIR="

rem ---------------------------------------------------------------------------
rem  1) Detectar si el script ya esta dentro del proyecto
rem ---------------------------------------------------------------------------
if exist "%SCRIPT_DIR%micro\Proyecto_final_programci-n_ms-auth\composer.json" (
    set "PROJECT_DIR=%SCRIPT_DIR%"
    goto :normalize
)

rem ---------------------------------------------------------------------------
rem  2) Carpeta indicada por parametro o carpeta por defecto
rem ---------------------------------------------------------------------------
if not "%~1"=="" (
    set "PROJECT_DIR=%~1"
    goto :normalize
)

set "PROJECT_DIR=%SCRIPT_DIR%%CLONE_FOLDER%"

:normalize
for %%I in ("%PROJECT_DIR%") do set "PROJECT_DIR=%%~fI"

echo.
echo ===========================================================================
echo  Sistema Web de Gestion de Incapacidades Medicas
echo  Descarga y preparacion automatica (PHP 8.2 o superior)
echo ===========================================================================
echo  Proyecto: %PROJECT_DIR%
echo.

rem ---------------------------------------------------------------------------
rem  3) Verificar herramientas
rem ---------------------------------------------------------------------------
call :check_tools
if errorlevel 1 goto :fail

rem ---------------------------------------------------------------------------
rem  4) Reutilizar el proyecto o clonarlo
rem ---------------------------------------------------------------------------
if exist "%PROJECT_DIR%\micro\Proyecto_final_programci-n_ms-auth\composer.json" (
    echo [OK] Proyecto encontrado. Se reutiliza la carpeta existente.
    goto :prepare
)

if exist "%PROJECT_DIR%\.git" (
    echo [OK] Repositorio Git encontrado. Se reutiliza la carpeta existente.
    goto :prepare
)

if exist "%PROJECT_DIR%\*" (
    set "ITEM_COUNT="
    for /f %%A in ('dir /b /a "%PROJECT_DIR%" 2^>nul ^| find /c /v ""') do set "ITEM_COUNT=%%A"
    if not defined ITEM_COUNT set "ITEM_COUNT=0"
    if not "%ITEM_COUNT%"=="0" (
        echo [ERROR] La carpeta destino ya existe y no esta vacia:
        echo         %PROJECT_DIR%
        echo.
        echo         No se borro nada. Usa otra carpeta:
        echo         descargar_y_preparar.bat "RUTA_DESTINO"
        goto :fail
    )
)

echo.
echo === Clonando repositorio ===
echo     %REPO_URL%
echo.
git -c credential.helper= clone --branch "%REPO_BRANCH%" --single-branch "%REPO_URL%" "%PROJECT_DIR%"
if errorlevel 1 (
    echo.
    echo [ERROR] No se pudo clonar el repositorio.
    echo         Verifica la conexion a Internet. Si GitHub guardo credenciales invalidas,
    echo         ejecuta una sola vez:
    echo           cmdkey /delete:LegacyGeneric:target=git:https://github.com
    echo           git credential-manager erase
    echo         Luego vuelve a ejecutar este script.
    goto :fail
)

if not exist "%PROJECT_DIR%\micro\Proyecto_final_programci-n_ms-auth\composer.json" (
    echo [ERROR] El clon se completo pero no se encontro la estructura esperada.
    echo         Revisa que la rama "%REPO_BRANCH%" contenga la carpeta micro.
    goto :fail
)

rem ---------------------------------------------------------------------------
rem  5) Crear .env e instalar las dependencias bloqueadas
rem ---------------------------------------------------------------------------
:prepare
echo.
echo === Preparando microservicios ===
for %%S in (%SERVICES%) do (
    call :prepare_service "%PROJECT_DIR%\micro\%%S" "%%S"
    if errorlevel 1 goto :fail
)

echo.
echo ===========================================================================
echo  [OK] Preparacion completada correctamente.
echo ===========================================================================
echo.
echo  Proyecto: %PROJECT_DIR%
echo.
echo  Siguientes pasos:
echo    1. Importar las 4 bases de datos independientes:
echo       "%PROJECT_DIR%\database\ms_auth.sql"
echo       "%PROJECT_DIR%\database\ms_empleados.sql"
echo       "%PROJECT_DIR%\database\ms_incapacidades.sql"
echo       "%PROJECT_DIR%\database\ms_seguimiento.sql"
echo    2. Iniciar los cuatro microservicios en los puertos 8000, 8001, 8002 y 8003.
echo    3. Iniciar el frontend en el puerto 8080:
echo       cd "%PROJECT_DIR%\front"
echo       php -S 127.0.0.1:8080 -t .
echo    4. Abrir http://127.0.0.1:8080/
echo.
echo  Consulta README.md para los comandos exactos y ENDPOINTS.md para la API.
echo.
pause
exit /b 0

rem ---------------------------------------------------------------------------
rem  Subrutinas
rem ---------------------------------------------------------------------------
:check_tools
where git >nul 2>&1
if errorlevel 1 (
    echo [ERROR] Git no esta instalado o no esta en el PATH.
    echo         Descargalo de https://git-scm.com/download/win
    exit /b 1
)

where php >nul 2>&1
if errorlevel 1 (
    echo [ERROR] PHP no esta instalado o no esta en el PATH.
    echo         Instala PHP 8.2 o superior, o agrega php.exe de XAMPP al PATH.
    exit /b 1
)

set "PHP_MAJOR="
set "PHP_FULL="
for /f "tokens=1 delims=." %%V in ('php -r "echo PHP_VERSION;" 2^>nul') do set "PHP_MAJOR=%%V"
for /f "delims=" %%V in ('php -r "echo PHP_VERSION;" 2^>nul') do set "PHP_FULL=%%V"

if not defined PHP_MAJOR (
    echo [ERROR] No se pudo determinar la version de PHP.
    exit /b 1
)

set "PHP_MINOR="
for /f "tokens=2 delims=." %%V in ('php -r "echo PHP_VERSION;" 2^>nul') do set "PHP_MINOR=%%V"

if %PHP_MAJOR% LSS 8 (
    echo [ERROR] Se requiere PHP 8.2 o superior. Version detectada: %PHP_FULL%
    exit /b 1
)

if %PHP_MAJOR% EQU 8 if %PHP_MINOR% LSS 2 (
    echo [ERROR] Se requiere PHP 8.2 o superior. Version detectada: %PHP_FULL%
    exit /b 1
)

where composer >nul 2>&1
if errorlevel 1 (
    echo [ERROR] Composer no esta instalado o no esta en el PATH.
    echo         Descargalo de https://getcomposer.org/download/
    exit /b 1
)

echo [OK] Git, PHP %PHP_FULL% y Composer disponibles.
exit /b 0

:prepare_service
set "SERVICE_DIR=%~1"
set "SERVICE_NAME=%~2"

if not exist "%SERVICE_DIR%\composer.json" (
    echo [ERROR] No se encontro composer.json en:
    echo         %SERVICE_DIR%
    exit /b 1
)

if not exist "%SERVICE_DIR%\.env" (
    if exist "%SERVICE_DIR%\.env.example" (
        copy /y "%SERVICE_DIR%\.env.example" "%SERVICE_DIR%\.env" >nul
        if errorlevel 1 (
            echo [ERROR] No se pudo crear .env en %SERVICE_NAME%
            exit /b 1
        )
        echo [OK] .env creado en %SERVICE_NAME%
    )
)

echo.
echo === Instalando dependencias (PHP %PHP_FULL%): %SERVICE_NAME% ===
pushd "%SERVICE_DIR%"
if errorlevel 1 (
    echo [ERROR] No se pudo acceder a:
    echo         %SERVICE_DIR%
    exit /b 1
)

call composer install --no-interaction --prefer-dist
set "COMPOSER_EXIT=%ERRORLEVEL%"
popd

if not "%COMPOSER_EXIT%"=="0" (
    echo.
    echo [ERROR] composer install fallo en %SERVICE_NAME% ^(codigo %COMPOSER_EXIT%^).
    echo         Si aparece "Respuesta de autenticacion invalida" o "Bad credentials",
    echo         elimina el token o credencial antigua de Composer y vuelve a ejecutar:
    echo           composer config --global --unset github-oauth.github.com
    echo           composer clear-cache
    echo         Si el problema procede de Git Credential Manager:
    echo           git credential-manager erase
    echo         Luego vuelve a ejecutar este script.
    exit /b 1
)

echo [OK] Dependencias instaladas en %SERVICE_NAME%.
exit /b 0

:fail
echo.
echo ===========================================================================
echo  [ERROR] La preparacion se detuvo. No se borro ningun archivo.
echo ===========================================================================
echo.
pause
exit /b 1
